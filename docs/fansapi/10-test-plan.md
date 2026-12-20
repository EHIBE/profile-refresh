# FansAPI Test Plan

- Purpose: every planned test with ID, path, dataset, expectation and covered R-.
- Read before: writing or changing any test for Upstream, Profiles or Workload.
- Owner ticket: each T- names its build ticket in 16-build-plan.md. This doc specifies, it implements nothing.

## Conventions

- Layout per CLAUDE.md: app/Features/<Slice>/Tests/{Feature,Unit}, tests/{Architecture,AccessMatrix,Browser}.
- it('<behaviour>') with function (): void, beforeEach for setup, named datasets of plain values, typed Pest\Laravel functions, never $this->.
- Time: Tests\Support\FrozenClock bound as App\Shared\Core\Clock. Randomness: Random\Randomizer on Mt19937 with seed 2026. No sleeps. Fake upstream latency is 0 under app.env testing.
- HTTP: Http::preventStrayRequests() in every Upstream and Profiles test, Http::fake with tests/Fixtures/upstream/ bodies through UpstreamFixtures::body() (search-docs: Http Client, Preventing Stray Requests).
- Jobs: instantiate and call handle() with withFakeQueueInteractions(), then assertReleased(delay:), assertFailed(), assertNotFailed(), assertDeleted() (search-docs: Queues, Testing Job / Queue Interactions).
- Database: MySQL 9.7 testing database with RefreshDatabase. Parallel runs get testing_test_1 and onward (search-docs: Testing, Parallel Testing and Databases, D-29).
- Cache store array in tests, so locks and funnels run without Redis.
- No login exists, so the guest is the only web actor. 302 to login and 401 rows do not apply. Every page and the trigger still get 403, 404, 422 and 429 rows where they make sense.
- Environment: allowed paths run under app.env testing. Denials run over the dataset non_local_envs: production, staging and an empty string. CSRF tests (T-50) switch app.env to local, because Laravel skips CSRF verification while running unit tests (UNVERIFIED for 13.48, confirmed by T-50 itself). No CSRF exception is configured.

## Command

- Single test: docker compose exec laravel.test php artisan test --compact <Path> --filter='<it text>'
- Same from the host with Docker MySQL on 127.0.0.1:3306: php artisan test --compact <Path> --filter='<it text>'
- Legacy group: docker compose exec laravel.test php artisan test --compact --group=legacy
- Full gate: composer ci:check


## Red then green order

Derived from the First tests column of 16-build-plan.md. One ticket, one row.

| Ticket | Tests written first                                              | State expected                                           |
| ------ | ---------------------------------------------------------------- | -------------------------------------------------------- |
| PRF-1  | T-52, T-57, T-64, T-65                                           | red until compose, Horizon and its gate exist            |
| PRF-2  | T-57, T-71                                                       | red until models, providers and edges exist              |
| PRF-3  | T-51, T-58, T-59, T-70, T-78                                     | red until the client, guard and fake upstream exist      |
| PRF-4  | T-1 to T-5                                                       | green against the legacy path. They assert the bug       |
| PRF-5  | T-6 to T-18, T-61                                                | red until the engines exist                              |
| PRF-6  | T-19 to T-26, T-66                                               | red until RefreshProfileAction and RegisterProfileAction exist |
| PRF-7  | T-27, T-32, T-33, T-35, T-36, T-38, T-39, T-83                   | red until RefreshProfileJob and the timeout config exist |
| PRF-8  | T-34, T-37, T-81                                                 | red until the isolation middleware exist                 |
| PRF-9  | T-28 to T-31, T-76, T-77                                         | red until scheduling exists                              |
| PRF-10 | T-40, T-41, T-62, T-82                                           | red until logging, alerts and the probe exist            |
| PRF-11 | T-42, T-43, T-67, T-79, T-80                                     | red until the workload and report exist                  |
| PRF-12 | T-44 to T-50, T-56, T-60, T-68, T-69, T-72, T-73                 | red until pages, abilities and limiters exist            |
| PRF-13 | T-53 to T-55                                                     | red until the browser tests pass against the pages      |
| PRF-14 | T-63 (manual)                                                    | run by hand                                              |

