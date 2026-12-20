<?php

declare(strict_types=1);

use App\Features\Workload\Jobs\SampleWorkloadJob;
use App\Shared\Core\Clock;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Environment;
use Tests\Support\FrozenClock;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

const SMALL_RUN = ['mode' => 'legacy', 'seed' => 7, 'busy_jobs' => 2, 'calm_profiles' => 1, 'rate_limit_seconds' => 0, 'latency_min_ms' => 0, 'latency_max_ms' => 0];

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Queue::fake();
});

it('starts a run and samples it in the background', function (): void {
    post(route('workload.run.store'), SMALL_RUN)->assertRedirect(route('workload.run.show'));

    assertDatabaseHas('workload_runs', ['mode' => 'legacy', 'seed' => 7, 'busy_jobs' => 2, 'calm_profiles' => 1, 'workers' => 4]);
    Queue::assertPushed(SampleWorkloadJob::class, 1);
});

it('refuses the trigger and pages outside local and testing', function (string $env): void {
    config(['app.env' => $env]);
    $denied = [];
    Event::listen(MessageLogged::class, function (MessageLogged $message) use (&$denied): void {
        if ($message->message === 'workload.trigger_denied') {
            $denied[] = $message->context;
        }
    });

    post(route('workload.run.store'), SMALL_RUN)->assertForbidden();
    get(route('workload.run.show'))->assertForbidden();

    expect($denied)->toHaveCount(1)
        ->and($denied[0])->toMatchArray(['route' => 'workload.run.store', 'ip' => '127.0.0.1']);
    assertDatabaseCount('workload_runs', 0);
})->with(Environment::nonLocal());

it('rejects bad trigger input', function (string $field, mixed $value): void {
    postJson(route('workload.run.store'), [...SMALL_RUN, $field => $value])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([$field]);

    assertDatabaseCount('workload_runs', 0);
})->with([
    'busy jobs zero' => ['busy_jobs', 0],
    'latency max below min' => ['latency_max_ms', -1],
    'other mode' => ['mode', 'other'],
    'seed too large' => ['seed', 4294967296],
]);

it('rate limits the trigger', function (): void {
    for ($request = 0; $request < 5; $request++) {
        postJson(route('workload.run.store'), [...SMALL_RUN, 'mode' => 'bad']);
    }

    postJson(route('workload.run.store'), SMALL_RUN)->assertTooManyRequests();
});
