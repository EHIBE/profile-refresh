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


## Red then green order

| Step | Tests            | State expected                                  | Ticket |
| ---- | ---------------- | ----------------------------------------------- | ------ |
| 1    | T-1 to T-5       | green against LegacyRefreshProfileAction. They assert the bug | PRF-4 |
| 2    | T-6 to T-18, T-61 | red until the engines exist, then green        | PRF-5  |
| 3    | T-19 to T-24     | red until RefreshProfileAction exists, then green | PRF-6 |
| 4    | T-32 to T-39     | red until RefreshProfileJob and middleware exist | PRF-7, PRF-8 |
| 5    | T-25 to T-31     | red until RegisterProfileAction and scheduling exist | PRF-6, PRF-9 |
| 6    | T-40 to T-43, T-62 | red until logging and workload exist          | PRF-10, PRF-11 |
| 7    | T-44 to T-56, T-60 | red until pages and abilities exist           | PRF-12, PRF-13 |

- T-1 to T-5 stay in the suite after the fix, tagged ->group('legacy'). They prove the before run is still reproducible on demand.
- Each red test is committed before the code that turns it green, in its own commit.


## Legacy reproduction

Path app/Features/Profiles/Tests/Feature/Actions/LegacyRefreshProfileActionTest.php, ->group('legacy'). Start state for each: madison420ivy likes 120000 revision 10 unless noted.

| ID  | it()                                                             | Input                               | Expected                                                         | R-   |
| --- | ---------------------------------------------------------------- | ----------------------------------- | ---------------------------------------------------------------- | ---- |
| T-1 | stores old format likes and reports success                      | old_format_rev10.json on a never-succeeded profile | likes 120000, revision 10, attempt success, completed jobs plus 1 | R-15 |
| T-2 | stores zero for the new format and still reports success         | new_format_rev11.json               | likes 0, revision 11, attempt corrupted, completed jobs plus 1   | R-15 |
| T-3 | stores zero for a bare 429 and still reports success             | 429, no Retry-After                 | likes 0, attempt corrupted http_status 429, completed jobs plus 1 | R-15 |
| T-4 | stores zero for an empty 500 and still reports success           | empty_body.txt with 500             | likes 0, attempt corrupted http_status 500, completed jobs plus 1 | R-15 |
| T-5 | lets revision 10 overwrite revision 11                           | start 121000 rev 11, then old_format_rev10.json | likes 120000, revision 10, attempt corrupted, completed jobs plus 1 | R-15 |

- Completed jobs is asserted through LegacyRefreshProfileJob handle() finishing with assertNotFailed() and no release.
- T-3 and T-4 also assert three upstream requests were sent (Http::assertSentCount(3)), pinning the hidden retries of C-3.
