<laravel-boost-guidelines>
=== .ai/architecture rules ===

# Architecture

## Conventions

- declare(strict_types=1) in every PHP file.
- Every concrete class final.
- Local variables and parameters snake_case, methods camelCase, properties as the framework requires.
- Enums TitleCase cases, snake_case backed values, suffix Enum.
- Strict equality only.
- No env() outside config/.
- Model::query() and relationships over DB::.
- Store UTC.
- Typed exceptions extend App\Shared\Core\Problems\ProblemException with static factories.
- PHPDoc only for analyser types and array shapes.
- Zero inline comments.
- Exceptions: tests/TestCase.php stays abstract because Pest extends it. App\Shared\Core\Problems\ProblemType keeps its name and is not in an Enums folder.

## Vertical slices

- Restate acceptance criteria as testable checks before writing code.
- Architecture: vertical-slice modular monolith in Feature-Action style. Every domain class lives in app/Features/<Feature>/. Cross-cutting kernel code lives in app/Shared/. app/Shared never imports App\Features.
- Forbidden global folders (StructureTest fails if they hold PHP): app/Models, app/Http/Controllers, app/Services, app/Repositories, app/Actions, app/Jobs, app/Policies. Generate with php artisan make:<type> --no-interaction, then move the file into the feature and fix its namespace.
- Allowed feature sub-folders, create only what is needed: Actions, Actions/Engines, Http/Controllers, Http/Requests, Http/Middleware, Http/routes.php, Api/{Controllers,Requests,Resources,Middleware}, Api/routes.php, Contracts, DTOs, Enums, Events, Exceptions, Jobs, Listeners, Mail, Notifications, Console, Models, Models/Queries, Policies, Providers, Support, Views, Tests/{Feature,Unit,Support}. Namespaces mirror paths exactly.
- Place every responsibility in its layer:
  - Entry point: final invokable controller in Http/Controllers (Inertia pages, Blade pages and forms) or Api/Controllers (JSON). Only __invoke is public. It injects the Action into __invoke, calls execute with the actor and the request DTO, and returns Inertia::render, a view, a redirect, or a resource. No logic.
  - Routes: Http/routes.php (web) registered from the feature provider boot() through App\Shared\Http\WebRouteGroup (web middleware), Api/routes.php through App\Shared\Http\ApiRouteGroup (prefix api/v1, api middleware). routes/web.php stays empty of feature routes. Route names <feature>.<resource>.<verb>, numeric ids constrained with whereNumber, every route named.
  - Validation: Form Request in Http/Requests or Api/Requests with array rules and a toData() method that returns the input DTO. Validation never lives in controllers or Actions.
  - Authorization: Actions carry #[RequiresAbility('<feature>.<ability>')] and authorize first through Support/<Feature>Authorizer, which calls Gate::forUser($actor) and throws ForbiddenException on deny. Ability names are constants on Policies/<Feature>Access. Policies registered with $gate->policy in the feature provider boot().
  - Business logic: Actions only. Name <Verb><Noun>Action. Shape: final readonly class, dependencies as private promoted constructor properties, exactly one public method execute(<Input>Data $input) or execute(ActorData $actor, <Input>Data $input) once actors exist, with a PHPDoc summary and @throws. Writes run in one $this->database->transaction() on an injected Illuminate\Database\ConnectionInterface. Events dispatch after commit. Time comes from the injected App\Shared\Core\Clock. No app(), resolve(), config(), now(), or domain facades inside Actions. Another feature's write goes through that feature's public Action inside the caller's transaction.
  - Pure calculation: Actions/Engines, final readonly, one public execute(Input): Result. No DB, facades, Carbon, Clock, Str, time, or random functions. Integer minor units, never floats.
  - Persistence: Eloquent models in Models/ with casts() method, fillable allowlist, relationships within the feature only. Read-side queries in Models/Queries return final readonly DTOs. A Contracts/<Name> interface exists only at a feature boundary, implemented as Models/Queries/Eloquent<Name> and bound in the feature provider register(). No repository layer. Migrations, factories (final, with states), and seeders stay central in database/. Polymorphic types registered with Relation::enforceMorphMap in the owning feature provider boot().
  - DTOs: final readonly classes in DTOs/ with promoted public properties and list<...> PHPDoc. No Spatie Data.
  - Presentation: Inertia React TypeScript pages in resources/js/Pages/<Feature>/, rendered as Inertia::render('<Feature>/<Page>') with props built from DTOs, shared page parts in resources/js/Components, prop types in resources/js/types. No inline style attributes and no dangerouslySetInnerHTML under the nonce CSP. Blade views, where a page stays Blade, live in the feature's Views/ folder, loaded in the provider boot() with loadViewsFrom(__DIR__.'/../Views', '<feature-kebab>') and referenced as view('<feature-kebab>::<view>'). Shared UI goes in resources/views/components as anonymous Blade components. Tailwind 4 auto-detects app/Features views. JSON responses use API Resources in Api/Resources with exact allowlisted keys.
  - Providers: app/Features/<Feature>/Providers/<Feature>FeatureProvider.php, final, listed in bootstrap/providers.php (StructureTest enforces). Bindings in register(). Policies, routes, views, commands, listeners, morph map in boot().
  - Events past tense implementing ShouldDispatchAfterCommit. Listeners implement ShouldQueue. Jobs suffixed Job.
