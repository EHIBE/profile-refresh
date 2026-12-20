<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class CooldownAccountData
{
    public function __construct(
        public int $account_id,
        public int $seconds,
    ) {}
}
