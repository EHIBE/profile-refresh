<?php

declare(strict_types=1);

use App\Features\Workload\Support\WorkloadCounters;

it('reads counters the redis store returns as numeric strings', function (): void {
    cache()->forever('workload:3:completed', '50');
    cache()->forever('workload:3:upstream_calls', '152');

    $counters = app(WorkloadCounters::class);

    expect($counters->completed(3))->toBe(50)
        ->and($counters->upstreamCalls(3))->toBe(152);
});
