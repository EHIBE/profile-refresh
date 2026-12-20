<?php

declare(strict_types=1);

namespace App\Features\Workload\DTOs;

final readonly class RenderFakeProfileData
{
    public function __construct(public string $username) {}
}
