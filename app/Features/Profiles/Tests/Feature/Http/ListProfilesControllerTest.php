<?php

declare(strict_types=1);

use App\Features\Profiles\Models\Profile;
use App\Shared\Core\Clock;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Environment;
use Tests\Support\FrozenClock;

use function Pest\Laravel\get;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    $this->madison = Profile::factory()->succeeded(121000, 11)->create(['username' => 'madison420ivy', 'display_name' => 'Madison Ivy', 'next_refresh_due_at' => app(Clock::class)->now()->addDay()]);
    Profile::factory()->failing('rate_limited')->create(['username' => 'calm-demo-1', 'display_name' => 'Calm Demo']);
    Profile::factory()->neverSucceeded()->create(['username' => 'busy-demo-1', 'display_name' => null]);
});

it('renders the index with exact props', function (): void {
    get(route('profiles.profile.index'))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->component('Profiles/Index')
            ->where('filters', ['q' => null])
            ->where('profiles.next_page_url', null)
            ->where('profiles.prev_page_url', null)
            ->has('profiles.data', 3)
            ->where('profiles.data.0', [
                'id' => $this->madison->id,
                'username' => 'madison420ivy',
                'display_name' => 'Madison Ivy',
                'likes' => 121000,
                'revision' => 11,
                'status' => 'fresh',
                'last_succeeded_at' => '2026-12-20T10:00:00Z',
                'next_refresh_due_at' => '2026-12-21T10:00:00Z',
            ])
            ->where('profiles.data.1.status', 'failing')
            ->where('profiles.data.2.status', 'stale')
            ->has('errors'));
});

it('searches by username', function (): void {
    get(route('profiles.profile.index', ['q' => 'madison']))
        ->assertOk()
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->where('filters.q', 'madison')
            ->has('profiles.data', 1)
            ->where('profiles.data.0.username', 'madison420ivy')
            ->etc());
});

it('pages 25 profiles at a time', function (): void {
    Profile::factory()->count(25)->create();

    get(route('profiles.profile.index'))
        ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
            ->has('profiles.data', 25)
            ->where('profiles.next_page_url', fn (mixed $url): bool => is_string($url) && str_contains($url, 'page=2'))
            ->etc());
});

it('rejects a query over 100 characters', function (): void {
    get(route('profiles.profile.index', ['q' => str_repeat('a', 101)]), ['Accept' => 'application/json'])->assertUnprocessable();
});

it('refuses outside local and testing', function (string $env): void {
    config(['app.env' => $env]);

    get(route('profiles.profile.index'))->assertForbidden();
})->with(Environment::nonLocal());

it('rate limits page reads', function (): void {
    for ($request = 0; $request < 60; $request++) {
        get(route('profiles.profile.index'))->assertOk();
    }

    get(route('profiles.profile.index'))->assertTooManyRequests();
});
