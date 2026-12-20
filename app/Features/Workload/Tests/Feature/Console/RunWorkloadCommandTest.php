<?php

declare(strict_types=1);

use App\Features\Workload\Tests\Support\FakeUpstream;
use App\Shared\Core\Clock;
use Illuminate\Support\Facades\Http;
use Tests\Support\Console;
use Tests\Support\FrozenClock;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

beforeEach(function (): void {
    app()->instance(Clock::class, FrozenClock::at('2026-12-20 10:00:00'));
    Http::preventStrayRequests();
    FakeUpstream::serve();
});

it('runs a workload to the end and prints the run id', function (): void {
    Console::pending('workload:run', ['--busy-jobs' => '2', '--calm-profiles' => '1', '--rate-limit-seconds' => '0', '--latency-min' => '0', '--latency-max' => '0'])
        ->expectsOutputToContain('finished')
        ->assertSuccessful()
        ->run();

    assertDatabaseHas('workload_runs', ['mode' => 'fixed', 'seed' => 2026, 'busy_jobs' => 2, 'calm_profiles' => 1, 'completed_jobs' => 3, 'upstream_calls' => 3]);
});

it('rejects options outside their range', function (array $options, string $field): void {
    Console::pending('workload:run', $options)
        ->expectsOutputToContain($field)
        ->assertFailed()
        ->run();

    assertDatabaseCount('workload_runs', 0);
    Http::assertNothingSent();
})->with([
    'busy jobs zero' => [['--busy-jobs' => '0'], 'busy_jobs'],
    'latency max below min' => [['--latency-min' => '100', '--latency-max' => '50'], 'latency_max_ms'],
    'other mode' => [['--mode' => 'other'], 'mode'],
    'seed text' => [['--seed' => 'abc'], 'seed'],
]);
