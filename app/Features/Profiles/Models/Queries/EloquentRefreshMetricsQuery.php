<?php

declare(strict_types=1);

namespace App\Features\Profiles\Models\Queries;

use App\Features\Profiles\Contracts\RefreshMetricsQuery;
use App\Features\Profiles\DTOs\PendingStateData;
use App\Features\Profiles\DTOs\ProfileStateData;
use App\Features\Profiles\DTOs\RefreshMetricsData;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\ProfileRefreshAttempt;
use Carbon\CarbonImmutable;

final readonly class EloquentRefreshMetricsQuery implements RefreshMetricsQuery
{
    public function forAccounts(array $account_ids): RefreshMetricsData
    {
        $outcome_counts = [];
        $status_counts = [];
        $peak = 0;
        $profiles = [];

        foreach (ProfileRefreshAttempt::query()->whereIn('account_id', $account_ids)->get(['outcome', 'http_status', 'peak_memory_bytes']) as $attempt) {
            $outcome_counts[$attempt->outcome->value] = ($outcome_counts[$attempt->outcome->value] ?? 0) + 1;
            $peak = max($peak, $attempt->peak_memory_bytes);

            if ($attempt->http_status !== null) {
                $status_counts[$attempt->http_status] = ($status_counts[$attempt->http_status] ?? 0) + 1;
            }
        }

        ksort($outcome_counts);
        ksort($status_counts);

        foreach (Profile::query()->whereIn('account_id', $account_ids)->orderBy('id')->get(['id', 'account_id', 'username', 'likes', 'revision', 'refresh_pending_since']) as $profile) {
            $profiles[] = new ProfileStateData($profile->id, $profile->account_id, $profile->username, $profile->likes, $profile->revision, $profile->refresh_pending_since !== null);
        }

        return new RefreshMetricsData($outcome_counts, $status_counts, $peak, $profiles);
    }

    public function pending(array $account_ids): PendingStateData
    {
        $pending = Profile::query()->whereIn('account_id', $account_ids)->whereNotNull('refresh_pending_since');
        $oldest = (clone $pending)->min('refresh_pending_since');

        return new PendingStateData($pending->count(), is_string($oldest) ? CarbonImmutable::parse($oldest, 'UTC') : null);
    }
}