- T-74 (refusals) and T-75 (rollbacks) are datasets. Every ticket that adds an Action adds its rows to both in the same commit as the Action's first test.
- T-1 to T-5 stay in the suite after the fix, tagged ->group('legacy'). They prove the before run is still reproducible on demand.
- Each red test is committed before the code that turns it green, in its own commit.

## Legacy reproduction

Path app/Features/Profiles/Tests/Feature/Actions/LegacyRefreshProfileActionTest.php, ->group('legacy'). Start state for each: madison420ivy likes 120000 revision 10 unless noted.

| ID  | it()                                                     | Input                                              | Expected                                                           | R-   |
| --- | -------------------------------------------------------- | -------------------------------------------------- | ------------------------------------------------------------------ | ---- |
| T-1 | stores old format likes and reports success              | old_format_rev10.json on a never-succeeded profile | likes 120000, revision 10, attempt success, completed jobs plus 1  | R-15 |
| T-2 | stores zero for the new format and still reports success | new_format_rev11.json                              | likes 0, revision 11, attempt corrupted, completed jobs plus 1     | R-15 |
| T-3 | stores zero for a bare 429 and still reports success     | 429, no Retry-After                                | likes 0, attempt corrupted http_status 429, completed jobs plus 1  | R-15 |
| T-4 | stores zero for an empty 500 and still reports success   | empty_body.txt with 500                            | likes 0, attempt corrupted http_status 500, completed jobs plus 1  | R-15 |
| T-5 | lets revision 10 overwrite revision 11                   | start 121000 rev 11, then old_format_rev10.json    | likes 120000, revision 10, attempt corrupted, completed jobs plus 1 | R-15 |

- "Reports success" means the handler returns success and the job completes. The attempt row records the truth (success or corrupted), which is the point of D-33.
- Completed jobs is asserted through LegacyRefreshProfileJob handle() finishing with assertNotFailed() and no release.
- T-3 and T-4 also assert three upstream requests were sent (Http::assertSentCount(3)), pinning the hidden retries of C-3.
- PRF-4 lands these tests asserting stored likes, revision and completion only. The attempt outcome assertions are added in PRF-5, when the engines that classify the truth exist.

## Parser engine

Path app/Features/Upstream/Tests/Unit/ParseProfilePayloadEngineTest.php. Requested username madison420ivy.

| ID   | it()                                          | Dataset or input                                                             | Expected                         | R-   |
| ---- | --------------------------------------------- | ---------------------------------------------------------------------------- | -------------------------------- | ---- |
| T-6  | parses the old format                         | old_format_rev10.json                                                        | likes 120000, revision 10        | R-2  |
| T-7  | parses the new format                         | new_format_rev11.json                                                        | likes 121000, revision 11        | R-2  |
| T-8  | accepts zero likes                            | zero_likes.json                                                              | likes 0, revision 12             | R-2  |
| T-9  | accepts equal likes in both locations         | likes 121000 and profile.likes 121000, revision 12                           | likes 121000                     | R-2  |
| T-10 | rejects bad likes                             | dataset likes_rejections: missing, null, negative -5, float 121000.5, string "121000", boolean true, conflict 120000 vs 121000, 9223372036854775808 | the matching ParseFailureEnum value | R-3 |
| T-11 | rejects an oversized body                     | oversized.json, 65537 bytes                                                  | body_too_large                   | R-3, R-16 |
| T-12 | rejects a top-level JSON list                 | [1,2,3]                                                                      | not_object                       | R-3  |
| T-13 | rejects a missing revision                    | dataset revision_missing: absent, null                                       | revision_missing                 | R-3  |
| T-14 | rejects a non-positive revision               | dataset revision_not_positive: 0, -1                                         | revision_not_positive            | R-3  |
| T-15 | rejects a non-integer revision                | dataset revision_not_integer: "11", 11.0, true                               | revision_not_integer             | R-3  |
| T-16 | rejects a body that is not JSON               | dataset not_json: not_json.txt, empty string                                 | not_json                         | R-3  |
| T-18 | rejects a username that does not match        | username other-handle                                                        | username_mismatch                | R-3  |

