# FansAPI Brief and Requirements

- Purpose: single source for R- requirements, scoring weights and incident facts.
- Read before: 16-build-plan.md, 10-test-plan.md, any doc that cites an R-.
- Owner ticket: PRF-0 (docs). Every build ticket cites the R- it closes.

## Scoring weights

| Area                                      | Weight | R- covered                             |
| ----------------------------------------- | ------ | -------------------------------------- |
| Data retrieval                            | 70     | R-1 to R-8, R-16, R-22                 |
| Queue recovery, retry, isolation          | 15     | R-9 to R-12                            |
| Observability, scaling, explanation       | 15     | R-13 to R-15, R-17, R-18, R-23         |
| Delivery (unweighted, required to submit) | 0      | R-19 to R-21                           |

- Build order follows the weights. 16-build-plan.md puts every 70 percent ticket before the 15 percent tickets.


## Incident facts

### Symptoms

| ID  | Symptom                                         |
| --- | ----------------------------------------------- |
| S-1 | Oldest waiting job age keeps rising             |
| S-2 | Workers report completed jobs                   |
| S-3 | Profiles show stale or empty data               |
| S-4 | One busy account delays the others              |
| S-5 | No deployment since onset                       |

### Root cause

| ID  | Cause                                                                                    | Explains      |
| --- | ---------------------------------------------------------------------------------------- | ------------- |
| C-1 | Upstream schema drift: likes moved from the top level into profile.likes                 | S-3, S-5      |
| C-2 | LegacyLikesHandler defaults missing likes to 0 and marks every response successful       | S-2, S-3      |
| C-3 | Retries on 429 and 500 run without backoff and without per-account isolation             | S-1, S-4      |

- S-5 holds because C-1 is an upstream change. Nothing in this repo had to deploy for the failure to start.
- S-2 and S-3 together are the signature: success counters rise while stored data decays.


## Legacy handler behaviour

Reproduced by the T-1 to T-5 tests in the legacy group. Values are synthetic.

| Case | Upstream response                         | Stored likes | Recorded outcome | Correct? | Test |
| ---- | ----------------------------------------- | ------------ | ---------------- | -------- | ---- |
| L-1  | 200, likes 120000 at top level, revision 10 | 120000     | success          | yes      | T-1  |
| L-2  | 200, profile.likes 121000, revision 11    | 0            | success          | data loss | T-2 |
| L-3  | 429, no Retry-After                       | 0            | success          | data loss | T-3 |
| L-4  | 500, empty body                           | 0            | success          | data loss | T-4 |
| L-5  | 200, revision 10 arriving after revision 11 | 120000 over 121000 | success | stale overwrite | T-5 |

- Completed job count rises in all five cases. T-1 to T-5 each assert it.


## Requirements

Acceptance checks are testable. Owner doc holds the detail. Tests live in 10-test-plan.md. The Tests column is derived from the R- column of 10.

### Data retrieval (70)

| ID   | Requirement                                                               | Acceptance check                                                                                 | Owner doc | Tests                               |
| ---- | ------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------ | --------- | ----------------------------------- |
| R-1  | Fetch a profile by username from the upstream and store its likes         | madison420ivy fetched from the fake upstream stores likes 121000 and revision 11                 | 05        | T-19, T-39                          |
| R-2  | Accept both upstream formats                                              | likes at top level and at profile.likes both parse. Equal values in both parse                   | 05        | T-6 to T-9                          |
| R-3  | Reject malformed responses before any write                               | each rejection in 05 Parser rules leaves likes and revision unchanged                            | 05        | T-10 to T-16, T-18, T-20, T-70      |
| R-4  | Never let older data overwrite newer data                                 | revision 10 after 11 keeps 11 and records stale. Equal revision records duplicate                | 05        | T-21, T-22, T-24                    |
| R-5  | One profile row per account and username                                  | registering the same username twice yields one row. Same profile dispatched twice queues once    | 03        | T-25 to T-27                        |
| R-6  | Record every attempt and keep attempted, succeeded and failed state apart | each attempt writes one profile_refresh_attempts row. Failure leaves last_succeeded_at unchanged | 03        | T-20, T-23, T-75                    |
| R-7  | Refresh profiles above 100000 likes every 24 h, others every 72 h         | 100001 gives 86400 s, 100000 gives 259200 s, never succeeded is due now                          | 07        | T-28                                |
| R-8  | Dispatch only due profiles and make a rerun dispatch nothing new          | second scheduler run dispatches 0 jobs                                                           | 07        | T-29 to T-31, T-76                  |
| R-16 | Keep memory low per refresh                                               | body capped at D-7 while streaming, no raw payload stored, peak memory logged per attempt        | 05        | T-11, T-40, T-70                    |
| R-22 | Document a real OnlyFans client adapter, disabled by default              | driver defaults to fake. The real client refuses to run without opt-in or off the allowlist      | 04        | T-58, T-59, T-82                    |

### Queue recovery, retry, isolation (15)

| ID   | Requirement                                                       | Acceptance check                                                                                   | Owner doc | Tests                                    |
| ---- | ----------------------------------------------------------------- | -------------------------------------------------------------------------------------------------- | --------- | ---------------------------------------- |
| R-9  | Classify upstream outcomes and retry only what retrying can fix   | 429, 5xx and timeout release with backoff. Malformed and permanent fail without retry              | 06        | T-17, T-32, T-33, T-35, T-36, T-61, T-83 |
| R-10 | Stop one busy account from delaying others                        | a cooled account makes no HTTP call while the other account still refreshes                        | 06        | T-34, T-37, T-77, T-81                   |
| R-11 | Survive a lost ack or a worker crash without corrupting data      | the same job run twice after commit gives one row, unchanged data, a duplicate attempt             | 06        | T-39, T-63                               |
| R-12 | Keep timeouts ordered so a job is never processed twice by expiry | HTTP total below job timeout below supervisor timeout, supervisor timeout at most retry_after minus 5 s | 06   | T-38                                     |

