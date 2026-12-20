<?php

declare(strict_types=1);

namespace App\Features\Workload\Support;

use App\Features\Profiles\Events\RefreshJobCompleted;
use App\Features\Workload\DTOs\FakeScenarioData;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Http\Client\Events\RequestSending;
use LogicException;

final readonly class WorkloadCounters
{
    public const string LOCK = 'workload:active';

    private const string COUNTING_KEY = 'workload:counting';

    /**
     * @param  string  $upstream_host  host of upstream.base_url
     */
    public function __construct(
        private Repository $cache,
        private FakeScenarioStore $scenarios,
        private string $upstream_host,
    ) {}

    public function acquire(int $seconds): bool
    {
        return $this->lock($seconds)->get() !== false;
    }

    /**
     * @param  list<int>  $account_ids
     */
    public function start(int $run_id, array $account_ids): void
    {
        $this->cache->forever(self::key($run_id, 'completed'), 0);
        $this->cache->forever(self::key($run_id, 'upstream_calls'), 0);
        $this->cache->forever(self::COUNTING_KEY, ['run_id' => $run_id, 'account_ids' => $account_ids]);
    }

    public function finish(): void
    {
        $this->cache->forget(self::COUNTING_KEY);
        $this->lock(0)->forceRelease();
    }

    public function countCompletedJob(RefreshJobCompleted $event): void
    {
        $counting = $this->cache->get(self::COUNTING_KEY);

        if (is_array($counting) && is_int($counting['run_id'] ?? null) && in_array($event->account_id, (array) ($counting['account_ids'] ?? []), true)) {
            $this->cache->increment(self::key($counting['run_id'], 'completed'));
        }
    }

    public function countUpstreamRequest(RequestSending $event): void
    {
        $scenario = $this->scenarios->active();
        $url = $event->request->url();

        if ($scenario instanceof FakeScenarioData && parse_url($url, PHP_URL_HOST) === $this->upstream_host && $scenario->servesRunUsername(basename((string) parse_url($url, PHP_URL_PATH)))) {
            $this->cache->increment(self::key($scenario->run_id, 'upstream_calls'));
        }
    }

    public function completed(int $run_id): int
    {
        return $this->integer(self::key($run_id, 'completed'));
    }

    public function upstreamCalls(int $run_id): int
    {
        return $this->integer(self::key($run_id, 'upstream_calls'));
    }

    private function integer(string $key): int
    {
        $value = filter_var($this->cache->get($key), FILTER_VALIDATE_INT);

        return $value === false ? 0 : $value;
    }

    private function lock(int $seconds): Lock
    {
        $store = $this->cache->getStore();

        return $store instanceof LockProvider ? $store->lock(self::LOCK, $seconds) : throw new LogicException('The cache store cannot hold locks.');
    }

    private static function key(int $run_id, string $counter): string
    {
        return "workload:{$run_id}:{$counter}";
    }
}
