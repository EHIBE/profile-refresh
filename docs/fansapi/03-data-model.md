# FansAPI Data Model

- Purpose: every planned table, column, index, constraint, factory and seeder.
- Read before: any migration, model, factory, seeder or query.
- Owner ticket: PRF-2 (data model). PRF-11 adds the workload tables.

## Tables

| Table                     | Slice    | Model                 | Write pattern                    |
| ------------------------- | -------- | --------------------- | -------------------------------- |
| customer_accounts         | Profiles | CustomerAccount       | seeded, workload creates per run |
| profiles                  | Profiles | Profile               | upsert, conditional UPDATE       |
| profile_refresh_attempts  | Profiles | ProfileRefreshAttempt | append-only INSERT               |
| workload_runs             | Workload | WorkloadRun           | INSERT at start, UPDATE at end   |
| workload_samples          | Workload | WorkloadSample        | append-only INSERT, 1 per second |

- All timestamps are UTC. Models cast them to immutable_datetime.
- The customer account table is customer_accounts so it never collides with the Accounts slice. Its foreign key column is account_id as the brief names it (D-25).
- No morph map. No polymorphic relation exists.
- MySQL 9.7 everywhere, tests included (D-2, D-29).


## customer_accounts

| Column     | Type                 | Null | Default | Notes                         |
| ---------- | -------------------- | ---- | ------- | ----------------------------- |
| id         | bigint unsigned PK   | no   | auto    |                               |
| name       | varchar(100)         | no   |         | unique                        |
| is_heavy   | boolean              | no   | false   | routes jobs to refresh-heavy (D-17) |
| created_at | timestamp            | yes  |         |                               |
| updated_at | timestamp            | yes  |         |                               |

- Fillable: name, is_heavy.

## profiles

| Column                | Type               | Null | Default | Notes                                                  |
| --------------------- | ------------------ | ---- | ------- | ------------------------------------------------------ |
| id                    | bigint unsigned PK | no   | auto    |                                                        |
| account_id            | bigint unsigned FK | no   |         | references customer_accounts.id, restrict on delete    |
| username              | varchar(64)        | no   |         | lowercased, pattern D-35                               |
| display_name          | varchar(255)       | yes  | null    | upstream name field. Scout searchable                  |
| details               | json               | yes  | null    | allowlisted public profile fields (04 Payload shape). Merged per refresh, a missing field keeps its stored value |
| likes                 | bigint unsigned    | yes  | null    | null until the first success                           |
| revision              | bigint unsigned    | yes  | null    | null until the first success                           |
| last_attempted_at     | timestamp          | yes  | null    | every attempt that reached the upstream                |
| last_succeeded_at     | timestamp          | yes  | null    | only on outcome success                                |
| last_failed_at        | timestamp          | yes  | null    | only on a failure outcome                              |
| last_failure_code     | varchar(64)        | yes  | null    | a FailureCodeEnum value or a ParseFailureEnum value    |
| last_failure_detail   | varchar(500)       | yes  | null    | built from outcome, status and code, never body text (08 Redaction) |
| consecutive_failures  | int unsigned       | no   | 0       | reset to 0 on success                                  |
| next_refresh_due_at   | timestamp          | yes  | null    | null means due now                                     |
| refresh_pending_since | timestamp          | yes  | null    | claim marker (07 Atomic claim)                         |
| created_at            | timestamp          | yes  |         |                                                        |
| updated_at            | timestamp          | yes  |         |                                                        |

| Index                               | Columns                                        | Purpose                     |
| ----------------------------------- | ---------------------------------------------- | --------------------------- |
| profiles_account_id_username_unique | account_id, username                           | R-5, upsert target          |
| profiles_due_index                  | refresh_pending_since, next_refresh_due_at, id | DueProfilesQuery            |
| profiles_display_name_index         | display_name                                   | Scout LIKE search           |

- MySQL default collation utf8mb4_0900_ai_ci makes the unique index case-insensitive. RegisterProfileAction lowercases anyway, so the stored form is always canonical.
- likes and revision have no CHECK constraint. Unsigned types reject negatives at the database. revision greater than 0 is enforced by the parser before any write (05).
- Fillable: account_id, username, display_name. State columns are written only through query builder updates inside Actions, never mass assigned from input. T-71 asserts getFillable() equals this list.
- Casts: details array, likes integer, revision integer, consecutive_failures integer, every timestamp immutable_datetime.

