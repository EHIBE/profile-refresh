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

## Command

- Single test: docker compose exec laravel.test php artisan test --compact <Path> --filter='<it text>'
- Same from the host with Docker MySQL on 127.0.0.1:3306: php artisan test --compact <Path> --filter='<it text>'
- Legacy group: docker compose exec laravel.test php artisan test --compact --group=legacy
- Full gate: composer ci:check
