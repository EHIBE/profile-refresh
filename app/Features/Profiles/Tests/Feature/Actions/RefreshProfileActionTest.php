<?php

declare(strict_types=1);

use App\Features\Profiles\Actions\RefreshProfileAction;
use App\Features\Profiles\DTOs\RefreshProfileData;
use App\Features\Profiles\DTOs\RefreshResultData;
use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Events\ProfileRefreshFailed;
use App\Features\Profiles\Events\ProfileRefreshSucceeded;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Features\Upstream\DTOs\UpstreamResponseData;
use App\Features\Upstream\Enums\TransportFailureEnum;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Support\Facades\Event;
use Tests\Support\FrozenClock;
use Tests\Support\Thrown;
use Tests\Support\UpstreamResponses;

beforeEach(function (): void {
    $clock = FrozenClock::at('2026-12-20 10:00:00');
    app()->instance(Clock::class, $clock);
    Profile::factory()->succeeded(120000, 10)->pending()->create(['username' => 'madison420ivy']);
    $clock->advanceSeconds(60);
});

function storedProfile(): Profile
{
    return Profile::query()->where('username', 'madison420ivy')->sole();
}

function applyResponse(UpstreamResponseData $response, ?ActorData $actor = null): RefreshResultData
{
    return app(RefreshProfileAction::class)->execute($actor ?? ActorData::system(), new RefreshProfileData(storedProfile()->id, $response, 'job-1', 1));
}

function soleAttempt(): ProfileRefreshAttempt
{
    return ProfileRefreshAttempt::query()->where('profile_id', storedProfile()->id)->sole();
}

it('applies the new format with a higher revision', function (): void {
    Event::fake([ProfileRefreshSucceeded::class]);

    $result = applyResponse(UpstreamResponses::fixture('new_format_rev11.json'));
    $profile = storedProfile();

    expect($result->outcome)->toBe(RefreshOutcomeEnum::Success)
        ->and($profile->likes)->toBe(121000)
        ->and($profile->revision)->toBe(11)
        ->and($profile->display_name)->toBe('Madison Ivy')
        ->and($profile->last_succeeded_at?->toDateTimeString())->toBe('2026-12-20 10:01:00')
        ->and($profile->next_refresh_due_at?->toDateTimeString())->toBe('2026-12-21 10:01:00')
        ->and($profile->refresh_pending_since)->toBeNull()
        ->and($profile->consecutive_failures)->toBe(0)
        ->and(soleAttempt()->outcome)->toBe(RefreshOutcomeEnum::Success)
        ->and(soleAttempt()->revision_seen)->toBe(11);

    Event::assertDispatched(ProfileRefreshSucceeded::class, fn (ProfileRefreshSucceeded $event): bool => $event->likes === 121000 && $event->revision === 11);
});

it('stores the full profile', function (): void {
    applyResponse(UpstreamResponses::fixture('new_format_rev11.json'));

    expect(storedProfile()->details)->toEqual([
        'id' => 53045441,
        'about' => 'Synthetic profile.',
        'avatar_url' => 'https://fake-upstream.invalid/avatars/53045441.jpg',
        'header_url' => 'https://fake-upstream.invalid/headers/53045441.jpg',
        'posts_count' => 441,
        'photos_count' => 241,
        'videos_count' => 41,
        'subscribers_count' => 5441,
        'is_verified' => false,
        'joined_at' => '2021-01-01T00:00:00Z',
    ]);
});

it('keeps stored fields that a valid partial response leaves out', function (): void {
    applyResponse(UpstreamResponses::fixture('new_format_rev11.json'));
    $before = storedProfile();

    $result = applyResponse(UpstreamResponses::body('{"profile":{"likes":122000,"posts_count":442},"revision":12}'));
    $profile = storedProfile();

    expect($result->outcome)->toBe(RefreshOutcomeEnum::Success)
        ->and($profile->likes)->toBe(122000)
        ->and($profile->display_name)->toBe('Madison Ivy')
        ->and($profile->details)->toEqual([...$before->details ?? [], 'posts_count' => 442]);
});

