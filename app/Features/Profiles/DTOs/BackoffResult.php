<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class BackoffResult
{
    public function __construct(public int $delay_seconds) {}
}
