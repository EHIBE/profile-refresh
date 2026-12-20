<?php

declare(strict_types=1);

namespace App\Features\Upstream\DTOs;

final readonly class ProbeUpstreamData
{
    public function __construct(public string $username) {}
}