it('keeps stored data on every failure', function (UpstreamResponseData $response, RefreshOutcomeEnum $outcome, string $failure_code, bool $releases): void {
    Event::fake([ProfileRefreshFailed::class]);

    $result = applyResponse($response);
    $profile = storedProfile();

    expect($result->outcome)->toBe($outcome)
        ->and($profile->likes)->toBe(120000)
        ->and($profile->revision)->toBe(10)
        ->and($profile->last_succeeded_at?->toDateTimeString())->toBe('2026-12-20 10:00:00')
        ->and($profile->last_failed_at?->toDateTimeString())->toBe('2026-12-20 10:01:00')
        ->and($profile->last_failure_code)->toBe($failure_code)
        ->and($profile->last_failure_detail)->not->toContain('{')
        ->and($profile->consecutive_failures)->toBe(1)
        ->and($profile->refresh_pending_since === null)->toBe(! $releases)
        ->and(soleAttempt()->outcome)->toBe($outcome)
        ->and(soleAttempt()->payload_excerpt)->toBe($response->body === '' ? null : $response->body);

    Event::assertDispatched(ProfileRefreshFailed::class, fn (ProfileRefreshFailed $event): bool => $event->outcome === $outcome && $event->terminal === ! $releases);
})->with([
    '429' => [fn (): UpstreamResponseData => UpstreamResponses::body('', 429, 30), RefreshOutcomeEnum::RateLimited, 'rate_limited', true],
    '500 empty' => [fn (): UpstreamResponseData => UpstreamResponses::fixture('empty_body.txt', 500), RefreshOutcomeEnum::ServerError, 'server_error', true],
    'timeout' => [fn (): UpstreamResponseData => UpstreamResponses::transportFailure(TransportFailureEnum::ReadTimeout), RefreshOutcomeEnum::Timeout, 'timeout', true],
    'missing likes' => [fn (): UpstreamResponseData => UpstreamResponses::fixture('missing_likes.json'), RefreshOutcomeEnum::Malformed, 'likes_missing', false],
    '404' => [fn (): UpstreamResponseData => UpstreamResponses::body('', 404), RefreshOutcomeEnum::Permanent, 'not_found', false],
]);

it('keeps a redacted valid UTF-8 excerpt of at most 512 bytes from a failed body', function (): void {
    Event::fake([ProfileRefreshFailed::class]);
    config(['upstream.onlyfans.api_key' => 'cookie-sentinel-4f2a9c']);

    applyResponse(UpstreamResponses::body("<html>cookie-sentinel-4f2a9c \xFF ".str_repeat("\u{e9}", 2000).'</html>'));
    $excerpt = (string) soleAttempt()->payload_excerpt;

    expect($excerpt)->toStartWith('<html>[redacted] ? ')
        ->and(strlen($excerpt))->toBeLessThanOrEqual(512)
        ->and(mb_check_encoding($excerpt, 'UTF-8'))->toBeTrue();
});

it('keeps no excerpt on success', function (): void {
    applyResponse(UpstreamResponses::fixture('new_format_rev11.json'));

    expect(soleAttempt()->payload_excerpt)->toBeNull();
});

it('waits an hour after a terminal failure', function (): void {
    applyResponse(UpstreamResponses::fixture('missing_likes.json'));

    expect(storedProfile()->next_refresh_due_at?->toDateTimeString())->toBe('2026-12-20 11:01:00');
});

it('records stale and keeps the newer revision', function (): void {
    applyResponse(UpstreamResponses::fixture('new_format_rev11.json'));

    $result = applyResponse(UpstreamResponses::fixture('old_format_rev10.json'));

    expect($result->outcome)->toBe(RefreshOutcomeEnum::Stale)
        ->and(storedProfile()->likes)->toBe(121000)
        ->and(storedProfile()->revision)->toBe(11)
        ->and(ProfileRefreshAttempt::query()->latest('id')->firstOrFail()->outcome)->toBe(RefreshOutcomeEnum::Stale);
});

it('records a duplicate for an equal revision', function (): void {
    $before = storedProfile()->only(['likes', 'revision', 'display_name', 'last_succeeded_at', 'consecutive_failures']);

    $result = applyResponse(UpstreamResponses::fixture('old_format_rev10.json'));
    $profile = storedProfile();

    expect($result->outcome)->toBe(RefreshOutcomeEnum::Duplicate)
        ->and($profile->only(['likes', 'revision', 'display_name', 'last_succeeded_at', 'consecutive_failures']))->toEqual($before)
        ->and($profile->last_attempted_at?->toDateTimeString())->toBe('2026-12-20 10:01:00')
        ->and($profile->next_refresh_due_at?->toDateTimeString())->toBe('2026-12-21 10:01:00')
        ->and($profile->refresh_pending_since)->toBeNull()
        ->and(soleAttempt()->outcome)->toBe(RefreshOutcomeEnum::Duplicate);
});

it('rolls back the profile write when the attempt insert fails', function (): void {
    ProfileRefreshAttempt::creating(function (): never {
        throw new RuntimeException('attempt insert failed');
    });

    Thrown::by(fn (): RefreshResultData => applyResponse(UpstreamResponses::fixture('new_format_rev11.json')), RuntimeException::class);

    expect(storedProfile()->likes)->toBe(120000)
        ->and(storedProfile()->revision)->toBe(10)
        ->and(ProfileRefreshAttempt::query()->count())->toBe(0);
});

it('refuses user and guest actors', function (ActorData $actor): void {
    Thrown::by(fn (): RefreshResultData => applyResponse(UpstreamResponses::fixture('new_format_rev11.json'), $actor), ForbiddenException::class);

    expect(storedProfile()->likes)->toBe(120000)
        ->and(ProfileRefreshAttempt::query()->count())->toBe(0);
})->with([
    'user' => [ActorData::user(1)],
    'guest' => [ActorData::guest()],
]);
