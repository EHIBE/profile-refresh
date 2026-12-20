<?php

declare(strict_types=1);

use App\Features\Profiles\Actions\Engines\BackoffEngine;
use App\Features\Profiles\DTOs\BackoffInput;
use App\Features\Profiles\Enums\RefreshOutcomeEnum;

function backoffDelay(RefreshOutcomeEnum $outcome, int $prior_count, int $roll, ?int $retry_after_seconds = null): int
{
    return new BackoffEngine()->execute(new BackoffInput($outcome, $prior_count, $retry_after_seconds, $roll))->delay_seconds;
}

it('computes bounded full jitter delays', function (RefreshOutcomeEnum $outcome, int $base, int $cap): void {
    foreach (range(0, 8) as $prior_count) {
        $ceiling = min($cap, $base * 2 ** $prior_count);

        expect(backoffDelay($outcome, $prior_count, 0))->toBe(1)
            ->and(backoffDelay($outcome, $prior_count, 500000))->toBe(max(1, intdiv($ceiling, 2)))
            ->and(backoffDelay($outcome, $prior_count, 1000000))->toBe($ceiling);
    }
})->with([
    'rate limited without Retry-After' => [RefreshOutcomeEnum::RateLimited, 5, 300],
    'server error' => [RefreshOutcomeEnum::ServerError, 2, 60],
    'timeout' => [RefreshOutcomeEnum::Timeout, 2, 60],
]);

it('honours Retry-After only from 1 to 300 seconds', function (): void {
    expect(backoffDelay(RefreshOutcomeEnum::RateLimited, 0, 0, 30))->toBe(30)
        ->and(backoffDelay(RefreshOutcomeEnum::RateLimited, 0, 1000000, 30))->toBe(35)
        ->and(backoffDelay(RefreshOutcomeEnum::RateLimited, 0, 1000000, 301))->toBe(5)
        ->and(backoffDelay(RefreshOutcomeEnum::RateLimited, 0, 1000000, 0))->toBe(5);
});

it('waits out the remaining cooldown plus up to two seconds', function (): void {
    expect(backoffDelay(RefreshOutcomeEnum::CooldownSkipped, 0, 0, 40))->toBe(40)
        ->and(backoffDelay(RefreshOutcomeEnum::CooldownSkipped, 3, 1000000, 40))->toBe(42);
});

it('stays at the cap for a large prior count', function (): void {
    expect(backoffDelay(RefreshOutcomeEnum::ServerError, 200, 1000000))->toBe(60);
});
