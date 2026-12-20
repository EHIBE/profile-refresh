# FansAPI Queue, Retries and Isolation

- Purpose: how RefreshProfileJob retries, how long everything may take and how one account is kept from starving the rest.
- Read before: RefreshProfileJob, its middleware, BackoffEngine, config/horizon.php, config/queue.php.
- Owner ticket: PRF-7 (job and retries), PRF-8 (isolation).

## Outcome classes

| Outcome         | Retry | Delay before next attempt (D-11, D-12)                                                          | Counts against                    | Alert                         |
| --------------- | ----- | ----------------------------------------------------------------------------------------------- | --------------------------------- | ----------------------------- |
| Success         | no    | none                                                                                            | nothing                           | no                            |
| Duplicate       | no    | none                                                                                            | nothing                           | no                            |
| Stale           | no    | none                                                                                            | nothing                           | no                            |
| RateLimited     | yes   | Retry-After in 1 to 300 s: that value plus roll 0 to 5 s. Else full jitter, base 5 s, cap 300 s | retryUntil only                   | RB-7 in 12, 429 rate per account |
| ServerError     | yes   | full jitter, base 2 s, cap 60 s                                                                 | transient budget 5 and retryUntil | on exhaustion                 |
| Timeout         | yes   | same as ServerError                                                                             | transient budget 5 and retryUntil | on exhaustion                 |
| Malformed       | no    | none, job finishes, terminal state                                                              | nothing                           | yes, every occurrence         |
| Permanent       | no    | none, job finishes, terminal state                                                              | nothing                           | unauthorized and forbidden only |
| CooldownSkipped | yes   | remaining cooldown plus roll 0 to 2 s                                                           | retryUntil only                   | no                            |
| Funnel full     | yes   | roll 1 to 5 s, no attempt row                                                                   | retryUntil only                   | no                            |
| Overlap         | yes   | 5 s (WithoutOverlapping releaseAfter)                                                           | retryUntil only                   | no                            |

- Full jitter: delay = roll in 0 to min(cap, base times 2 to the power n minus 1), floored at 1 s. n is the count of earlier attempt rows with the same outcome class for this job_uuid plus 1.
- Malformed is not retried because a drifted schema returns the same body on every retry. Retrying only burns upstream quota (C-1).
- The job releases itself with $this->release($delay) for every retried class. It does not throw for expected outcomes, so maxExceptions only ever counts unexpected exceptions.

## Retry budget

| Setting          | Value                                      | Why                                                                |
| ---------------- | ------------------------------------------ | ------------------------------------------------------------------ |
| retryUntil()     | dispatched_at plus 900 s                   | bounds every release loop, 429 included (D-13)                     |
| transient budget | 5 ServerError or Timeout rows per job_uuid | 6th transient failure fails the job                                |
| maxExceptions    | 3                                          | unexpected exceptions only, for example MySQL unreachable          |
| tries            | not set on the job. Supervisor tries 0     | retryUntil wins when both exist                                    |
| failed()         | FinalizeFailedRefreshAction                | failure code retry_exhausted, claim released, next due plus 3600 s |

- search-docs: Queues, Time Based Attempts states retryUntil takes precedence over tries.
- search-docs: Queues, Rate Limiting and Preventing Job Overlaps state that a release increments attempts. That is why the budget is time based and transient failures are counted from the attempts table, not from attempts().
- dispatched_at is set from the Clock by ClaimDueProfilesAction and passed into the job constructor, because retryUntil() is evaluated when the payload is built. UNVERIFIED against the framework source. T-83 pins it by reading retryUntil from the queued payload.

### BackoffEngine

- Input BackoffInput: outcome, prior_count, retry_after_seconds, roll. Output BackoffResult: delay_seconds.
- roll is an integer from 0 to 1000000. The job draws it from a Random\Randomizer it builds per attempt: Mt19937 seeded with the payload seed plus profile id plus attempt when the payload carries a seed, Secure otherwise (D-22, D-36). The engine only scales the roll, so it stays free of random calls and is unit tested with fixed rolls.
- Integer arithmetic only. ceiling = min(cap, base shifted left by prior_count). delay = max(1, intdiv(ceiling times roll, 1000000)).

