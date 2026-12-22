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
| D-4 | Horizon 5.52 in its own Docker service | host PHP has the redis extension but lacks pcntl | queue:work under supervisor | dashboard, tags, metrics, balance settings | Horizon, Installation, Job Timeout |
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
| D-32 | Superseded by D-55. Keep username, name, likes, revision only | data minimisation, compliance | keep the whole profile | UI shows less, nothing sensitive stored | 04 Compliance |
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


## Delivery

| ID   | Decision | Context | Alternatives | Consequences | Citation |
| ---- | -------- | ------- | ------------ | ------------ | -------- |
| D-24 | refresh.handler fixed or legacy, default fixed, plus refresh.account_allowlist for canaries | reproduce the incident, canary rollout | separate branches | one codebase runs both modes. Legacy is never a rollback target (12) | 12 Rollout |
| D-26 | Fake upstream in the Workload slice, routes only in local and testing | avoids a Workload to Upstream edge | fake in Upstream | Upstream holds no test-only code | 02 Slices |
| D-27 | Real OnlyFans adapter documented, disabled behind two switches | no credentials, terms of service | build it live | demo never touches the real site | 04 Real adapter |
| D-28 | Pages, trigger and fake upstream allowed only when app.env is local or testing. Horizon gate local only, decided by the gate alone. Only the system actor holds profiles.refresh. ActorData::guest() added for page requests | no login scaffold wanted | login scaffold | deny by default outside local. Shared kernel change needs approval | Horizon, Dashboard Authorization |
| D-29 | phpunit.xml MySQL defaults without force, compose overrides DB_HOST | one config for host and container | separate phpunit files | same suite in both places | Testing, Parallel Testing and Databases |
| D-30 | Sail runtime published into docker/, inline init service, Chromium in the image | docker compose up must be the only command | require local PHP | first up is slow. Sail 8.5 runtime UNVERIFIED | Sail, Interacting With Databases (compose services). sail:publish UNVERIFIED |
| D-33 | Legacy path records the true outcome, corrupted when its write disagrees | M-1 must be honest in both modes | trust the legacy result | before and after use one metric definition | 03 RefreshOutcomeEnum |
| D-36 | Handler, seed and request_id travel in the job payload. Each job seeds its own Randomizer from seed plus profile id plus attempt | Horizon workers are separate processes, so command-time config never reaches them | a global config switch | a workload run touches only its own accounts. Determinism holds on the sync queue only | Queues, Creating Jobs |
| D-37 | Every published port bound to 127.0.0.1, Redis unpublished with requirepass | Sail defaults bind all interfaces with known passwords | Sail defaults | nothing reachable from the LAN. Host tools reach MySQL on localhost only | 18 A02 |
| D-38 | ActorKindEnum on ActorData with User, System, Guest. Policies decide on the kind, never on a null user id | guest must never be mistaken for system | guest as a null user | one shared kernel change, needs approval | 18 A01 |
| D-39 | StartWorkloadAction authorizes workload.run for the caller, then calls the Profiles Actions with ActorData::system() | only the system actor holds profiles.refresh | grant profiles.refresh to guests | the guest trigger never gains refresh rights | 02 Slices |
| D-40 | Dotted abilities registered with Gate define per ability as a typed closure that delegates to the feature policy | Gate::forUser drops the guest metadata of Class@method callbacks, and a dot cannot name a policy method | Gate policy by model class | guests are allowed only where the policy says so, T-51 | Laravel Gate |
| D-41 | The fake upstream route drops the web middleware group | every fetch would start a session and write a session row in Docker | keep web middleware | the fake is stateless JSON, no cookies or CSRF | 04 Fake upstream |
| D-42 | The username pattern lives on UpstreamProfileClient and Profiles re-exports it on RegisterProfileData | the Workload fake route needs it without a Workload to Upstream edge | a third copy | one definition, D-35 | 02 Slices |
| D-43 | Cache code uses the configured default store, redis in Docker and array in tests | a hardcoded redis store breaks the host suite | Cache::store('redis') | same code everywhere, locks still atomic on redis | Cache |
| D-44 | RefreshProfileJob draws its jitter roll from a Randomizer it builds itself: Mt19937 seeded by seed plus profile id plus attempt, else Secure | the job is serialized, so an injected Randomizer would not survive the queue | container-bound Randomizer | workload runs replay byte for byte, production rolls stay unpredictable | 06 |
| D-45 | Retry counters count attempt rows by profile and job uuid, and inline runs without a uuid count together | attempts() resets on a new dispatch, the rows do not | a cache counter | the budget survives a worker crash and is auditable | 06, T-36 |
| D-46 | The legacy job fetches before it calls its Action, the same as the fixed job | a fetch inside the Action would put network time inside the transaction | fetch in the Action | both paths keep transactions short and take the same client | 05 |
| D-47 | RedactSecretsProcessor is attached as a channel tap and redacts credential values plus their cookie parts of 8 or more characters | single and daily channels ignore the processors key, and a sentinel inside a cookie string must not leak | processors key, full-value match only | one class covers every channel, the stack inherits it | 08, T-41 |
| D-48 | payload_excerpt is the redacted body cut to 512 bytes on a UTF-8 boundary with invalid bytes scrubbed, on failure outcomes only | a non UTF-8 body made MySQL reject the insert and roll back the refresh | raw cut | hostile bytes never fail a refresh, successes keep no excerpt | 03, 08 |
| D-49 | completed_jobs counts the Profiles RefreshJobCompleted event, which each refresh job dispatches when it ends without a release or failure | Workload may not import Profiles Jobs, so a Queue::after callback cannot tell refresh jobs or their account apart | Queue::after with payload unserialize | the counter works on sync and Redis alike and stays within the FeatureMap | 08, 09 |
| D-50 | The fake scenario pointer moves to workload:fake:active and the run lock takes workload:active | a Redis lock and a cache item with one name share a key | one key for both | the lock and the pointer never collide | 09 |
| D-51 | The workload page defaults use the form keys latency_min_ms and latency_max_ms | the page posts them back to the same rules as workload:run | a nested latency object | one shape for defaults, request and validation | 14 |
| D-52 | @inertiajs/vite is not installed; app.tsx resolves pages with import.meta.glob | the manual Inertia setup needs no plugin and SSR is out of scope | the plugin for automatic page resolution | one dependency fewer, same build | 14, 16 |
| D-53 | Pages use system sans with tabular figures and no web font | font-src is self only and the pages are an operations tool | a self-hosted web font | no font requests, no layout shift | 14 |
| D-54 | The legacy handler sets next_refresh_due_at with the same interval rule as the fixed path | it left the profile due at once, so the every-minute scheduler re-claimed legacy run profiles with the fixed handler mid-run (run 11: 49 fixed successes inside a legacy run) | exclude workload accounts from the scheduler | the incident code also scheduled after its false success, and runs stay isolated without a new FeatureMap edge | 05, 09 |
| D-55 | Store every allowlisted public profile field in one details JSON column, merged per refresh | the task asks for the full profile, and its example response leaves fields out | one column per field, overwrite with null | nothing filters on these fields, and a partial response never erases data | 03, 04, 05 |
| D-56 | The live client uses the FansAPI public profile endpoint with an API key | direct pages hold no data and the direct API refuses unsigned requests | session cookie and copied request signing | one documented dependency, one secret, no revision from the provider | 04 Real adapter |


