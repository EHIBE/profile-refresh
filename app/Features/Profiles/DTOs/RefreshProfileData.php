<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

use App\Features\Upstream\DTOs\UpstreamResponseData;

final readonly class RefreshProfileData
{
    public function __construct(
        public int $profile_id,
        public UpstreamResponseData $response,
        public ?string $job_uuid = null,
        public int $attempt = 1,
    ) {}
}
