# FansAPI Scheduling

- Purpose: when a profile is due, how it is claimed and why a rerun dispatches nothing new.
- Read before: RefreshIntervalEngine, DueProfilesQuery, ClaimDueProfilesAction, DispatchDueProfilesCommand.
- Owner ticket: PRF-9 (scheduling).

## Interval rule

RefreshIntervalEngine, final readonly, one public execute(RefreshIntervalInput): RefreshIntervalResult. Epoch integers in, epoch integers out. No Carbon, no Clock (D-19).

| Input likes          | Input last_succeeded_epoch | interval_seconds | next_due_epoch                |
| -------------------- | -------------------------- | ---------------- | ----------------------------- |
| greater than 100000  | set                        | 86400 (24 h)     | last_succeeded_epoch plus 86400 |
| exactly 100000       | set                        | 259200 (72 h)    | last_succeeded_epoch plus 259200 |
| 0 to 99999           | set                        | 259200 (72 h)    | last_succeeded_epoch plus 259200 |
| null                 | null                       | 0                | null, due now                 |

- Boundary is strict. 100000 is not greater than 100000, so it gets 72 h (R-7, T-28).
- Duplicate and Stale outcomes call the engine with the stored likes and now as last_succeeded_epoch, so a confirmed-current profile waits a full interval.
- Terminal failures (Malformed, Permanent, retry_exhausted) set next_refresh_due_at to now plus 3600 s without the engine. A failing profile is retried hourly, not every minute.


## Due query

DueProfilesQuery in Models/Queries, read side only.

```sql
SELECT id FROM profiles
WHERE refresh_pending_since IS NULL
  AND (next_refresh_due_at IS NULL OR next_refresh_due_at <= :now)
ORDER BY id
```

- Built with Profile::query(), conditions grouped in a closure because chunkById adds its own where on id (search-docs: Queries, Chunking Results).
- Selects id only and walks the table with chunkById(500). Each chunk is handed out as a DueProfileChunkData with list<int> ids, so the query returns final readonly DTOs and memory stays flat with table size (R-16).
- Index profiles_due_index (refresh_pending_since, next_refresh_due_at, id) serves it (03).
- StaleClaimsQuery, also in Models/Queries, yields DueProfileChunkData for ids with refresh_pending_since older than now minus 1800 s. Those claims are abandoned (a lost job) and are reclaimed (D-20).

## Atomic claim

ClaimDueProfilesAction, #[RequiresAbility('profiles.refresh')], system actor only. Input ClaimProfilesData: account_ids (null means every allowed account), handler RefreshHandlerEnum, seed (null outside the workload), request_id. Output ClaimResultData: claimed, skipped, reclaimed.

```sql
UPDATE profiles SET refresh_pending_since = :now, updated_at = :now
WHERE id = :id
  AND refresh_pending_since IS NULL
  AND (next_refresh_due_at IS NULL OR next_refresh_due_at <= :now)
```

- Each claim runs in its own $this->database->transaction(). The job is dispatched with afterCommit(), so a claim that rolls back never has a job and a job never exists without its committed claim.
- Affected rows 1: this run owns the profile and dispatches one job. Affected rows 0: another run claimed it first, skip.
- The claim repeats the due predicate, so a profile that became not-due between the SELECT and the UPDATE is never dispatched.
- Reclaim of a stale claim uses the same shape with refresh_pending_since <= :now minus 1800 instead of IS NULL.
- If the dispatch itself throws after commit, the claim stays and the reclaim rule frees it after 1800 s.
- The account allowlist (refresh.account_allowlist, D-24) is read by ProfilesFeatureProvider and injected into the Action as a constructor value. The Action never calls config(). With an allowlist set, only those account ids are claimed (T-76).
- The job payload carries the handler, the seed and the request_id from ClaimProfilesData (D-36). The scheduler passes the configured handler. A workload run passes its own mode for its own two accounts only.

### Dedupe layers

| Layer                       | Prevents                                    |
| --------------------------- | ------------------------------------------- |
| refresh_pending_since claim | the scheduler dispatching a claimed profile |
| ShouldBeUnique on the job   | any other caller queueing a second copy     |
| Revision guard              | a duplicate that still runs changing data   |

- The handler value in the payload picks the job class: fixed dispatches RefreshProfileJob, legacy dispatches LegacyRefreshProfileJob.

## Scheduler command

| Item       | Value                                                        |
| ---------- | ------------------------------------------------------------ |
| Command    | php artisan profiles:dispatch-due                            |
| Class      | App\Features\Profiles\Console\DispatchDueProfilesCommand     |
| Schedule   | everyMinute, withoutOverlapping, onOneServer                 |
| Registered | ProfilesFeatureProvider boot()                               |
| Output     | one line: claimed N, skipped M, reclaimed K                  |
| Docker     | scheduler service runs php artisan schedule:work (15)       |

## Idempotent rerun

- Run 1 claims every due profile and sets refresh_pending_since.
- Run 2 before any job finishes finds no row with refresh_pending_since null that is due. It claims 0 and dispatches 0 (R-8, T-30).
- After a job finishes, refresh_pending_since is null again and next_refresh_due_at is in the future, so run 3 also claims 0 until the interval passes.
- The scheduler never needs to know which jobs are in the queue. The profile row is the source of truth.
