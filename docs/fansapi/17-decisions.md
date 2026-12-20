# FansAPI Decisions

- Purpose: every D- decision with context, alternatives, consequences and its doc citation. Also the K- risk register.
- Read before: changing any value or design choice another doc cites by D-.
- Owner ticket: PRF-0. A later ticket that changes a decision appends a new D- and marks the old one superseded.

Citations name the search-docs topic as Package, Page, Section. UNVERIFIED marks a claim not checked against docs or source.

## Platform

| ID  | Decision | Context | Alternatives | Consequences | Citation |
| --- | -------- | ------- | ------------ | ------------ | -------- |
| D-1 | New slices Upstream, Profiles, Workload. Edges Profiles to Upstream and Workload to Profiles. Needs approval | CLAUDE.md vertical slices, FeatureMap allowlist | one Profiles slice holding everything | three providers, two edges, clean ownership | CLAUDE.md Architecture |
| D-2 | MySQL 9.7 LTS for app, Pest and CI | user asked for the latest MySQL everywhere. 26.10 Innovation is newer but short-lived | MySQL 26.10, SQLite for Pest | tests need Docker or a MySQL server. SQLite locking can no longer hide MySQL concurrency behaviour | docker manifest inspect mysql:9.7 |
| D-3 | Redis 7 for queue, cache, locks, funnel and cooldown | target stack names Redis 7. Horizon requires Redis | Redis 8, database queue | one Redis to watch at scale (13) | target stack in the docs prompt |
| D-4 | Horizon 5.52 in its own Docker service | host PHP lacks pcntl and redis | queue:work under supervisor | dashboard, tags, metrics, balance settings | Horizon, Installation, Job Timeout |
| D-5 | Scout database engine, index username and display_name | search needs are small, no extra service wanted | Meilisearch, Typesense | LIKE and prefix search on MySQL. Scale path in 13 | Search, Laravel Scout, Database Engine |
| D-6 | Inertia 3.8 with React 19.3 and TypeScript 7.1 | target stack. Pages need live counters and search | Blade with Alpine, Livewire | new packages need approval, guideline rules change (14) | Inertia, Client Side Setup |


## Parsing and writes

| ID   | Decision | Context | Alternatives | Consequences | Citation |
| ---- | -------- | ------- | ------------ | ------------ | -------- |
| D-7  | Body cap 65536 bytes, read from the stream | low RAM, hostile payload defence | no cap, 1 MiB | profiles larger than 64 KiB would fail as body_too_large. Synthetic full profile expected under 2 KiB, UNVERIFIED until the PRF-3 fixtures exist | docs prompt 4.2 |
| D-8  | Parser rules of 05: both locations, strict int, conflict rejected, null is absent | C-1 drift, C-2 silent default | lenient casting, prefer one location | drift shows as malformed instead of data loss | docs prompt 4.2 |
| D-9  | Revision guard as one conditional UPDATE with WHERE revision IS NULL OR revision < ? | out-of-order and replayed responses | read then write, optimistic version column | race-free on MySQL row locks. Duplicate and stale are labelled by a locked read after 0 rows | no doc topic. Row lock behaviour is InnoDB, UNVERIFIED here, pinned by T-21 and T-39 |
| D-23 | Store sha256 and byte count on every attempt, a 512 byte redacted excerpt on failures only | low RAM and storage, no raw payloads | store full payloads | enough to prove which bytes arrived without keeping them | docs prompt 4.2 |
| D-25 | Customer accounts table customer_accounts with FK column account_id | Accounts slice already means User | accounts table in Accounts slice | no name clash, no extra edge | CLAUDE.md Architecture |
| D-32 | Keep username, name, likes, revision only | data minimisation, compliance | keep the whole profile | UI shows less, nothing sensitive stored | 04 Compliance |
| D-35 | Username lowercased, pattern \A[a-z0-9](?:[a-z0-9._-]{0,62}[a-z0-9])?\z with no .. sequence, checked before any URL is built and used as the fake route constraint | A05 injection, A01 SSRF | no pattern, URL encoding only | real handles outside the pattern are refused. Real platform rules UNVERIFIED | 18 A01, A05 |
