<?php

declare(strict_types=1);

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Shared\Core\Clock;
use Inertia\Testing\AssertableInertia;
use Tests\Support\FrozenClock;

use function Pest\Laravel\get;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    $this->profile = Profile::factory()->succeeded(121000, 11)->create(['username' => 'madison420ivy', 'display_name' => 'Madison Ivy', 'details' => ['about' => 'Synthetic bio.', 'posts_count' => 441], 'next_refresh_due_at' => app(Clock::class)->now()->addDay()]);
});

it('renders one profile with the newest attempts first', function (): void {
    $clock = app(Clock::class);
    $older = ProfileRefreshAttempt::factory()->for($this->profile, 'profile')->outcome(RefreshOutcomeEnum::RateLimited)->create(['http_status' => 429, 'created_at' => $clock->now()->subMinute(), 'payload_excerpt' => 'secret body']);
    $newer = ProfileRefreshAttempt::factory()->for($this->profile, 'profile')->outcome(RefreshOutcomeEnum::Success)->create(['revision_seen' => 11, 'duration_ms' => 42]);

    get(route('profiles.profile.show', $this->profile->id))
        ->assertOk()
        ->assertDontSee('secret body')
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Profiles/Show')
            ->where('profile', [
                'id' => $this->profile->id,
                'username' => 'madison420ivy',
                'display_name' => 'Madison Ivy',
                'likes' => 121000,
                'revision' => 11,
                'status' => 'fresh',
                'last_succeeded_at' => '2026-12-20T10:00:00Z',
                'next_refresh_due_at' => '2026-12-21T10:00:00Z',
                'last_attempted_at' => '2026-12-20T10:00:00Z',
                'last_failed_at' => null,
                'last_failure_code' => null,
                'consecutive_failures' => 0,
                'details' => ['about' => 'Synthetic bio.', 'posts_count' => 441],
            ])
            ->where('attempts', [
                ['id' => $newer->id, 'outcome' => 'success', 'http_status' => 200, 'revision_seen' => 11, 'duration_ms' => 42, 'created_at' => '2026-12-20T10:00:00Z'],
                ['id' => $older->id, 'outcome' => 'rate_limited', 'http_status' => 429, 'revision_seen' => null, 'duration_ms' => 0, 'created_at' => '2026-12-20T09:59:00Z'],
            ])
            ->has('errors'));
});

it('keeps only the last 50 attempts', function (): void {
    ProfileRefreshAttempt::factory()->for($this->profile, 'profile')->count(51)->create();

    get(route('profiles.profile.show', $this->profile->id))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page->has('attempts', 50)->etc());
});

it('404s unknown and non numeric ids', function (string $id): void {
    get('/profiles/'.$id)->assertNotFound();
})->with(['unknown' => '999999', 'non numeric' => 'madison']);

it('escapes upstream text in the page object', function (): void {
    $hostile = '</script><meta http-equiv="refresh" content="0;url=https://evil.invalid">';
    $this->profile->forceFill(['display_name' => $hostile])->save();

    $body = (string) get(route('profiles.profile.show', $this->profile->id))->assertOk()->getContent();

    expect($body)->not->toContain($hostile)
        ->not->toContain('</script><meta')
        ->not->toContain('<meta http-equiv="refresh"');
});
