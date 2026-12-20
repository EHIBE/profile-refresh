<?php

declare(strict_types=1);

namespace App\Features\Upstream\Contracts;

use App\Features\Upstream\DTOs\UpstreamResponseData;

interface UpstreamProfileClient
{
    public const string USERNAME_PATTERN = '(?![a-z0-9._-]*\.\.)[a-z0-9](?:[a-z0-9._-]{0,62}[a-z0-9])?';

    public function fetch(string $username, int $attempts = 1): UpstreamResponseData;
}
