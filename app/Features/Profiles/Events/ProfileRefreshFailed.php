<?php

declare(strict_types=1);

namespace App\Features\Profiles\Events;

use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class ProfileRefreshFailed implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $profile_id,
        public int $account_id,
        public ?RefreshOutcomeEnum $outcome,
        public ?string $failure_code,
        public bool $terminal,
    ) {}
}
