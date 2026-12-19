# Testing

- Add tests: happy path, edge cases, invalid input, unauthorized access, abuse cases, failure paths, idempotent re-runs. Deterministic only: FrozenClock, no sleeps, no network, no unseeded randomness.
- Test layout: app/Features/<Feature>/Tests/Feature/{Actions,Http,Api,Listeners,Queries,Policies}, Tests/Unit (Engines and pure Support), Tests/Support (final class helpers with static builders). Cross-feature: tests/{Architecture,AccessMatrix,Feature,Unit,Browser}. tests/Pest.php binds TestCase plus RefreshDatabase to Feature, AccessMatrix, ../app/Features/*/Tests/Feature, and TestCase to Browser. Unit and Architecture run without a DB.
- Style: it('<behaviour>') with function (): void, beforeEach for setup, factories with states, named datasets of plain values, typed Pest\Laravel functions (get, post, actingAs, assertDatabaseHas), never $this->. Fake only external APIs and irreversible side effects (Http::fake, Mail::fake, Event::fake). Real Actions, models, and SQLite otherwise.
- Every Action test: the change, every refused role, the rollback case. Every HTTP test: 200 or redirect, 302 to login or 401, 403, 404, 422, 429, and the exact view data or resource shape. Every Blade page: a Pest browser test in tests/Browser with no console errors (assertNoJavaScriptErrors, assertNoConsoleLogs) and a mobile viewport check. Every new ability or route: AccessMatrix row.
- Run the single test per change. Run composer ci:check (rector dry run, Pint test, PHPStan max, Prettier check, npm build, full Pest suite in parallel including Architecture, AccessMatrix, and Browser) before the final commit. Zero new failures or violations.
- Never weaken tests, skip tests, add a PHPStan baseline or ignore, or bypass hooks (--no-verify, HUSKY=0) to pass.

- Helpers: Tests\Support\FrozenClock for time, Tests\Support\QueryCounter for query budgets, Tests\Support\Thrown for typed exceptions, Tests\Support\Shell for running hook scripts.
- Browser tests need Playwright Chromium (npx playwright install chromium). On Windows pest-plugin-browser closes the Playwright server's stdin, so the server exits at start; run the Browser suite in CI or WSL.
