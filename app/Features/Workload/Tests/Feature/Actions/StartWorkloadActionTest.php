<?php

declare(strict_types=1);

use App\Features\Workload\Actions\BuildWorkloadReportAction;
use App\Features\Workload\Actions\SampleWorkloadAction;
use App\Features\Workload\Actions\StartWorkloadAction;
use App\Features\Workload\DTOs\SampleWorkloadData;
use App\Features\Workload\DTOs\StartedWorkloadData;
use App\Features\Workload\DTOs\StartWorkloadData;
use App\Features\Workload\DTOs\WorkloadReportData;
use App\Features\Workload\DTOs\WorkloadReportInput;
use App\Features\Workload\Enums\WorkloadModeEnum;
use App\Features\Workload\Exceptions\WorkloadAlreadyRunningException;
use App\Features\Workload\Exceptions\WorkloadDisabledException;
use App\Features\Workload\Tests\Support\FakeUpstream;
use App\Shared\Authorization\ActorData;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use Database\Factories\ProfileFactory;
use Illuminate\Support\Facades\Http;
use Tests\Support\Environment;
use Tests\Support\FrozenClock;
use Tests\Support\Thrown;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Http::preventStrayRequests();
    FakeUpstream::serve();
});

function startRun(WorkloadModeEnum $mode = WorkloadModeEnum::Fixed, ?ActorData $actor = null): StartedWorkloadData
{
    return app(StartWorkloadAction::class)->execute($actor ?? ActorData::system(), new StartWorkloadData($mode, 2026, 4, 2, 0, 0, 0, 4, 180));
}

function finishedReport(StartedWorkloadData $run): WorkloadReportData
{
    expect(app(SampleWorkloadAction::class)->execute(ActorData::system(), new SampleWorkloadData($run->run_id))->finished)->toBeTrue();

    return app(BuildWorkloadReportAction::class)->execute(ActorData::system(), new WorkloadReportInput($run->run_id, 1))->reports[0];
}

it('produces the same counts for the same seed', function (): void {
    $first = finishedReport(startRun());
    $second = finishedReport(startRun());

    expect([$first->true_successes, $first->completed_minus_successes, $first->wrong_likes_profiles])
        ->toBe([6, 0, 0])
        ->toBe([$second->true_successes, $second->completed_minus_successes, $second->wrong_likes_profiles])
        ->and($first->upstream_calls_per_success_hundredths)->toBe(100)
        ->and($first->profiles)->toBe(6)
        ->and($second->run_id)->not->toBe($first->run_id);
});

it('scopes the run mode to the run accounts', function (): void {
    $other = ProfileFactory::new()->dueNow()->createOne();

    finishedReport(startRun(WorkloadModeEnum::Legacy));

    assertDatabaseHas('profiles', ['id' => $other->id, 'refresh_pending_since' => null, 'last_attempted_at' => null]);
    assertDatabaseHas('workload_runs', ['mode' => 'legacy', 'busy_jobs' => 4, 'calm_profiles' => 2]);
});

it('refuses a real upstream for every actor', function (ActorData $actor): void {
    config(['upstream.driver' => 'onlyfans']);

    Thrown::by(fn (): StartedWorkloadData => startRun(actor: $actor), WorkloadDisabledException::class);

    Http::assertNothingSent();
    assertDatabaseCount('workload_runs', 0);
})->with([
    'system' => [ActorData::system()],
    'guest' => [ActorData::guest()],
]);

it('refuses outside local and testing', function (string $env): void {
    config(['app.env' => $env]);

    Thrown::by(fn (): StartedWorkloadData => startRun(), WorkloadDisabledException::class);

    assertDatabaseCount('workload_runs', 0);
})->with(Environment::nonLocal());

it('refuses a signed in user', function (): void {
    Thrown::by(fn (): StartedWorkloadData => startRun(actor: ActorData::user(1)), ForbiddenException::class);

    assertDatabaseCount('workload_runs', 0);
});

it('refuses a second run while one is active', function (): void {
    startRun();

    Thrown::by(fn (): StartedWorkloadData => startRun(), WorkloadAlreadyRunningException::class);

    assertDatabaseCount('workload_runs', 1);
});
