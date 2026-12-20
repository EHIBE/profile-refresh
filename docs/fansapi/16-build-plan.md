# FansAPI Build Plan

- Purpose: the ordered build tickets after this docs ticket, each with scope, R-, T- to write first and planned commits.
- Read before: starting any build ticket. Then load the docs the ticket names.
- Owner ticket: PRF-0 writes the plan. PRF-1 to PRF-15 execute it, one at a time, in order.

## Ordering rules

- Order is the one the docs prompt fixes. Within it, every data retrieval ticket (70 percent) lands before the logging and workload tickets (15 percent).
- Each ticket: write the T- listed as first, commit it red (or green for the legacy tests), then the code, one class or file per commit, then the gate.
- composer ci:check passes at the end of every ticket. Packages are installed only after approval, one package per commit.
- A ticket that needs a FeatureMap edge, a package or a shared kernel change stops and asks first.
- T-74 (refusals) and T-75 (rollbacks) are shared datasets. The ticket that adds an Action adds its rows.

| Ticket | Title                                | R-                     | First tests                    |
| ------ | ------------------------------------ | ---------------------- | ------------------------------ |
| PRF-1  | Docker and dependencies              | R-20                   | T-52, T-64, T-65               |
| PRF-2  | Data model                           | R-5, R-6               | T-57, T-71                     |
| PRF-3  | Fixtures, upstream client, fake upstream | R-1, R-22          | T-51, T-58, T-59, T-70, T-78   |
| PRF-4  | Legacy handler with red tests        | R-15                   | T-1 to T-5                     |
| PRF-5  | Parser, classifier and backoff engines | R-2, R-3, R-9        | T-6 to T-18, T-61              |
| PRF-6  | Refresh and register Actions         | R-1, R-3 to R-6        | T-19 to T-26, T-66             |
| PRF-7  | Job, retries, timeout chain          | R-9, R-11, R-12        | T-27, T-32, T-33, T-35, T-36, T-38, T-39, T-83 |
| PRF-8  | Account isolation                    | R-10                   | T-34, T-37, T-81               |
| PRF-9  | Scheduling                           | R-7, R-8, R-10         | T-28 to T-31, T-76, T-77       |
| PRF-10 | Logging and alerts                   | R-13, R-16, R-22       | T-40, T-41, T-62, T-82         |
| PRF-11 | Workload and report                  | R-14, R-15             | T-42, T-43, T-67, T-79, T-80   |
| PRF-12 | Inertia UI                           | R-19, R-20             | T-44 to T-50, T-56, T-60, T-68, T-69, T-72, T-73 |
| PRF-13 | Browser tests                        | R-19                   | T-53 to T-55                   |
| PRF-14 | Results and README fill              | R-14, R-15, R-23       | T-63 (manual)                  |
| PRF-15 | Submission zip                       | R-21                   | 19 checklist                   |
