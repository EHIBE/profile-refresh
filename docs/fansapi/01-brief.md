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
