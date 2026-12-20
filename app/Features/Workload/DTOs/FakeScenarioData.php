<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

use App\Features\Workload\Enums\PayloadFormatEnum;

final readonly class FakeScenarioData
{
    public function __construct(
        public int $run_id,
        public int $rate_limited_until,
        public int $latency_min_ms,
        public int $latency_max_ms,
        public int $seed,
        public PayloadFormatEnum $format,
    ) {}

    public function rateLimitedPrefix(): string
    {
        return "busy-r{$this->run_id}-";
    }

    public function servesRunUsername(string $username): bool
    {
        return preg_match("/\\A(?:busy|calm)-r{$this->run_id}-\\d+\\z/", $username) === 1;
    }
}
