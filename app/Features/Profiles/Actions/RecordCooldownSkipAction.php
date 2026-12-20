<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions;

use App\Features\Profiles\DTOs\RecordCooldownSkipData;
use App\Features\Profiles\Enums\RefreshOutcomeEnum;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Support\ProfilesAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use App\Shared\Core\Problems\NotFoundException;
use Illuminate\Database\ConnectionInterface;

#[RequiresAbility(ProfilesAccess::REFRESH)]
final readonly class RecordCooldownSkipAction
{
    /**
     * @param  ConnectionInterface  $database  wraps the attempt insert
     */
    public function __construct(
        private ProfilesAuthorizer $authorizer,
        private ConnectionInterface $database,
        private Clock $clock,
    ) {}

    /**
     * Record that a refresh skipped the upstream because its account is cooling down.
     *
     * @throws ForbiddenException
     * @throws NotFoundException
     */
    public function execute(ActorData $actor, RecordCooldownSkipData $input): void
    {
        $this->authorizer->authorize($actor, ProfilesAccess::REFRESH);

        $profile = Profile::query()->find($input->profile_id) ?? throw NotFoundException::for('profile');

        $this->database->transaction(fn (): ProfileRefreshAttempt => ProfileRefreshAttempt::query()->create([
            'profile_id' => $profile->id,
            'account_id' => $profile->account_id,
            'job_uuid' => $input->job_uuid,
            'attempt' => $input->attempt,
            'outcome' => RefreshOutcomeEnum::CooldownSkipped,
            'duration_ms' => 0,
            'peak_memory_bytes' => memory_get_peak_usage(true),
            'created_at' => $this->clock->now(),
        ]));
    }
}
