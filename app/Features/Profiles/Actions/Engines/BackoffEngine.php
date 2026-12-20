<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions\Engines;

use App\Features\Profiles\DTOs\BackoffInput;
use App\Features\Profiles\DTOs\BackoffResult;
use App\Features\Profiles\Enums\RefreshOutcomeEnum;

final readonly class BackoffEngine
{
    private const int ROLL_SCALE = 1000000;

    private const int MAX_SHIFT = 30;

    private const int RETRY_AFTER_MAX_SECONDS = 300;

    private const int RETRY_AFTER_JITTER_SECONDS = 5;

    private const int COOLDOWN_JITTER_SECONDS = 2;

    private const array FULL_JITTER = [
        'rate_limited' => [5, 300],
        'server_error' => [2, 60],
        'timeout' => [2, 60],
    ];

    /**
     * Scale a fixed roll into the delay before the next attempt of a retried outcome.
     */
    public function execute(BackoffInput $input): BackoffResult
    {
        $retry_after = $input->retry_after_seconds;

        if ($input->outcome === RefreshOutcomeEnum::CooldownSkipped) {
            return new BackoffResult(max(1, ($retry_after ?? 0) + self::scale(self::COOLDOWN_JITTER_SECONDS, $input->roll)));
        }

        if ($input->outcome === RefreshOutcomeEnum::RateLimited && $retry_after !== null && $retry_after >= 1 && $retry_after <= self::RETRY_AFTER_MAX_SECONDS) {
            return new BackoffResult($retry_after + self::scale(self::RETRY_AFTER_JITTER_SECONDS, $input->roll));
        }

        [$base, $cap] = self::FULL_JITTER[$input->outcome->value] ?? [0, 0];
        $ceiling = min($cap, $base << min(max(0, $input->prior_count), self::MAX_SHIFT));

        return new BackoffResult(max(1, self::scale($ceiling, $input->roll)));
    }

    /**
     * Scale a roll from 0 to 1000000 onto 0 to the ceiling with integer arithmetic.
     */
    private static function scale(int $ceiling, int $roll): int
    {
        return intdiv($ceiling * min(max(0, $roll), self::ROLL_SCALE), self::ROLL_SCALE);
    }
}
