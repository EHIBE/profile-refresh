<?php

declare(strict_types=1);

namespace App\Features\Upstream\DTOs;

use App\Features\Upstream\Enums\UpstreamDriverEnum;

final readonly class OnlyFansSettingsData
{
    public function __construct(
        public UpstreamDriverEnum $driver,
        public bool $enabled,
        public string $base_url,
        public string $session_cookie,
        public string $user_agent,
    ) {}
}
