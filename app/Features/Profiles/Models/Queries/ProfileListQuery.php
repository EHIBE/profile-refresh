<?php

declare(strict_types=1);

namespace App\Features\Profiles\Models\Queries;

use App\Features\Profiles\DTOs\ProfileListInput;
use App\Features\Profiles\DTOs\ProfileListItemData;
use App\Features\Profiles\DTOs\ProfileListPageData;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Support\ProfileStatus;
use App\Shared\Core\Clock;

final readonly class ProfileListQuery
{
    private const int PER_PAGE = 25;

    public function __construct(private Clock $clock) {}

    public function page(ProfileListInput $input): ProfileListPageData
    {
        $now = $this->clock->now();
        $paginator = Profile::search($input->q ?? '')->orderBy('id')->simplePaginate(self::PER_PAGE, 'page', $input->page)->withQueryString();
        $items = [];

        foreach ($paginator->items() as $profile) {
            if (! $profile instanceof Profile) {
                continue;
            }

            $items[] = new ProfileListItemData(
                $profile->id,
                $profile->username,
                $profile->display_name,
                $profile->likes,
                $profile->revision,
                ProfileStatus::of($profile, $now),
                ProfileStatus::iso($profile->last_succeeded_at),
                ProfileStatus::iso($profile->next_refresh_due_at),
            );
        }

        return new ProfileListPageData($input->q, $items, $paginator->nextPageUrl(), $paginator->previousPageUrl());
    }
}
