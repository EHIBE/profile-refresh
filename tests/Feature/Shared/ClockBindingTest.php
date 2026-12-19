<?php

declare(strict_types=1);

use App\Shared\Core\Clock;
use App\Shared\Core\SystemClock;

it('resolves the clock as a shared system clock', function (): void {
    expect(app(Clock::class))->toBeInstanceOf(SystemClock::class)
        ->toBe(app(Clock::class));
});
