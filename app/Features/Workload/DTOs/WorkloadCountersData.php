<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

use App\Features\Workload\Enums\WorkloadModeEnum;

final readonly class WorkloadCountersData
{
    public function __construct(
        public int $run_id,
        public WorkloadModeEnum $mode,
        public int $pending,
        public int $true_successes,
        public int $completed_jobs,
        public ?int $oldest_pending_age_ms,
    ) {}
}
