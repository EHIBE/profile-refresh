<?php

declare(strict_types=1);

namespace App\Features\Profiles\Jobs;

use App\Features\Profiles\Actions\LegacyRefreshProfileAction;
use App\Features\Profiles\DTOs\RefreshProfileData;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class LegacyRefreshProfileJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public readonly int $profile_id) {}

    public function handle(LegacyRefreshProfileAction $action): void
    {
        $action->execute(ActorData::system(), new RefreshProfileData($this->profile_id, $this->job?->uuid(), $this->attempts()));
    }
}
