<?php

declare(strict_types=1);

use App\Features\Profiles\Actions\FinalizeFailedRefreshAction;
use App\Features\Profiles\DTOs\FinalizeFailedRefreshData;
use App\Features\Profiles\Events\ProfileRefreshFailed;
use App\Features\Profiles\Models\Profile;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Support\Facades\Event;
use Tests\Support\FrozenClock;
use Tests\Support\Thrown;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
});

it('records the exhausted budget and releases the claim', function (): void {
    Event::fake([ProfileRefreshFailed::class]);
    $profile = Profile::factory()->succeeded(120000, 10)->pending()->create();

    app(FinalizeFailedRefreshAction::class)->execute(ActorData::system(), new FinalizeFailedRefreshData($profile->id));
    $profile->refresh();

    expect($profile->last_failure_code)->toBe('retry_exhausted')
        ->and($profile->refresh_pending_since)->toBeNull()
        ->and($profile->next_refresh_due_at?->toDateTimeString())->toBe('2026-12-20 11:00:00')
        ->and($profile->likes)->toBe(120000);

    Event::assertDispatched(ProfileRefreshFailed::class, fn (ProfileRefreshFailed $event): bool => $event->terminal && $event->failure_code === 'retry_exhausted');
});

it('keeps the claim for a refused actor', function (ActorData $actor): void {
    $profile = Profile::factory()->pending()->create();

    Thrown::by(function () use ($actor, $profile): void {
        app(FinalizeFailedRefreshAction::class)->execute($actor, new FinalizeFailedRefreshData($profile->id));
    }, ForbiddenException::class);

    expect($profile->refresh()->refresh_pending_since)->not->toBeNull();
})->with([
    'user' => [ActorData::user(1)],
    'guest' => [ActorData::guest()],
]);
