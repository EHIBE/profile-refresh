<?php

declare(strict_types=1);

use App\Features\Profiles\Actions\Engines\RefreshIntervalEngine;
use App\Features\Profiles\DTOs\RefreshIntervalInput;

it('picks the interval from likes', function (?int $likes, ?int $last_succeeded_epoch, int $interval_seconds, ?int $next_due_epoch): void {
    $result = new RefreshIntervalEngine()->execute(new RefreshIntervalInput($likes, $last_succeeded_epoch));

    expect($result->interval_seconds)->toBe($interval_seconds)
        ->and($result->next_due_epoch)->toBe($next_due_epoch);
})->with([
    '100001 likes' => [100001, 1000, 86400, 87400],
    '100000 likes' => [100000, 1000, 259200, 260200],
    'zero likes' => [0, 1000, 259200, 260200],
    'never succeeded' => [null, null, 0, null],
]);
