<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class CreateCustomerAccountData
{
    public function __construct(
        public string $name,
        public bool $is_heavy,
    ) {}
}
