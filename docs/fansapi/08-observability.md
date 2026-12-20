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

| Key               | Type        | Source                                              |
| ----------------- | ----------- | --------------------------------------------------- |
| request_id        | string uuid | scheduler run id or HTTP request id from AssignRequestId, passed into the job |
| account_id        | int         | job property                                        |
| profile_id        | int         | job property                                        |
| job_uuid          | string uuid | $this->job->uuid()                                  |
| attempt           | int         | $this->attempts()                                   |
| outcome           | string      | RefreshOutcomeEnum value, null before the call      |
| http_status       | int         | UpstreamResponseData status                          |
| duration_ms       | int         | UpstreamResponseData duration_ms                    |
| revision_seen     | int         | parsed revision when it is an integer               |
| peak_memory_bytes | int         | memory_get_peak_usage(true)                         |
| mode              | string      | refresh.handler value                               |

| Message                 | Level    | When                                               |
| ----------------------- | -------- | -------------------------------------------------- |
| refresh.claimed         | info     | scheduler claimed a profile                        |
| refresh.attempt         | info     | one upstream call classified                       |
| refresh.released        | info     | job released, adds delay_seconds and reason        |
| refresh.cooldown_set    | warning  | 429 set the account cooldown, adds cooldown_seconds |
| refresh.failed          | warning  | terminal failure state written                     |
| refresh.alert           | critical | RaiseRefreshAlertListener, malformed or retry_exhausted |
| workload.trigger_denied | warning  | workload.run refused, adds route and ip            |


## Redaction

RedactSecretsProcessor replaces matching values with the string [redacted] before the formatter runs.

| Match                                   | Applies to               |
| --------------------------------------- | ------------------------ |
| header names Authorization, Cookie, Set-Cookie, Proxy-Authorization | any headers array in context |
| context keys containing token, secret, password, signature, session, cookie, authorization (case-insensitive) | context and extra at any depth |
| values equal to any configured upstream.onlyfans credential | every string in context |

- Raw upstream bodies are never logged. Lines carry payload_sha256 and payload_bytes only. The redacted 512 byte excerpt lives in profile_refresh_attempts, not in logs (D-23).
- last_failure_detail is built from the outcome, status and parse failure code, never from body text.
- The JSON formatter escapes every string, so a hostile username cannot break a line or inject a fake field (18 A05).
- T-41 seeds sentinel strings into the cookie, signing and token config, runs a full refresh cycle including a 401, and asserts none of the sentinels appears in the captured log output.


## Follow one profile

Example: madison420ivy, profile id 1, through a 429, a 500 and a recovery.

1. Find the id.

   ```sh
   docker compose exec mysql mysql -usail -ppassword laravel -e "SELECT id, account_id FROM profiles WHERE username = 'madison420ivy'"
   ```

2. Read every log line for it in order.

   ```sh
   docker compose exec laravel.test grep '"profile_id":1,' storage/logs/refresh.log
   ```

3. Narrow to failures and releases.

   ```sh
   docker compose exec laravel.test grep '"profile_id":1,' storage/logs/refresh.log | grep -E 'refresh\.(released|failed|alert|cooldown_set)'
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
