# FansAPI Docs Index

- Purpose: entry point for every FansAPI doc, version pins and the ID registry.
- Read before: any file under docs/fansapi/, README.md or AI.md.
- Owner ticket: PRF-0 (docs). Build tickets PRF-1 to PRF-15 in 16-build-plan.md.

## Doc map

| File                          | Audience | Holds                                                         |
| ----------------------------- | -------- | ------------------------------------------------------------- |
| README.md                     | human    | quick start, demo, failure story, fix, limits, time spent     |
| AI.md                         | human    | AI tools used, hand checks, caught mistakes, unverified items |
| 00-index.md                   | agent    | this map, versions, ID registry                               |
| 01-brief.md                   | agent    | R- requirements, weights, incident facts, traceability        |
| 02-architecture.md            | agent    | slices, FeatureMap edges, layer table, sequences              |
| 03-data-model.md              | agent    | tables, indexes, factories, seeders                           |
| 04-upstream-contract.md       | agent    | fixtures, fake upstream, real adapter                         |
| 05-refresh-pipeline.md        | agent    | parser rules, revision guard, transactions, state transitions |
| 06-queue-retries-isolation.md | agent    | outcome classes, backoff, timeout chain, isolation, Horizon   |
| 07-scheduling.md              | agent    | intervals, due query, atomic claim, idempotent rerun          |
| 08-observability.md           | agent    | log schema, redaction, tracing one profile, M- metrics        |
| 09-workload.md                | agent    | workload scenarios, parameters, commands, results table       |
| 10-test-plan.md               | agent    | every T- with path, dataset, expectation, command             |
| 11-incident-report.md         | agent    | blameless postmortem                                          |
| 12-production-runbook.md      | agent    | first 15 minutes, rollout, rollback, verification             |
| 13-scaling-50m.md             | agent    | 50M per day capacity reasoning                                |
| 14-frontend.md                | agent    | Inertia React TS pages, props, browser tests                  |
| 15-setup-docker.md            | agent    | Sail compose services, init step, ports, Windows notes        |
| 16-build-plan.md              | agent    | ordered build tickets with R- and T-                          |
| 17-decisions.md               | agent    | D- decision log with doc citations                            |
| 18-threat-model.md            | agent    | OWASP Top 10:2025 mapping, abuse cases                        |
| 19-submission.md              | agent    | submission checklist and zip command                          |
| 20-interview-prep.md          | agent    | 30 minute call script                                         |


## Load-when rules

| Task                                      | Load in order          |
| ----------------------------------------- | ---------------------- |
| Any build ticket                          | 16, 02, the ticket doc |
| Migration, model, factory, seeder         | 03, 05                 |
| Upstream client, fixtures, fake endpoint  | 04, 18                 |
| Parser, refresh Action, revision guard    | 05, 03, 10             |
| Job, retries, Horizon, isolation, locks   | 06, 05, 17             |
| Scheduler command, intervals              | 07, 03                 |
| Logging, metrics, report                  | 08, 09                 |
| Workload command, broken versus fixed run | 09, 08, 06             |
| Any test                                  | 10, then the owner doc |
| Inertia page, React component             | 14, 18                 |
| Docker, Sail, CI database                 | 15, 17                 |
| Security question                         | 18                     |
| Submission, zip                           | 19                     |
| Interview call                            | 20, 11, README.md      |

- Rule: a fact lives in exactly one doc. Other docs cite it by ID.
- Rule: a conflict between a doc and CLAUDE.md is resolved in favour of CLAUDE.md, then the doc is fixed.
- Rule: a doc that names a class, config key or command not in CLAUDE.md lists it as planned in 16-build-plan.md.
