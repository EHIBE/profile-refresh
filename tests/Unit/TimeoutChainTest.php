<?php

declare(strict_types=1);

use App\Features\Profiles\Jobs\RefreshProfileJob;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Arr;
use Tests\TestCase;

pest()->extend(TestCase::class);

it('keeps the timeout chain ordered for every supervisor', function (): void {
    $job = new RefreshProfileJob(1, 1, 0);
    $overlap = collect($job->middleware())->whereInstanceOf(WithoutOverlapping::class)->first();
    $connect_timeout = config()->integer('upstream.connect_timeout_seconds');
    $http_timeout = config()->integer('upstream.timeout_seconds');
    $retry_after = config()->integer('queue.connections.redis.retry_after');
    $defaults = config()->array('horizon.defaults');
    $environments = config()->array('horizon.environments');

    expect($overlap)->toBeInstanceOf(WithoutOverlapping::class)
        ->and($environments)->toHaveKeys(['local', 'production'])
        ->and($connect_timeout)->toBeLessThanOrEqual($http_timeout)
        ->and($http_timeout)->toBeLessThan($job->timeout)
        ->and($overlap instanceof WithoutOverlapping ? $overlap->expiresAfter : 0)->toBeGreaterThan($job->timeout)
        ->and($job->uniqueFor)->toBeGreaterThan(RefreshProfileJob::RETRY_WINDOW_SECONDS);

    foreach ($environments as $supervisors) {
        foreach (Arr::wrap($supervisors) as $name => $supervisor) {
            $timeout = Arr::integer(array_replace(Arr::wrap($defaults[$name] ?? []), Arr::wrap($supervisor)), 'timeout');

            expect($job->timeout)->toBeLessThan($timeout)
                ->and($timeout)->toBeLessThanOrEqual($retry_after - 5);
        }
    }
});

it('runs four fixed refresh workers', function (): void {
    expect(config('horizon.defaults.supervisor-refresh'))->toMatchArray([
        'queue' => ['refresh'],
        'balance' => false,
        'minProcesses' => 4,
        'maxProcesses' => 4,
        'timeout' => 25,
        'memory' => 128,
        'maxJobs' => 1000,
        'tries' => 0,
    ])->and(config('horizon.waits'))->toHaveKey('redis:refresh', 60);
});
