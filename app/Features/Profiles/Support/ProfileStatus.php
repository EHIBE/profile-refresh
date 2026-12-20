<?php

declare(strict_types=1);

namespace App\Features\Profiles\Support;

use App\Features\Profiles\Enums\ProfileStatusEnum;
use App\Features\Profiles\Models\Profile;
use Carbon\CarbonImmutable;

final class ProfileStatus
{
    public static function of(Profile $profile, CarbonImmutable $now): ProfileStatusEnum
    {
        if ($profile->consecutive_failures > 0) {
            return ProfileStatusEnum::Failing;
        }

        return $profile->last_succeeded_at !== null && $profile->next_refresh_due_at?->isAfter($now) === true
            ? ProfileStatusEnum::Fresh
            : ProfileStatusEnum::Stale;
    }

    public static function iso(?CarbonImmutable $moment): ?string
    {
        return $moment?->toIso8601ZuluString();
    }
}
