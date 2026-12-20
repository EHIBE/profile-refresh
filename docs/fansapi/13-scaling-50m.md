# FansAPI Scaling to 50M Refreshes per Day

- Purpose: what to measure, where this design breaks first and what to change first at 50M refreshes per day.
- Read before: any capacity, sharding or infrastructure decision.
- Owner ticket: PRF-0 (analysis). No build ticket implements it.

## Arithmetic

| Quantity                         | Value                      | How                                  |
| -------------------------------- | -------------------------- | ------------------------------------ |
| Refreshes per day                | 50,000,000                 | target                               |
| Average arrival rate             | 579 per second             | 50,000,000 divided by 86,400 is 578.7 |
| Writes per refresh, this design  | 3                          | claim UPDATE, guarded UPDATE, attempt INSERT |
| Average write rate               | about 1,737 per second     | 579 times 3                          |
| Attempt rows per day             | at least 50,000,000        | one per attempt, more with retries   |
| Concurrency at 200 ms per job    | about 116 busy workers     | Little's law L = lambda times W, 579 times 0.2 |
| Concurrency at 1 s per job       | about 579 busy workers     | 579 times 1                          |

- W is the job duration. Upstream latency dominates it. 200 ms and 1 s bracket the fake latency range and the 10 s timeout, they are not measurements.
- Retries multiply everything. With M-2 at 1.2 the effective arrival rate is about 695 per second.
- This local run proves nothing at this scale. 4 workers on one laptop say nothing about 579 per second.


## What to measure

| What                              | Why                                                  | Where                                         |
| --------------------------------- | ---------------------------------------------------- | --------------------------------------------- |
| peak arrivals per second          | the average hides due-time clustering                | count of claims per second from refresh.claimed |
| job duration p50, p95, p99        | sets W in Little's law                               | M-8, Horizon runtime                          |
| concurrency in use                | workers busy versus provisioned                      | Horizon processes and wait time               |
| retry amplification               | M-2 turns 579 into more                              | M-2 per hour                                  |
| MySQL write rate and lock waits   | the guarded UPDATE and claim take row locks          | performance_schema events_waits, Innodb_row_lock_time |
| attempts table growth             | 50M rows a day is about a billion rows in 3 weeks    | information_schema table size                 |
| Redis memory and ops per second   | queue plus 4 lock keys per job                       | INFO memory, INFO stats instantaneous_ops_per_sec |
| upstream per-account limits       | a hard external ceiling no worker count fixes        | M-6, 429 rate per account                     |
| largest accounts                  | skew decides whether isolation holds                 | profiles per account, top 20                  |


## Likely bottleneck

The first internal limit is the scheduler claim loop, then the MySQL primary. The first external limit is upstream per-account rate limits.

- ClaimDueProfilesAction claims one row per UPDATE in one scheduler process. At 579 per second it must run 34,740 UPDATEs per minute. At about 1 ms each that is about 35 s of every 60 s minute, before dispatch cost. Any slowdown makes the minute overrun and withoutOverlapping skips the next tick, so the backlog grows. This is reasoning from the design, UNVERIFIED by measurement.
- Every refresh also takes a row lock for the guarded UPDATE and appends to one attempts table on one primary. Write amplification is 3 per refresh before retries.
- The upstream caps each account. If one account owns a large share of profiles, its refreshes cannot exceed its upstream limit whatever the worker count. Isolation keeps others moving but does not raise that ceiling.


## Evidence to collect

- A load test against the fake upstream at 600, 900 and 1,200 refreshes per second with latency 50 to 150 ms, on production-sized MySQL and Redis.
- For each step: scheduler tick duration, claim count per tick, MySQL row lock time, Redis ops, Horizon wait, M-2, M-3.
- The step where M-3 starts rising is the capacity limit. The metric that moved first names the bottleneck.

## First change

1. Batch the claim. One UPDATE per chunk of 1,000 due ids sets refresh_pending_since and a claim_token, then one SELECT by claim_token dispatches. That turns 34,740 statements a minute into about 35.
2. Partition profile_refresh_attempts by day and keep 14 days. Old partitions drop in O(1) instead of DELETE.
3. Only then add workers, sized from Little's law with measured W.

## Later changes

| Change                                     | When                                                 |
| ------------------------------------------ | ---------------------------------------------------- |
| shard profiles by account_id               | the primary write rate stays above its tested limit after step 1 |
| separate Redis for locks and queue         | Redis ops near its tested limit                      |
| Meilisearch or Typesense for search        | Scout database engine LIKE queries show up in slow logs (search-docs: Scout, Introduction lists both drivers) |
| per-account queues with weighted fairness  | the largest account exceeds about 20 percent of traffic |