### FailureCodeEnum

Upstream slice. Values stored in last_failure_code when the failure is not a parse rejection.

| Case             | Value             | From                                   |
| ---------------- | ----------------- | -------------------------------------- |
| Timeout          | timeout           | connect or read timeout                |
| ConnectionFailed | connection_failed | refused or reset connection            |
| RedirectRefused  | redirect_refused  | any 3xx                                |
| RateLimited      | rate_limited      | 429                                    |
| ServerError      | server_error      | 500 to 599                             |
| Unauthorized     | unauthorized      | 401                                    |
| Forbidden        | forbidden         | 403                                    |
| NotFound         | not_found         | 404                                    |
| Gone             | gone              | 410                                    |
| ClientError      | client_error      | any other 400 to 499                   |
| RetryExhausted   | retry_exhausted   | FinalizeFailedRefreshAction            |

- The exact HTTP status lives in profile_refresh_attempts.http_status, so the code never embeds it.

## profile_refresh_attempts

Append-only. No UPDATE or DELETE path exists in code. ProfileRefreshAttempt has no updated_at.

| Column            | Type                 | Null | Notes                                                     |
| ----------------- | -------------------- | ---- | --------------------------------------------------------- |
| id                | bigint unsigned PK   | no   |                                                           |
| profile_id        | bigint unsigned FK   | no   | references profiles.id, restrict on delete                |
| account_id        | bigint unsigned FK   | no   | references customer_accounts.id, restrict on delete       |
| job_uuid          | char(36)             | yes  | queue job uuid, stable across releases. null when run inline |
| attempt           | smallint unsigned    | no   | queue attempts() value at the time of the row             |
| outcome           | varchar(32)          | no   | RefreshOutcomeEnum value                                  |
| http_status       | smallint unsigned    | yes  | null for timeout and cooldown_skipped                     |
| revision_seen     | bigint unsigned      | yes  | revision in the body when it parsed as an integer        |
| payload_sha256    | char(64)             | yes  | sha256 of the bytes read (D-23)                           |
| payload_bytes     | int unsigned         | yes  | bytes read, capped at D-7 plus 1                          |
| payload_excerpt   | varchar(512)         | yes  | failure outcomes only, redacted                           |
| duration_ms       | int unsigned         | no   | upstream call wall time. 0 for cooldown_skipped           |
| peak_memory_bytes | bigint unsigned      | no   | memory_get_peak_usage(true) at row time                   |
| created_at        | timestamp            | no   | Clock now                                                 |

| Index                                  | Columns                 | Purpose                         |
| -------------------------------------- | ----------------------- | ------------------------------- |
| profile_refresh_attempts_profile_index | profile_id, id          | detail timeline, newest first   |
| profile_refresh_attempts_account_index | account_id, created_at  | per-account 429 rate, report    |
| profile_refresh_attempts_outcome_index | outcome, created_at     | M-1, alert queries              |
| profile_refresh_attempts_job_index     | job_uuid                | transient attempt count per job (06) |

- Fillable: every column except id. Rows are built from typed DTOs inside RefreshProfileAction, never from request input.

### RefreshOutcomeEnum

| Case            | Value            | Counts as true success (M-1) | Written by            |
| --------------- | ---------------- | ---------------------------- | --------------------- |
| Success         | success          | yes                          | fixed and legacy path |
| Duplicate       | duplicate        | no                           | fixed path            |
| Stale           | stale            | no                           | fixed and legacy path |
| RateLimited     | rate_limited     | no                           | fixed path            |
| ServerError     | server_error     | no                           | fixed path            |
| Timeout         | timeout          | no                           | fixed path            |
| Malformed       | malformed        | no                           | fixed path            |
| Permanent       | permanent        | no                           | fixed path            |
| CooldownSkipped | cooldown_skipped | no                           | fixed path            |
| Corrupted       | corrupted        | no                           | legacy path only      |

- Legacy rows record the truth, not what the legacy handler claims. LegacyRefreshProfileAction classifies with the fixed engines before the legacy write. A legacy write that stores a value other than the parsed likes, or overwrites a higher revision, is recorded as corrupted with the real http_status (D-33).


