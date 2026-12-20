<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions;

use App\Features\Profiles\DTOs\FinalizeFailedRefreshData;
use App\Features\Profiles\Events\ProfileRefreshFailed;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Support\ProfilesAuthorizer;
use App\Features\Upstream\Enums\FailureCodeEnum;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(ProfilesAccess::REFRESH)]
final readonly class FinalizeFailedRefreshAction
{
    private const int TERMINAL_RETRY_SECONDS = 3600;

    /**
     * @param  Dispatcher  $events  ProfileRefreshFailed waits for the commit
     */
    public function __construct(
        private ProfilesAuthorizer $authorizer,
        private ConnectionInterface $database,
        private Dispatcher $events,
        private Clock $clock,
    ) {}

    /**
     * Record an exhausted retry budget, release the claim and wait an hour before the next try.
     *
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function execute(ActorData $actor, FinalizeFailedRefreshData $input): void
    {
        $this->authorizer->authorize($actor, ProfilesAccess::REFRESH);

        $profile = Profile::query()->find($input->profile_id) ?? throw NotFoundException::for('profile');
        $now = $this->clock->now();
        $code = FailureCodeEnum::RetryExhausted->value;

        $this->database->transaction(function () use ($profile, $now, $code): void {
            Profile::query()->whereKey($profile->id)->update([
                'last_failed_at' => $now,
                'last_failure_code' => $code,
                'last_failure_detail' => $code,
                'next_refresh_due_at' => $now->addSeconds(self::TERMINAL_RETRY_SECONDS),
                'refresh_pending_since' => null,
            ]);

            $this->events->dispatch(new ProfileRefreshFailed($profile->id, $profile->account_id, null, $code, true));
        });
    }
}
