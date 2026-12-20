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

- Built with Profile::query(), conditions grouped in a closure because lazyById adds its own where on id (search-docs: Queries, Chunking Results).
- Streams with lazyById(500) and selects id only. Memory stays flat with table size (R-16).
- Index profiles_due_index (refresh_pending_since, next_refresh_due_at, id) serves it (03).
- A second query, StaleClaimsQuery, returns ids with refresh_pending_since older than now minus 1800 s. Those claims are abandoned (a lost job) and are reclaimed (D-20).


## Atomic claim

ClaimDueProfilesAction, #[RequiresAbility('profiles.refresh')], system actor only.

```sql
UPDATE profiles SET refresh_pending_since = :now, updated_at = :now
WHERE id = :id
  AND refresh_pending_since IS NULL
  AND (next_refresh_due_at IS NULL OR next_refresh_due_at <= :now)
```

- Affected rows 1: this run owns the profile and dispatches one job. Affected rows 0: another run claimed it first, skip.
- The claim repeats the due predicate, so a profile that became not-due between the SELECT and the UPDATE is never dispatched.
- Reclaim of a stale claim uses the same shape with refresh_pending_since <= :now minus 1800 instead of IS NULL.
- Dispatch happens right after the claim, outside any transaction. If dispatch throws, the claim stays and the reclaim rule frees it after 1800 s.

### Dedupe layers

| Layer                          | Prevents                                     |
| ------------------------------ | -------------------------------------------- |
| refresh_pending_since claim    | the scheduler dispatching a claimed profile  |
| ShouldBeUnique on the job      | any other caller queueing a second copy     |
| Revision guard                 | a duplicate that still runs changing data   |

- Job selection by config refresh.handler: fixed dispatches RefreshProfileJob, legacy dispatches LegacyRefreshProfileJob (D-24).