## workload_runs

| Column             | Type               | Null | Notes                                  |
| ------------------ | ------------------ | ---- | -------------------------------------- |
| id                 | bigint unsigned PK | no   |                                        |
| mode               | varchar(16)        | no   | WorkloadModeEnum value                 |
| seed               | int unsigned       | no   | default 2026                           |
| busy_jobs          | smallint unsigned  | no   | N, default 40                          |
| calm_profiles      | smallint unsigned  | no   | M, default 10                          |
| rate_limit_seconds | smallint unsigned  | no   | W, default 20                          |
| latency_min_ms     | smallint unsigned  | no   | default 50                             |
| latency_max_ms     | smallint unsigned  | no   | default 150                            |
| workers            | tinyint unsigned   | no   | default 4, recorded, not enforced      |
| busy_account_id    | bigint unsigned    | no   | plain id, no foreign key across slices |
| calm_account_id    | bigint unsigned    | no   | plain id, no foreign key across slices |
| completed_jobs     | int unsigned       | no   | final Queue::after counter, default 0  |
| upstream_calls     | int unsigned       | no   | final RequestSending counter for the upstream host, default 0 (M-2) |
| started_at         | timestamp          | no   |                                        |
| finished_at        | timestamp          | yes  |                                        |
| created_at         | timestamp          | yes  |                                        |
| updated_at         | timestamp          | yes  |                                        |

- Live counters sit in the redis cache store under workload:{run_id}:completed and workload:{run_id}:upstream_calls while the run is active. RunWorkloadCommand or SampleWorkloadJob copies them into these columns at finish.

## workload_samples

| Column                 | Type               | Null | Notes                                   |
| ---------------------- | ------------------ | ---- | --------------------------------------- |
| id                     | bigint unsigned PK | no   |                                         |
| workload_run_id        | bigint unsigned FK | no   | references workload_runs.id, cascade on delete |
| sampled_at             | timestamp          | no   |                                         |
| oldest_pending_age_ms  | int unsigned       | yes  | M-3 input, null when nothing is pending |
| pending_count          | int unsigned       | no   |                                         |
| completed_jobs         | int unsigned       | no   | counter value at sample time            |

- Index workload_samples_run_index on workload_run_id, sampled_at.
- Fillable on both: every column except id and timestamps. Values come from StartWorkloadData and SampleWorkloadAction, never from raw request input.


## Factories

All in database/factories/, final, with states. Values are synthetic.

| Factory                      | States                                                                 |
| ---------------------------- | ---------------------------------------------------------------------- |
| CustomerAccountFactory       | heavy()                                                                |
| ProfileFactory               | neverSucceeded(), succeeded(int $likes, int $revision), failing(string $code), pending(), dueNow(), notDue() |
| ProfileRefreshAttemptFactory | outcome(RefreshOutcomeEnum $outcome), forJob(string $job_uuid)         |
| WorkloadRunFactory           | legacy(), fixed(), finished(int $completed_jobs, int $upstream_calls)  |
| WorkloadSampleFactory        | none                                                                   |

## Seeders

| Seeder         | Rows                                                                                         |
| -------------- | -------------------------------------------------------------------------------------------- |
| DatabaseSeeder | calls ProfilesSeeder                                                                         |
| ProfilesSeeder | customer_accounts Busy Agency (synthetic, is_heavy true) and Calm Agency (synthetic)         |
|                | profile madison420ivy on Calm Agency, display_name Madison Ivy (synthetic), likes 120000, revision 10, last_succeeded_at seed time, next_refresh_due_at null |
|                | 4 synthetic profiles per account named busy-demo-1 to busy-demo-4 and calm-demo-1 to calm-demo-4, never succeeded |

- ProfilesSeeder uses firstOrCreate keyed on account name and on (account_id, username), and sets state columns only on create. The init step reruns it on every docker compose up (15), so a rerun never duplicates rows or resets refreshed data.
- next_refresh_due_at null on madison420ivy makes the first scheduler tick fetch it. The fake upstream answers with the new format at revision 11 (04), so the demo shows 120000 rev 10 becoming 121000 rev 11.
- Workload profiles are created per run by StartWorkloadAction through CreateCustomerAccountAction and RegisterProfileAction, not by the seeder.
