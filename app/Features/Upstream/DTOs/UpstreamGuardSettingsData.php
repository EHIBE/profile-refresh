<?php

declare(strict_types=1);

namespace App\Features\Upstream\DTOs;

final readonly class UpstreamGuardSettingsData
{
    /**
     * @param  list<string>  $allowed_hosts
     */
    public function __construct(
        public array $allowed_hosts,
        public bool $allows_plain_http,
        public int $connect_timeout_seconds,
        public int $timeout_seconds,
        public int $max_bytes,
    ) {}
}
