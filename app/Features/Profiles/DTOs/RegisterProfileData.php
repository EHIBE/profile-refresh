<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

use App\Features\Upstream\Contracts\UpstreamProfileClient;

final readonly class RegisterProfileData
{
    public const string USERNAME_PATTERN = UpstreamProfileClient::USERNAME_PATTERN;

    public function __construct(
        public int $account_id,
        public string $username,
    ) {}
}
