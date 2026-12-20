<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class ProfileListInput
{
    public function __construct(
        public ?string $q,
        public int $page,
    ) {}
}
