<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

use App\Features\Workload\Enums\WorkloadModeEnum;

final readonly class StartWorkloadData
{
    public function __construct(
        public WorkloadModeEnum $mode,
        public int $seed,
        public int $busy_jobs,
        public int $calm_profiles,
        public int $rate_limit_seconds,
        public int $latency_min_ms,
        public int $latency_max_ms,
        public int $workers,
        public int $timeout_seconds,
        public bool $queue_sampling = false,
    ) {}
}
