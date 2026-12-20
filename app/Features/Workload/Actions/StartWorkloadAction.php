<?php

declare(strict_types=1);

namespace App\Features\Workload\Actions;

use App\Features\Profiles\Actions\ClaimDueProfilesAction;
use App\Features\Profiles\Actions\CreateCustomerAccountAction;
use App\Features\Profiles\Actions\RegisterProfileAction;
use App\Features\Profiles\DTOs\ClaimProfilesData;
use App\Features\Profiles\DTOs\CreateCustomerAccountData;
use App\Features\Profiles\DTOs\RegisterProfileData;
use App\Features\Profiles\Enums\RefreshHandlerEnum;
use App\Features\Workload\DTOs\FakeScenarioData;
use App\Features\Workload\DTOs\StartedWorkloadData;
use App\Features\Workload\DTOs\StartWorkloadData;
use App\Features\Workload\Enums\PayloadFormatEnum;
use App\Features\Workload\Exceptions\WorkloadAlreadyRunningException;
use App\Features\Workload\Exceptions\WorkloadDisabledException;
use App\Features\Workload\Jobs\SampleWorkloadJob;
use App\Features\Workload\Models\WorkloadRun;
use App\Features\Workload\Policies\WorkloadAccess;
use App\Features\Workload\Support\FakeScenarioStore;
use App\Features\Workload\Support\WorkloadAuthorizer;
use App\Features\Workload\Support\WorkloadCounters;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Throwable;

#[RequiresAbility(WorkloadAccess::RUN)]
final readonly class StartWorkloadAction
{
    private const int LOCK_GRACE_SECONDS = 60;

    /**
     * @param  bool  $workload_enabled  app.env is local or testing and upstream.driver is fake
     */
    public function __construct(
        private WorkloadAuthorizer $authorizer,
        private CreateCustomerAccountAction $accounts,
        private RegisterProfileAction $profiles,
        private ClaimDueProfilesAction $claims,
        private FakeScenarioStore $scenarios,
        private WorkloadCounters $counters,
        private ConnectionInterface $database,
        private Clock $clock,
        private Dispatcher $bus,
        private bool $workload_enabled,
    ) {}

    /**
     * Create one run with fresh busy and calm accounts, set the fake scenario, claim the run profiles in one burst, busy first, and queue sampling when asked.
     *
     * @throws WorkloadDisabledException
     * @throws ForbiddenException
     * @throws WorkloadAlreadyRunningException
     * @throws Throwable
     */
    public function execute(ActorData $actor, StartWorkloadData $input): StartedWorkloadData
    {
        if (! $this->workload_enabled) {
            throw WorkloadDisabledException::disabled();
        }

        $this->authorizer->authorize($actor, WorkloadAccess::RUN);

        if (! $this->counters->acquire($input->timeout_seconds + self::LOCK_GRACE_SECONDS)) {
            throw WorkloadAlreadyRunningException::running();
        }

        try {
            $run = $this->database->transaction(fn (): WorkloadRun => $this->createRun($input));
        } catch (Throwable $exception) {
            $this->counters->finish();

            throw $exception;
        }

        $this->counters->start($run->id, $run->accountIds());
        $this->scenarios->put(new FakeScenarioData(
            $run->id,
            $run->started_at->getTimestamp() + $input->rate_limit_seconds,
            $input->latency_min_ms,
            $input->latency_max_ms,
            $input->seed,
            PayloadFormatEnum::New,
        ));

        $handler = RefreshHandlerEnum::from($input->mode->value);

        foreach ($run->accountIds() as $account_id) {
            $this->claims->execute(ActorData::system(), new ClaimProfilesData([$account_id], $handler, $input->seed, "workload-{$run->id}"));
        }

        if ($input->queue_sampling) {
            $this->bus->dispatch(new SampleWorkloadJob($run->id));
        }

        return new StartedWorkloadData($run->id);
    }

    /**
     * Insert the run row and its two accounts and profiles through the Profiles Actions.
     */
    private function createRun(StartWorkloadData $input): WorkloadRun
    {
        $run = WorkloadRun::query()->create([
            'mode' => $input->mode,
            'seed' => $input->seed,
            'busy_jobs' => $input->busy_jobs,
            'calm_profiles' => $input->calm_profiles,
            'rate_limit_seconds' => $input->rate_limit_seconds,
            'latency_min_ms' => $input->latency_min_ms,
            'latency_max_ms' => $input->latency_max_ms,
            'workers' => $input->workers,
            'busy_account_id' => 0,
            'calm_account_id' => 0,
            'started_at' => $this->clock->now(),
        ]);

        $busy = $this->accounts->execute(ActorData::system(), new CreateCustomerAccountData("workload busy r{$run->id}", false));
        $calm = $this->accounts->execute(ActorData::system(), new CreateCustomerAccountData("workload calm r{$run->id}", false));

        for ($n = 1; $n <= $input->busy_jobs; $n++) {
            $this->profiles->execute(ActorData::system(), new RegisterProfileData($busy->id, "busy-r{$run->id}-{$n}"));
        }

        for ($n = 1; $n <= $input->calm_profiles; $n++) {
            $this->profiles->execute(ActorData::system(), new RegisterProfileData($calm->id, "calm-r{$run->id}-{$n}"));
        }

        $run->update(['busy_account_id' => $busy->id, 'calm_account_id' => $calm->id]);

        return $run;
    }
}
