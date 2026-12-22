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


## Rollout

| Stage | Setting                                                                     | Hold       | Exit when                                                     |
| ----- | --------------------------------------------------------------------------- | ---------- | ------------------------------------------------------------- |
| 0     | deploy with REFRESH_HANDLER=fixed while Horizon stays paused                | 0          | deploy healthy, Horizon still paused                          |
| 1     | REFRESH_ACCOUNT_ALLOWLIST=<one calm account id>, horizon:continue          | 30 min     | no rollback trigger fired, production M-4 is 0, the count of profiles at likes 0 stops rising |
| 2     | add the busy account                                                        | 30 min     | RB-7 not fired, other accounts M-3 flat                       |
| 3     | REFRESH_ACCOUNT_ALLOWLIST empty (all accounts)                              | 2 h        | no trigger fired                                              |
| 4     | backfill F-4: set next_refresh_due_at null for profiles with likes 0 refreshed after T0, in batches of 1000 by id | until done | backfill count reaches 0 |

- REFRESH_HANDLER and REFRESH_ACCOUNT_ALLOWLIST feed config refresh.handler and refresh.account_allowlist (D-24). ProfilesFeatureProvider injects the allowlist into ClaimDueProfilesAction, which claims only allowlisted accounts when the list is set.
- Every stage change is a config change plus php artisan config:cache and horizon:terminate so workers pick it up.
- Production M-4 is Horizon completed jobs per minute minus success attempt rows per minute. The workload M-4 and M-5 of 08 need workload tables and FakeProfileEngine, so they are not used here.

## Rollback triggers

RB-1 to RB-6: pause, not legacy. Run php artisan horizon:pause, keep the fixed code deployed and investigate. RB-7 cools one account instead of pausing everything.

| ID   | Trigger                                                                 | Threshold                          | Window | Response                       |
| ---- | ----------------------------------------------------------------------- | ---------------------------------- | ------ | ------------------------------ |
| RB-1 | production M-4, Horizon completed jobs minus success attempt rows, on enabled accounts | above 2 percent of completed jobs | 10 min | pause                |
| RB-2 | failed_jobs inserts for refresh jobs                                    | above 5 percent of dispatched      | 10 min | pause                          |
| RB-3 | M-3 oldest waiting refresh age                                          | above 900 s and rising             | 10 min | pause                          |
| RB-4 | M-8 p95 attempt duration                                                | above 8000 ms (HTTP total is 10 s) | 10 min | pause                          |
| RB-5 | any success attempt whose revision_seen is below the previous success revision for that profile | 1 row     | any    | pause                          |
| RB-6 | malformed outcomes                                                      | above 1 percent of attempts        | 5 min  | pause                          |
| RB-7 | M-6 429 rate on one account                                             | above 30 per minute                | 5 min  | profiles:cooldown that account for 1800 s |

- RB-5 should be impossible with the revision guard. One row means the guard is broken and every write is suspect.
- RB-6 can mean new upstream drift rather than a bug in the fix. The response is the same: pause, then read upstream:probe output.
- Thresholds are starting values for this exercise, not measured production baselines. Tune them after the first week of real data.

## Recovery verification

| Check                          | Query                                                                                                         | Pass                         |
| ------------------------------ | ------------------------------------------------------------------------------------------------------------- | ---------------------------- |
| No profiles left at 0 after T0 | SELECT COUNT(*) FROM profiles WHERE likes = 0 AND last_succeeded_at >= :t0                                    | only profiles whose upstream truly reports 0 |
| True successes match completions | M-4 over the last hour                                                                                      | 0                            |
| Revisions only move forward    | RB-5 query over all attempts since the deploy                                                                 | 0 rows                       |
| Backlog drained                | M-3                                                                                                           | below 300 s                  |
| Due backlog drained            | SELECT COUNT(*) FROM profiles WHERE refresh_pending_since IS NULL AND (next_refresh_due_at IS NULL OR next_refresh_due_at <= UTC_TIMESTAMP()) | falls every minute to near 0 |
| Busy account isolated          | M-6 for the busy account versus M-3 for the rest                                                              | others flat while busy is cooled |

- Declare recovery when every check passes for 60 minutes in a row. Then tell the affected customers it is resolved.
