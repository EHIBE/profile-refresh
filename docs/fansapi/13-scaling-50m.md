# FansAPI Scaling to 50M Refreshes per Day

- Purpose: what to measure, where this design breaks first and what to change first at 50M refreshes per day.
- Read before: any capacity, sharding or infrastructure decision.
- Owner ticket: PRF-0 (analysis). No build ticket implements it.

## Arithmetic

| Quantity                         | Value                      | How                                  |
| -------------------------------- | -------------------------- | ------------------------------------ |
| Refreshes per day                | 50,000,000                 | target                               |
| Average arrival rate             | 579 per second             | 50,000,000 divided by 86,400 is 578.7 |
| Writes per refresh, this design  | 3                          | claim UPDATE, guarded UPDATE, attempt INSERT |
| Average write rate               | about 1,737 per second     | 579 times 3                          |
| Attempt rows per day             | at least 50,000,000        | one per attempt, more with retries   |
| Concurrency at 200 ms per job    | about 116 busy workers     | Little's law L = lambda times W, 579 times 0.2 |
| Concurrency at 1 s per job       | about 579 busy workers     | 579 times 1                          |

- W is the job duration. Upstream latency dominates it. 200 ms and 1 s bracket the fake latency range and the 10 s timeout, they are not measurements.
- Retries multiply everything. With M-2 at 1.2 the effective arrival rate is about 695 per second.
- This local run proves nothing at this scale. 4 workers on one laptop say nothing about 579 per second.
