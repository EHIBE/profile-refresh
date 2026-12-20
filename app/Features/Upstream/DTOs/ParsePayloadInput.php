<?php

declare(strict_types=1);

namespace App\Features\Upstream\DTOs;

final readonly class ParsePayloadInput
{
    public function __construct(
        public string $body,
        public int $body_bytes,
        public bool $truncated,
        public string $requested_username,
        public int $max_bytes,
    ) {}
}
