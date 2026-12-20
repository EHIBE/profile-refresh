<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class RefreshIntervalResult
{
    public function __construct(
        public int $interval_seconds,
        public ?int $next_due_epoch,
    ) {}
}
