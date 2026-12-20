<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class RefreshProfileData
{
    public function __construct(
        public int $profile_id,
        public ?string $job_uuid = null,
        public int $attempt = 1,
    ) {}
}
