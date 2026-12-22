# Project State

## State

- PRF-0 done: Laravel 13 on PHP 8.5 hardened into a vertical-slice modular monolith. Features: Accounts (User model), Home (welcome page). Shared kernel: Clock, problem+json errors, ActorData, RequiresAbility, route groups, rate limiters, request ids, security headers with a CSP nonce, SnakeCaseVariableRule. Gates: Architecture and AccessMatrix suites, PHPStan max, Rector, Pint, Prettier, husky commit-msg, pre-commit and pre-push hooks, CI workflow.
- PRF-0 docs done: the FansAPI profile-fetch docs set in docs/fansapi/ (00-index to 20-interview-prep), README.md and AI.md. Docs only, no code.
- PRF-1 done: Docker Compose stack (init, laravel.test, horizon, scheduler, mysql 9.7, redis with requirepass), ports on 127.0.0.1, Pest on MySQL with testing% grants, Horizon gate local only. A fresh clone comes up with docker compose up alone. phpunit.xml leaves DB_PORT unset, so host Pest takes it from .env (3307 when a host MySQL owns 3306).
- PRF-2 done: Profiles models, migrations, factories with states, idempotent ProfilesSeeder (madison420ivy plus 8 demo profiles), FeatureMap edges Upstream, Profiles to Upstream, Workload to Profiles.
- PRF-3 done: 11 upstream fixtures, UpstreamFixtures helper, GuardedUpstreamRequest (allowlist, timeouts, no redirects, 64 KiB cap), HTTP and disabled OnlyFans clients, Workload fake upstream (engine, scenario store, workload.fake, route without web middleware). ActorKindEnum and ActorData::guest(). Abilities are Gate::define closures delegating to the policy (D-40).
- PRF-4 done: legacy path (LegacyRefreshProfileJob, LegacyRefreshProfileAction, LegacyLikesHandler) pinned by T-1 to T-5 on stored values and job completion. Attempt rows and outcomes arrive in PRF-5.
- PRF-5 done: ParseProfilePayloadEngine and ClassifyUpstreamResponseEngine (T-6 to T-18), attempt rows with outcome and http_status on the legacy path.
- PRF-6 done: RefreshProfileAction with the conditional revision guard (success, duplicate, stale, failure columns), ProfileRefreshSucceeded and ProfileRefreshFailed after commit, RegisterProfileAction, CreateCustomerAccountAction (T-19 to T-26).
- PRF-7 done: RefreshProfileJob (unique per profile, retryUntil 900 s, WithoutOverlapping, BackoffEngine full jitter, transient budget 5, FinalizeFailedRefreshAction), seeded job roll (D-44), attempt counting by job uuid (D-45).
- PRF-8 done: account isolation through AccountCooldownGate, AccountConcurrencyFunnel (2 slots), CooldownAccountAction and profiles:cooldown (T-34, T-37, T-81).
- PRF-9 done: DueProfilesQuery and StaleClaimsQuery (chunkById 500), ClaimDueProfilesAction with per-profile conditional claims and after-commit dispatch, profiles:dispatch-due every minute on one server, horizon:snapshot every five minutes, refresh.account_allowlist, optional refresh-heavy queue and supervisor-heavy (T-29 to T-31, T-76, T-77).
- PRF-10 done: JSON refresh channel, RedactSecretsProcessor tap on every channel (D-47), RefreshLogContext job middleware, RaiseRefreshAlertListener on alerts, upstream:probe with upstream.probe, redacted payload excerpt (D-48) (T-40, T-41, T-62, T-82).
- PRF-11 done: workload_runs and workload_samples, StartWorkloadAction (fresh accounts through the Profiles Actions, run lock, busy-first claim), SampleWorkloadAction, SampleWorkloadJob, BuildWorkloadReportAction (M-1 to M-5), RefreshMetricsQuery, workload:run and workload:report, workload.run and workload.view, completion and upstream call counters (D-49, D-50) (T-42, T-43, T-67, T-79, T-80).
- PRF-12 done: Inertia 3 with React 19 and TypeScript 7, HandleInertiaRequests on web, Scout database engine, Profiles/Index, Profiles/Show and Workload/Show in the ledger direction (PRODUCT.md, .impeccable/surfaces), profiles.view, prf-pages and prf-workload limiters, dev CSP origins local only, workload trigger with queued sampling (D-51 to D-53) (T-46 to T-50, T-56, T-60, T-68, T-69, T-72, T-73).
- PRF-13 done: browser tests for the three pages on desktop and mobile with no JavaScript errors or console output (T-53 to T-55), FrontendOutputTest forbids dangerouslySetInnerHTML, inline styles and eval in resources/js.
- PRF-14 done: legacy run 8 and fixed run 9 measured in Docker (M-1 0 vs 50, M-4 50 vs 0, M-5 50 vs 0 of 50), T-63 chaos run 10 recovered. Cache reads accept the numeric strings Redis returns (cooldown gate, fake scenario, workload counters). compose.yaml pins the app DB credentials and the Redis queue.
- PRF-15 done: composer ci:check 426 of 426, composer audit and npm audit --omit=dev clean, secret greps empty, DerickXerxes_Maquilang.zip built from HEAD with git archive (695 entries, no vendor, node_modules, docs/prompts or .env). Final review on 2026-12-22 against the full task text: full profile in profiles.details (D-55), live client through the FansAPI endpoint (D-56, run once with a real key on 2026-12-22), container DB settings pinned with --no-reload, build-time font removed.

## Pending Queue

- Empty. PRF-1 to PRF-15 of docs/fansapi/16-build-plan.md are done. A new ticket that needs a FeatureMap edge, a package or a shared kernel change stops for approval first.

## Known Bugs

- Boost drops pest-plugin-agent from boost.json skills because the package ships no Boost skill.
- pest-plugin-browser 5.3.0 lets Playwright 1.66.1 run-server exit on closed stdin. Tests\Support\StdinPlaywrightServer works around it until upstream PR 348 or 350 ships.
