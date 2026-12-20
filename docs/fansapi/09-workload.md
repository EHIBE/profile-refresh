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
