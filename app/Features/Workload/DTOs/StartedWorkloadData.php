<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

final readonly class StartedWorkloadData
{
    public function __construct(public int $run_id) {}
}
