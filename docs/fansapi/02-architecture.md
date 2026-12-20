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


## Layer table

Paths are relative to app/Features/<Slice>/. Every class is final. Actions are final readonly.

### Upstream

| Layer     | Class                                     | Role                                                                                  |
| --------- | ----------------------------------------- | ------------------------------------------------------------------------------------- |
| Contracts | UpstreamProfileClient                     | fetch(string $username): UpstreamResponseData                                         |
| Support   | HttpUpstreamProfileClient                 | Http client to the configured base URL, host allowlist, no redirects, D-14 timeouts, D-7 cap |
| Support   | OnlyFansProfileClient                     | real adapter, throws UpstreamDisabledException unless enabled (D-27)                  |
| Engines   | Actions/Engines/ParseProfilePayloadEngine | body string to ParsedPayloadData, rules in 05 Parser rules                            |
| Engines   | Actions/Engines/ClassifyUpstreamResponseEngine | status, transport failure and parse result to UpstreamOutcomeEnum               |
| DTOs      | UpstreamResponseData                      | status, retry_after_seconds, body, body_bytes, truncated, duration_ms, transport_failure |
| DTOs      | ParsedPayloadData                         | username, display_name, likes, revision, failure                                      |
| DTOs      | ClassifyResponseInput                     | status, transport_failure, parse_failure                                              |
| Enums     | UpstreamOutcomeEnum                       | Success, RateLimited, ServerError, Timeout, Malformed, Permanent                      |
| Enums     | ParseFailureEnum                          | rejection codes in 05 Parser rules                                                    |
| Enums     | TransportFailureEnum                      | ConnectTimeout, ReadTimeout, ConnectionFailed                                         |
| Enums     | UpstreamDriverEnum                        | Fake, OnlyFans                                                                        |
| Exceptions | UpstreamDisabledException, UpstreamHostNotAllowedException, InvalidUsernameException | extend ProblemException with static factories |
| Providers | UpstreamFeatureProvider                   | binds UpstreamProfileClient by config upstream.driver in register()                   |


### Profiles

| Layer         | Class                                   | Role                                                                          |
| ------------- | --------------------------------------- | ----------------------------------------------------------------------------- |
| Models        | CustomerAccount, Profile, ProfileRefreshAttempt | tables in 03. Profile uses Scout Searchable (D-5)                     |
| Queries       | Models/Queries/DueProfilesQuery         | ids of due, unclaimed profiles, lazyById                                       |
| Queries       | Models/Queries/ProfileListQuery         | Scout search plus status, returns ProfileListItemData                          |
| Queries       | Models/Queries/ProfileDetailQuery       | one profile plus last 50 attempts, returns ProfileDetailData                   |
| Queries       | Models/Queries/EloquentRefreshMetricsQuery | implements Contracts/RefreshMetricsQuery for Workload                       |
| Contracts     | RefreshMetricsQuery                     | metrics M-1 to M-5 for a set of account ids and a time window                  |
| Actions       | RegisterProfileAction                   | upsert on (account_id, username), returns ProfileData                          |
| Actions       | ClaimDueProfilesAction                  | conditional claim then dispatch RefreshProfileJob or LegacyRefreshProfileJob   |
| Actions       | RefreshProfileAction                    | fixed path: classify, parse, revision guard, attempt row, state columns        |
| Actions       | FinalizeFailedRefreshAction             | retry budget exhausted: final failure state, release claim                     |
| Actions       | LegacyRefreshProfileAction              | broken path, delegates to Support/LegacyLikesHandler                           |
| Engines       | Actions/Engines/RefreshIntervalEngine   | likes and last success epoch to next due epoch (07)                           |
| Engines       | Actions/Engines/BackoffEngine           | outcome, attempt, Retry-After, jitter roll to delay seconds (06)              |
| Support       | LegacyLikesHandler                      | reproduces L-1 to L-5. Exists only for the before run                          |
| Support       | ProfilesAuthorizer                      | Gate::forUser($actor), throws ForbiddenException on deny                      |
| Support       | RefreshLogContext                       | job middleware, Log::withContext with the 08 keys                             |
| Support       | AccountCooldownGate                     | job middleware, releases jobs of a cooled account without an HTTP call        |
| Support       | AccountConcurrencyFunnel                | job middleware, per-account concurrency cap (D-16)                            |
| Jobs          | RefreshProfileJob, LegacyRefreshProfileJob | ShouldQueue. RefreshProfileJob also ShouldBeUnique                         |
| Events        | ProfileRefreshSucceeded, ProfileRefreshFailed | ShouldDispatchAfterCommit                                               |
| Listeners     | RaiseRefreshAlertListener               | ShouldQueue, writes the alert line for malformed and exhausted failures       |
| DTOs          | ProfileData, RefreshProfileData, RefreshResultData, ProfileListItemData, ProfileDetailData, AttemptData, RefreshMetricsData, RegisterProfileData | final readonly |
| Enums         | RefreshOutcomeEnum, ProfileStatusEnum, RefreshHandlerEnum | values in 03 and 05                                         |
| Policies      | ProfilesAccess, ProfilesPolicy          | constants VIEW profiles.view, REFRESH profiles.refresh                        |
| Http          | ListProfilesController, ShowProfileController, ListProfilesRequest | Inertia pages (14)                                 |
| Console       | DispatchDueProfilesCommand              | profiles:dispatch-due, scheduled every minute                                 |
| Providers     | ProfilesFeatureProvider                 | policy, routes, command, listener, schedule, Contracts binding               |
