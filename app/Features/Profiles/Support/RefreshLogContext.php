<?php

declare(strict_types=1);

namespace App\Features\Profiles\Support;

use App\Features\Profiles\Enums\RefreshHandlerEnum;
use App\Features\Profiles\Jobs\RefreshProfileJob;
use Closure;
use Illuminate\Log\Logger;
use Illuminate\Log\LogManager;
use LogicException;

final readonly class RefreshLogContext
{
    public const string CHANNEL = 'refresh';

    public function __construct(private LogManager $logs) {}

    /**
     * @param  Closure(RefreshProfileJob): mixed  $next
     */
    public function handle(RefreshProfileJob $job, Closure $next): void
    {
        $this->begin($job);

        try {
            $next($job);
        } finally {
            $this->logger()->withoutContext();
        }
    }

    public function begin(RefreshProfileJob $job): void
    {
        $this->logger()->withoutContext()->withContext([
            'request_id' => $job->request_id,
            'account_id' => $job->account_id,
            'profile_id' => $job->profile_id,
            'job_uuid' => $job->job?->uuid(),
            'attempt' => $job->attempts(),
            'outcome' => null,
            'http_status' => null,
            'duration_ms' => null,
            'revision_seen' => null,
            'peak_memory_bytes' => null,
            'mode' => RefreshHandlerEnum::Fixed->value,
        ]);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function share(array $context): void
    {
        $this->logger()->withContext($context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function info(string $message, array $context = []): void
    {
        $this->logger()->info($message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function warning(string $message, array $context = []): void
    {
        $this->logger()->warning($message, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    public function critical(string $message, array $context = []): void
    {
        $this->logger()->critical($message, $context);
    }

    private function logger(): Logger
    {
        $logger = $this->logs->channel(self::CHANNEL);

        return $logger instanceof Logger ? $logger : throw new LogicException('The refresh channel is not a framework logger.');
    }
}
