<?php

declare(strict_types=1);

namespace App\Features\Workload\Support;

use App\Features\Workload\DTOs\StartWorkloadData;
use App\Features\Workload\Enums\WorkloadModeEnum;

final class StartWorkloadRules
{
    public const array DEFAULTS = [
        'mode' => 'fixed',
        'seed' => 2026,
        'busy_jobs' => 40,
        'calm_profiles' => 10,
        'rate_limit_seconds' => 20,
        'latency_min_ms' => 50,
        'latency_max_ms' => 150,
    ];

    public const int DEFAULT_WORKERS = 4;

    public const int DEFAULT_TIMEOUT_SECONDS = 180;

    /**
     * @return array<string, list<string>>
     */
    public static function rules(): array
    {
        return [
            'mode' => ['required', 'string', 'in:legacy,fixed'],
            'seed' => ['required', 'integer', 'between:0,4294967295'],
            'busy_jobs' => ['required', 'integer', 'between:1,500'],
            'calm_profiles' => ['required', 'integer', 'between:1,500'],
            'rate_limit_seconds' => ['required', 'integer', 'between:0,600'],
            'latency_min_ms' => ['required', 'integer', 'between:0,5000'],
            'latency_max_ms' => ['required', 'integer', 'between:0,5000', 'gte:latency_min_ms'],
            'workers' => ['required', 'integer', 'between:1,16'],
            'timeout_seconds' => ['required', 'integer', 'between:10,1800'],
        ];
    }

    /**
     * @param  array<array-key, mixed>  $validated
     */
    public static function toData(array $validated, bool $queue_sampling = false): StartWorkloadData
    {
        $integer = fn (string $key): int => (int) filter_var($validated[$key] ?? 0, FILTER_VALIDATE_INT);

        return new StartWorkloadData(
            WorkloadModeEnum::from(is_string($validated['mode'] ?? null) ? $validated['mode'] : ''),
            $integer('seed'),
            $integer('busy_jobs'),
            $integer('calm_profiles'),
            $integer('rate_limit_seconds'),
            $integer('latency_min_ms'),
            $integer('latency_max_ms'),
            $integer('workers'),
            $integer('timeout_seconds'),
            $queue_sampling,
        );
    }
}
