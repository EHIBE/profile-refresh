<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

use App\Features\Profiles\Enums\RefreshOutcomeEnum;

final readonly class AttemptData
{
    public function __construct(
        public int $id,
        public RefreshOutcomeEnum $outcome,
        public ?int $http_status,
        public ?int $revision_seen,
        public int $duration_ms,
        public string $created_at,
    ) {}
}
