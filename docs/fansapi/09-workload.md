# FansAPI Workload

- Purpose: the seeded two-account workload that reproduces the incident and measures the fix.
- Read before: RunWorkloadCommand, StartWorkloadAction, FakeScenarioStore, WorkloadReportCommand.
- Owner ticket: PRF-11 (workload and report).

## Scenarios

| Account               | Profiles             | Upstream behaviour                                                         |
| --------------------- | -------------------- | -------------------------------------------------------------------------- |
| busy (synthetic)      | N, named busy-r{run}-{n} | 429 with no Retry-After for the first W seconds of the run, then valid new format |
| calm (synthetic)      | M, named calm-r{run}-{n} | always valid new format                                               |

- Both accounts are created fresh per run so runs never share rows. Names carry the run id.
- All N busy jobs and all M calm jobs are claimed and dispatched in one burst at run start, busy first, so calm jobs queue behind the busy burst. That ordering is what exposes S-4.
- Every response body comes from FakeProfileEngine with the run seed, so the expected likes per profile are known in advance (M-5).


## Parameters

| Option               | Default | Range       | Meaning                               |
| -------------------- | ------- | ----------- | ------------------------------------- |
| --mode               | fixed   | legacy, fixed | WorkloadModeEnum, sets refresh.handler for the run |
| --seed               | 2026    | 0 to 4294967295 | seeds FakeProfileEngine, latency and backoff rolls |
| --busy-jobs          | 40      | 1 to 500    | N                                     |
| --calm-profiles      | 10      | 1 to 500    | M                                     |
| --rate-limit-seconds | 20      | 0 to 600    | W                                     |
| --latency-min        | 50      | 0 to 5000   | ms                                    |
| --latency-max        | 150     | latency-min to 5000 | ms                            |
| --workers            | 4       | 1 to 16     | recorded only. Horizon supervisor-refresh sets the real count |
| --timeout            | 180     | 10 to 1800  | seconds before the command stops waiting |

- Every random choice reads from one Random\Randomizer built on Random\Engine\Mt19937 with the run seed. That covers latency, backoff rolls and funnel retry rolls. Production binds Random\Engine\Secure instead (D-22).
- Outside the workload the seed has no effect.
- Validation lives in StartWorkloadRequest for HTTP and in the command for CLI. Both build StartWorkloadData. A value outside its range is a 422 or a non-zero exit with the field name (T-43, T-48).
- One run at a time. StartWorkloadAction takes a cache lock workload:active with an expiry of timeout plus 60 s and refuses a second run while it is held.
