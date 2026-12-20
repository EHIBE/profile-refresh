<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

use App\Features\Profiles\Enums\RefreshOutcomeEnum;

final readonly class RefreshResultData
{
    public function __construct(
        public RefreshOutcomeEnum $outcome,
        public ?string $failure_code,
        public ?int $retry_after_seconds,
    ) {}
}
