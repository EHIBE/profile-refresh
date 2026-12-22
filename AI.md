# How I Used AI

By Derick Xerxes Maquilang

I used AI tools heavily on this project, and I want to be clear about where. This page lists the tools, what the tools checked, what I checked myself, the mistakes I caught, and what is still unverified.

## Tools used

| Tool                                   | What I used it for                                                  |
| -------------------------------------- | ------------------------------------------------------------------- |
| Claude Code (Opus 5.5, Opus 5.6)       | drafting the docs set, the build plan and the test specification   |
| Laravel Boost MCP, search-docs         | checking every Laravel, Horizon, Scout, Sail and Inertia claim against the docs for the installed versions |
| prf-navigator and prf-planner agents   | read-only lookups of where things live and which layer owns them   |
| prf-reviewer agent                     | checking the docs against the project rules in CLAUDE.md           |
| prf-security agent                     | reviewing the threat model against OWASP Top 10:2025               |
| laravel-best-practices skill           | queue, job and Eloquent guidance                                    |
| testing-best-practices skill           | shaping the test specification                                      |
| prf-quality-gate skill                 | running Prettier and the gate before commits                        |


## What the tools checked during the docs run

- Every package version was resolved at the time of writing with composer show, npm view and docker manifest inspect, not taken from memory.
- Every queue timeout number was checked against the rule in the Laravel queue and Horizon docs: worker timeout below retry_after, Horizon timeout above the job timeout.
- The legacy behaviour table was checked against the incident description line by line.
- The planned class and folder names were checked against the real project structure: tests/Architecture/FeatureMap.php, StructureTest, bootstrap/providers.php and app/Shared.
- Every number in the scaling doc was recomputed, for example 50,000,000 divided by 86,400 is 578.7 per second.
- prf-reviewer and prf-security reviewed the docs. Their findings were fixed in separate commits.

## What I checked by hand

- The three pages at 1440 px and 375 px in screenshots, before the browser tests existed.
- The queue, cache and database settings inside the containers with `php artisan config:show`, after jobs went unprocessed.
- The fake upstream with curl during a run, and the active scenario read through tinker in the same container.
- The attempt outcomes of every reported run, grouped by outcome and HTTP status in MySQL, against the report numbers.
- That the 404 attempts on run 8 profiles came after the run finished.
- The T-63 chaos run: Horizon killed and restarted, then every run profile checked for likes, revision and a cleared claim.

## Incorrect suggestions caught

| When | Suggestion | Why it was wrong | What I did instead |
| ---- | ---------- | ---------------- | ------------------ |
| Final review | Keep only the name, likes and revision, to store less data | The task asks for the full profile, and that is most of the score | Store every public field the response carries |
| Final review | Overwrite the name with whatever the response holds | The example response in the task has no name, so a valid refresh erased the stored one | Fields that are left out keep their stored value, with a regression test |
| Final review | Plan the live client around a session cookie and copied request signing | It could never have worked as written, and FansAPI documents an endpoint for it | Replaced it with the documented endpoint |
| Final review | Trust that the documented test command works because the suite passed outside Docker | Inside the containers it pointed at the demo database, and the legacy group was empty | Forced the test database, tagged the tests and ran both commands from a clean unzip |
| PRF-14 | Blame the 404s from the fake upstream on the stale local `.env` alone | After the `.env` update the 404s stayed. The Redis cache returns numbers as strings, and `is_int` rejected them | Fixed the four cache reads with `FILTER_VALIDATE_INT` and added regression tests (2666a34, 95fbcce, 4ac9a48) |
| PRF-14 | The cache reads were only a workload problem | The same check made `AccountCooldownGate` ignore every cooldown on Redis, a production path the array-store tests could not see | Same fix, plus a regression test in AccountIsolationTest |
| PRF-13 | Pick the browser device with `on()->{$device}()` | PHPStan max rejects the dynamic method call, and the tests were committed before PHPStan ran | Explicit `mobile()` and `desktop()` calls (91a747c) |
| PRF-12 | Keep the Vite dev origin in the CSP whenever the hot file exists | T-68 needs it in local only. The older test expected it under testing | Limited it to local and moved the test to local (286bea2) |
| PRF-10 | Store the payload excerpt as the raw body cut | A non-UTF-8 body made the MySQL insert fail and rolled back the refresh | `mb_scrub` after the cut (D-48) |


## What is not verified

- The live client with a real FansAPI key. It is tested against the documented response, and the endpoint answers 401 without a key.
- That `favoritedCount` in that response is the like count shown on the profile page. I took it from the field name.
- A start on a second machine. I did test a clean unzip into an empty folder, on this machine and with the Docker base layers already cached.
- Every item marked UNVERIFIED in docs/fansapi/.
