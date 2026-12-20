<?php

declare(strict_types=1);

namespace App\Features\Profiles\Actions;

use App\Features\Profiles\DTOs\ClaimProfilesData;
use App\Features\Profiles\DTOs\ClaimResultData;
use App\Features\Profiles\DTOs\DueProfileChunkData;
use App\Features\Profiles\Enums\RefreshHandlerEnum;
use App\Features\Profiles\Jobs\LegacyRefreshProfileJob;
use App\Features\Profiles\Jobs\RefreshProfileJob;
use App\Features\Profiles\Models\CustomerAccount;
use App\Features\Profiles\Models\Profile;
use App\Features\Profiles\Models\Queries\DueProfilesQuery;
use App\Features\Profiles\Models\Queries\StaleClaimsQuery;
use App\Features\Profiles\Policies\ProfilesAccess;
use App\Features\Profiles\Support\ProfilesAuthorizer;
use App\Shared\Authorization\ActorData;
use App\Shared\Authorization\RequiresAbility;
use App\Shared\Core\Clock;
use App\Shared\Core\Problems\ForbiddenException;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\Eloquent\Builder;

#[RequiresAbility(ProfilesAccess::REFRESH)]
final readonly class ClaimDueProfilesAction
{
    private const string HEAVY_QUEUE = 'refresh-heavy';

    /**
     * @param  list<int>|null  $account_allowlist  refresh.account_allowlist, null allows every account
     * @param  bool  $heavy_queue_enabled  refresh.heavy_queue_enabled
     */
    public function __construct(
        private ProfilesAuthorizer $authorizer,
        private DueProfilesQuery $due,
        private StaleClaimsQuery $stale,
        private ConnectionInterface $database,
        private Dispatcher $bus,
        private Clock $clock,
        private ?array $account_allowlist,
        private bool $heavy_queue_enabled,
    ) {}

    /**
     * Claim every due profile once with a conditional update and dispatch its job after the claim commits.
     *
     * @throws ForbiddenException
     */
    public function execute(ActorData $actor, ClaimProfilesData $input): ClaimResultData
    {
        $this->authorizer->authorize($actor, ProfilesAccess::REFRESH);

        $now = $this->clock->now();
        $account_ids = $this->accountScope($input->account_ids);
        $heavy_account_ids = $this->heavyAccountIds();
        $claimed = 0;
        $skipped = 0;
        $reclaimed = 0;

        $this->stale->each($now, $account_ids, function (DueProfileChunkData $chunk) use ($input, $now, $heavy_account_ids, &$reclaimed): void {
            foreach ($chunk->account_ids as $profile_id => $account_id) {
                $reclaimed += $this->claim($profile_id, $account_id, $input, $now, $heavy_account_ids, true) ? 1 : 0;
            }
        });

        $this->due->each($now, $account_ids, function (DueProfileChunkData $chunk) use ($input, $now, $heavy_account_ids, &$claimed, &$skipped): void {
            foreach ($chunk->account_ids as $profile_id => $account_id) {
                $this->claim($profile_id, $account_id, $input, $now, $heavy_account_ids, false) ? $claimed++ : $skipped++;
            }
        });

        return new ClaimResultData($claimed, $skipped, $reclaimed);
    }

    /**
     * List the heavy accounts whose jobs go to the heavy queue, or none while that queue is off.
     *
     * @return list<int>
     */
    private function heavyAccountIds(): array
    {
        if (! $this->heavy_queue_enabled) {
            return [];
        }

        $ids = [];

        foreach (CustomerAccount::query()->where('is_heavy', true)->get(['id']) as $account) {
            $ids[] = $account->id;
        }

        return $ids;
    }

    /**
     * Intersect the requested accounts with the allowlist. Null on both sides means every account.
     *
     * @param  list<int>|null  $requested
     * @return list<int>|null
     */
    private function accountScope(?array $requested): ?array
    {
        if ($this->account_allowlist === null) {
            return $requested;
        }

        return $requested === null ? $this->account_allowlist : array_values(array_intersect($requested, $this->account_allowlist));
    }

    /**
     * Claim one profile in its own transaction, repeating the due or stale predicate, and queue its job after commit.
     *
     * @param  list<int>  $heavy_account_ids
     */
    private function claim(int $profile_id, int $account_id, ClaimProfilesData $input, CarbonImmutable $now, array $heavy_account_ids, bool $stale): bool
    {
        return $this->database->transaction(function () use ($profile_id, $account_id, $input, $now, $heavy_account_ids, $stale): bool {
            $affected = Profile::query()->whereKey($profile_id)
                ->when(
                    $stale,
                    fn (Builder $query): Builder => $query->where('refresh_pending_since', '<=', $now->subSeconds(StaleClaimsQuery::STALE_AFTER_SECONDS)),
                    fn (Builder $query): Builder => $query->whereNull('refresh_pending_since')
                        ->where(fn (Builder $due): Builder => $due->whereNull('next_refresh_due_at')->orWhere('next_refresh_due_at', '<=', $now)),
                )
                ->update(['refresh_pending_since' => $now]);

            if ($affected !== 1) {
                return false;
            }

            $queue = in_array($account_id, $heavy_account_ids, true) ? self::HEAVY_QUEUE : 'refresh';
            $job = $input->handler === RefreshHandlerEnum::Legacy
                ? new LegacyRefreshProfileJob($profile_id)
                : new RefreshProfileJob($profile_id, $account_id, $now->getTimestamp(), $input->seed, $input->request_id);

            $this->bus->dispatch($job->onQueue($queue)->afterCommit());

            return true;
        });
    }
}
