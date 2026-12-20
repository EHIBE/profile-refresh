<?php

declare(strict_types=1);

namespace App\Features\Upstream\DTOs;

use App\Features\Upstream\Enums\TransportFailureEnum;

final readonly class UpstreamResponseData
{
    public function __construct(
        public ?int $status,
        public ?int $retry_after_seconds,
        public string $body,
        public int $body_bytes,
        public bool $truncated,
        public int $duration_ms,
        public ?TransportFailureEnum $transport_failure,
    ) {}
}