Path app/Features/Upstream/Tests/Unit/ClassifyUpstreamResponseEngineTest.php

| ID   | it()                                    | Dataset                                                             | Expected                        | R-  |
| ---- | --------------------------------------- | ------------------------------------------------------------------- | ------------------------------- | --- |
| T-17 | classifies each status and failure      | dataset classify_cases: every row of 05 Outcome classification      | the listed UpstreamOutcomeEnum  | R-9 |

Path app/Features/Profiles/Tests/Unit/BackoffEngineTest.php

| ID   | it()                                    | Dataset                                                              | Expected                      | R-  |
| ---- | --------------------------------------- | -------------------------------------------------------------------- | ----------------------------- | --- |
| T-61 | computes bounded full jitter delays     | dataset backoff_cases: roll 0, 500000, 1000000 for prior_count 0 to 8, each class, Retry-After 30 and 301 | delay within 1 to the cap, Retry-After honoured only from 1 to 300 | R-9 |


## Refresh Action

Path app/Features/Profiles/Tests/Feature/Actions/RefreshProfileActionTest.php. Start state madison420ivy likes 120000 revision 10, last_succeeded_at T0.

| ID   | it()                                                       | Input                                                                      | Expected                                                                          | R-       |
| ---- | ---------------------------------------------------------- | -------------------------------------------------------------------------- | --------------------------------------------------------------------------------- | -------- |
| T-19 | applies the new format with a higher revision              | new_format_rev11.json                                                      | likes 121000, revision 11, last_succeeded_at now, attempt success                 | R-1      |
| T-20 | keeps stored data on every failure                         | dataset refresh_failures: 429, 500 empty, timeout, missing_likes.json, 404 | likes 120000, revision 10, last_succeeded_at T0, last_failed_at now, last_failure_code from 03 FailureCodeEnum or ParseFailureEnum, attempt with the outcome | R-3, R-6 |
| T-21 | records stale and keeps the newer revision                 | start 121000 rev 11, then old_format_rev10.json                            | likes 121000, revision 11, attempt stale                                          | R-4      |
| T-22 | records a duplicate for an equal revision                  | old_format_rev10.json                                                      | row unchanged except last_attempted_at and next_refresh_due_at, attempt duplicate | R-4      |
| T-23 | rolls back the profile write when the attempt insert fails | new_format_rev11.json, ProfileRefreshAttempt creating listener throws      | likes 120000, revision 10, no attempt row, exception surfaced                     | R-6      |
| T-24 | refuses user and guest actors                              | dataset refused_actors: ActorData::user(1), ActorData::guest()             | ForbiddenException through Tests\Support\Thrown, no write                         | R-4      |

- T-20 also asserts ProfileRefreshFailed is dispatched after commit with Event::fake([ProfileRefreshFailed::class]).
- Refusals for the other system-only Actions live in T-74, so each ticket can add its rows without touching this file.

## Duplicates

| ID   | Path                                                                   | it()                                              | Expected                                               | R-  |
| ---- | ---------------------------------------------------------------------- | ------------------------------------------------- | ------------------------------------------------------ | --- |
| T-25 | app/Features/Profiles/Tests/Feature/Actions/RegisterProfileActionTest.php | registers the same username twice as one row   | one profiles row, same id returned twice               | R-5 |
| T-26 | same file                                                              | returns the existing row on a unique violation    | pre-existing Madison420Ivy row, register madison420ivy returns that id, no exception | R-5 |
| T-27 | app/Features/Profiles/Tests/Feature/Jobs/RefreshProfileJobUniquenessTest.php | queues one job when dispatched twice        | database queue connection, two dispatches, one jobs row | R-5 |

