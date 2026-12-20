<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

use App\Features\Workload\Enums\WorkloadModeEnum;

final readonly class WorkloadRunData
{
    public function __construct(
        public int $id,
        public WorkloadModeEnum $mode,
        public int $seed,
        public int $busy_jobs,
        public int $calm_profiles,
        public string $started_at,
        public ?string $finished_at,
        public int $true_successes,
        public int $completed_jobs,
    ) {}
}
