<?php

declare(strict_types=1);

namespace App\Features\Workload\Models;

use App\Features\Workload\Enums\WorkloadModeEnum;
use Database\Factories\WorkloadRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property WorkloadModeEnum $mode
 * @property-read Collection<int, WorkloadSample> $samples
 * @property-read int|null $samples_count
 *
 * @method static \Database\Factories\WorkloadRunFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadRun newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadRun newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadRun query()
 *
 * @mixin \Eloquent
 */
#[Fillable(['mode', 'seed', 'busy_jobs', 'calm_profiles', 'rate_limit_seconds', 'latency_min_ms', 'latency_max_ms', 'workers', 'busy_account_id', 'calm_account_id', 'completed_jobs', 'upstream_calls', 'started_at', 'finished_at'])]
final class WorkloadRun extends Model
{
    /** @use HasFactory<WorkloadRunFactory> */
    use HasFactory;

    /**
     * @return HasMany<WorkloadSample, $this>
     */
    public function samples(): HasMany
    {
        return $this->hasMany(WorkloadSample::class, 'workload_run_id');
    }

    /**
     * @return list<int>
     */
    public function accountIds(): array
    {
        return [$this->busy_account_id, $this->calm_account_id];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => WorkloadModeEnum::class,
            'seed' => 'integer',
            'busy_jobs' => 'integer',
            'calm_profiles' => 'integer',
            'rate_limit_seconds' => 'integer',
            'latency_min_ms' => 'integer',
            'latency_max_ms' => 'integer',
            'workers' => 'integer',
            'busy_account_id' => 'integer',
            'calm_account_id' => 'integer',
            'completed_jobs' => 'integer',
            'upstream_calls' => 'integer',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }
}
