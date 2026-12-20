# FansAPI Incident Report: Stale and Empty Profiles

- Purpose: blameless postmortem of the stale profile incident, filled with known facts only.
- Read before: 12-production-runbook.md, 20-interview-prep.md, README.md failure section.
- Owner ticket: PRF-0 (template and facts). PRF-14 fills the results fields.

## Summary

- Profiles showed stale or empty likes while workers reported every job as completed. One busy account slowed refreshes for every other account.
- Cause: the upstream moved likes into profile.likes (C-1). The handler read a missing top-level likes as 0 and called it success (C-2). 429 and 500 were retried at once, without backoff or per-account limits (C-3).
- Fix: strict parser for both formats, revision guard, outcome classes with backoff, per-account cooldown and concurrency cap, honest attempt records.
- Blameless framing: every step the old handler took was reasonable for the old schema. The gap was the lack of validation and of an independent success signal.
