<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

final readonly class SampleWorkloadData
{
    public function __construct(
        public int $run_id,
        public bool $force_finish = false,
    ) {}
}
