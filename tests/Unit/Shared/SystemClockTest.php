<?php

declare(strict_types=1);

use App\Shared\Core\SystemClock;
use Carbon\CarbonImmutable;

it('returns the current time in UTC', function (): void {
    CarbonImmutable::setTestNow('2026-03-01 08:30:00');

    $now = new SystemClock()->now();

    expect($now->toDateTimeString())->toBe('2026-03-01 08:30:00')
        ->and($now->timezoneName)->toBe('UTC');

    CarbonImmutable::setTestNow();
});
