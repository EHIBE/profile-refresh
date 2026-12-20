<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

final readonly class FakeProfileResult
{
    public function __construct(
        public string $body,
        public int $likes,
        public int $latency_ms,
    ) {}
}
