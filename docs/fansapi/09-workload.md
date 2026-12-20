# FansAPI Workload

- Purpose: the seeded two-account workload that reproduces the incident and measures the fix.
- Read before: RunWorkloadCommand, StartWorkloadAction, FakeScenarioStore, WorkloadReportCommand.
- Owner ticket: PRF-11 (workload and report).

## Scenarios

| Account          | Profiles                 | Upstream behaviour                                                                 |
| ---------------- | ------------------------ | ---------------------------------------------------------------------------------- |
| busy (synthetic) | N, named busy-r{run}-{n} | 429 with no Retry-After for the first W seconds of the run, then valid new format |
| calm (synthetic) | M, named calm-r{run}-{n} | always valid new format                                                            |

- StartWorkloadAction refuses with WorkloadDisabledException unless app.env is local or testing and upstream.driver is fake, for every actor including system. No synthetic load ever reaches a real platform (T-67).
- Both accounts are created fresh per run through the Profiles CreateCustomerAccountAction and RegisterProfileAction, so runs never share rows and Workload never writes a Profiles table directly. Names carry the run id.
- All N busy jobs and all M calm jobs are claimed and dispatched in one burst at run start through ClaimDueProfilesAction with the two run account ids, busy first, so calm jobs queue behind the busy burst. That ordering is what exposes S-4.
- The run mode applies to those two accounts only. Every other profile keeps the configured handler, so a legacy run can never put real profiles on the broken path (T-67).
- Every response body comes from FakeProfileEngine with the run seed, so the expected likes per profile are known in advance (M-5).

## Parameters

| Option               | Default | Range               | Meaning                                                    |
| -------------------- | ------- | ------------------- | ---------------------------------------------------------- |
| --mode               | fixed   | legacy, fixed       | WorkloadModeEnum, carried in each job payload for the run accounts |
| --seed               | 2026    | 0 to 4294967295     | seeds FakeProfileEngine, latency and the per-job backoff rolls |
| --busy-jobs          | 40      | 1 to 500            | N                                                          |
| --calm-profiles      | 10      | 1 to 500            | M                                                          |
| --rate-limit-seconds | 20      | 0 to 600            | W                                                          |
| --latency-min        | 50      | 0 to 5000           | ms                                                         |
| --latency-max        | 150     | latency-min to 5000 | ms                                                         |
| --workers            | 4       | 1 to 16             | recorded only. Horizon supervisor-refresh sets the real count |
| --timeout            | 180     | 10 to 1800          | seconds before the command stops waiting                   |

- Horizon workers are separate processes, so nothing set in the command process reaches them. Mode and seed travel in the job payload. Each job builds its own Random\Randomizer on Mt19937 seeded with seed plus profile id plus attempt. The fake upstream reads seed and latency from FakeScenarioStore. Production jobs carry no seed and use Random\Engine\Secure (D-22, D-36).
- Determinism scope: with the sync queue and W 0, the same seed gives the same counts (T-42). In Docker, worker scheduling and the wall-clock W window vary between runs, so two Docker runs with one seed are compared, not expected to match exactly.
- Validation lives in StartWorkloadRequest for HTTP and in the command for CLI. Both build StartWorkloadData. A value outside its range is a 422 or a non-zero exit with the field name (T-43, T-48).
- One run at a time. StartWorkloadAction takes a cache lock workload:active with an expiry of timeout plus 60 s and refuses a second run with WorkloadAlreadyRunningException while it is held.

## Commands

| Step       | Command                                                                 |
| ---------- | ----------------------------------------------------------------------- |
| Broken run | docker compose exec laravel.test php artisan workload:run --mode=legacy |
| Fixed run  | docker compose exec laravel.test php artisan workload:run --mode=fixed  |
| Report     | docker compose exec laravel.test php artisan workload:report --last=2   |
| One run    | docker compose exec laravel.test php artisan workload:report --run=<id> |