## Scheduling

| ID   | Path                                                                   | it()                                              | Dataset or input                                    | Expected                       | R-  |
| ---- | ---------------------------------------------------------------------- | ------------------------------------------------- | --------------------------------------------------- | ------------------------------ | --- |
| T-28 | app/Features/Profiles/Tests/Unit/RefreshIntervalEngineTest.php         | picks the interval from likes                     | dataset intervals: 100001 gives 86400, 100000 gives 259200, 0 gives 259200, null gives due now | as listed | R-7 |
| T-29 | app/Features/Profiles/Tests/Feature/Actions/ClaimDueProfilesActionTest.php | dispatches only due unclaimed profiles        | one due, one pending, one not due                   | one job, for the due profile   | R-8 |
| T-30 | same file                                                              | dispatches nothing on a second run                | run twice with no time change                       | second run claims 0, dispatches 0 | R-8 |
| T-31 | same file                                                              | reclaims a stale claim after 1800 seconds         | pending since now minus 1800 and minus 1799         | only the 1800 s claim is reclaimed | R-8 |


## Queue behaviour

Path app/Features/Profiles/Tests/Feature/Jobs/RefreshProfileJobTest.php unless noted.

| ID   | it()                                                            | Input                                                            | Expected                                                                                   | R-   |
| ---- | --------------------------------------------------------------- | ---------------------------------------------------------------- | ------------------------------------------------------------------------------------------ | ---- |
| T-32 | releases a 429 inside the jitter bounds                         | 429 bare, seed 2026                                              | assertReleased with delay from 1 to 5 on the first 429                                     | R-9  |
| T-33 | honours Retry-After on a 429                                    | 429 Retry-After 30                                               | released with delay from 30 to 35                                                          | R-9  |
| T-34 | cools the account on a 429 and skips the upstream for its siblings | a 429 for account A, then jobs for A and B                    | cooldown key set with the release delay as TTL. A: Http::assertNothingSent for its URL, released, attempt cooldown_skipped. B: success | R-10 |
| T-35 | retries 5xx and timeouts until the budget then fails            | dataset transient: 500 empty, 503, connect timeout, each 6 times | releases 5 times, 6th assertFailed, profile last_failure_code retry_exhausted, claim released | R-9 |
| T-36 | fails malformed and permanent responses without retry           | dataset terminal: missing_likes.json, 404, 410, 401, 403         | assertNotFailed, no release (assertNotReleased is UNVERIFIED, fallback: one attempt row), terminal state, next due now plus 3600 | R-9 |
| T-37 | caps concurrent jobs per account                                | two funnel slots held for account A, third A job, one B job      | A job released with delay 1 to 5, no attempt row. B job success                            | R-10 |
| T-62 | raises an alert only for malformed and exhausted failures       | app/Features/Profiles/Tests/Feature/Listeners/RaiseRefreshAlertListenerTest.php, dataset alert_cases | refresh.alert line for malformed and retry_exhausted, none for not_found | R-13 |
| T-83 | sets retryUntil from the claim time                             | app/Features/Profiles/Tests/Feature/Jobs/RefreshProfileJobRetryUntilTest.php, FrozenClock at T0, database queue | the queued payload retryUntil equals T0 plus 900 | R-9 |

## Config, replay, logging, workload

