<?php

declare(strict_types=1);

namespace App\Features\Workload\Console;

use App\Features\Workload\Actions\BuildWorkloadReportAction;
use App\Features\Workload\DTOs\WorkloadReportData;
use App\Features\Workload\DTOs\WorkloadReportInput;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Problems\ProblemException;
use Illuminate\Console\Command;

final class WorkloadReportCommand extends Command
{
    #[\Override]
    protected $signature = 'workload:report
        {--last=1 : how many of the latest runs, 1 to 50}
        {--run= : one run id}
        {--json : print JSON instead of the table}';

    #[\Override]
    protected $description = 'Print M-1 to M-5 for workload runs';

    public function handle(BuildWorkloadReportAction $action): int
    {
        $last = filter_var($this->option('last'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 50]]);
        $run = $this->option('run');
        $run_id = $run === null ? null : filter_var($run, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($last === false || $run_id === false) {
            $this->error('last must be 1 to 50 and run a positive run id.');

            return self::FAILURE;
        }

        try {
            $reports = $action->execute(ActorData::system(), new WorkloadReportInput($run_id, $last))->reports;
        } catch (ProblemException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($this->option('json') === true) {
            $this->line(json_encode(array_map(fn (WorkloadReportData $report): array => $report->toArray(), $reports), JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        }

        foreach ($reports as $report) {
            $this->line(sprintf(
                'Run %d  mode %s  seed %d  N %d  M %d  W %d  latency %d-%d  workers %d',
                $report->run_id,
                $report->mode->value,
                $report->seed,
                $report->busy_jobs,
                $report->calm_profiles,
                $report->rate_limit_seconds,
                $report->latency_min_ms,
                $report->latency_max_ms,
                $report->workers,
            ));
            $this->line('M-1 true successes .............. '.$report->true_successes);
            $this->line('M-2 upstream calls per success .. '.($report->upstreamCallsPerSuccess() ?? 'undefined'));
            $this->line('M-3 oldest waiting age ms ........ '.$report->oldest_waiting_ms);
            $this->line('M-4 completed minus true success . '.$report->completed_minus_successes);
            $this->line("M-5 wrong likes profiles ......... {$report->wrong_likes_profiles} of {$report->profiles}");
            $this->newLine();
        }

        return self::SUCCESS;
    }
}
