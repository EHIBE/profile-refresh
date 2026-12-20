<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

final readonly class SampleResultData
{
    public function __construct(
        public bool $finished,
        public int $pending_count,
        public int $completed_jobs,
    ) {}
}
