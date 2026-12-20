<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

use App\Features\Workload\Enums\PayloadFormatEnum;

final readonly class FakeProfileInput
{
    public function __construct(
        public string $username,
        public int $seed,
        public int $revision,
        public PayloadFormatEnum $format,
        public int $latency_min_ms,
        public int $latency_max_ms,
        public ?int $likes = null,
        public ?string $display_name = null,
    ) {}
}
