<?php

declare(strict_types=1);

namespace App\Features\Workload\Actions;

use App\Features\Profiles\Contracts\RefreshMetricsQuery;
use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Workload\Actions\Engines\FakeProfileEngine;
use App\Features\Workload\DTOs\FakeProfileInput;
use App\Features\Workload\DTOs\WorkloadReportData;
use App\Features\Workload\DTOs\WorkloadReportInput;
use App\Features\Workload\DTOs\WorkloadReportsData;
use App\Features\Workload\Enums\PayloadFormatEnum;
use App\Features\Workload\Models\WorkloadRun;
use App\Features\Workload\Policies\WorkloadAccess;
use App\Features\Workload\Support\WorkloadAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;

#[RequiresAbility(WorkloadAccess::VIEW)]
final readonly class BuildWorkloadReportAction
{
    /**
     * @param  RefreshMetricsQuery  $metrics  Profiles read side for the run accounts
     */
    public function __construct(
        private WorkloadAuthorizer $authorizer,
        private RefreshMetricsQuery $metrics,
        private FakeProfileEngine $truth,
    ) {}

    /**
     * Build M-1 to M-5 for one run or the latest runs, newest first, comparing stored likes with the seeded truth.
     *
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function execute(ActorData $actor, WorkloadReportInput $input): WorkloadReportsData
    {
        $this->authorizer->authorize($actor, WorkloadAccess::VIEW);

        $runs = $input->run_id === null
            ? WorkloadRun::query()->orderByDesc('id')->limit($input->last)->get()
            : [WorkloadRun::query()->find($input->run_id) ?? throw NotFoundException::for('workload run')];
        $reports = [];

        foreach ($runs as $run) {
            $reports[] = $this->report($run);
        }

        return new WorkloadReportsData($reports);
    }

    /**
     * Derive the metrics for one run.
     */
    private function report(WorkloadRun $run): WorkloadReportData
    {
        $metrics = $this->metrics->forAccounts($run->accountIds());
        $successes = $metrics->outcome_counts[RefreshOutcomeEnum::Success->value] ?? 0;
        $wrong = 0;

        foreach ($metrics->profiles as $profile) {
            $expected = $this->truth->execute(new FakeProfileInput($profile->username, $run->seed, 1, PayloadFormatEnum::New, 0, 0))->likes;
            $wrong += $profile->likes === $expected ? 0 : 1;
        }

        $oldest = $run->samples()->max('oldest_pending_age_ms');

        return new WorkloadReportData(
            $run->id,
            $run->mode,
            $run->seed,
            $run->busy_jobs,
            $run->calm_profiles,
            $run->rate_limit_seconds,
            $run->latency_min_ms,
            $run->latency_max_ms,
            $run->workers,
            $successes,
            $successes === 0 ? null : intdiv($run->upstream_calls * 200 + $successes, 2 * $successes),
            is_numeric($oldest) ? (int) $oldest : 0,
            $run->completed_jobs - $successes,
            $wrong,
            count($metrics->profiles),
        );
    }
}
