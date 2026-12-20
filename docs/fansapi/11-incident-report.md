# FansAPI Incident Report: Stale and Empty Profiles

- Purpose: blameless postmortem of the stale profile incident, filled with known facts only.
- Read before: 12-production-runbook.md, 20-interview-prep.md, README.md failure section.
- Owner ticket: PRF-0 (template and facts). PRF-14 fills the results fields.

## Summary

- Profiles showed stale or empty likes while workers reported every job as completed. One busy account slowed refreshes for every other account.
- Cause: the upstream moved likes into profile.likes (C-1). The handler read a missing top-level likes as 0 and called it success (C-2). 429 and 500 were retried at once, without backoff or per-account limits (C-3).
- Fix: strict parser for both formats, revision guard, outcome classes with backoff, per-account cooldown and concurrency cap, honest attempt records.
- Blameless framing: every step the old handler took was reasonable for the old schema. The gap was the lack of validation and of an independent success signal.


## Timeline

Relative times. Absolute times are unknown for this exercise and are not invented.

| Time      | Event                                                                    |
| --------- | ------------------------------------------------------------------------ |
| T0        | upstream starts serving the new format with likes under profile          |
| T0 onward | legacy handler stores 0 for every new-format response and records success |
| T0 onward | busy account hits 429. Immediate retries burn its quota and hold workers  |
| later     | oldest waiting job age rises (S-1) while completed counts rise (S-2)      |
| detection | customers report stale or empty profiles (S-3), one account blamed (S-4)  |
| response  | 12 First 15 minutes                                                      |
| fix       | fixed path behind refresh.handler, canary one account, then all (12 Rollout) |

## Detection

- What fired: customer reports. Nothing automated.
- What should have fired: a gap between completed jobs and true successes (M-4), a rise in profiles with likes 0, and per-account 429 rate (M-6). None of these existed.
- Why the dashboards looked healthy: the only success signal was job completion, and the handler made every job complete (C-2).


## Impact

Measured with the seeded workload (09 Results, run 8 broken, run 9 fixed).

| Measure                                   | Broken run | Fixed run |
| ----------------------------------------- | ---------- | --------- |
| Completed jobs                            | 50         | 50        |
| True successes (M-1)                      | 0          | 50        |
| Completed minus true successes (M-4)      | 50         | 0         |
| Profiles with wrong likes (M-5)           | 50 of 50   | 0 of 50   |
| Upstream calls                            | 130        | 52        |
| Upstream calls per success (M-2)          | undefined  | 1.04      |

- Known without measurement: every profile refreshed after T0 in the new format lost its likes value, because the legacy write replaced it with 0.

## Root cause

| ID  | Cause                                                                 | Why it hurt                                                          |
| --- | --------------------------------------------------------------------- | -------------------------------------------------------------------- |
| C-1 | upstream schema drift, likes moved to profile.likes                   | the old reader found no top-level likes                              |
| C-2 | missing likes defaulted to 0, every response marked successful        | failure became data loss and success counters lied                   |
| C-3 | retries on 429 and 500 with no backoff and no per-account isolation   | one rate-limited account occupied workers and delayed the rest       |

- S-5 (no deployment) points away from our code changes and toward an external change. C-1 is that change.


## Contributing factors

- No schema validation at the trust boundary. Upstream JSON was treated as trusted.
- No revision check. Out-of-order responses could overwrite newer data.
- Success measured by job completion instead of by a verified write.
- Attempt history absent, so there was no per-profile trail to read.
- Retry policy identical for rate limits, server errors and bad data.
- No per-account concurrency cap or cooldown.

## Fix

| Change                                   | Doc                     | Tests            |
| ---------------------------------------- | ----------------------- | ---------------- |
| strict parser for both formats           | 05 Parser rules         | T-6 to T-18      |
| revision guard in one conditional UPDATE | 05 Revision guard       | T-21, T-22, T-39 |
| outcome classes with backoff and budget  | 06 Outcome classes      | T-32 to T-36     |
| per-account cooldown and funnel          | 06 Account isolation    | T-34, T-37       |
| attempts table and honest M-1            | 03, 08 Metrics          | T-20, T-42       |
| structured logs with redaction           | 08                      | T-40, T-41       |


## Follow-ups

| ID  | Action                                                                        | Owner doc |
| --- | ----------------------------------------------------------------------------- | --------- |
| F-1 | alert on production M-4 (Horizon completed minus success rows) above 0 for 10 minutes | 12 RB-1 |
| F-2 | alert on any malformed outcome                                                | 08        |
| F-3 | alert on 429 rate per account above the RB-7 threshold                        | 12 RB-7   |
| F-4 | backfill: re-fetch every profile with likes 0 and last_succeeded_at after T0  | 12        |
| F-5 | contract test against recorded upstream samples on each release               | 04        |
| F-6 | customer status update and FAQ entry                                          | 20        |

## Results

| Metric | Broken run | Fixed run | Source |
| ------ | ---------- | --------- | ------ |
| M-1 true successes | 0 | 50 | workload:report, runs 8 and 9 |
| M-2 upstream calls per success | undefined | 1.04 | workload:report |
| M-3 oldest waiting age ms | 17000 | 50000 | workload:report |
| M-4 completed minus true successes | 50 | 0 | workload:report |
| M-5 profiles with wrong likes | 50 of 50 | 0 of 50 | workload:report |
| Attempt outcomes | 50 corrupted | 50 success, 2 rate_limited, 38 cooldown_skipped | profile_refresh_attempts |
| Recovery after SIGKILL of every worker (T-63) | not run | 50 of 50 correct, no backwards revision | run 10 |
