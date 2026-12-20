# FansAPI Architecture

- Purpose: where every planned class lives, which slice owns it and how slices talk.
- Read before: any build ticket that adds a PHP class, route, job or provider.
- Owner ticket: PRF-0 (docs). Implemented by PRF-2 to PRF-13.

## Slices

| Slice    | Owns                                                                                      | New |
| -------- | ----------------------------------------------------------------------------------------- | --- |
| Upstream | client contract, real and HTTP clients, payload parser, response classifier, upstream enums | yes |
| Profiles | customer accounts, profiles, attempts, refresh Actions, jobs, scheduling, pages            | yes |
| Workload | workload runs, fake upstream endpoint, workload commands, report, workload page           | yes |
| Accounts | User model (unchanged)                                                                    | no  |
| Home     | welcome page (unchanged)                                                                  | no  |

- The fake upstream lives in Workload, not Upstream (D-26). It exists only to drive the workload and the demo, and keeping it there avoids a Workload to Upstream edge.
- app/Shared gains HandleInertiaRequests only (PRF-12). app/Shared never imports App\Features.
