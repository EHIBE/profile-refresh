<?php

declare(strict_types=1);

namespace App\Features\Profiles\Listeners;

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Events\ProfileRefreshFailed;
use App\Features\Profiles\Support\RefreshLogContext;
use App\Features\Upstream\Enums\FailureCodeEnum;
use Illuminate\Contracts\Queue\ShouldQueue;

final class RaiseRefreshAlertListener implements ShouldQueue
{
    public string $queue = 'alerts';

    public function handle(ProfileRefreshFailed $event): void
    {
        if ($event->outcome !== RefreshOutcomeEnum::Malformed && $event->failure_code !== FailureCodeEnum::RetryExhausted->value) {
            return;
        }

        app(RefreshLogContext::class)->critical('refresh.alert', [
            'profile_id' => $event->profile_id,
            'account_id' => $event->account_id,
            'outcome' => $event->outcome?->value,
            'failure_code' => $event->failure_code,
        ]);
    }
}
