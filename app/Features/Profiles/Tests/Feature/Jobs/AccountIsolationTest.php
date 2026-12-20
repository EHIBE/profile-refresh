<?php

declare(strict_types=1);

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Models\CustomerAccount;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Shared\Core\Clock;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\FrozenClock;
use Tests\Support\RefreshJobs;
use Tests\Support\UpstreamFixtures;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Http::preventStrayRequests();
    Http::fake([
        'laravel.test/fake-upstream/profiles/busy-a-*' => fn (): PromiseInterface => Http::response('', 429),
        'laravel.test/fake-upstream/profiles/madison420ivy' => fn (): PromiseInterface => Http::response(UpstreamFixtures::body('new_format_rev11.json')),
    ]);
});

function isolationProfile(CustomerAccount $account, string $username): Profile
{
    return Profile::factory()->succeeded(120000, 10)->pending()->for($account, 'account')->create(['username' => $username]);
}

it('cools the account on a 429 and skips the upstream for its siblings', function (): void {
    $busy = CustomerAccount::factory()->heavy()->create();
    $calm = CustomerAccount::factory()->create();
    $first = isolationProfile($busy, 'busy-a-1');
    $sibling = isolationProfile($busy, 'busy-a-2');
    $other = isolationProfile($calm, 'madison420ivy');
    $now = app(Clock::class)->now()->getTimestamp();

    $limited = RefreshJobs::runThroughMiddleware(RefreshJobs::for($first));

    expect($limited->isReleased())->toBeTrue()
        ->and(Cache::get('upstream:cooldown:'.$busy->id))->toBe($now + $limited->releaseDelay);

    $skipped = RefreshJobs::runThroughMiddleware(RefreshJobs::for($sibling));
    $succeeded = RefreshJobs::runThroughMiddleware(RefreshJobs::for($other));

    Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/busy-a-2'));

    expect($skipped->isReleased())->toBeTrue()
        ->and($skipped->releaseDelay)->toBeGreaterThanOrEqual($limited->releaseDelay)->toBeLessThanOrEqual($limited->releaseDelay + 2)
        ->and(ProfileRefreshAttempt::query()->where('profile_id', $sibling->id)->sole()->outcome)->toBe(RefreshOutcomeEnum::CooldownSkipped)
        ->and($sibling->refresh()->likes)->toBe(120000)
        ->and($succeeded->isReleased())->toBeFalse()
        ->and(ProfileRefreshAttempt::query()->where('profile_id', $other->id)->sole()->outcome)->toBe(RefreshOutcomeEnum::Success);
});

it('caps concurrent jobs per account', function (): void {
    $busy = CustomerAccount::factory()->heavy()->create();
    $third = isolationProfile($busy, 'busy-a-3');
    $other = isolationProfile(CustomerAccount::factory()->create(), 'madison420ivy');
    $results = [];

    Cache::funnel('upstream:funnel:'.$busy->id)->limit(2)->releaseAfter(30)->block(0)->then(function () use ($busy, $third, $other, &$results): void {
        Cache::funnel('upstream:funnel:'.$busy->id)->limit(2)->releaseAfter(30)->block(0)->then(function () use ($third, $other, &$results): void {
            $results = [RefreshJobs::runThroughMiddleware(RefreshJobs::for($third)), RefreshJobs::runThroughMiddleware(RefreshJobs::for($other))];
        });
    });

    [$funnelled, $succeeded] = $results;

    expect($funnelled->isReleased())->toBeTrue()
        ->and($funnelled->releaseDelay)->toBeGreaterThanOrEqual(1)->toBeLessThanOrEqual(5)
        ->and(ProfileRefreshAttempt::query()->where('profile_id', $third->id)->count())->toBe(0)
        ->and($succeeded->isReleased())->toBeFalse()
        ->and(ProfileRefreshAttempt::query()->where('profile_id', $other->id)->sole()->outcome)->toBe(RefreshOutcomeEnum::Success);

    Http::assertNotSent(fn (Request $request): bool => str_ends_with($request->url(), '/busy-a-3'));
});

it('honours a cooldown the redis store returns as a numeric string', function (): void {
    $busy = CustomerAccount::factory()->heavy()->create();
    $sibling = isolationProfile($busy, 'busy-a-2');
    Cache::forever('upstream:cooldown:'.$busy->id, (string) (app(Clock::class)->now()->getTimestamp() + 30));

    $skipped = RefreshJobs::runThroughMiddleware(RefreshJobs::for($sibling));

    Http::assertNothingSent();
    expect($skipped->isReleased())->toBeTrue()
        ->and(ProfileRefreshAttempt::query()->where('profile_id', $sibling->id)->sole()->outcome)->toBe(RefreshOutcomeEnum::CooldownSkipped);
});
