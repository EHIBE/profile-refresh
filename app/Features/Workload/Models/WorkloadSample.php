<?php

declare(strict_types=1);

namespace App\Features\Workload\Models;

use Carbon\CarbonImmutable;
use Database\Factories\WorkloadSampleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $workload_run_id
 * @property CarbonImmutable $sampled_at
 * @property int|null $oldest_pending_age_ms
 * @property int $pending_count
 * @property int $completed_jobs
 * @property-read WorkloadRun $run
 *
 * @method static \Database\Factories\WorkloadSampleFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadSample newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadSample newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadSample query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadSample whereCompletedJobs($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadSample whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadSample whereOldestPendingAgeMs($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadSample wherePendingCount($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadSample whereSampledAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|WorkloadSample whereWorkloadRunId($value)
 *
 * @mixin \Eloquent
 */
#[Fillable(['workload_run_id', 'sampled_at', 'oldest_pending_age_ms', 'pending_count', 'completed_jobs'])]
final class WorkloadSample extends Model
{
    /** @use HasFactory<WorkloadSampleFactory> */
    use HasFactory;

    #[\Override]
    public $timestamps = false;

    /**
     * @return BelongsTo<WorkloadRun, $this>
     */
    public function run(): BelongsTo
    {
        return $this->belongsTo(WorkloadRun::class, 'workload_run_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'workload_run_id' => 'integer',
            'sampled_at' => 'immutable_datetime',
            'oldest_pending_age_ms' => 'integer',
            'pending_count' => 'integer',
            'completed_jobs' => 'integer',
        ];
    }
}
