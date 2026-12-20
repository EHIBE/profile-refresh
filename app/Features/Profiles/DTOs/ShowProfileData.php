<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class ShowProfileData
{
    public function __construct(public int $profile_id) {}
}
