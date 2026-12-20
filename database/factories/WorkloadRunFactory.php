<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Workload\Enums\WorkloadModeEnum;
use App\Features\Workload\Models\WorkloadRun;
use App\Shared\Core\Clock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkloadRun>
 */
final class WorkloadRunFactory extends Factory
{
    #[\Override]
    protected $model = WorkloadRun::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'mode' => WorkloadModeEnum::Fixed,
            'seed' => 2026,
            'busy_jobs' => 4,
            'calm_profiles' => 2,
            'rate_limit_seconds' => 0,
            'latency_min_ms' => 0,
            'latency_max_ms' => 0,
            'workers' => 4,
            'busy_account_id' => CustomerAccountFactory::new(),
            'calm_account_id' => CustomerAccountFactory::new(),
            'completed_jobs' => 0,
            'upstream_calls' => 0,
            'started_at' => app(Clock::class)->now(),
            'finished_at' => null,
        ];
    }

    public function legacy(): static
    {
        return $this->state(fn (): array => [
            'mode' => WorkloadModeEnum::Legacy,
        ]);
    }

    public function finished(int $completed_jobs = 0, int $upstream_calls = 0): static
    {
        return $this->state(fn (): array => [
            'completed_jobs' => $completed_jobs,
            'upstream_calls' => $upstream_calls,
            'finished_at' => app(Clock::class)->now(),
        ]);
    }
}
