# FansAPI Decisions

- Purpose: every D- decision with context, alternatives, consequences and its doc citation. Also the K- risk register.
- Read before: changing any value or design choice another doc cites by D-.
- Owner ticket: PRF-0. A later ticket that changes a decision appends a new D- and marks the old one superseded.

Citations name the search-docs topic as Package, Page, Section. UNVERIFIED marks a claim not checked against docs or source.

## Platform

| ID  | Decision | Context | Alternatives | Consequences | Citation |
| --- | -------- | ------- | ------------ | ------------ | -------- |
| D-1 | New slices Upstream, Profiles, Workload. Edges Profiles to Upstream and Workload to Profiles. Needs approval | CLAUDE.md vertical slices, FeatureMap allowlist | one Profiles slice holding everything | three providers, two edges, clean ownership | CLAUDE.md Architecture |
| D-2 | MySQL 9.7 LTS for app, Pest and CI | user asked for the latest MySQL everywhere. 26.10 Innovation is newer but short-lived | MySQL 26.10, SQLite for Pest | tests need Docker or a MySQL server. SQLite locking can no longer hide MySQL concurrency behaviour | docker manifest inspect mysql:9.7 |
| D-3 | Redis 7 for queue, cache, locks, funnel and cooldown | target stack names Redis 7. Horizon requires Redis | Redis 8, database queue | one Redis to watch at scale (13) | target stack in the docs prompt |
| D-4 | Horizon 5.52 in its own Docker service | host PHP lacks pcntl and redis | queue:work under supervisor | dashboard, tags, metrics, balance settings | Horizon, Installation, Job Timeout |
| D-5 | Scout database engine, index username and display_name | search needs are small, no extra service wanted | Meilisearch, Typesense | LIKE and prefix search on MySQL. Scale path in 13 | Search, Laravel Scout, Database Engine |
| D-6 | Inertia 3.8 with React 19.3 and TypeScript 7.1 | target stack. Pages need live counters and search | Blade with Alpine, Livewire | new packages need approval, guideline rules change (14) | Inertia, Client Side Setup |


## Parsing and writes

| ID   | Decision | Context | Alternatives | Consequences | Citation |
| ---- | -------- | ------- | ------------ | ------------ | -------- |
| D-7  | Body cap 65536 bytes, read from the stream | low RAM, hostile payload defence | no cap, 1 MiB | profiles larger than 64 KiB would fail as body_too_large. Synthetic full profile expected under 2 KiB, UNVERIFIED until the PRF-3 fixtures exist | docs prompt 4.2 |
| D-8  | Parser rules of 05: both locations, strict int, conflict rejected, null is absent | C-1 drift, C-2 silent default | lenient casting, prefer one location | drift shows as malformed instead of data loss | docs prompt 4.2 |
| D-9  | Revision guard as one conditional UPDATE with WHERE revision IS NULL OR revision < ? | out-of-order and replayed responses | read then write, optimistic version column | race-free on MySQL row locks. Duplicate and stale are labelled by a locked read after 0 rows | no doc topic. Row lock behaviour is InnoDB, UNVERIFIED here, pinned by T-21 and T-39 |
| D-23 | Store sha256 and byte count on every attempt, a 512 byte redacted excerpt on failures only | low RAM and storage, no raw payloads | store full payloads | enough to prove which bytes arrived without keeping them | docs prompt 4.2 |
| D-25 | Customer accounts table customer_accounts with FK column account_id | Accounts slice already means User | accounts table in Accounts slice | no name clash, no extra edge | CLAUDE.md Architecture |
| D-32 | Keep username, name, likes, revision only | data minimisation, compliance | keep the whole profile | UI shows less, nothing sensitive stored | 04 Compliance |
| D-35 | Username lowercased, pattern \A[a-z0-9](?:[a-z0-9._-]{0,62}[a-z0-9])?\z with no .. sequence, checked before any URL is built and used as the fake route constraint | A05 injection, A01 SSRF | no pattern, URL encoding only | real handles outside the pattern are refused. Real platform rules UNVERIFIED | 18 A01, A05 |


