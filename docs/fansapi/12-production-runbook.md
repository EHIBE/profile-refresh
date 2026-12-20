# FansAPI Production Runbook

- Purpose: what an on-call engineer does in the first 15 minutes, how the fix rolls out and when to roll back.
- Read before: running any command in this doc against a real environment.
- Owner ticket: PRF-0 (runbook). Commands marked planned are built in PRF-8 and PRF-10.

## First 15 minutes

Queries run against the primary in read-only mode. Times are UTC.

| Minute | Step                                   | Command or query                                                                                         | Look for                                       |
| ------ | -------------------------------------- | -------------------------------------------------------------------------------------------------------- | ---------------------------------------------- |
| 0 to 2 | Stop writes of 0 likes                 | php artisan horizon:pause                                                                                | no new refresh.attempt lines                    |
| 2 to 4 | Check upstream status and samples      | php artisan upstream:probe madison420ivy (planned)                                                       | status, outcome, ParseFailureEnum, payload bytes. No body is printed |
| 4 to 6 | Compare completed jobs with true successes | Horizon completed jobs per minute versus SELECT COUNT(*) FROM profile_refresh_attempts WHERE outcome = 'success' AND created_at >= UTC_TIMESTAMP() - INTERVAL 15 MINUTE | M-4 above 0 means success is being faked |
| 6 to 8 | Oldest wait per queue                  | Horizon Metrics, Queues tab, and SELECT TIMESTAMPDIFF(SECOND, MIN(refresh_pending_since), UTC_TIMESTAMP()) FROM profiles WHERE refresh_pending_since IS NOT NULL | M-3 rising |
| 8 to 10 | 429 rate per account                  | SELECT account_id, COUNT(*) FROM profile_refresh_attempts WHERE http_status = 429 AND created_at >= UTC_TIMESTAMP() - INTERVAL 15 MINUTE GROUP BY account_id ORDER BY 2 DESC | one account far above the rest |
| 10 to 12 | Pause the busy account               | php artisan profiles:cooldown <account_id> 1800 (planned)                                                | its jobs log refresh.released reason cooldown  |
| 12 to 15 | Decide and communicate               | 20 Status update wording                                                                                 | rollout path chosen, customers told            |

- Pausing Horizon stops data loss at once. Profiles go stale but keep their last good value. Stale is recoverable, 0 is not.
- Never answer this incident by switching refresh.handler to legacy. Legacy is the cause.
