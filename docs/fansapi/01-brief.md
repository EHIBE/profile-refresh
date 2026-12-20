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

Acceptance checks are testable. Owner doc holds the detail. Tests live in 10-test-plan.md.

### Data retrieval (70)

| ID   | Requirement                                                                 | Acceptance check                                                                 | Owner doc | Tests            |
| ---- | --------------------------------------------------------------------------- | -------------------------------------------------------------------------------- | --------- | ---------------- |
| R-1  | Fetch a profile by username from the upstream and store its likes           | madison420ivy fetched from the fake upstream stores likes 121000 and revision 11 | 05        | T-19, T-39       |
| R-2  | Accept both upstream formats                                                | likes at top level and at profile.likes both parse. Equal values in both parse   | 05        | T-6, T-7, T-9    |
| R-3  | Reject malformed responses before any write                                 | each rejection in 05 Parser rules leaves likes and revision unchanged            | 05        | T-10 to T-18, T-20 |
| R-4  | Never let older data overwrite newer data                                   | revision 10 after 11 keeps 11 and records stale. Equal revision records duplicate | 05       | T-21, T-22       |
| R-5  | One profile row per account and username                                    | registering the same username twice yields one row. Same profile dispatched twice queues once | 03 | T-25 to T-27 |
| R-6  | Record every attempt and keep attempted, succeeded and failed state apart    | each attempt writes one profile_refresh_attempts row. Failure leaves last_succeeded_at unchanged | 03 | T-20, T-23 |
| R-7  | Refresh profiles above 100000 likes every 24 h, others every 72 h          | 100001 gives 86400 s, 100000 gives 259200 s, never succeeded is due now          | 07        | T-28             |
| R-8  | Dispatch only due profiles and make a rerun dispatch nothing new            | second scheduler run dispatches 0 jobs                                           | 07        | T-29 to T-31     |
| R-16 | Keep memory low per refresh                                                 | body capped at D-7, no raw payload stored, peak memory logged per attempt        | 05        | T-11, T-40       |
| R-22 | Document a real OnlyFans client adapter, disabled by default                | driver defaults to fake. The real client refuses to run without opt-in           | 04        | T-59             |
