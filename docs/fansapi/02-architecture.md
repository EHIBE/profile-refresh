# FansAPI Architecture

- Purpose: where every planned class lives, which slice owns it and how slices talk.
- Read before: any build ticket that adds a PHP class, route, job or provider.
- Owner ticket: PRF-0 (docs). Implemented by PRF-2 to PRF-13.

## Slices

| Slice    | Owns                                                                                      | New |
| -------- | ----------------------------------------------------------------------------------------- | --- |
| Upstream | client contract, real and HTTP clients, payload parser, response classifier, upstream enums, upstream:probe | yes |
| Profiles | customer accounts, profiles, attempts, refresh Actions, jobs, scheduling, pages            | yes |
| Workload | workload runs, fake upstream endpoint, workload commands, report, workload page           | yes |
| Accounts | User model (unchanged)                                                                    | no  |
| Home     | welcome page (unchanged)                                                                  | no  |

- The fake upstream lives in Workload, not Upstream (D-26). It exists only to drive the workload and the demo, and keeping it there avoids a Workload to Upstream edge.
- app/Shared never imports App\Features.

### Changes that need approval

| Change                                                                 | Kind                | Ticket |
| ---------------------------------------------------------------------- | ------------------- | ------ |
| FeatureMap edges in this doc                                           | architecture        | PRF-2  |
| app/Shared/Http/Middleware/HandleInertiaRequests                       | shared kernel       | PRF-12 |
| app/Shared/Logging/RedactSecretsProcessor (new app/Shared/Logging folder) | shared kernel    | PRF-10 |
| prf-workload and prf-pages limiter constants on App\Shared\Http\RateLimiters | shared kernel  | PRF-12 |
| ActorData gains ActorKindEnum (System, User, Guest) and guest() (D-38) | shared kernel       | PRF-12 |
| Presentation rule: Inertia pages in resources/js/Pages instead of feature Views (14 Guideline changes) | project rule | PRF-12 |
| Testing rule: MySQL instead of SQLite in Pest (D-2)                    | project rule        | PRF-1  |

- CLAUDE.md wins until each change is approved and the guideline is updated through boost:update.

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


### Workload

| Layer     | Class                                           | Role                                                              |
| --------- | ----------------------------------------------- | ----------------------------------------------------------------- |
| Models    | WorkloadRun, WorkloadSample                     | run parameters and the per-second M-3 samples (03)                |
| Actions   | StartWorkloadAction                             | validate parameters, create run, register profiles, set scenario, claim |
| Actions   | SampleWorkloadAction                            | one M-3 sample and the completed-job counter for the active run   |
| Actions   | BuildWorkloadReportAction                       | M-1 to M-5 through Profiles Contracts/RefreshMetricsQuery         |
| Actions   | RenderFakeProfileAction                         | fake upstream response for a username under the active scenario  |
| Engines   | Actions/Engines/FakeProfileEngine               | deterministic synthetic payload from seed and username            |
| Support   | WorkloadAuthorizer                              | Gate::forUser($actor), throws ForbiddenException on deny          |
| Support   | FakeScenarioStore                               | reads and writes the scenario in the redis cache store            |
| DTOs      | StartWorkloadData, WorkloadRunData, WorkloadReportData, FakeScenarioData, WorkloadCountersData | final readonly |
| Enums     | WorkloadModeEnum                                | Legacy legacy, Fixed fixed                                        |
| Policies  | WorkloadAccess, WorkloadPolicy                  | constants VIEW workload.view, RUN workload.run                    |
| Http      | ShowWorkloadController, StartWorkloadController, ShowFakeProfileController, StartWorkloadRequest | pages, trigger, fake upstream |
| Console   | RunWorkloadCommand, WorkloadReportCommand       | workload:run, workload:report                                     |
| Providers | WorkloadFeatureProvider                         | policy, routes (fake routes local or testing only), commands, Queue::after counter |

### Shared and app

| Path                                               | Role                                                    |
| -------------------------------------------------- | ------------------------------------------------------- |
| app/Shared/Http/Middleware/HandleInertiaRequests.php | Inertia root view, shared props, CSP nonce passthrough |
| app/Providers/HorizonServiceProvider.php           | published by horizon:install, viewHorizon gate local only |
| resources/views/app.blade.php                      | Inertia root template with @vite and the CSP nonce       |
| resources/js/Pages/Profiles/Index.tsx, Show.tsx, Workload/Show.tsx | React pages (14)                          |
| config/upstream.php, config/refresh.php, config/workload.php | D- values. env() only here                     |


## Routes

| Name                         | Method | Path                                | Controller                | Ability          | Limiter            |
| ---------------------------- | ------ | ----------------------------------- | ------------------------- | ---------------- | ------------------ |
| profiles.profile.index       | GET    | /profiles                           | ListProfilesController    | profiles.view    | none               |
| profiles.profile.show        | GET    | /profiles/{profile} whereNumber     | ShowProfileController     | profiles.view    | none               |
| workload.run.show            | GET    | /workload                           | ShowWorkloadController    | workload.view    | none               |
| workload.run.store           | POST   | /workload/runs                      | StartWorkloadController   | workload.run     | prf-workload, 5 per minute |
| workload.fake-profile.show   | GET    | /fake-upstream/profiles/{username}  | ShowFakeProfileController | none, local or testing only | none    |

- All routes register through WebRouteGroup from the owning provider boot(). routes/web.php stays empty.
- prf-workload is a new limiter constant on App\Shared\Http\RateLimiters, built the same way as prf-api.
- The fake upstream route has no ability because it stands in for a third party. It is never registered outside local and testing (T-51).
- Horizon serves /horizon behind viewHorizon (D-28).


## Sequences

### Page request

```mermaid
sequenceDiagram
    participant B as Browser
    participant C as ListProfilesController
    participant R as ListProfilesRequest
    participant A as ProfilesAuthorizer
    participant Q as ProfileListQuery
    B->>C: GET /profiles?q=madison
    C->>R: validate, toData()
    C->>A: authorize profiles.view
    A-->>C: allowed or ForbiddenException
    C->>Q: execute(search data)
    Q-->>C: list of ProfileListItemData
    C-->>B: Inertia Profiles/Index props
```

### Refresh job

```mermaid
sequenceDiagram
    participant S as DispatchDueProfilesCommand
    participant CL as ClaimDueProfilesAction
    participant J as RefreshProfileJob
    participant MW as Job middleware
    participant U as UpstreamProfileClient
    participant RA as RefreshProfileAction
    participant DB as MySQL
    S->>CL: execute(system actor)
    CL->>DB: UPDATE profiles SET refresh_pending_since WHERE unclaimed and due
    CL->>J: dispatch per claimed id
    J->>MW: RefreshLogContext, WithoutOverlapping, AccountCooldownGate, AccountConcurrencyFunnel
    MW->>U: fetch(username)
    U-->>MW: UpstreamResponseData
    MW->>RA: execute(system actor, RefreshProfileData)
    RA->>DB: transaction: conditional UPDATE, INSERT attempt
    RA-->>J: RefreshResultData
    J-->>J: release with BackoffEngine delay, fail, or finish
```

- Middleware order is fixed: log context first so every later line carries it, overlap lock before the cooldown check, funnel last so a slot is held only around the HTTP call.
- The HTTP call happens in RefreshProfileJob handle() between the middleware and the Action. The Action never performs I/O to the upstream, which keeps the transaction short.
