<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

final readonly class WorkloadPageData
{
    /**
     * @param  list<WorkloadRunData>  $runs  newest first
     * @param  array<string, int|string>  $defaults
     */
    public function __construct(
        public array $runs,
        public ?WorkloadCountersData $active,
        public bool $can_run,
        public array $defaults,
    ) {}
}
