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
| likes                 | bigint unsigned    | yes  | null    | null until the first success                           |
| revision              | bigint unsigned    | yes  | null    | null until the first success                           |
| last_attempted_at     | timestamp          | yes  | null    | every attempt that reached the upstream                      |
| last_succeeded_at     | timestamp          | yes  | null    | only on outcome success                                |
| last_failed_at        | timestamp          | yes  | null    | only on a failure outcome                              |
| last_failure_code     | varchar(64)        | yes  | null    | RefreshOutcomeEnum value or ParseFailureEnum value     |
| last_failure_detail   | varchar(500)       | yes  | null    | truncated, redacted (08 Redaction)                     |
| consecutive_failures  | int unsigned       | no   | 0       | reset to 0 on success                                  |
| next_refresh_due_at   | timestamp          | yes  | null    | null means due now                                     |
| refresh_pending_since | timestamp          | yes  | null    | claim marker (07 Atomic claim)                         |
| created_at            | timestamp          | yes  |         |                                                        |
| updated_at            | timestamp          | yes  |         |                                                        |

| Index                            | Columns                                      | Purpose                     |
| -------------------------------- | -------------------------------------------- | --------------------------- |
| profiles_account_id_username_unique | account_id, username                      | R-5, upsert target          |
| profiles_due_index               | refresh_pending_since, next_refresh_due_at, id | DueProfilesQuery          |
| profiles_display_name_index      | display_name                                 | Scout LIKE search           |

- MySQL default collation utf8mb4_0900_ai_ci makes the unique index case-insensitive. RegisterProfileAction lowercases anyway so SQLite-era assumptions never matter.
- likes and revision have no CHECK constraint. Unsigned types reject negatives at the database. revision greater than 0 is enforced by the parser before any write (05).
- Fillable: account_id, username, display_name. State columns are written only through query builder updates inside Actions, never mass assigned from input.
- Casts: likes integer, revision integer, consecutive_failures integer, every timestamp immutable_datetime.
