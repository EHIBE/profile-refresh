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
