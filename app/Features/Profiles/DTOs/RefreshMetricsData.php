<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class RefreshMetricsData
{
    /**
     * @param  array<string, int>  $outcome_counts  attempt rows by outcome value
     * @param  array<int, int>  $status_counts  attempt rows by http status
     * @param  list<ProfileStateData>  $profiles
     */
    public function __construct(
        public array $outcome_counts,
        public array $status_counts,
        public int $max_peak_memory_bytes,
        public array $profiles,
    ) {}
}
