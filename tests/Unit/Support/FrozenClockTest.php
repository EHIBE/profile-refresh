<?php

declare(strict_types=1);

use Tests\Support\FrozenClock;

it('stays at the moment it was frozen in UTC', function (): void {
    $clock = FrozenClock::at('2026-05-04 10:00:00');

    expect($clock->now()->toIso8601String())->toBe('2026-05-04T10:00:00+00:00')
        ->and($clock->now())->toEqual($clock->now());
});

it('moves only when advanced', function (): void {
    $clock = FrozenClock::at('2026-05-04 10:00:00');

    $clock->advanceSeconds(90);

    expect($clock->now()->toDateTimeString())->toBe('2026-05-04 10:01:30');
});
