<?php

declare(strict_types=1);

namespace App\Features\Profiles\DTOs;

final readonly class RefreshIntervalInput
{
    public function __construct(
        public ?int $likes,
        public ?int $last_succeeded_epoch,
    ) {}
}
