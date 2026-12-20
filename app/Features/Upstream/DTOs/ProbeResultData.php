<?php

declare(strict_types=1);

namespace App\Features\Upstream\DTOs;

use App\Features\Upstream\Enums\UpstreamOutcomeEnum;

final readonly class ProbeResultData
{
    public function __construct(
        public ?int $status,
        public UpstreamOutcomeEnum $outcome,
        public ?string $failure_code,
        public int $body_bytes,
        public string $payload_sha256,
        public int $duration_ms,
    ) {}
}
