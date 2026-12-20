<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class ProfileStateData
{
    public function __construct(
        public int $profile_id,
        public int $account_id,
        public string $username,
        public ?int $likes,
        public ?int $revision,
        public bool $pending,
    ) {}
}
