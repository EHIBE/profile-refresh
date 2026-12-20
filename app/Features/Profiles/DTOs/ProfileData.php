<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

use App\Features\Profiles\Models\Profile;

final readonly class ProfileData
{
    public function __construct(
        public int $id,
        public int $account_id,
        public string $username,
        public ?string $display_name,
        public ?int $likes,
        public ?int $revision,
    ) {}

    public static function fromModel(Profile $profile): self
    {
        return new self($profile->id, $profile->account_id, $profile->username, $profile->display_name, $profile->likes, $profile->revision);
    }
}
