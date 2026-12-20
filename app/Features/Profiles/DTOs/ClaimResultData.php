<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class ClaimResultData
{
    public function __construct(
        public int $claimed,
        public int $skipped,
        public int $reclaimed,
    ) {}
}
