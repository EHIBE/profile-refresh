# FansAPI Observability

- Purpose: log schema, redaction, tracing one profile and the M- metric definitions.
- Read before: RefreshLogContext, config/logging.php, WorkloadReportCommand, any alert or metric.
- Owner ticket: PRF-10 (logging). PRF-11 implements the metrics in the report.

## Log channel

| Key       | Value                                                  |
| --------- | ------------------------------------------------------ |
| Channel   | refresh in config/logging.php                          |
| Driver    | single                                                 |
| Path      | storage/logs/refresh.log                               |
| Formatter | Monolog\Formatter\JsonFormatter, one JSON object per line |
| Level     | info                                                   |
| Processor | App\Shared\Logging\RedactSecretsProcessor (planned, PRF-10) |

- Context is set once per job by the RefreshLogContext job middleware with Log::withContext (search-docs: Logging, Contextual Information, which points to job middleware for queued jobs).
- Wiring the processor through the channel processors key is UNVERIFIED. The fallback is a tap class that pushes the processor, per search-docs: Logging, Customizing Monolog for Channels.
- In Docker the project folder is bind mounted, so the host sees the same storage/logs/refresh.log.


## Log schema

Every line on the refresh channel carries these context keys. A missing value is null, never absent (T-40).

| Key               | Type        | Source                                                                        |
| ----------------- | ----------- | ----------------------------------------------------------------------------- |
| request_id        | string uuid | scheduler run id or HTTP request id from AssignRequestId, carried in the job payload |
| account_id        | int         | job property                                                                  |
| profile_id        | int         | job property                                                                  |
| job_uuid          | string uuid | $this->job->uuid()                                                            |
| attempt           | int         | $this->attempts()                                                             |
| outcome           | string      | RefreshOutcomeEnum value, null before the call                                |
| http_status       | int         | UpstreamResponseData status                                                   |
| duration_ms       | int         | UpstreamResponseData duration_ms                                              |
| revision_seen     | int         | parsed revision when it is an integer                                         |
| peak_memory_bytes | int         | memory_get_peak_usage(true)                                                   |
| mode              | string      | handler value from the job payload (D-36), so a worker logs the mode the job was claimed with |

| Message                 | Level    | When                                                    |
| ----------------------- | -------- | ------------------------------------------------------- |
| refresh.claimed         | info     | scheduler claimed a profile                             |
| refresh.attempt         | info     | one upstream call classified                            |
| refresh.released        | info     | job released, adds delay_seconds and reason             |
| refresh.cooldown_set    | warning  | 429 set the account cooldown, adds cooldown_seconds     |
| refresh.failed          | warning  | terminal failure state written                          |
| refresh.alert           | critical | RaiseRefreshAlertListener, malformed or retry_exhausted |
| workload.trigger_denied | warning  | workload.run refused, adds route and ip                 |

## Redaction

RedactSecretsProcessor is attached to every log channel, not only refresh. It replaces matching values with the string [redacted] before the formatter runs.

| Match                                                                                                   | Applies to                     |
| ------------------------------------------------------------------------------------------------------- | ------------------------------ |
| header names Authorization, Cookie, Set-Cookie, Proxy-Authorization                                     | any headers array in context   |
| context keys containing token, secret, password, signature, session, cookie, authorization (case-insensitive) | context and extra at any depth |
| any substring equal to a configured upstream.onlyfans credential of 8 or more characters                | message, context and extra     |

- Raw upstream bodies are never logged. Lines carry payload_sha256 and payload_bytes only. The redacted 512 byte excerpt lives in profile_refresh_attempts, not in logs (D-23).
- last_failure_detail is built from the outcome, status and failure code, never from body text.
- The upstream clients never call throw(), and their exceptions carry no URL, headers or body (04 Client contract). The Docker php.ini sets zend.exception_ignore_args On, so stack traces in the default channel, failed_jobs.exception and Horizon hold no argument values.
- The JSON formatter escapes every string, so a hostile username cannot break a line or inject a fake field (18 A05).
- T-41 seeds sentinel strings into the cookie, signing and token config, embeds them inside longer strings, runs a full refresh cycle including a 401, an unexpected exception and a failed job, and asserts none of the sentinels appears in the refresh log, the default log or failed_jobs.exception.