## Timeout chain

| Layer                                  | Setting                          | Value  |
| -------------------------------------- | -------------------------------- | ------ |
| HTTP connect                           | Http::connectTimeout             | 3 s    |
| HTTP total                             | Http::timeout                    | 10 s   |
| Job                                    | RefreshProfileJob $timeout       | 20 s   |
| WithoutOverlapping lock                | expireAfter                      | 30 s   |
| Funnel slot                            | releaseAfter                     | 30 s   |
| Horizon supervisor                     | timeout                          | 25 s   |
| Redis queue connection                 | retry_after                      | 40 s   |
| Unique dispatch lock                   | uniqueFor                        | 1200 s |
| Retry window                           | retryUntil                       | 900 s  |

Invariants asserted by T-38 for every supervisor in every Horizon environment:

| ID  | Invariant                                      | Numbers      |
| --- | ---------------------------------------------- | ------------ |
| I-1 | HTTP connect at most HTTP total                | 3 at most 10 |
| I-2 | HTTP total below job timeout                   | 10 below 20  |
| I-3 | job timeout below supervisor timeout           | 20 below 25  |
| I-4 | supervisor timeout at most retry_after minus 5 | 25 at most 35 |
| I-5 | expireAfter above job timeout                  | 30 above 20  |
| I-6 | uniqueFor above retryUntil window              | 1200 above 900 |

- search-docs: Queues, Worker Timeouts. The worker timeout must be several seconds shorter than retry_after or jobs may be processed twice.
- search-docs: Horizon, Job Timeout. The Horizon timeout must be greater than any job-level timeout and a few seconds shorter than retry_after.

### What breaks when an inequality inverts

| Inverted     | Failure                                                                                                 |
| ------------ | ------------------------------------------------------------------------------------------------------- |
| I-2          | the worker is killed while the HTTP call is still waiting. No attempt row, the job is retried blind      |
| I-3          | Horizon kills the worker before the job timeout fires, so the job never reaches failed() cleanly         |
| I-4          | retry_after expires while the first worker still runs. A second worker reserves the same job. Double processing |
| I-5          | the overlap lock expires mid-job and a second copy for the same profile starts                          |
| I-6          | the unique lock lapses while releases are still pending and the scheduler can queue a second copy        |


## Double processing defence

| Layer | Mechanism                                                        | Stops                                              | Leaks when                              |
| ----- | ---------------------------------------------------------------- | -------------------------------------------------- | --------------------------------------- |
| 1     | Timeout chain I-1 to I-6                                         | reservation expiry while a worker runs             | a worker stalls past retry_after, clock jumps |
| 2     | refresh_pending_since claim (07)                                 | the scheduler claiming a profile twice             | a stale claim is reclaimed after 1800 s while the old job lives |
| 3     | ShouldBeUnique, uniqueId profile id, uniqueVia the default store (D-43), uniqueFor 1200 | two queued copies of one profile             | the lock expires or Redis loses it      |
| 4     | WithoutOverlapping keyed by profile id, expireAfter 30, releaseAfter 5 | two running copies of one profile            | the lock expires under a long stall     |
| 5     | Revision guard (05)                                              | older or equal data overwriting newer data         | never, it is a database predicate      |

- Layers 1 to 4 reduce overlap. None of them is a guarantee, because every lock has an expiry and a lost ack re-delivers a finished job.
- Layer 5 makes the remaining overlap harmless. A second run of the same response records duplicate and changes nothing (T-39).
- search-docs: Queues, Unique Jobs. The unique lock is released when the job completes or fails all retries, and all servers must share one cache server.
- Queue::fake hides uniqueness bugs because it bypasses the lock. T-27 dispatches twice on the database queue connection with the array cache store and asserts one row in the jobs table, never Queue::fake (18 Always).


