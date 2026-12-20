<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Shared\Core\Clock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProfileRefreshAttempt>
 */
final class ProfileRefreshAttemptFactory extends Factory
{
    #[\Override]
    protected $model = ProfileRefreshAttempt::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory(),
            'account_id' => fn (array $attributes): int => Profile::query()->whereKey($attributes['profile_id'])->firstOrFail()->account_id,
            'job_uuid' => null,
            'attempt' => 1,
            'outcome' => RefreshOutcomeEnum::Success,
            'http_status' => 200,
            'revision_seen' => null,
            'payload_sha256' => null,
            'payload_bytes' => null,
            'payload_excerpt' => null,
            'duration_ms' => 0,
            'peak_memory_bytes' => 0,
            'created_at' => app(Clock::class)->now(),
        ];
    }

    public function outcome(RefreshOutcomeEnum $outcome): static
    {
        return $this->state(fn (): array => [
            'outcome' => $outcome,
        ]);
    }

    public function forJob(string $job_uuid): static
    {
        return $this->state(fn (): array => [
            'job_uuid' => $job_uuid,
        ]);
    }
}
