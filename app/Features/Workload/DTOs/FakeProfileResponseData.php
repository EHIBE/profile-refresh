<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

final readonly class FakeProfileResponseData
{
    /**
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public int $status,
        public string $body,
        public array $headers,
    ) {}
}
