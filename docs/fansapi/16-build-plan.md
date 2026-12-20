# FansAPI Build Plan

- Purpose: the ordered build tickets after this docs ticket, each with scope, R-, T- to write first and planned commits.
- Read before: starting any build ticket. Then load the docs the ticket names.
- Owner ticket: PRF-0 writes the plan. PRF-1 to PRF-15 execute it, one at a time, in order.

## Ordering rules

- Order is the one the docs prompt fixes. Within it, every data retrieval ticket (70 percent) lands before the logging and workload tickets (15 percent).
- Each ticket: write the T- listed as first, commit it red (or green for the legacy tests), then the code, one class or file per commit, then the gate.
- composer ci:check passes at the end of every ticket. Packages are installed only after approval, one package per commit.
- A ticket that needs a FeatureMap edge, a package or a shared kernel change stops and asks first.
- T-74 (refusals) and T-75 (rollbacks) are shared datasets. The ticket that adds an Action adds its rows.

| Ticket | Title                                | R-                     | First tests                    |
| ------ | ------------------------------------ | ---------------------- | ------------------------------ |
| PRF-1  | Docker and dependencies              | R-20                   | T-52, T-64, T-65               |
| PRF-2  | Data model                           | R-5, R-6               | T-57, T-71                     |
| PRF-3  | Fixtures, upstream client, fake upstream | R-1, R-22          | T-51, T-58, T-59, T-70, T-78   |
| PRF-4  | Legacy handler with red tests        | R-15                   | T-1 to T-5                     |
| PRF-5  | Parser, classifier and backoff engines | R-2, R-3, R-9        | T-6 to T-18, T-61              |
| PRF-6  | Refresh and register Actions         | R-1, R-3 to R-6        | T-19 to T-26, T-66             |
| PRF-7  | Job, retries, timeout chain          | R-9, R-11, R-12        | T-27, T-32, T-33, T-35, T-36, T-38, T-39, T-83 |
| PRF-8  | Account isolation                    | R-10                   | T-34, T-37, T-81               |
| PRF-9  | Scheduling                           | R-7, R-8, R-10         | T-28 to T-31, T-76, T-77       |
| PRF-10 | Logging and alerts                   | R-13, R-16, R-22       | T-40, T-41, T-62, T-82         |
| PRF-11 | Workload and report                  | R-14, R-15             | T-42, T-43, T-67, T-79, T-80   |
| PRF-12 | Inertia UI                           | R-19, R-20             | T-44 to T-50, T-56, T-60, T-68, T-69, T-72, T-73 |
| PRF-13 | Browser tests                        | R-19                   | T-53 to T-55                   |
| PRF-14 | Results and README fill              | R-14, R-15, R-23       | T-63 (manual)                  |
| PRF-15 | Submission zip                       | R-21                   | 19 checklist                   |


## PRF-1 Docker and dependencies

- Scope: approve and install laravel/sail (dev), laravel/horizon, laravel/scout. php artisan sail:publish into docker/. compose.yaml per 15. docker/mysql/create-testing-database.sql. Playwright Chromium in the image. Every published port bound to 127.0.0.1, Redis unpublished with requirepass (D-37). docker/8.5/php.ini with zend.exception_ignore_args On. phpunit.xml to MySQL. CI tests.yml MySQL service. horizon:install, HorizonServiceProvider with the local shortcut removed so only the viewHorizon gate decides (AB-11). .ai/guidelines/testing.md SQLite rule to MySQL, then boost:update.
- Docs: 15, 17 D-2 to D-4, D-29, D-30.
- Planned commits: T-52, T-64, T-65 first, then one per package install, compose.yaml, the SQL file, php.ini, phpunit.xml, tests.yml, Horizon publish, Horizon gate, guideline change with regenerated files, README quick start check.

## PRF-2 Data model

- Scope: three migrations (customer_accounts, profiles, profile_refresh_attempts), CustomerAccount, Profile, ProfileRefreshAttempt, their factories with states, ProfilesSeeder, feature providers UpstreamFeatureProvider, ProfilesFeatureProvider, WorkloadFeatureProvider in bootstrap/providers.php, FeatureMap edges from 02 after approval.
- Docs: 03, 02 FeatureMap edges.
- Planned commits: T-57 and T-71 first, then one per migration, one per model, one per factory, the seeder, one per provider, the FeatureMap change. The workload tables and models land in PRF-11 with their first user.

## PRF-3 Fixtures, upstream client, fake upstream