| ID   | Path                                                                     | it()                                                 | Expected                                                                                          | R-         |
| ---- | ------------------------------------------------------------------------ | ---------------------------------------------------- | ------------------------------------------------------------------------------------------------- | ---------- |
| T-38 | tests/Unit/TimeoutChainTest.php                                          | keeps the timeout chain ordered for every supervisor | I-1 to I-6 hold for each supervisor in each horizon.environments entry                            | R-12       |
| T-39 | app/Features/Profiles/Tests/Feature/Jobs/RefreshProfileJobReplayTest.php | changes nothing when a committed job runs again      | run job, commit, run identical job: one profile row, likes 121000 rev 11 unchanged, second attempt duplicate | R-11, R-1 |
| T-40 | app/Features/Profiles/Tests/Feature/Jobs/RefreshLogContextTest.php       | puts every context key on every refresh line         | Log::listen capture, every line has the 11 keys of 08 Log schema                                  | R-13, R-16 |
| T-41 | same file                                                                | never logs a secret on any channel                   | sentinels in cookie, signing and token config, also embedded in longer strings, never appear in the refresh log, the default log or failed_jobs.exception after a 401, an unexpected exception and a failed job | R-13 |
| T-42 | app/Features/Workload/Tests/Feature/Actions/StartWorkloadActionTest.php  | produces the same counts for the same seed           | two runs, seed 2026, N 4, M 2, W 0, sync queue: identical M-1, M-4, M-5                           | R-14, R-15 |
| T-43 | app/Features/Workload/Tests/Feature/Console/RunWorkloadCommandTest.php   | rejects options outside their range                  | dataset bad_options: busy-jobs 0, latency-max below latency-min, mode other. Non-zero exit, field named | R-15 |

- T-39 proves the write path is idempotent. It does not prove real SIGKILL timing, reservation expiry, lock expiry under clock skew or Redis failover. T-63 covers the SIGKILL case by hand.

## HTTP

| ID   | Path                                                                       | it()                                                     | Expected                                                                                     | R-   |
| ---- | -------------------------------------------------------------------------- | -------------------------------------------------------- | -------------------------------------------------------------------------------------------- | ---- |
| T-44 | app/Features/Profiles/Tests/Feature/Http/ListProfilesControllerTest.php    | renders the index with exact props and search            | 200, component Profiles/Index, props shape in 14, q madison returns 1 row, q of 101 chars is 422 | R-19 |
| T-45 | app/Features/Profiles/Tests/Feature/Http/ShowProfileControllerTest.php     | renders one profile and 404s unknown ids                 | 200 with props shape in 14, 404 for id 999999, 404 for a non-numeric id                       | R-19 |
| T-46 | app/Features/Workload/Tests/Feature/Http/ShowWorkloadControllerTest.php    | renders the workload page with counters                  | 200, component Workload/Show, props shape in 14                                               | R-19 |
| T-47 | app/Features/Workload/Tests/Feature/Http/StartWorkloadControllerTest.php   | refuses the trigger and pages outside local and testing  | dataset non_local_envs: every page and the trigger return 403, workload.trigger_denied logged | R-19 |
| T-48 | same file                                                                  | rejects bad trigger input                                | 422 with errors for the bad_options dataset                                                   | R-19 |
| T-49 | same file                                                                  | rate limits the trigger                                  | 6th POST within a minute is 429                                                               | R-19 |
| T-50 | same file                                                                  | requires a CSRF token                                    | app.env local: POST without token is 419. POST with a valid token and a cross-site Origin is 419 if the framework checks Origin, UNVERIFIED | R-19 |
| T-51 | app/Features/Workload/Tests/Feature/Http/ShowFakeProfileControllerTest.php | serves the fake only in local and testing                | testing: 200 new format. Username x:y or 65 characters: 404 and no cache write. No active run: no counter changes. production boot: route not registered | R-19 |
| T-52 | tests/Feature/HorizonGateTest.php                                          | hides Horizon outside local                              | dataset non_local_envs: guest GET /horizon is 403                                             | R-19 |

## Browser

Paths in tests/Browser. Each asserts assertNoJavaScriptErrors, assertNoConsoleLogs and repeats at a 375 by 812 mobile viewport.

