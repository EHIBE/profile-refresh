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