## Account isolation

| Mechanism                | Key                            | Behaviour                                                                                                                                   |
| ------------------------ | ------------------------------ | ------------------------------------------------------------------------------------------------------------------------------------------- |
| AccountCooldownGate      | upstream:cooldown:{account_id} | on 429 the job stores cooldown-until epoch with TTL equal to the delay. Sibling jobs read it, record cooldown_skipped through RecordCooldownSkipAction and release for the remaining time without calling the upstream |
| AccountConcurrencyFunnel | upstream:funnel:{account_id}   | Cache::funnel() on the default store (D-43)->limit(2)->releaseAfter(30)->block(0). A job that gets no slot releases with roll 1 to 5 s                  |
| CooldownAccountAction    | upstream:cooldown:{account_id} | operator command profiles:cooldown sets the same key by hand (12 First 15 minutes)                                                         |
| Heavy queue (optional)   | queue refresh-heavy            | config refresh.heavy_queue_enabled, default false. When true, jobs of is_heavy accounts go to refresh-heavy with its own supervisor (T-77) |

- Keys are built from integer account ids only, never from usernames, so no input can shape a key.
- The funnel uses the Cache funnel, which works with any lock-capable store (search-docs: Cache, Concurrency Limiting). The redis store runs it in Docker. The array store runs it in Pest, so tests need no Redis (D-16). This replaces the Redis::funnel named in the prompt.
- With 4 workers and limit 2 per account, the busy account can hold at most 2 workers. The calm account always has 2 free.
- The cooldown is per account, not per profile, because upstream rate limits are assumed per customer session. UNVERIFIED for the real platform.
- Setting the cooldown on a 429 is part of PRF-8. T-32 in PRF-7 asserts only the release delay. T-34 asserts the key and the skip.

### Trade-offs

- A release still costs a worker slot for the pop, the cache read and the release. That is a short time per job, expected in milliseconds but not measured, and 40 cooled jobs still cycle. The release delay equals the remaining cooldown, so jobs wait in the delayed set instead of spinning.
- Released jobs re-enter the same queue, so FIFO order across accounts is lost. That is the point: a calm job queued later runs before a cooled busy job.
- Horizon balance false with fixed processes keeps the 4 worker count exact for the workload. With balance auto, Horizon may move processes toward the queue with the longest wait, which can hand the heavy queue more workers during a 429 storm. If heavy is enabled, pin its supervisor maxProcesses to 2.

## Horizon

config/horizon.php, environments local and production identical except where noted. Published by horizon:install in PRF-1.

| Supervisor         | Queues            | balance | minProcesses | maxProcesses | timeout | memory | maxJobs | tries |
| ------------------ | ----------------- | ------- | ------------ | ------------ | ------- | ------ | ------- | ----- |
| supervisor-refresh | refresh           | false   | 4            | 4            | 25      | 128    | 1000    | 0     |
| supervisor-heavy   | refresh-heavy     | false   | 1            | 2            | 25      | 128    | 1000    | 0     |
| supervisor-alerts  | alerts, default   | false   | 1            | 1            | 25      | 128    | 1000    | 1     |

- supervisor-heavy exists only when refresh.heavy_queue_enabled is true.
- waits threshold: redis:refresh 60 s, so Horizon raises a long-wait notification when the oldest job waits past a minute.
- Job tags: account:{account_id} and profile:{profile_id} from RefreshProfileJob tags() (search-docs: Horizon, Manually Tagging Jobs).
- horizon:snapshot runs every five minutes from the schedule for the metrics screens (search-docs: Horizon, Metrics).
- Horizon runs in its own Docker service because the host PHP has no pcntl and no redis extension (15).

| config/queue.php redis key | Value  |
| -------------------------- | ------ |
| retry_after                | 40     |
| block_for                  | null   |
| after_commit               | false  |
