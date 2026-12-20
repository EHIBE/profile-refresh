<?php

declare(strict_types=1);

namespace App\Features\Workload\Support;

use App\Features\Workload\DTOs\FakeScenarioData;
use App\Features\Workload\Enums\PayloadFormatEnum;
use Illuminate\Contracts\Cache\Repository;

final readonly class FakeScenarioStore
{
    private const string ACTIVE_KEY = 'workload:fake:active';

    public function __construct(private Repository $cache) {}

    public function put(FakeScenarioData $scenario): void
    {
        $this->cache->forever(self::key($scenario->run_id, 'scenario'), [
            'run_id' => $scenario->run_id,
            'rate_limited_until' => $scenario->rate_limited_until,
            'latency_min_ms' => $scenario->latency_min_ms,
            'latency_max_ms' => $scenario->latency_max_ms,
            'seed' => $scenario->seed,
            'format' => $scenario->format->value,
        ]);
        $this->cache->forever(self::ACTIVE_KEY, $scenario->run_id);
    }

    public function active(): ?FakeScenarioData
    {
        $run_id = filter_var($this->cache->get(self::ACTIVE_KEY), FILTER_VALIDATE_INT);

        if ($run_id === false) {
            return null;
        }

        $scenario = $this->cache->get(self::key($run_id, 'scenario'));

        if (! is_array($scenario)) {
            return null;
        }

        return new FakeScenarioData(
            run_id: $run_id,
            rate_limited_until: self::integer($scenario, 'rate_limited_until'),
            latency_min_ms: self::integer($scenario, 'latency_min_ms'),
            latency_max_ms: self::integer($scenario, 'latency_max_ms'),
            seed: self::integer($scenario, 'seed'),
            format: PayloadFormatEnum::tryFrom(is_string($scenario['format'] ?? null) ? $scenario['format'] : '') ?? PayloadFormatEnum::New,
        );
    }

    public function clear(int $run_id): void
    {
        if (filter_var($this->cache->get(self::ACTIVE_KEY), FILTER_VALIDATE_INT) === $run_id) {
            $this->cache->forget(self::ACTIVE_KEY);
        }
    }

    public function recordFetch(int $run_id, string $username): int
    {
        $count = $this->cache->increment(self::key($run_id, $username));

        return is_int($count) ? $count : 1;
    }

    private static function key(int $run_id, string $suffix): string
    {
        return "workload:fake:{$run_id}:{$suffix}";
    }

    /**
     * @param  array<array-key, mixed>  $scenario
     */
    private static function integer(array $scenario, string $key): int
    {
        return is_int($scenario[$key] ?? null) ? $scenario[$key] : 0;
    }
}
