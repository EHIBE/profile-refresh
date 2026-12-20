<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

use App\Features\Profiles\Enums\RefreshOutcomeEnum;

final readonly class BackoffInput
{
    public function __construct(
        public RefreshOutcomeEnum $outcome,
        public int $prior_count,
        public ?int $retry_after_seconds,
        public int $roll,
    ) {}
}
