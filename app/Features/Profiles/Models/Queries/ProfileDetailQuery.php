<?php

declare(strict_types=1);

namespace App\Features\Profiles\Models\Queries;

use App\Features\Profiles\DTOs\AttemptData;
use App\Features\Profiles\DTOs\ProfileDetailData;
use App\Features\Profiles\DTOs\ProfileDetailPageData;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use App\Features\Profiles\Support\ProfileStatus;
use App\Shared\Core\Clock;

final readonly class ProfileDetailQuery
{
    private const int ATTEMPT_LIMIT = 50;

    public function __construct(private Clock $clock) {}

    public function find(int $profile_id): ?ProfileDetailPageData
    {
        $profile = Profile::query()->find($profile_id);

        if (! $profile instanceof Profile) {
            return null;
        }

        $attempts = [];

        foreach (ProfileRefreshAttempt::query()->where('profile_id', $profile->id)->orderByDesc('created_at')->orderByDesc('id')->limit(self::ATTEMPT_LIMIT)->get(['id', 'outcome', 'http_status', 'revision_seen', 'duration_ms', 'created_at']) as $attempt) {
            $attempts[] = new AttemptData($attempt->id, $attempt->outcome, $attempt->http_status, $attempt->revision_seen, $attempt->duration_ms, (string) ProfileStatus::iso($attempt->created_at));
        }

        return new ProfileDetailPageData(new ProfileDetailData(
            $profile->id,
            $profile->username,
            $profile->display_name,
            $profile->likes,
            $profile->revision,
            ProfileStatus::of($profile, $this->clock->now()),
            ProfileStatus::iso($profile->last_succeeded_at),
            ProfileStatus::iso($profile->next_refresh_due_at),
            ProfileStatus::iso($profile->last_attempted_at),
            ProfileStatus::iso($profile->last_failed_at),
            $profile->last_failure_code,
            $profile->consecutive_failures,
            $profile->details ?? [],
        ), $attempts);
    }
}
