<?php

declare(strict_types=1);

namespace App\Features\Profiles\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class RefreshJobCompleted implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $profile_id,
        public int $account_id,
    ) {}
}
