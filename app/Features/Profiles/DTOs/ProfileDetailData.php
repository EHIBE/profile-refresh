<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

use App\Features\Profiles\Enums\ProfileStatusEnum;

final readonly class ProfileDetailData
{
    /**
     * @param  array<string, bool|float|int|string>  $details
     */
    public function __construct(
        public int $id,
        public string $username,
        public ?string $display_name,
        public ?int $likes,
        public ?int $revision,
        public ProfileStatusEnum $status,
        public ?string $last_succeeded_at,
        public ?string $next_refresh_due_at,
        public ?string $last_attempted_at,
        public ?string $last_failed_at,
        public ?string $last_failure_code,
        public int $consecutive_failures,
        public array $details,
    ) {}
}