### Observability, scaling, explanation (15)

| ID   | Requirement                                                     | Acceptance check                                                                            | Owner doc | Tests                          |
| ---- | --------------------------------------------------------------- | ------------------------------------------------------------------------------------------- | --------- | ------------------------------ |
| R-13 | Let an operator follow one profile through failure and recovery | every refresh log line carries the context keys in 08. No secret value is logged on any channel | 08    | T-40, T-41, T-62               |
| R-14 | Measure broken and fixed runs with the same metrics             | workload:report prints M-1 to M-5 for both modes                                            | 08        | T-42, T-79, T-80               |
| R-15 | Reproduce the incident with a seeded two-account workload       | the same seed twice on the sync queue gives the same counts. Docker runs are compared, not required to match | 09 | T-1 to T-5, T-42, T-43, T-67, T-78 |
| R-17 | Explain what it takes to run 50M refreshes per day              | 13-scaling-50m.md names the measurements, bottleneck, evidence and first change             | 13        | none (doc)                     |
| R-18 | Give a production plan                                          | 12-production-runbook.md holds first 15 minutes, rollout, rollback thresholds, verification | 12        | none (doc)                     |
| R-23 | Explain the failure and the fix                                 | 11-incident-report.md and README.md cover C-1 to C-3 and the fix                            | 11        | none (doc)                     |

### Delivery (unweighted)

| ID   | Requirement                                        | Acceptance check                                                          | Owner doc | Tests                                                 |
| ---- | -------------------------------------------------- | ------------------------------------------------------------------------- | --------- | ----------------------------------------------------- |
| R-19 | Show profiles with search and status in a UI       | index, detail and workload pages render with no console errors on mobile | 14        | T-44 to T-55, T-60, T-65, T-68, T-69, T-72, T-73      |
| R-20 | Start everything with Docker only                  | unzip, cd, docker compose up brings the app and Horizon up               | 15        | T-64, plus the 19 Final verification run              |
| R-21 | Submit README.md, AI.md and Firstname_Lastname.zip | 19-submission.md checklist passes                                          | 19        | none (checklist)                                      |

- Doc-only R- (R-17, R-18, R-21, R-23) are checked by the 6. VERIFY step and the prf-reviewer pass, not by Pest.
- R-20 has no full automated proof. T-64 checks the compose file. The 19 Final verification run checks the real start.

## Traceability matrix

| R-   | D-                              | T-                                               | Doc section                                         |
| ---- | ------------------------------- | ------------------------------------------------ | --------------------------------------------------- |
| R-1  | D-1, D-26, D-32                 | T-19, T-39                                       | 05 Revision guard, 04 Fixture catalogue             |
| R-2  | D-8                             | T-6 to T-9                                       | 05 Parser rules                                     |
| R-3  | D-7, D-8, D-35                  | T-10 to T-16, T-18, T-20, T-70                   | 05 Parser rules, 04 Client contract                 |
| R-4  | D-9, D-38                       | T-21, T-22, T-24                                 | 05 Revision guard                                   |
| R-5  | D-15, D-20, D-25                | T-25 to T-27                                     | 03 profiles, 07 Atomic claim                        |
| R-6  | D-23                            | T-20, T-23, T-75                                 | 03 profile_refresh_attempts, 05 State transitions   |
| R-7  | D-19                            | T-28                                             | 07 Interval rule                                    |
| R-8  | D-20, D-24                      | T-29 to T-31, T-76                               | 07 Due query, 07 Atomic claim, 07 Idempotent rerun  |
| R-9  | D-10 to D-13                    | T-17, T-32, T-33, T-35, T-36, T-61, T-83         | 06 Outcome classes, 06 Retry budget                 |
| R-10 | D-16 to D-18                    | T-34, T-37, T-77, T-81                           | 06 Account isolation                                |
| R-11 | D-9, D-14, D-15                 | T-39, T-63                                       | 06 Double processing defence                        |
| R-12 | D-14                            | T-38                                             | 06 Timeout chain                                    |
| R-13 | D-21                            | T-40, T-41, T-62                                 | 08 Log schema, 08 Redaction                         |
| R-14 | D-31                            | T-42, T-79, T-80                                 | 08 Metrics                                          |
| R-15 | D-22, D-24, D-33, D-36          | T-1 to T-5, T-42, T-43, T-67, T-78               | 09 Scenarios, 09 Parameters                         |
| R-16 | D-7, D-23, D-32                 | T-11, T-40, T-70                                 | 05 Memory rules, 04 Client contract                 |
| R-17 | none                            | none                                             | 13                                                  |
| R-18 | D-24                            | none                                             | 12                                                  |
| R-19 | D-5, D-6, D-28                  | T-44 to T-55, T-60, T-65, T-68, T-69, T-72, T-73 | 14, 02 Routes                                       |
| R-20 | D-2, D-3, D-4, D-29, D-30, D-37 | T-64                                             | 15                                                  |
| R-21 | none                            | none                                             | 19                                                  |
| R-22 | D-27                            | T-58, T-59, T-82                                 | 04 Real adapter                                     |
| R-23 | none                            | none                                             | 11, README.md                                       |

- Every R- with code has at least one T-. Doc-only R- are listed with none on purpose.
- Security-only tests (T-41, T-64 to T-74) also map to 18 abuse cases.
