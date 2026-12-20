<?php

declare(strict_types=1);

use App\Features\Profiles\Actions\ClaimDueProfilesAction;
use App\Features\Profiles\DTOs\ClaimProfilesData;
use App\Features\Profiles\DTOs\ClaimResultData;
use App\Features\Profiles\Enums\RefreshHandlerEnum;
use App\Features\Profiles\Jobs\LegacyRefreshProfileJob;
use App\Features\Profiles\Jobs\RefreshProfileJob;
use App\Features\Profiles\Models\CustomerAccount;
use App\Features\Profiles\Models\Profile;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Support\Facades\Queue;
use Tests\Support\FrozenClock;
use Tests\Support\Thrown;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Queue::fake();
});

function claimDue(RefreshHandlerEnum $handler = RefreshHandlerEnum::Fixed, ?int $seed = null, ?ActorData $actor = null): ClaimResultData
{
    return app(ClaimDueProfilesAction::class)->execute($actor ?? ActorData::system(), new ClaimProfilesData(null, $handler, $seed, 'request-1'));
}

it('dispatches only due unclaimed profiles', function (): void {
    $due = Profile::factory()->dueNow()->create();
    Profile::factory()->pending()->create();
    Profile::factory()->notDue()->create();

    $result = claimDue(seed: 2026);

    expect($result->claimed)->toBe(1)
        ->and($result->reclaimed)->toBe(0)
        ->and($due->refresh()->refresh_pending_since?->toDateTimeString())->toBe('2026-12-20 10:00:00');

    Queue::assertPushedOn('refresh', RefreshProfileJob::class, fn (RefreshProfileJob $job): bool => $job->profile_id === $due->id
        && $job->account_id === $due->account_id
        && $job->seed === 2026
        && $job->request_id === 'request-1'
        && $job->dispatched_at === app(Clock::class)->now()->getTimestamp());
    Queue::assertPushed(RefreshProfileJob::class, 1);
});

it('claims never refreshed profiles', function (): void {
    Profile::factory()->neverSucceeded()->create();

    expect(claimDue()->claimed)->toBe(1);
});

it('dispatches nothing on a second run', function (): void {
    Profile::factory()->dueNow()->count(3)->create();

    claimDue();
    $second = claimDue();

    expect($second->claimed)->toBe(0);
    Queue::assertPushed(RefreshProfileJob::class, 3);
});

it('reclaims a stale claim after 1800 seconds', function (): void {
    $clock = app(Clock::class);
    $stale = Profile::factory()->dueNow()->create(['refresh_pending_since' => $clock->now()->subSeconds(1800)]);
    Profile::factory()->dueNow()->create(['refresh_pending_since' => $clock->now()->subSeconds(1799)]);

    $result = claimDue();

    expect($result->claimed)->toBe(0)
        ->and($result->reclaimed)->toBe(1);
    Queue::assertPushed(RefreshProfileJob::class, fn (RefreshProfileJob $job): bool => $job->profile_id === $stale->id);
    Queue::assertPushed(RefreshProfileJob::class, 1);
});

it('dispatches the legacy job for the legacy handler', function (): void {
    $due = Profile::factory()->dueNow()->create();

    claimDue(RefreshHandlerEnum::Legacy);

    Queue::assertPushedOn('refresh', LegacyRefreshProfileJob::class, fn (LegacyRefreshProfileJob $job): bool => $job->profile_id === $due->id);
    Queue::assertNotPushed(RefreshProfileJob::class);
});

it('claims only the requested accounts', function (): void {
    $wanted = Profile::factory()->dueNow()->create();
    $other = Profile::factory()->dueNow()->create();

    $result = app(ClaimDueProfilesAction::class)->execute(ActorData::system(), new ClaimProfilesData([$wanted->account_id], RefreshHandlerEnum::Fixed, null, null));

    expect($result->claimed)->toBe(1)
        ->and($other->refresh()->refresh_pending_since)->toBeNull();
});

it('claims only allowlisted accounts', function (): void {
    $allowed = Profile::factory()->dueNow()->create();
    $blocked = Profile::factory()->dueNow()->create();
    config(['refresh.account_allowlist' => [$allowed->account_id]]);

    $result = claimDue();

    expect($result->claimed)->toBe(1)
        ->and($blocked->refresh()->refresh_pending_since)->toBeNull();
});

it('routes heavy accounts when the heavy queue is on', function (bool $enabled, string $queue): void {
    config(['refresh.heavy_queue_enabled' => $enabled]);
    Profile::factory()->dueNow()->for(CustomerAccount::factory()->heavy(), 'account')->create();

    claimDue();

    Queue::assertPushedOn($queue, RefreshProfileJob::class);
})->with([
    'on' => [true, 'refresh-heavy'],
    'off' => [false, 'refresh'],
]);

it('refuses user and guest actors', function (ActorData $actor): void {
    $due = Profile::factory()->dueNow()->create();

    Thrown::by(fn (): ClaimResultData => claimDue(actor: $actor), ForbiddenException::class);

    expect($due->refresh()->refresh_pending_since)->toBeNull();
    Queue::assertNothingPushed();
})->with([
    'user' => [ActorData::user(1)],
    'guest' => [ActorData::guest()],
]);
