# Project State

## State

- PRF-0 done: Laravel 13 on PHP 8.5 hardened into a vertical-slice modular monolith. Features: Accounts (User model), Home (welcome page). Shared kernel: Clock, problem+json errors, ActorData, RequiresAbility, route groups, rate limiters, request ids, security headers with a CSP nonce, SnakeCaseVariableRule. Gates: Architecture and AccessMatrix suites, PHPStan max, Rector, Pint, Prettier, husky commit-msg, pre-commit and pre-push hooks, CI workflow.
- PRF-0 docs done: the FansAPI profile-fetch docs set in docs/fansapi/ (00-index to 20-interview-prep), README.md and AI.md. Docs only, no code. 01-brief.md still needs the verbatim brief text.
- PRF-1 done: Docker Compose stack (init, laravel.test, horizon, scheduler, mysql 9.7, redis with requirepass), ports on 127.0.0.1, Pest on MySQL with testing% grants, Horizon gate local only. A fresh clone comes up with docker compose up alone. Host Pest needs DB_PORT=3307 when a host MySQL owns 3306.
- PRF-2 done: Profiles models, migrations, factories with states, idempotent ProfilesSeeder (madison420ivy plus 8 demo profiles), FeatureMap edges Upstream, Profiles to Upstream, Workload to Profiles.
- PRF-3 done: 11 upstream fixtures, UpstreamFixtures helper, GuardedUpstreamRequest (allowlist, timeouts, no redirects, 64 KiB cap), HTTP and disabled OnlyFans clients, Workload fake upstream (engine, scenario store, workload.fake, route without web middleware). ActorKindEnum and ActorData::guest(). Abilities are Gate::define closures delegating to the policy (D-40).
- PRF-4 done: legacy path (LegacyRefreshProfileJob, LegacyRefreshProfileAction, LegacyLikesHandler) pinned by T-1 to T-5 on stored values and job completion. Attempt rows and outcomes arrive in PRF-5.

## Pending Queue

- PRF-5 to PRF-15 from docs/fansapi/16-build-plan.md, in order, one at a time. Each ticket that needs a FeatureMap edge, a package or a shared kernel change stops for approval first.

## Known Bugs

- Boost drops pest-plugin-agent from boost.json skills because the package ships no Boost skill.
- pest-plugin-browser 5.3.0 lets Playwright 1.66.1 run-server exit on closed stdin. Tests\Support\StdinPlaywrightServer works around it until upstream PR 348 or 350 ships.
