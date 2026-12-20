<?php

declare(strict_types=1);

namespace App\Features\Workload\Actions;

use App\Features\Profiles\Contracts\RefreshMetricsQuery;
use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Workload\DTOs\WorkloadCountersData;
use App\Features\Workload\DTOs\WorkloadPageData;
use App\Features\Workload\DTOs\WorkloadRunData;
use App\Features\Workload\Models\WorkloadRun;
use App\Features\Workload\Policies\WorkloadAccess;
use App\Features\Workload\Support\StartWorkloadRules;
use App\Features\Workload\Support\WorkloadAuthorizer;
use App\Features\Workload\Support\WorkloadCounters;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Auth\Access\Gate;

#[RequiresAbility(WorkloadAccess::VIEW)]
final readonly class ShowWorkloadAction
{
    private const int RUN_LIMIT = 10;

    private const int MS_PER_SECOND = 1000;

    /**
     * @param  bool  $workload_enabled  app.env is local or testing and upstream.driver is fake
     */
    public function __construct(
        private WorkloadAuthorizer $authorizer,
        private RefreshMetricsQuery $metrics,
        private WorkloadCounters $counters,
        private Gate $gate,
        private Clock $clock,
        private bool $workload_enabled,
    ) {}

    /**
     * Read the last 10 runs and the active run counters without writing anything.
     *
     * @throws ForbiddenException
     */
    public function execute(ActorData $actor): WorkloadPageData
    {
        $this->authorizer->authorize($actor, WorkloadAccess::VIEW);

        $runs = [];
        $active = null;

        foreach (WorkloadRun::query()->orderByDesc('id')->limit(self::RUN_LIMIT)->get() as $run) {
            $successes = $this->metrics->forAccounts($run->accountIds())->outcome_counts[RefreshOutcomeEnum::Success->value] ?? 0;
            $completed = $run->finished_at === null ? $this->counters->completed($run->id) : $run->completed_jobs;
            $runs[] = new WorkloadRunData($run->id, $run->mode, $run->seed, $run->busy_jobs, $run->calm_profiles, $run->started_at->toIso8601ZuluString(), $run->finished_at?->toIso8601ZuluString(), $successes, $completed);

            if (! $active instanceof WorkloadCountersData && $run->finished_at === null) {
                $pending = $this->metrics->pending($run->accountIds());
                $active = new WorkloadCountersData(
                    $run->id,
                    $run->mode,
                    $pending->pending_count,
                    $successes,
                    $completed,
                    $pending->oldest_pending_since instanceof CarbonImmutable ? max(0, $this->clock->now()->getTimestamp() - $pending->oldest_pending_since->getTimestamp()) * self::MS_PER_SECOND : null,
                );
            }
        }

        $can_run = $this->workload_enabled && $this->gate->forUser(null)->allows(WorkloadAccess::RUN, [$actor]);

        return new WorkloadPageData($runs, $active, $can_run, StartWorkloadRules::DEFAULTS);
    }
}
