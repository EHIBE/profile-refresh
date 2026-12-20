<?php

declare(strict_types=1);

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Shared\Core\Clock;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Tests\Support\FrozenClock;
use Tests\Support\RefreshJobs;
use Tests\Support\UpstreamFixtures;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Http::preventStrayRequests();
});

function refreshTarget(): Profile
{
    return Profile::factory()->succeeded(120000, 10)->pending()->create(['username' => 'madison420ivy']);
}

it('releases a 429 inside the jitter bounds', function (): void {
    Http::fake(['laravel.test/*' => Http::response('', 429)]);

    $fake = RefreshJobs::run(RefreshJobs::for(refreshTarget()));

    expect($fake->isReleased())->toBeTrue()
        ->and($fake->releaseDelay)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(5);
});

it('honours Retry-After on a 429', function (): void {
    Http::fake(['laravel.test/*' => Http::response('', 429, ['Retry-After' => '30'])]);

    $fake = RefreshJobs::run(RefreshJobs::for(refreshTarget()));

    expect($fake->releaseDelay)->toBeGreaterThanOrEqual(30)->toBeLessThanOrEqual(35);
});

it('retries 5xx and timeouts until the budget then fails', function (Closure $responses): void {
    $responses();
    $profile = refreshTarget();
    $job = RefreshJobs::for($profile);

    foreach (range(1, 5) as $run) {
        $fake = RefreshJobs::run($job);

        expect($fake->isReleased())->toBeTrue()
            ->and($fake->hasFailed())->toBeFalse();
    }

    $fake = RefreshJobs::run($job);
    $job->failed(null);
    $profile->refresh();

    expect($fake->hasFailed())->toBeTrue()
        ->and($fake->isReleased())->toBeFalse()
        ->and($profile->last_failure_code)->toBe('retry_exhausted')
        ->and($profile->refresh_pending_since)->toBeNull()
        ->and($profile->next_refresh_due_at?->toDateTimeString())->toBe('2026-12-20 11:00:00')
        ->and($profile->likes)->toBe(120000);
})->with([
    '500 empty' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::response('', 500)])],
    '503' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::response('', 503)])],
    'connect timeout' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::failedConnection('cURL error 28: Connection timed out after 3001 milliseconds')])],
]);

it('fails malformed and permanent responses without retry', function (Closure $responses, RefreshOutcomeEnum $outcome): void {
    $responses();
    $profile = refreshTarget();

    $fake = RefreshJobs::run(RefreshJobs::for($profile));
    $profile->refresh();

    expect($fake->hasFailed())->toBeFalse()
        ->and($fake->isReleased())->toBeFalse()
        ->and(ProfileRefreshAttempt::query()->where('profile_id', $profile->id)->sole()->outcome)->toBe($outcome)
        ->and($profile->refresh_pending_since)->toBeNull()
        ->and($profile->next_refresh_due_at?->toDateTimeString())->toBe('2026-12-20 11:00:00');
})->with([
    'missing likes' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::response(UpstreamFixtures::body('missing_likes.json'))]), RefreshOutcomeEnum::Malformed],
    '404' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::response('', 404)]), RefreshOutcomeEnum::Permanent],
    '410' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::response('', 410)]), RefreshOutcomeEnum::Permanent],
    '401' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::response('', 401)]), RefreshOutcomeEnum::Permanent],
    '403' => [fn (): Factory => Http::fake(['laravel.test/*' => Http::response('', 403)]), RefreshOutcomeEnum::Permanent],
]);

it('tags the job with its account and profile', function (): void {
    $profile = refreshTarget();

    expect(RefreshJobs::for($profile)->tags())->toBe(['account:'.$profile->account_id, 'profile:'.$profile->id]);
});
