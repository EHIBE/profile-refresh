<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

final readonly class WorkloadReportInput
{
    /**
     * @param  int|null  $run_id  one run, or null for the latest runs
     * @param  int  $last  how many of the latest runs when no run id is given
     */
    public function __construct(
        public ?int $run_id,
        public int $last,
    ) {}
}
