<?php

declare(strict_types=1);

use App\Features\Workload\Models\WorkloadRun;
use App\Features\Workload\Models\WorkloadSample;
use Tests\TestCase;

pest()->extend(TestCase::class);

it('allows only the documented mass assignment', function (): void {
    expect(new WorkloadRun()->getFillable())->toBe([
        'mode',
        'seed',
        'busy_jobs',
        'calm_profiles',
        'rate_limit_seconds',
        'latency_min_ms',
        'latency_max_ms',
        'workers',
        'busy_account_id',
        'calm_account_id',
        'completed_jobs',
        'upstream_calls',
        'started_at',
        'finished_at',
    ])->and(new WorkloadSample()->getFillable())->toBe(['workload_run_id', 'sampled_at', 'oldest_pending_age_ms', 'pending_count', 'completed_jobs']);
});
