<?php

declare(strict_types=1);

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Jobs\LegacyRefreshProfileJob;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Shared\Core\Clock;
use Illuminate\Http\Client\Factory;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\Support\FrozenClock;
use Tests\Support\UpstreamFixtures;

pest()->group('legacy');

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Http::preventStrayRequests();
});

function runLegacyRefresh(Profile $profile): int
{
    $completed = 0;
    Event::listen(JobProcessed::class, function () use (&$completed): void {
        $completed++;
    });

    dispatch(new LegacyRefreshProfileJob($profile->id));

    return $completed;
}

it('stores the legacy likes for every upstream answer and still completes', function (Factory $responses, ?int $likes, ?int $revision, RefreshOutcomeEnum $outcome, int $http_status): void {
    $profile = Profile::factory()->neverSucceeded()->pending()->create(['username' => 'madison420ivy']);

    expect(runLegacyRefresh($profile))->toBe(1);

    $profile->refresh();

    expect($profile->likes)->toBe($likes)
        ->and($profile->revision)->toBe($revision)
        ->and($profile->refresh_pending_since)->toBeNull()
        ->and($profile->last_succeeded_at)->not->toBeNull()
        ->and(ProfileRefreshAttempt::query()->where('profile_id', $profile->id)->sole())
        ->outcome->toBe($outcome)
        ->http_status->toBe($http_status)
        ->attempt->toBe(1)
        ->payload_excerpt->toBeNull();
})->with([
    'stores old format likes and reports success' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::response(UpstreamFixtures::body('old_format_rev10.json'))]), 120000, 10, RefreshOutcomeEnum::Success, 200],
    'stores zero for the new format and still reports success' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::response(UpstreamFixtures::body('new_format_rev11.json'))]), 0, 11, RefreshOutcomeEnum::Corrupted, 200],
    'stores zero for a bare 429 and still reports success' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::response('', 429)]), 0, null, RefreshOutcomeEnum::Corrupted, 429],
    'stores zero for an empty 500 and still reports success' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::response(UpstreamFixtures::body('empty_body.txt'), 500)]), 0, null, RefreshOutcomeEnum::Corrupted, 500],
]);

it('retries a failing answer three times inside one job', function (): void {
    Http::fake(['laravel.test/*' => Http::response('', 429)]);

    runLegacyRefresh(Profile::factory()->neverSucceeded()->create(['username' => 'madison420ivy']));

    Http::assertSentCount(3);
});

it('lets revision 10 overwrite revision 11', function (): void {
    Http::fake(['laravel.test/*' => Http::response(UpstreamFixtures::body('old_format_rev10.json'))]);
    $profile = Profile::factory()->succeeded(121000, 11)->create(['username' => 'madison420ivy']);

    expect(runLegacyRefresh($profile))->toBe(1);

    $profile->refresh();

    expect($profile->likes)->toBe(120000)
        ->and($profile->revision)->toBe(10)
        ->and(ProfileRefreshAttempt::query()->where('profile_id', $profile->id)->sole()->outcome)->toBe(RefreshOutcomeEnum::Corrupted);
});

it('schedules the next refresh like any success so the scheduler does not reclaim it at once', function (int $likes_fixture_status, string $fixture, int $expected_interval_hours): void {
    Http::fake(['laravel.test/*' => Http::response(UpstreamFixtures::body($fixture), $likes_fixture_status)]);
    $profile = Profile::factory()->neverSucceeded()->pending()->create(['username' => 'madison420ivy']);

    runLegacyRefresh($profile);

    expect($profile->refresh()->next_refresh_due_at?->toIso8601ZuluString())
        ->toBe(app(Clock::class)->now()->addHours($expected_interval_hours)->toIso8601ZuluString());
})->with([
    'popular old format likes refresh daily' => [200, 'old_format_rev10.json', 24],
    'zero written for the new format waits 72 hours' => [200, 'new_format_rev11.json', 72],
]);