- workload:run starts the run, then samples once per second with SampleWorkloadAction until every run profile has refresh_pending_since null or --timeout passes. It prints the run id and exits 0 when finished, 1 on timeout.
- workload:report prints the M-1 to M-5 table for each run and, with --last=2, a side-by-side comparison. --json prints the same data as JSON for the results doc (T-80).
- The UI trigger on /workload calls the same StartWorkloadAction (14). A UI-started run is sampled by SampleWorkloadJob, which re-dispatches itself with a 1 s delay until the run finishes. The page poll only reads counters and never writes (T-73).

## Expected output shape

The shape, not the numbers. Numbers come only from a real run.

```text
Run 12  mode legacy  seed 2026  N 40  M 10  W 20  latency 50-150  workers 4
M-1 true successes .............. <int>
M-2 upstream calls per success .. <float, 2 decimals> or undefined
M-3 oldest waiting age ms ........ <int>
M-4 completed minus true success . <int>
M-5 wrong likes profiles ......... <int> of 50
```

- Expected direction, to be confirmed by the run: in legacy mode M-4 is large and M-5 shows many wrong profiles. In fixed mode M-4 is 0 or close to it and M-5 is 0 once W has passed. This is a hypothesis until 09 Results holds real output.

## Chaos script (optional)

Manual check for R-11, not part of Pest (T-63).

```sh
docker compose exec -d laravel.test php artisan workload:run --mode=fixed --rate-limit-seconds=0
docker compose kill horizon
docker compose up -d horizon
docker compose exec laravel.test php artisan workload:report --last=1
```

- Expected: after Horizon restarts, jobs whose reservation expired are re-run after retry_after 40 s. Their attempt rows show duplicate where the first run had already committed. No profile ends with likes from an older revision.
- This proves recovery after a real SIGKILL of every worker. It does not prove behaviour under Redis failover or clock skew (06 Double processing defence).


## Results

Real output of `php artisan workload:report` in the Docker stack on 2026-12-20, defaults, Redis queue and cache.

| Run | Mode | Seed | N | M | W | Latency ms | Workers | M-1 | M-2 | M-3 ms | M-4 | M-5 wrong |
| --- | ---- | ---- | - | - | - | ---------- | ------- | --- | --- | ------ | --- | --------- |
| 8 | legacy | 2026 | 40 | 10 | 20 | 50-150 | 4 | 0 | undefined | 17000 | 50 | 50 of 50 |
| 9 | fixed | 2026 | 40 | 10 | 20 | 50-150 | 4 | 50 | 1.04 | 50000 | 0 | 0 of 50 |
| 10 | fixed, T-63 Horizon kill | 2026 | 40 | 10 | 0 | 50-150 | 4 | 50 | 1.00 | 204000 | 0 | 0 of 50 |

- Run 8 attempts: 40 `corrupted` on 429 and 10 `corrupted` on 200, every profile stored with likes 0. Upstream calls 130, completed jobs 50.
- Run 9 attempts: 50 `success`, 2 `rate_limited`, 38 `cooldown_skipped`. Upstream calls 52, completed jobs 50. M-3 is higher than legacy because the fixed run waits out the 20 s rate limit instead of writing 0.
- Run 10 (T-63): Horizon got SIGKILL 4 s into the run and was started again 3 s later. All 50 profiles ended correct with 50 `success` rows and no `duplicate` rows, because no job had committed before the kill. The first success landed 2 min 48 s after the start, which is the M-3 figure.
- 50 `permanent` 404 attempts on run 8 profiles come after the run finished: the scheduler claimed the legacy profiles again once the fake scenario was cleared. They are outside the measurement.
- Run 11 (legacy) is not a result either. The scheduler re-claimed its profiles with the fixed handler while it ran, because the legacy path left them due at once. D-54 fixed that. The repeat runs 12 (legacy) and 13 (fixed) reproduced runs 8 and 9 exactly: M-1 0 and 50, M-2 undefined and 1.04, M-4 50 and 0, M-5 50 and 0 of 50, and run 12 kept only its own 50 legacy attempts a full scheduler minute after it finished.
- Runs 1 to 7 are not results. Runs 1 to 4 ran on a local `.env` older than `.env.example`, and runs 5 to 7 hit the Redis numeric-string bug that commit 95fbcce fixed. The same bug disabled account cooldowns on Redis (2666a34).
