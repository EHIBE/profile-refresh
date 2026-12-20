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


## Resolved versions

Resolved on 2026-12-20 with composer show, composer show --available, npm view and docker manifest inspect.

| Package or image          | Installed | Latest stable | Status         |
| ------------------------- | --------- | ------------- | -------------- |
| php                       | 8.5.14    | 8.5.14        | installed      |
| laravel/framework         | 13.48.0   | 13.48.0       | installed      |
| laravel/horizon           | none      | 5.52.0        | needs approval |
| laravel/scout             | none      | 11.11.0       | needs approval |
| inertiajs/inertia-laravel | none      | 3.8.0         | needs approval |
| laravel/sail              | none      | 1.72.0        | needs approval |
| @inertiajs/react          | none      | 3.12.0        | needs approval |
| @inertiajs/vite           | none      | 3.12.0        | needs approval |
| react                     | none      | 19.3.1        | needs approval |
| react-dom                 | none      | 19.3.1        | needs approval |
| @types/react              | none      | 19.3.4        | needs approval |
| @types/react-dom          | none      | 19.3.0        | needs approval |
| @vitejs/plugin-react      | none      | 6.3.1         | needs approval |
| typescript                | none      | 7.1.2         | needs approval |
| vite                      | ^8.0.0    | 8.4.4         | installed      |
| tailwindcss               | ^4.0.0    | 4.3.5         | installed      |
| playwright                | ^1.66.1   | 1.66.1        | installed      |
| mysql (Docker image)      | none      | 9.7.4 LTS     | D-2            |
| redis (Docker image)      | none      | 7 (pinned)    | D-3            |

- MySQL 26.10 Innovation exists and is newer. D-2 picks 9.7 LTS for its support window.
- Redis 8 exists. D-3 keeps Redis 7 as the target stack names it.
- Pins in composer.json and package.json use caret ranges on these versions. Lockfiles carry the exact build.


## ID registry

| Prefix        | Meaning                              | Owner doc                     | Range in use                              |
| ------------- | ------------------------------------ | ----------------------------- | ----------------------------------------- |
| R-            | requirement                          | 01-brief.md                   | R-1 to R-23                               |
| D-            | decision                             | 17-decisions.md               | D-1 to D-38                               |
| T-            | test                                 | 10-test-plan.md               | T-1 to T-83                               |
| K-            | risk                                 | 17-decisions.md (Risks)       | K-1 to K-13                               |
| M-            | metric                               | 08-observability.md (Metrics) | M-1 to M-8                                |
| S-, C-, L-    | symptom, cause, legacy case          | 01-brief.md                   | S-1 to S-5, C-1 to C-3, L-1 to L-5        |
| I-            | timeout invariant                    | 06-queue-retries-isolation.md | I-1 to I-6                                |
| RB-           | rollback trigger                     | 12-production-runbook.md      | RB-1 to RB-7                              |
| AS-, TB-, AB- | asset, trust boundary, abuse case    | 18-threat-model.md            | AS-1 to AS-6, TB-1 to TB-5, AB-1 to AB-12 |
| SB-           | submission item                      | 19-submission.md              | SB-1 to SB-8                              |
| F-            | follow-up                            | 11-incident-report.md         | F-1 to F-6                                |
| PRF-          | ticket                               | 16-build-plan.md              | PRF-0 to PRF-15                           |

- IDs are stable. A retired ID is marked retired, never reused.
- New IDs are appended at the end of the range and the range here is updated in the same commit.

## Status

- PRF-0 docs ticket writes Markdown only. No package, config, migration or test exists yet for anything these docs plan.
- Results sections across the docs hold empty tables until the build run measures them.
