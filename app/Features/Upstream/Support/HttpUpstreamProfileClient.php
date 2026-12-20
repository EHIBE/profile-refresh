<?php

declare(strict_types=1);

namespace App\Features\Upstream\Support;

use App\Features\Upstream\Contracts\UpstreamProfileClient;
use App\Features\Upstream\DTOs\UpstreamResponseData;

final readonly class HttpUpstreamProfileClient implements UpstreamProfileClient
{
    public function __construct(
        private GuardedUpstreamRequest $request,
        private string $base_url,
    ) {}

    public function fetch(string $username, int $attempts = 1): UpstreamResponseData
    {
        return $this->request->get($this->base_url, $username, attempts: $attempts);
    }
}
