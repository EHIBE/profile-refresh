# FansAPI Scheduling

- Purpose: when a profile is due, how it is claimed and why a rerun dispatches nothing new.
- Read before: RefreshIntervalEngine, DueProfilesQuery, ClaimDueProfilesAction, DispatchDueProfilesCommand.
- Owner ticket: PRF-9 (scheduling).

## Interval rule

RefreshIntervalEngine, final readonly, one public execute(RefreshIntervalInput): RefreshIntervalResult. Epoch integers in, epoch integers out. No Carbon, no Clock (D-19).

| Input likes          | Input last_succeeded_epoch | interval_seconds | next_due_epoch                |
| -------------------- | -------------------------- | ---------------- | ----------------------------- |
| greater than 100000  | set                        | 86400 (24 h)     | last_succeeded_epoch plus 86400 |
| exactly 100000       | set                        | 259200 (72 h)    | last_succeeded_epoch plus 259200 |
| 0 to 99999           | set                        | 259200 (72 h)    | last_succeeded_epoch plus 259200 |
| null                 | null                       | 0                | null, due now                 |

- Boundary is strict. 100000 is not greater than 100000, so it gets 72 h (R-7, T-28).
- Duplicate and Stale outcomes call the engine with the stored likes and now as last_succeeded_epoch, so a confirmed-current profile waits a full interval.
- Terminal failures (Malformed, Permanent, retry_exhausted) set next_refresh_due_at to now plus 3600 s without the engine. A failing profile is retried hourly, not every minute.
