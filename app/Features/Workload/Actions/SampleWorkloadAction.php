<?php

declare(strict_types=1);

namespace App\Features\Workload\Actions;

use App\Features\Profiles\Contracts\RefreshMetricsQuery;
use App\Features\Workload\DTOs\SampleResultData;
use App\Features\Workload\DTOs\SampleWorkloadData;
use App\Features\Workload\Models\WorkloadRun;
use App\Features\Workload\Models\WorkloadSample;
use App\Features\Workload\Policies\WorkloadAccess;
use App\Features\Workload\Support\FakeScenarioStore;
use App\Features\Workload\Support\WorkloadAuthorizer;
use App\Features\Workload\Support\WorkloadCounters;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(WorkloadAccess::RUN)]
final readonly class SampleWorkloadAction
{
    private const int MS_PER_SECOND = 1000;

    /**
     * @param  RefreshMetricsQuery  $metrics  Profiles read side for the run accounts
     */
    public function __construct(
        private WorkloadAuthorizer $authorizer,
        private RefreshMetricsQuery $metrics,
        private WorkloadCounters $counters,
        private FakeScenarioStore $scenarios,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    /**
     * Record one M-3 sample for the run and finish it once no run profile is pending or the caller forces it.
     *
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function execute(ActorData $actor, SampleWorkloadData $input): SampleResultData
    {
        $this->authorizer->authorize($actor, WorkloadAccess::RUN);

        $run = WorkloadRun::query()->find($input->run_id) ?? throw NotFoundException::for('workload run');

        if ($run->finished_at !== null) {
            return new SampleResultData(true, 0, $run->completed_jobs);
        }

        $now = $this->clock->now();
        $pending = $this->metrics->pending($run->accountIds());
        $completed = $this->counters->completed($run->id);
        $finished = $pending->pending_count === 0 || $input->force_finish;

        $this->database->transaction(function () use ($run, $now, $pending, $completed, $finished): void {
            WorkloadSample::query()->create([
                'workload_run_id' => $run->id,
                'sampled_at' => $now,
                'oldest_pending_age_ms' => $pending->oldest_pending_since instanceof CarbonImmutable ? max(0, $now->getTimestamp() - $pending->oldest_pending_since->getTimestamp()) * self::MS_PER_SECOND : null,
                'pending_count' => $pending->pending_count,
                'completed_jobs' => $completed,
            ]);

            if ($finished) {
                $run->update(['completed_jobs' => $completed, 'upstream_calls' => $this->counters->upstreamCalls($run->id), 'finished_at' => $now]);
            }
        });

        if ($finished) {
            $this->scenarios->clear($run->id);
            $this->counters->finish();
        }

        return new SampleResultData($finished, $pending->pending_count, $completed);
    }
}
