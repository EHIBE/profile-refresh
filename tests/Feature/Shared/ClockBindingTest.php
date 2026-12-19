<?php

declare(strict_types=1);

use App\Shared\Core\Clock;
use App\Shared\Core\SystemClock;

it('resolves the clock as a shared system clock', function (): void {
    expect(app()->isShared(Clock::class))->toBeTrue()
        ->and(app(Clock::class)::class)->toBe(SystemClock::class);
});