## Follow one profile

Example: madison420ivy, profile id 1, through a 429, a 500 and a recovery.

1. Find the id.

   ```sh
   docker compose exec mysql mysql -usail -ppassword laravel -e "SELECT id, account_id FROM profiles WHERE username = 'madison420ivy'"
   ```

2. Read every log line for it in order.

   ```sh
   docker compose exec laravel.test grep "profile_id.:1,.*channel.:.local" storage/logs/refresh.log
   ```

3. Narrow to failures and releases.

   ```sh
   docker compose exec laravel.test grep "profile_id.:1,.*channel.:.local" storage/logs/refresh.log | grep -E 'refresh\.(released|failed|alert|cooldown_set)'
   ```

4. Follow one job across releases.

   ```sh
   docker compose exec laravel.test grep '"job_uuid":"<uuid from step 2>"' storage/logs/refresh.log
   ```

5. Confirm the stored truth.

   ```sh
   docker compose exec mysql mysql -usail -ppassword laravel -e "SELECT id, outcome, http_status, revision_seen, duration_ms, created_at FROM profile_refresh_attempts WHERE profile_id = 1 ORDER BY id"
   ```

6. In Horizon, open Monitoring, add tag profile:1 and read the job history.

- Expected shape: attempt rows rate_limited, then server_error, then success with revision_seen 11. The profile row then shows likes 121000, revision 11, consecutive_failures 0.
- sail and password are the Sail default database credentials for local Docker only (15).


## Metrics

Computed by BuildWorkloadReportAction for one workload run window and its two account ids. Raw data comes through Profiles Contracts/RefreshMetricsQuery, which returns attempt counts by outcome and http_status, duration and memory figures, and per-profile likes, revision and pending state. Workload derives the metrics.

| ID  | Metric                               | Definition                                                                                   | Source                                |
| --- | ------------------------------------ | -------------------------------------------------------------------------------------------- | ------------------------------------- |
| M-1 | True successful refreshes            | count of attempt rows with outcome success                                                   | RefreshMetricsQuery                   |
| M-2 | Upstream calls per true success      | upstream_calls divided by M-1. Undefined when M-1 is 0                                       | workload_runs.upstream_calls, M-1     |
| M-3 | Oldest waiting refresh age           | max oldest_pending_age_ms over the run samples. Age is now minus the oldest refresh_pending_since | workload_samples                  |
| M-4 | Completed jobs versus true successes | completed_jobs minus M-1                                                                     | workload_runs.completed_jobs, M-1     |
| M-5 | Final stored state                   | likes and revision per profile, plus the count whose likes differ from the FakeProfileEngine truth, compared in Workload | RefreshMetricsQuery, FakeProfileEngine |
| M-6 | 429 rate per account                 | attempt rows with http_status 429 per account per minute                                     | RefreshMetricsQuery                   |
| M-7 | Peak memory per attempt              | max peak_memory_bytes                                                                        | RefreshMetricsQuery                   |
| M-8 | Attempt duration                     | p50 and p95 of duration_ms                                                                   | RefreshMetricsQuery                   |

- M-1 never uses job completions. The legacy path writes corrupted instead of success when its write disagrees with the parsed response, so M-1 is honest in both modes (03 RefreshOutcomeEnum).
- completed_jobs counts JobProcessed events for refresh jobs that were neither released nor failed, through a Queue::after callback in WorkloadFeatureProvider. Whether JobProcessed fires for released jobs is UNVERIFIED, so the callback checks isReleased() and hasFailed() itself.
- upstream_calls counts Illuminate\Http\Client\Events\RequestSending events whose host is the upstream host. It includes the hidden inner retries of the legacy Http::retry, which attempt rows cannot see. Both counters live in the redis cache store during a run and are copied into workload_runs at finish (03).
- M-3 is measured from the database, not from Horizon internals, so it works the same in tests and Docker (D-31).
- M-4 and M-5 are workload metrics. In production, M-4 is read as Horizon completed jobs per minute minus success attempt rows per minute (12), and M-5 is replaced by the count of profiles stored at likes 0.
- Horizon wait time and throughput screens are a second view, not a source for the report.