## Queue and retries

| ID   | Decision | Context | Alternatives | Consequences | Citation |
| ---- | -------- | ------- | ------------ | ------------ | -------- |
| D-10 | Six upstream outcome classes, handling per 06 | retrying drift does not fix it | retry everything | malformed fails fast and alerts | docs prompt 4.2 |
| D-11 | 429: Retry-After 1 to 300 s plus 0 to 5 s, else full jitter base 5 s cap 300 s | upstream throttling | fixed delay | spreads retries, honours hints, bounded | Queues, Rate Limiting (release increments attempts) |
| D-12 | 5xx and timeout: full jitter base 2 s cap 60 s, 5 transient tries per job | transient faults | Http::retry inside the job | no hidden retries, every try is an attempt row | Http Client, Timeout |
| D-13 | retryUntil 900 s from dispatch, maxExceptions 3, no tries | releases count as attempts | tries 10 | a 429 storm cannot loop forever, unexpected errors fail fast | Queues, Time Based Attempts |
| D-14 | Timeout chain 3, 10, 20, 25, 40 s, expireAfter 30, funnel releaseAfter 30 | double processing by expiry | framework defaults 10, 30, 60, 60, 90 | invariants I-1 to I-6 asserted by T-38 | Queues, Worker Timeouts. Horizon, Job Timeout |
| D-15 | ShouldBeUnique by profile id, uniqueVia redis, uniqueFor 1200 | duplicate dispatch | rely on the claim only | second layer for non-scheduler callers | Queues, Unique Jobs |
| D-16 | Per-account Cache funnel limit 2 on the redis store, array store in tests | prompt named Redis::funnel. Pest has no Redis | Redis::funnel | same semantics, tests need no Redis | Cache, Atomic Locks, Concurrency Limiting |
| D-17 | Heavy queue optional, off by default | prompt calls it optional | always on | fair 4-worker comparison in the workload | docs prompt 4.2 |
| D-18 | supervisor-refresh balance false, 4 fixed processes | workload needs an exact worker count | balance auto | no autoscaling locally. Production may switch to auto with the 06 caveat | Horizon, Balancing Strategies, No Balancing |
| D-22 | All randomness from an injected Random\Randomizer, Mt19937 seeded in tests and workload, Secure in production | deterministic tests, Engines may not call random | mt_rand with mt_srand | engines take rolls as input | CLAUDE.md Actions/Engines |


## Scheduling and observability

| ID   | Decision | Context | Alternatives | Consequences | Citation |
| ---- | -------- | ------- | ------------ | ------------ | -------- |
| D-19 | Interval 86400 s above 100000 likes, else 259200 s. Never succeeded is due now. Terminal failures retry after 3600 s | brief rule | retry failures every minute | failing profiles do not flood the upstream | brief rule in docs prompt 4.2 |
| D-20 | Claim with a conditional UPDATE of refresh_pending_since. Reclaim after 1800 s | idempotent scheduler | queue inspection | lost jobs self-heal within 30 minutes | Queries, Chunking Results (lazyById grouping) |
| D-21 | Dedicated JSON refresh channel, single file, context via Log::withContext in job middleware | grep-friendly tracing | default stack channel | one file per stream, follows one profile easily | Logging, Contextual Information |
| D-31 | M-3 from refresh_pending_since samples, not Horizon internals | Horizon wait API not verified | Horizon metrics repository | works in tests and Docker the same | 08 Metrics |
| D-34 | Alerts through ProfileRefreshFailed after commit and a queued RaiseRefreshAlertListener on queue alerts | alerts must not fire for rolled back writes | log inline in the job | alert lines are consistent with the database | CLAUDE.md Events |
