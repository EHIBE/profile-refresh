<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class ProfileDetailPageData
{
    /**
     * @param  list<AttemptData>  $attempts  newest first
     */
    public function __construct(
        public ProfileDetailData $profile,
        public array $attempts,
    ) {}
}
