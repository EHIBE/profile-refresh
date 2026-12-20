# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

Reviewers of the FansAPI profile refresh take-home: interviewers and engineers who check that the refresh fix works. They scan profile state, read one profile's attempt history, and compare the legacy and fixed workload numbers side by side.

## Product Purpose

A local dashboard over the profile refresh system. It shows what each tracked profile holds now, how every refresh attempt ended, and what a seeded workload run measured. Success is a reviewer confirming in minutes that true successes, stored likes and job completions agree in fixed mode and disagree in legacy mode.

## Positioning

The numbers come from the same attempt rows and seeded fake upstream the tests pin, so the page shows measured outcomes, not job completions.

## Operating Context

Runs in Docker on localhost in local or testing only. Pages are read only; the one write is the workload trigger, limited to 5 per minute. The workload page polls every 2 seconds while a run is active.

## Capabilities and Constraints

- Three pages: profile list with search and 25 per page, profile detail with the last 50 attempts, workload runs with a trigger form and live counters.
- Status is fresh, stale or failing, computed on the server from the clock.
- Strict CSP with a nonce: no inline style attributes, no dangerouslySetInnerHTML. Upstream text renders as plain text.
- Synthetic data only. madison420ivy is the one real-looking handle and is a target name, not a brand.

## Brand Commitments

Product name FansAPI. No logo, colours or fonts to preserve. Never imitate any real platform's branding.

## Evidence on Hand

Seeded profiles from ProfilesSeeder and workload runs from workload:run. No testimonials, customers or benchmarks exist; numbers shown come only from real runs.

## Product Principles

- Measured truth over activity: show true successes beside completions, never one for the other.
- Quiet, precise tool: density and scanability before expression.
- Status in words: every state carries text, never colour alone.

## Accessibility & Inclusion

Text status badges, keyboard reachable controls, readable at a 375 px mobile viewport.