| ID   | Path                                    | it()                              | Expected                                              | R-   |
| ---- | --------------------------------------- | --------------------------------- | ----------------------------------------------------- | ---- |
| T-53 | tests/Browser/ProfilesIndexPageTest.php | lists and searches profiles       | madison420ivy row with a status badge, search narrows | R-19 |
| T-54 | tests/Browser/ProfileDetailPageTest.php | shows the attempt timeline        | newest attempt first, outcome labels visible          | R-19 |
| T-55 | tests/Browser/WorkloadPageTest.php      | starts a run and updates counters | trigger button, counters change on poll               | R-19 |

## Access, architecture, upstream client, search

| ID   | Path                                                                  | it() or check                                   | Expected                                                         | R-   |
| ---- | --------------------------------------------------------------------- | ----------------------------------------------- | ---------------------------------------------------------------- | ---- |
| T-56 | tests/AccessMatrix/AccessMatrix.php rows and AccessMatrixCoverageTest | one row per new ability and per feature route   | ProtectedSurface counts every named route registered by an app/Features provider, whatever its middleware. ACTORS gains system. Rows state allowed actors for local and non-local. A probe guest route named probe.guest.show without a row is reported missing | R-20 |
| T-57 | tests/Architecture                                                    | FeatureMap edges, providers listed, conventions | StructureTest, FeatureIsolationTest, ConventionTest, RawSqlTest green with the 02 edges | R-20 |
| T-58 | app/Features/Upstream/Tests/Feature/HttpUpstreamProfileClientTest.php | refuses unsafe requests and sets timeouts       | dataset unsafe: host not allowlisted, username ../x, username with a space, ., .., a..b, -a, abc with a trailing newline, 302 response. InvalidUsernameException or UpstreamHostNotAllowedException with Http::assertNothingSent, or Malformed for the 302. assertSent shows connect 3 and total 10 | R-22 |
| T-59 | app/Features/Upstream/Tests/Feature/OnlyFansProfileClientTest.php     | refuses to run while disabled or off the guard  | disabled: UpstreamDisabledException. Enabled with an http or unlisted base URL: UpstreamHostNotAllowedException. Both with Http::assertNothingSent | R-22 |
| T-60 | app/Features/Profiles/Tests/Feature/Queries/ProfileListQueryTest.php  | searches username and display name only         | toSearchableArray keys exactly username, display_name. Search by likes value returns nothing | R-19 |
| T-63 | docs/fansapi/09-workload.md Chaos script, run by hand                  | recovers after Horizon is killed mid-burst      | no profile holds an older revision, duplicates recorded          | R-11 |

- T-63 is the only manual test. It is listed so R-11 has evidence beyond T-39.
- Gates that must stay green: composer ci:check, including Architecture, AccessMatrix and Browser suites. No PHPStan baseline, no skipped tests.
## Security and coverage additions

Added after the prf-reviewer and prf-security passes on the docs.

