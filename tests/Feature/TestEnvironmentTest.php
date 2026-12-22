<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

it('never runs against the application database or queue', function (): void {
    expect(DB::connection()->getDatabaseName())->toStartWith('testing')
        ->and(config('queue.default'))->toBe('sync');
});