- Scope: the 11 fixture files in tests/Fixtures/upstream/, tests/Support/UpstreamFixtures, UpstreamProfileClient contract, UpstreamResponseData, the Upstream enums and exceptions, Support/GuardedUpstreamRequest, HttpUpstreamProfileClient, OnlyFansProfileClient, config/upstream.php, .env.example placeholders, ShowFakeProfileController, RenderFakeProfileAction, FakeProfileEngine, FakeProfileInput, FakeProfileResult, FakeScenarioData, FakeScenarioStore, WorkloadAccess, WorkloadPolicy and WorkloadAuthorizer with workload.fake, fake route gated to local and testing with the D-35 constraint.
- Docs: 04, 18 A01 and A05.
- Planned commits: T-51, T-58, T-59, T-70, T-78 first, then one per fixture group (valid, likes rejections, body rejections), helper, each class, config, env placeholders, route.


## PRF-4 Legacy handler with red tests

- Scope: LegacyRefreshProfileJob, LegacyRefreshProfileAction, Support/LegacyLikesHandler, config/refresh.php with handler legacy or fixed (default fixed).
- Docs: 05 Legacy path, 01 Legacy handler behaviour.
- Planned commits: T-1 to T-5 first, then each class.
- T-1 to T-5 in PRF-4 assert the stored likes, revision and job completion only. The attempt outcome assertions (success or corrupted) are added in PRF-5, once the engines that classify the truth exist.

## PRF-5 Parser, classifier and backoff engines

- Scope: ParseProfilePayloadEngine, ClassifyUpstreamResponseEngine, BackoffEngine, ParsePayloadInput, ParsedPayloadData, ClassifyResponseInput, ClassificationResultData, BackoffInput, BackoffResult, ParseFailureEnum, FailureCodeEnum.
- Docs: 05 Parser rules, 05 Outcome classification, 06 BackoffEngine.
- Planned commits: T-6 to T-18 by dataset group, T-61, then each engine and DTO.

## PRF-6 Refresh and register Actions

- Scope: RegisterProfileAction, CreateCustomerAccountAction, RefreshProfileAction, ProfilesAuthorizer, ProfilesAccess, ProfilesPolicy, RefreshOutcomeEnum, ProfileRefreshSucceeded, ProfileRefreshFailed, the DTOs RefreshProfileData, RefreshResultData, ProfileData, RegisterProfileData, CreateCustomerAccountData, AttemptData. ActorData::guest() and ActorKindEnum (shared kernel change, needs approval, D-38), because T-24 refuses a guest.
- Docs: 05 Revision guard, 05 Transaction boundaries, 05 State transitions.
- Planned commits: T-19 to T-26 and T-66 first, plus the T-74 and T-75 rows for these Actions, then each class.

## PRF-7 Job, retries, timeout chain

- Scope: RefreshProfileJob with retryUntil, maxExceptions, $timeout, uniqueId, uniqueFor, uniqueVia, tags, failed(), FinalizeFailedRefreshAction, WithoutOverlapping middleware, config/queue.php retry_after 40, config/horizon.php supervisors, injected Random\Randomizer binding, tests/Unit/TimeoutChainTest.
- Docs: 06.
- Planned commits: T-27, T-32, T-33, T-35, T-36, T-38, T-39, T-83 first, then the job, the Action, each config change, the Randomizer binding.


## PRF-8 Account isolation

- Scope: AccountCooldownGate, AccountConcurrencyFunnel, RecordCooldownSkipAction, CooldownAccountAction, Profiles/Console/CooldownAccountCommand as profiles:cooldown, profiles.manage ability.
- Docs: 06 Account isolation, 12 First 15 minutes.
- Planned commits: T-34, T-37, T-81 first, then each middleware, each Action, the command.

## PRF-9 Scheduling

- Scope: RefreshIntervalEngine, DueProfilesQuery, StaleClaimsQuery, DueProfileChunkData, ClaimProfilesData, ClaimResultData, ClaimDueProfilesAction, DispatchDueProfilesCommand, schedule registration, refresh.account_allowlist injected from the provider, optional refresh-heavy routing with refresh.heavy_queue_enabled and supervisor-heavy.
- Docs: 07.
- Planned commits: T-28 to T-31, T-76, T-77 first, then each class, the schedule entry, the allowlist config, the heavy routing.

## PRF-10 Logging and alerts

- Scope: refresh channel in config/logging.php, App\Shared\Logging\RedactSecretsProcessor (new app/Shared/Logging folder, needs approval as a new shared folder), RefreshLogContext, RaiseRefreshAlertListener, ProbeUpstreamAction, ProbeResultData, UpstreamAccess, UpstreamPolicy, UpstreamAuthorizer with upstream.probe, Upstream/Console/ProbeUpstreamCommand as upstream:probe.
- Docs: 08, 12 First 15 minutes.
- Planned commits: T-40, T-41, T-62, T-82 first, then the channel, the processor, the middleware, the listener, the probe Action, the command.

## PRF-11 Workload and report

