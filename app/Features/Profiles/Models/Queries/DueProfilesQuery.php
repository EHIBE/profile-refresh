<?php

declare(strict_types=1);

namespace App\Features\Profiles\Models\Queries;

use App\Features\Profiles\DTOs\DueProfileChunkData;
use App\Features\Profiles\Models\Profile;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

final readonly class DueProfilesQuery
{
    private const int CHUNK_SIZE = 500;

    /**
     * @param  list<int>|null  $account_ids
     * @param  Closure(DueProfileChunkData): void  $handle
     */
    public function each(CarbonImmutable $now, ?array $account_ids, Closure $handle): void
    {
        Profile::query()
            ->select(['id', 'account_id'])
            ->where(fn (Builder $query): Builder => $query
                ->whereNull('refresh_pending_since')
                ->where(fn (Builder $due): Builder => $due->whereNull('next_refresh_due_at')->orWhere('next_refresh_due_at', '<=', $now)))
            ->when($account_ids !== null, fn (Builder $query): Builder => $query->whereIn('account_id', $account_ids ?? []))
            ->chunkById(self::CHUNK_SIZE, function (Collection $profiles) use ($handle): void {
                $handle(self::chunk($profiles));
            });
    }

    /**
     * @param  Collection<int, Profile>  $profiles
     */
    private static function chunk(Collection $profiles): DueProfileChunkData
    {
        $account_ids = [];

        foreach ($profiles as $profile) {
            $account_ids[$profile->id] = $profile->account_id;
        }

        return new DueProfileChunkData($account_ids);
    }
}