## Risks

| ID   | Risk | Impact | Mitigation |
| ---- | ---- | ------ | ---------- |
| K-1  | Pest on MySQL needs Docker or a MySQL server for every test run, the pre-push hook and ci:check | slower feedback, hook fails when Docker is down | README says start Docker first. CI has a MySQL service |
| K-2  | Real OnlyFans API details are unknown | adapter may not work as written | everything marked UNVERIFIED, disabled by default |
| K-3  | A release still costs a worker slot briefly | throughput loss under a 429 storm | release delay equals the remaining cooldown |
| K-4  | Lock expiry under clock skew or a long stall | overlap still possible | revision guard makes it harmless |
| K-5  | Queue::fake hides uniqueness bugs | false confidence | T-27 uses the database queue |
| K-6  | Platform terms forbid automated access | legal | compliance rules in 04, adapter off |
| K-7  | Sail 1.72.0 may lack a PHP 8.5 runtime | docker build fails | copy the newest runtime and set the PHP version |
| K-8  | Playwright Chromium inside the image adds size and build time | slow first up | install only Chromium with its deps |
| K-9  | retryUntil 900 s can expire during a long 429 period | profile stays stale until the next schedule | claim released, next due plus 3600 s, alert on exhaustion |
| K-10 | Cache funnel instead of Redis::funnel | behaviour drift from the prompt | same documented semantics, T-37 |
| K-11 | Local workload proves nothing at 50M per day | wrong capacity claims | 13 states it and names the load test |
| K-12 | testing% grant pattern for parallel databases | parallel suite fails to create databases | PRF-1 verifies before anything else |
| K-13 | TypeScript 7 toolchain compatibility | build or Prettier fails | resolved: tsc 7.1 and the build pass in PRF-12, no pin |
