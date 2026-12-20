<?php

declare(strict_types=1);

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Events\ProfileRefreshFailed;
use App\Features\Profiles\Listeners\RaiseRefreshAlertListener;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;

it('raises an alert only for malformed and exhausted failures', function (?RefreshOutcomeEnum $outcome, string $failure_code, bool $alerts): void {
    $logged = [];
    Event::listen(MessageLogged::class, function (MessageLogged $message) use (&$logged): void {
        $logged[] = $message;
    });

    app(RaiseRefreshAlertListener::class)->handle(new ProfileRefreshFailed(1, 2, $outcome, $failure_code, true));

    $alerts_logged = array_values(array_filter($logged, fn (MessageLogged $message): bool => $message->message === 'refresh.alert'));

    expect($alerts_logged)->toHaveCount($alerts ? 1 : 0);

    if ($alerts) {
        expect($alerts_logged[0]->level)->toBe('critical')
            ->and($alerts_logged[0]->context)->toMatchArray(['profile_id' => 1, 'account_id' => 2, 'failure_code' => $failure_code]);
    }
})->with([
    'malformed' => [RefreshOutcomeEnum::Malformed, 'likes_missing', true],
    'retry exhausted' => [null, 'retry_exhausted', true],
    'not found' => [RefreshOutcomeEnum::Permanent, 'not_found', false],
]);

it('runs on the alerts queue', function (): void {
    expect(class_implements(RaiseRefreshAlertListener::class))->toContain(ShouldQueue::class)
        ->and(new RaiseRefreshAlertListener()->queue)->toBe('alerts');
});

it('listens for failed refreshes', function (): void {
    expect(Event::hasListeners(ProfileRefreshFailed::class))->toBeTrue();
});
