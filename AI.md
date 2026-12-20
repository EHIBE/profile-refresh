# How I Used AI

By Firstname Lastname

I used AI tools heavily on this project, and I want to be clear about where. This page lists the tools, what the tools checked, what I checked myself, the mistakes I caught, and what is still unverified.

## Tools used

| Tool                                   | What I used it for                                                  |
| -------------------------------------- | ------------------------------------------------------------------- |
| Claude Code (Opus 5.5)                 | drafting the docs set, the build plan and the test specification   |
| Laravel Boost MCP, search-docs         | checking every Laravel, Horizon, Scout, Sail and Inertia claim against the docs for the installed versions |
| prf-navigator and prf-planner agents   | read-only lookups of where things live and which layer owns them   |
| prf-reviewer agent                     | checking the docs against the project rules in CLAUDE.md           |
| prf-security agent                     | reviewing the threat model against OWASP Top 10:2025               |
| laravel-best-practices skill           | queue, job and Eloquent guidance                                    |
| testing-best-practices skill           | shaping the test specification                                      |
| prf-quality-gate skill                 | running Prettier and the gate before commits                        |


## What the tools checked during the docs run

- Every package version was resolved at the time of writing with composer show, npm view and docker manifest inspect, not taken from memory.
- Every queue timeout number was checked against the rule in the Laravel queue and Horizon docs: worker timeout below retry_after, Horizon timeout above the job timeout.
- The legacy behaviour table was checked against the incident description line by line.
- The planned class and folder names were checked against the real project structure: tests/Architecture/FeatureMap.php, StructureTest, bootstrap/providers.php and app/Shared.
- Every number in the scaling doc was recomputed, for example 50,000,000 divided by 86,400 is 578.7 per second.
- prf-reviewer and prf-security reviewed the docs. Their findings were fixed in separate commits.

## What I checked by hand

Filled by the build run with real output.

## Incorrect suggestions caught

Filled by the build run with real output.

| When | Suggestion | Why it was wrong | What I did instead |
| ---- | ---------- | ---------------- | ------------------ |


## What is not verified

- Everything about the real OnlyFans API: session handling, request signing and rate limits. The adapter is documented and switched off.
- Whether Laravel Sail 1.72.0 ships a PHP 8.5 runtime.
- The exact MySQL grant needed for parallel test databases.
- Whether TypeScript 7 works with the current Vite, React and Prettier toolchain.
- Whether the Inertia Vite plugin is needed alongside the Laravel Vite plugin.
- That retryUntil is evaluated when the job is dispatched. The build run pins it with a test.
- Every item marked UNVERIFIED in docs/fansapi/.