| ID   | Path                                                                        | it()                                                         | Expected                                                                                   | R- or AB-   |
| ---- | --------------------------------------------------------------------------- | ------------------------------------------------------------ | ------------------------------------------------------------------------------------------ | ----------- |
| T-64 | tests/Unit/ComposeFileTest.php                                              | binds published ports to localhost and hides Redis           | every ports entry in compose.yaml starts with 127.0.0.1:, redis has no ports entry, redis command has --requirepass | R-20, AB-10 |
| T-65 | tests/Feature/HorizonGateTest.php                                           | decides Horizon access only through the gate                 | app.env local with viewHorizon denying: GET /horizon is 403                                | R-19, AB-11 |
| T-66 | tests/Unit/ActorDataTest.php                                                | keeps guest and system apart                                 | guest() is not system, not equal to system(), kind Guest                                    | R-4         |
| T-67 | app/Features/Workload/Tests/Feature/Actions/StartWorkloadActionTest.php     | scopes the run mode and refuses real upstreams               | a legacy run leaves a non-run profile on the fixed path. upstream.driver onlyfans: WorkloadDisabledException, Http::assertNothingSent | R-15, AB-12 |
| T-68 | tests/Feature/CspNonceTest.php                                              | keeps one CSP nonce per response                             | nonce in the Content-Security-Policy header equals the nonce on every script tag of the Inertia root page. app.env production with a hot file: no dev origin in the header | R-19 |
| T-69 | app/Features/Profiles/Tests/Feature/Http/ShowProfileControllerTest.php      | escapes upstream text in the page object                     | display_name with a closing script tag and a meta refresh: the raw body never contains that substring | R-19, AB-9 |
| T-70 | app/Features/Upstream/Tests/Feature/GuardedUpstreamRequestTest.php          | reads at most the cap from a huge stream                     | counting 10 MB stream: at most 65537 bytes read, outcome body_too_large, peak memory delta under 1 MB. Content-Length 10 MB: refused before reading | R-3, R-16, AB-4 |
| T-71 | tests/Architecture/HygieneTest.php and app/Features/*/Tests/Unit/FillableTest.php | allows only the documented mass assignment              | no $guarded, unguard or ->all() in app/Features. getFillable() per model equals 03        | 18 A05      |
| T-72 | app/Features/Workload/Tests/Feature/Http/ShowWorkloadControllerTest.php     | rate limits page reads                                       | 61st GET to /workload within a minute is 429                                               | R-19        |
| T-73 | same file                                                                   | never writes on a poll                                       | a partial reload of active creates no workload_samples row                                 | R-19        |
| T-74 | app/Features/*/Tests/Feature/Actions/RefusalsTest.php                       | refuses every actor without the ability                      | dataset per slice: user and guest for every system-only Action, every actor for workload Actions under non_local_envs. ForbiddenException or WorkloadDisabledException, no write | R-4, 18 A01 |
| T-75 | app/Features/*/Tests/Feature/Actions/RollbacksTest.php                      | leaves no partial write when an Action fails                 | dataset: ClaimDueProfilesAction claim failure dispatches nothing, RegisterProfileAction and CreateCustomerAccountAction leave no row, FinalizeFailedRefreshAction keeps the claim | R-6 |
| T-76 | app/Features/Profiles/Tests/Feature/Actions/ClaimDueProfilesActionTest.php  | claims only allowlisted accounts                             | allowlist [A]: profiles of B stay unclaimed                                                | R-8         |
| T-77 | app/Features/Profiles/Tests/Feature/Actions/ClaimDueProfilesActionTest.php  | routes heavy accounts when the heavy queue is on             | heavy_queue_enabled true: is_heavy job on refresh-heavy. false: on refresh                 | R-10        |
| T-78 | app/Features/Workload/Tests/Unit/FakeProfileEngineTest.php                  | builds the same payload for the same seed                    | dataset seeds: same input, same likes and body. Different seed, different likes            | R-15        |
| T-79 | app/Features/Profiles/Tests/Feature/Queries/EloquentRefreshMetricsQueryTest.php | returns attempt counts and per-profile state             | factories with known outcomes: exact counts by outcome and status, likes, revision and pending per profile | R-14 |
| T-80 | app/Features/Workload/Tests/Feature/Console/WorkloadReportCommandTest.php   | prints M-1 to M-5 for both modes                             | two finished runs from factories: table rows M-1 to M-5 per run, --json keys exact         | R-14        |
| T-81 | app/Features/Profiles/Tests/Feature/Console/CooldownAccountCommandTest.php  | cools an account by hand                                     | profiles:cooldown 7 600: key upstream:cooldown:7 with TTL 600. 0 or negative seconds: non-zero exit | R-10 |
| T-82 | app/Features/Upstream/Tests/Feature/Console/ProbeUpstreamCommandTest.php    | prints the classification and never the body                 | output holds status, outcome, failure code, bytes and sha256, never a body fragment. Driver onlyfans disabled: non-zero exit | R-22 |
