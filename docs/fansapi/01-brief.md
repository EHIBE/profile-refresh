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