- Scope: the workload_runs and workload_samples migrations, WorkloadRun, WorkloadSample and their factories, workload.run on WorkloadAccess, StartWorkloadAction, SampleWorkloadAction, SampleWorkloadJob, BuildWorkloadReportAction, WorkloadDisabledException, WorkloadAlreadyRunningException, Contracts/RefreshMetricsQuery with EloquentRefreshMetricsQuery, RunWorkloadCommand, WorkloadReportCommand, StartWorkloadData, WorkloadReportData, Queue::after completed counter, RequestSending upstream call counter, config/workload.php.
- Docs: 09, 08 Metrics.
- Planned commits: T-42, T-43, T-67, T-79, T-80 first, then each migration, model and factory, each class, the counters, the config.


## PRF-12 Inertia UI

- Scope: approve and install the packages in 14 Packages to approve. App\Shared\Http\Middleware\HandleInertiaRequests, resources/views/app.blade.php, resources/js/app.tsx, three pages, StatusBadge, AttemptTimeline, resources/js/types/fansapi.ts, ListProfilesController, ShowProfileController, ShowWorkloadController, StartWorkloadController, ListProfilesAction, ShowProfileAction, ShowWorkloadAction, ListProfilesRequest, StartWorkloadRequest, ProfileListQuery, ProfileDetailQuery, Scout Searchable on Profile, profiles.view and workload.view abilities, prf-workload and prf-pages limiters, AccessMatrix rows and the ProtectedSurface change for guest routes, guideline changes from 14 (needs approval).
- Docs: 14, 02 Routes, 18 A01 and A07.
- Planned commits: T-44 to T-50, T-56, T-60, T-68, T-69, T-72, T-73 first, then one package per commit, each class, each page, each guideline edit.

## PRF-13 Browser tests

- Scope: tests/Browser/ProfilesIndexPageTest.php, ProfileDetailPageTest.php, WorkloadPageTest.php, the dangerouslySetInnerHTML grep check.
- Docs: 14 Browser tests, 10 Browser.
- Planned commits: one per test file, the grep check.

## PRF-14 Results and README fill

- Scope: run the legacy and fixed workloads with defaults, fill 09 Results, 11 Impact and Results, README before and after, time spent from git log timestamps, AI.md incorrect suggestions from real events only, run T-63 by hand.
- Docs: 09, 11, README.md, AI.md.
- Planned commits: one per filled table.

## PRF-15 Submission zip

- Scope: 19 checklist, composer audit, npm audit --omit=dev, the git archive command, the final verification.
- Docs: 19.
- Planned commits: none unless the checklist finds a fix. The zip is not committed.


## Planned names register

Every class, file, config key and command named in the docs that does not exist today. A name missing from this list is a doc bug.

| Kind      | Names                                                                                                       | Ticket  |
| --------- | ----------------------------------------------------------------------------------------------------------- | ------- |
| Commands  | profiles:dispatch-due, profiles:cooldown, upstream:probe, workload:run, workload:report                     | PRF-8 to PRF-11 |
| Abilities | profiles.refresh, profiles.manage, profiles.view, upstream.probe, workload.fake, workload.run, workload.view | PRF-3, PRF-6, PRF-8, PRF-10 to PRF-12 |
| Cache keys | upstream:cooldown:{account_id}, upstream:funnel:{account_id}, workload:fake:{run_id}:*, workload:active     | PRF-3, PRF-8, PRF-11 |
| Env keys  | UPSTREAM_*, ONLYFANS_*, REFRESH_HANDLER, REFRESH_ACCOUNT_ALLOWLIST, REDIS_PASSWORD, FORWARD_DB_PORT, APP_PORT, VITE_PORT | PRF-1, PRF-3, PRF-9 |
| Log       | refresh channel in config/logging.php                                                                       | PRF-10  |
| Config    | upstream.driver, upstream.base_url, upstream.allowed_hosts, upstream.onlyfans.*, refresh.handler, refresh.account_allowlist, refresh.heavy_queue_enabled, refresh.body_max_bytes, workload.* | PRF-3, PRF-4, PRF-8, PRF-9, PRF-11 |
| Limiter   | prf-workload and prf-pages on App\Shared\Http\RateLimiters                                                  | PRF-12  |
| Shared    | App\Shared\Logging\RedactSecretsProcessor, App\Shared\Http\Middleware\HandleInertiaRequests, ActorData::guest(), ActorKindEnum | PRF-6, PRF-10, PRF-12 |
| Support   | tests/Support/UpstreamFixtures, StaleClaimsQuery                                                            | PRF-3, PRF-9 |
| Files     | compose.yaml, docker/, docker/8.5/php.ini, docker/mysql/create-testing-database.sql, config/upstream.php, config/refresh.php, config/workload.php, resources/views/app.blade.php, resources/js/app.tsx, resources/js/types/fansapi.ts, three page files, StatusBadge, AttemptTimeline | PRF-1, PRF-3, PRF-4, PRF-11, PRF-12 |
| Tests     | T-64 to T-83 test files named in 10 Security and coverage additions                                         | per 10 Red then green order |
| Slices    | every class in 02 Layer table                                                                               | PRF-2 to PRF-12 |
