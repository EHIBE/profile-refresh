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


## FeatureMap edges

Planned change to tests/Architecture/FeatureMap.php DEPENDENCIES. Status: needs approval.

| From     | To       | Namespaces used                          | Why                                                 |
| -------- | -------- | ---------------------------------------- | --------------------------------------------------- |
| Profiles | Upstream | Contracts, DTOs, Enums, Exceptions, Actions | refresh calls the client contract and the parser engine |
| Workload | Profiles | Actions, Contracts, DTOs, Enums          | register profiles, claim and dispatch, read metrics |

- FeatureMap grants every public namespace of a listed dependency. The namespace column is the intended use, enforced by review, not by the test.
- Profiles uses Upstream Actions only for Actions/Engines/ParseProfilePayloadEngine and Actions/Engines/ClassifyUpstreamResponseEngine.
- Workload reads Profiles data only through Contracts/RefreshMetricsQuery. No cross-feature Eloquent relation exists. Workload stores profile ids and account ids as plain integers.
- No other edge is planned. Upstream depends on nothing.
