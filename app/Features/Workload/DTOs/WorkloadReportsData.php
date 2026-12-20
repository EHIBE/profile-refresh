<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

final readonly class WorkloadReportsData
{
    /**
     * @param  list<WorkloadReportData>  $reports
     */
    public function __construct(public array $reports) {}
}
