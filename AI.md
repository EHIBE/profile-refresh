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
