<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

use App\Features\Workload\Enums\WorkloadModeEnum;

final readonly class WorkloadReportData
{
    /**
     * @param  int|null  $upstream_calls_per_success_hundredths  M-2 in hundredths, null when M-1 is 0
     */
    public function __construct(
        public int $run_id,
        public WorkloadModeEnum $mode,
        public int $seed,
        public int $busy_jobs,
        public int $calm_profiles,
        public int $rate_limit_seconds,
        public int $latency_min_ms,
        public int $latency_max_ms,
        public int $workers,
        public int $true_successes,
        public ?int $upstream_calls_per_success_hundredths,
        public int $oldest_waiting_ms,
        public int $completed_minus_successes,
        public int $wrong_likes_profiles,
        public int $profiles,
    ) {}

    public function upstreamCallsPerSuccess(): ?string
    {
        $hundredths = $this->upstream_calls_per_success_hundredths;

        return $hundredths === null ? null : sprintf('%d.%02d', intdiv($hundredths, 100), $hundredths % 100);
    }

    /**
     * @return array<string, int|string|null>
     */
    public function toArray(): array
    {
        return [
            'run_id' => $this->run_id,
            'mode' => $this->mode->value,
            'seed' => $this->seed,
            'busy_jobs' => $this->busy_jobs,
            'calm_profiles' => $this->calm_profiles,
            'rate_limit_seconds' => $this->rate_limit_seconds,
            'latency_min_ms' => $this->latency_min_ms,
            'latency_max_ms' => $this->latency_max_ms,
            'workers' => $this->workers,
            'm1_true_successes' => $this->true_successes,
            'm2_upstream_calls_per_success' => $this->upstreamCallsPerSuccess(),
            'm3_oldest_waiting_ms' => $this->oldest_waiting_ms,
            'm4_completed_minus_successes' => $this->completed_minus_successes,
            'm5_wrong_likes_profiles' => $this->wrong_likes_profiles,
            'm5_profiles' => $this->profiles,
        ];
    }
}
