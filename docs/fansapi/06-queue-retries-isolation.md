# FansAPI Queue, Retries and Isolation

- Purpose: how RefreshProfileJob retries, how long everything may take and how one account is kept from starving the rest.
- Read before: RefreshProfileJob, its middleware, BackoffEngine, config/horizon.php, config/queue.php.
- Owner ticket: PRF-7 (job and retries), PRF-8 (isolation).

## Outcome classes

| Outcome         | Retry | Delay before next attempt (D-11, D-12)                                       | Counts against              | Alert                         |
| --------------- | ----- | ---------------------------------------------------------------------------- | --------------------------- | ----------------------------- |
| Success         | no    | none                                                                         | nothing                     | no                            |
| Duplicate       | no    | none                                                                         | nothing                     | no                            |
| Stale           | no    | none                                                                         | nothing                     | no                            |
| RateLimited     | yes   | Retry-After in 1 to 300 s: that value plus roll 0 to 5 s. Else full jitter, base 5 s, cap 300 s | retryUntil only | 12 threshold on 429 rate per account |
| ServerError     | yes   | full jitter, base 2 s, cap 60 s                                              | transient budget 5 and retryUntil | on exhaustion           |
| Timeout         | yes   | same as ServerError                                                          | transient budget 5 and retryUntil | on exhaustion           |
| Malformed       | no    | none, job finishes, terminal state                                           | nothing                     | yes, every occurrence         |
| Permanent       | no    | none, job finishes, terminal state                                           | nothing                     | 401 and 403 only              |
| CooldownSkipped | yes   | remaining cooldown plus roll 0 to 2 s                                        | retryUntil only             | no                            |
| Funnel full     | yes   | roll 1 to 5 s, no attempt row                                                | retryUntil only             | no                            |
| Overlap         | yes   | 5 s (WithoutOverlapping releaseAfter)                                        | retryUntil only             | no                            |

- Full jitter: delay = roll in 0 to min(cap, base times 2 to the power n minus 1), floored at 1 s. n is the count of earlier attempt rows with the same outcome class for this job_uuid plus 1.
- Malformed is not retried because a drifted schema returns the same body on every retry. Retrying only burns upstream quota (C-1).
- The job releases itself with $this->release($delay) for every retried class. It does not throw for expected outcomes, so maxExceptions only ever counts unexpected exceptions.
