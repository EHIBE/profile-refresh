<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

use Carbon\CarbonImmutable;

final readonly class PendingStateData
{
    public function __construct(
        public int $pending_count,
        public ?CarbonImmutable $oldest_pending_since,
    ) {}
}