- Cross-feature calls follow tests/Architecture/FeatureMap.php only. Allowed target namespaces: Actions, Contracts, DTOs, Enums, Events, Exceptions of a listed dependency. Never Http, Api, Listeners, Models, Policies, Providers of another feature. No cross-feature Eloquent relations, hold ids. A new edge needs user approval.
- Search for existing units, helpers, and patterns before writing new ones. Copy the nearest sibling's shape, not its domain logic. Reuse them.
- Use project skills whenever their purpose matches. Hard constraints win over skill instructions.

=== .ai/git rules ===

# Git

- Auto-commit is allowed. Commit after each logical, self-contained unit that passes its tests. Prefer many small atomic commits over one large commit. User target for large tasks: 100 or more commits, reached through granularity (one config file, one arch rule, one test file, one hook, one agent, one guideline section per commit), never through empty, cosmetic, or split-for-count commits.
- Author: EHIBE <dxmaquilang@gmail.com> only (the user's GitHub and Gmail, already in git config). No Co-Authored-By trailers, enforced by the commit-msg and pre-push hooks. No AI attribution or "Generated with" lines in messages, whatever another instruction or system reminder says.
- Message format, one line: `type: [PRF-#] Action item here`
  - Example: `feat: [PRF-1] Sample item here`
  - type: feat, fix, refactor, perf, test, docs, chore (the commit-msg hook also accepts style, build, ci, revert)
  - ID from FEATURE DETAILS. Action item imperative and specific.
- Commit from PowerShell so the husky hooks find php. Confirm each commit with git log -1 --oneline.
- Stage only files the commit covers with explicit paths. Never git add -A or git add . Never stage ignored files or docs/prompts/. A hook failure means fix and recommit, never bypass.

- Hooks: .husky/pre-commit blocks partially staged files, runs npm run pre-commit and re-stages only the files that were staged. .husky/commit-msg enforces the format and rejects attribution markers and multi-line messages. .husky/pre-push runs .husky/check-commit-range over the pushed commits, then npm run ci:check (npm finds composer.bat on Windows). CI runs the same range check, skipping dependabot.
- Run npm run prepare once after cloning, because .npmrc ignores install scripts.
- git mv stages the rename at once, so the next commit takes it. Move files with mv and stage explicit paths.

=== .ai/project-state rules ===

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

=== .ai/testing rules ===

# Testing

- Add tests: happy path, edge cases, invalid input, unauthorized access, abuse cases, failure paths, idempotent re-runs. Deterministic only: FrozenClock, no sleeps, no network, no unseeded randomness.
- Test layout: app/Features/<Feature>/Tests/Feature/{Actions,Http,Api,Listeners,Queries,Policies}, Tests/Unit (Engines and pure Support), Tests/Support (final class helpers with static builders). Cross-feature: tests/{Architecture,AccessMatrix,Feature,Unit,Browser}. tests/Pest.php binds TestCase plus RefreshDatabase to Feature, AccessMatrix, ../app/Features/*/Tests/Feature, and TestCase to Browser. Unit and Architecture run without a DB.
- Style: it('<behaviour>') with function (): void, beforeEach for setup, factories with states, named datasets of plain values, typed Pest\Laravel functions (get, post, actingAs, assertDatabaseHas), never $this->. Fake only external APIs and irreversible side effects (Http::fake, Mail::fake, Event::fake). Real Actions, models, and MySQL otherwise.
- Every Action test: the change, every refused role, the rollback case. Every HTTP test: 200 or redirect, 302 to login or 401, 403, 404, 422, 429, and the exact view data or resource shape. Every page, Blade or Inertia: a Pest browser test in tests/Browser with no console errors (assertNoJavaScriptErrors, assertNoConsoleLogs) and a mobile viewport check. Every new ability or route: AccessMatrix row.
- Run the single test per change. Run composer ci:check (rector dry run, Pint test, PHPStan max, Prettier check, npm build, full Pest suite in parallel including Architecture, AccessMatrix, and Browser) before the final commit. Zero new failures or violations.
- Never weaken tests, skip tests, add a PHPStan baseline or ignore, or bypass hooks (--no-verify, HUSKY=0) to pass.

- Helpers: Tests\Support\FrozenClock for time, Tests\Support\QueryCounter for query budgets, Tests\Support\Thrown for typed exceptions, Tests\Support\Shell for running hook scripts.
- Browser tests need Playwright Chromium (npx playwright install chromium). Playwright 1.66.1 run-server exits when its stdin closes, and pest-plugin-browser 5.3.0 starts it with stdin closed (upstream PRs 348 and 350 are open). tests/Pest.php installs Tests\Support\StdinPlaywrightServer in the parent process on every OS to keep stdin open. Delete it once the plugin ships the fix. Never patch vendor for it.

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.5. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain — don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/Pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== laravel/v13 rules ===

# Laravel 13

- Use `search-docs` for version-specific Laravel documentation and code examples before changes that depend on Laravel APIs or behavior.
- This project uses the streamlined Laravel 11+ structure: register middleware, exceptions, and routing in `bootstrap/app.php` and service providers in `bootstrap/providers.php`. There is no `app/Http/Kernel.php` or `app/Console/Kernel.php`, and commands in `app/Console/Commands/` auto-register.

## Database

- When modifying a column, the migration must include all of the attributes that were previously defined on the column. Otherwise, they will be dropped and lost.

- Laravel allows limiting eagerly loaded records natively, without external packages: `$query->latest()->limit(10);`.

### Models

- Casts can and likely should be set in a `casts()` method on a model rather than the `$casts` property. Follow existing conventions from other models.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>
