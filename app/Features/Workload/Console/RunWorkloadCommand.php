<?php

declare(strict_types=1);

namespace App\Features\Workload\Console;

use App\Features\Workload\Actions\SampleWorkloadAction;
use App\Features\Workload\Actions\StartWorkloadAction;
use App\Features\Workload\DTOs\SampleWorkloadData;
use App\Features\Workload\Support\StartWorkloadRules;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ProblemException;
use Illuminate\Console\Command;
use Illuminate\Contracts\Validation\Factory;
use Illuminate\Support\Sleep;

final class RunWorkloadCommand extends Command
{
    #[\Override]
    protected $signature = 'workload:run
        {--mode=fixed : legacy or fixed}
        {--seed=2026 : 0 to 4294967295}
        {--busy-jobs=40 : busy profiles, 1 to 500}
        {--calm-profiles=10 : calm profiles, 1 to 500}
        {--rate-limit-seconds=20 : seconds of 429 for busy profiles, 0 to 600}
        {--latency-min=50 : ms, 0 to 5000}
        {--latency-max=150 : ms, latency-min to 5000}
        {--workers=4 : recorded only, 1 to 16}
        {--timeout=180 : seconds to wait, 10 to 1800}';

    #[\Override]
    protected $description = 'Run the seeded two-account workload against the fake upstream and wait for it to finish';

    public function handle(StartWorkloadAction $start, SampleWorkloadAction $sample, Factory $validation, Clock $clock): int
    {
        $validator = $validation->make([
            'mode' => $this->option('mode'),
            'seed' => $this->option('seed'),
            'busy_jobs' => $this->option('busy-jobs'),
            'calm_profiles' => $this->option('calm-profiles'),
            'rate_limit_seconds' => $this->option('rate-limit-seconds'),
            'latency_min_ms' => $this->option('latency-min'),
            'latency_max_ms' => $this->option('latency-max'),
            'workers' => $this->option('workers'),
            'timeout_seconds' => $this->option('timeout'),
        ], StartWorkloadRules::rules());

        if ($validator->fails()) {
            foreach ($validator->errors()->keys() as $field) {
                $this->error("{$field}: {$validator->errors()->first($field)}");
            }

            return self::FAILURE;
        }

        $input = StartWorkloadRules::toData($validator->validated());

        try {
            $run_id = $start->execute(ActorData::system(), $input)->run_id;
        } catch (ProblemException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->line("Run {$run_id} started");
        $deadline = $clock->now()->getTimestamp() + $input->timeout_seconds;

        while (! $sample->execute(ActorData::system(), new SampleWorkloadData($run_id))->finished) {
            if ($clock->now()->getTimestamp() >= $deadline) {
                $sample->execute(ActorData::system(), new SampleWorkloadData($run_id, force_finish: true));
                $this->error("Run {$run_id} timed out");

                return self::FAILURE;
            }

            Sleep::for(1)->second();
        }

        $this->line("Run {$run_id} finished");

        return self::SUCCESS;
    }
}
