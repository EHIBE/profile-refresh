<?php

declare(strict_types=1);

namespace App\Features\Profiles\Jobs;

use App\Features\Profiles\Actions\LegacyRefreshProfileAction;
use App\Features\Profiles\DTOs\RefreshProfileData;
use App\Features\Profiles\Events\RefreshJobCompleted;
use App\Features\Profiles\Models\Profile;
use App\Features\Upstream\Contracts\UpstreamProfileClient;
use App\Shared\Authorization\ActorData;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class LegacyRefreshProfileJob implements ShouldQueue
{
    use Queueable;

    private const int LEGACY_ATTEMPTS = 3;

    public int $tries = 1;

    public function __construct(public readonly int $profile_id)
    {
        $this->onQueue('refresh');
    }

    public function handle(UpstreamProfileClient $upstream, LegacyRefreshProfileAction $action, Dispatcher $events): void
    {
        $profile = Profile::query()->findOrFail($this->profile_id);
        $response = $upstream->fetch($profile->username, self::LEGACY_ATTEMPTS);

        $action->execute(ActorData::system(), new RefreshProfileData($profile->id, $response, $this->job?->uuid(), $this->attempts()));
        $events->dispatch(new RefreshJobCompleted($profile->id, $profile->account_id));
    }
}
