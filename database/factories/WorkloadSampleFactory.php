<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Workload\Models\WorkloadRun;
use App\Features\Workload\Models\WorkloadSample;
use App\Shared\Core\Clock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkloadSample>
 */
final class WorkloadSampleFactory extends Factory
{
    #[\Override]
    protected $model = WorkloadSample::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'workload_run_id' => WorkloadRun::factory(),
            'sampled_at' => app(Clock::class)->now(),
            'oldest_pending_age_ms' => null,
            'pending_count' => 0,
            'completed_jobs' => 0,
        ];
    }

    public function pending(int $count, int $oldest_age_ms): static
    {
        return $this->state(fn (): array => [
            'pending_count' => $count,
            'oldest_pending_age_ms' => $oldest_age_ms,
        ]);
    }
}
