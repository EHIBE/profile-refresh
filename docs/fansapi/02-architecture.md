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

Paths are relative to app/Features/<Slice>/. Every class is final. Actions are final readonly. Every Action carries #[RequiresAbility] with the ability in the Ability column and authorizes first through its slice Authorizer.

### Upstream

| Layer      | Class                                          | Role                                                                                  | Ability         |
| ---------- | ---------------------------------------------- | ------------------------------------------------------------------------------------- | --------------- |
| Contracts  | UpstreamProfileClient                          | fetch(string $username): UpstreamResponseData                                         | none            |
| Support    | GuardedUpstreamRequest                         | shared request builder: https or allowlisted host, no redirects, D-14 timeouts, D-7 stream cap | none   |
| Support    | HttpUpstreamProfileClient                      | fake or generic upstream through GuardedUpstreamRequest                               | none            |
| Support    | OnlyFansProfileClient                          | real adapter through GuardedUpstreamRequest, throws UpstreamDisabledException unless enabled (D-27) | none |
| Support    | UpstreamAuthorizer                             | Gate::forUser, passes ActorData as the policy argument, throws ForbiddenException     | none            |
| Engines    | Actions/Engines/ParseProfilePayloadEngine      | execute(ParsePayloadInput): ParsedPayloadData, rules in 05 Parser rules               | none            |
| Engines    | Actions/Engines/ClassifyUpstreamResponseEngine | execute(ClassifyResponseInput): ClassificationResultData                              | none            |
| Actions    | ProbeUpstreamAction                            | one fetch, classify and parse, no write, returns ProbeResultData                      | upstream.probe  |
| DTOs       | UpstreamResponseData                           | status, retry_after_seconds, body, body_bytes, truncated, duration_ms, transport_failure | none         |
| DTOs       | ParsePayloadInput                              | body, body_bytes, truncated, requested_username, max_bytes                            | none            |
| DTOs       | ParsedPayloadData                              | username, display_name, likes, revision, failure                                      | none            |
| DTOs       | ClassifyResponseInput                          | status, transport_failure, parse_failure                                              | none            |
| DTOs       | ClassificationResultData                       | outcome UpstreamOutcomeEnum, failure_code FailureCodeEnum or ParseFailureEnum or null | none            |
| DTOs       | ProbeResultData                                | status, outcome, failure_code, payload_bytes, payload_sha256                          | none            |
| Enums      | UpstreamOutcomeEnum                            | Success, RateLimited, ServerError, Timeout, Malformed, Permanent                      | none            |
| Enums      | ParseFailureEnum                               | rejection codes in 05 Parser rules                                                    | none            |
| Enums      | FailureCodeEnum                                | non-parse failure codes in 05 Outcome classification                                  | none            |
| Enums      | TransportFailureEnum                           | ConnectTimeout, ReadTimeout, ConnectionFailed                                         | none            |
| Enums      | UpstreamDriverEnum                             | Fake, OnlyFans                                                                        | none            |
| Exceptions | UpstreamDisabledException, UpstreamHostNotAllowedException, InvalidUsernameException | extend ProblemException with static factories   | none            |
| Policies   | UpstreamAccess, UpstreamPolicy                 | constant PROBE upstream.probe, system actor only                                      | none            |
| Console    | ProbeUpstreamCommand                           | upstream:probe {username}, system actor                                               | upstream.probe  |
| Providers  | UpstreamFeatureProvider                        | binds UpstreamProfileClient by config upstream.driver in register()                   | none            |

### Profiles

| Layer     | Class                                          | Role                                                                          | Ability          |
| --------- | ---------------------------------------------- | ----------------------------------------------------------------------------- | ---------------- |
| Models    | CustomerAccount, Profile, ProfileRefreshAttempt | tables in 03. Profile uses Scout Searchable (D-5)                            | none             |
| Queries   | Models/Queries/DueProfilesQuery                | yields DueProfileChunkData of up to 500 due, unclaimed ids                    | none             |
| Queries   | Models/Queries/StaleClaimsQuery                | yields DueProfileChunkData of claims older than 1800 s                        | none             |
| Queries   | Models/Queries/ProfileListQuery                | Scout search plus status, returns ProfileListPageData                         | none             |
| Queries   | Models/Queries/ProfileDetailQuery              | one profile plus last 50 attempts, returns ProfileDetailData                  | none             |
| Queries   | Models/Queries/EloquentRefreshMetricsQuery     | implements Contracts/RefreshMetricsQuery for Workload                         | none             |
| Contracts | RefreshMetricsQuery                            | attempt counts by outcome and status, per-profile likes, revision and pending state for account ids and a window | none |
| Actions   | ListProfilesAction                             | page read through ProfileListQuery                                            | profiles.view    |
| Actions   | ShowProfileAction                              | page read through ProfileDetailQuery, NotFoundException for unknown ids       | profiles.view    |
| Actions   | CreateCustomerAccountAction                    | firstOrCreate by name, returns CustomerAccountData                            | profiles.manage  |
| Actions   | RegisterProfileAction                          | upsert on (account_id, username), returns ProfileData                         | profiles.manage  |
| Actions   | CooldownAccountAction                          | sets upstream:cooldown:{account_id} for n seconds                             | profiles.manage  |
| Actions   | ClaimDueProfilesAction                         | conditional claim per profile in a transaction, dispatch after commit         | profiles.refresh |
| Actions   | RefreshProfileAction                           | fixed path: classify, parse, revision guard, attempt row, state columns        | profiles.refresh |
| Actions   | RecordCooldownSkipAction                       | writes the cooldown_skipped attempt row for AccountCooldownGate               | profiles.refresh |
| Actions   | FinalizeFailedRefreshAction                    | retry budget exhausted: final failure state, release claim                    | profiles.refresh |
| Actions   | LegacyRefreshProfileAction                     | broken path, delegates to Support/LegacyLikesHandler                          | profiles.refresh |
| Engines   | Actions/Engines/RefreshIntervalEngine          | execute(RefreshIntervalInput): RefreshIntervalResult (07)                     | none             |
| Engines   | Actions/Engines/BackoffEngine                  | execute(BackoffInput): BackoffResult (06)                                     | none             |
| Support   | LegacyLikesHandler                             | reproduces L-1 to L-5. Exists only for the before run                         | none             |
| Support   | ProfilesAuthorizer                             | Gate::forUser, passes ActorData as the policy argument, throws ForbiddenException | none         |
| Support   | RefreshLogContext                              | job middleware, Log::withContext with the 08 keys                             | none             |
| Support   | AccountCooldownGate                            | job middleware, releases jobs of a cooled account without an HTTP call, calls RecordCooldownSkipAction | none |
| Support   | AccountConcurrencyFunnel                       | job middleware, per-account concurrency cap (D-16)                            | none             |
| Jobs      | RefreshProfileJob, LegacyRefreshProfileJob     | ShouldQueue. RefreshProfileJob also ShouldBeUnique. Payload carries handler, seed and request_id (D-36) | none |
| Events    | ProfileRefreshSucceeded, ProfileRefreshFailed  | ShouldDispatchAfterCommit                                                     | none             |
| Listeners | RaiseRefreshAlertListener                      | ShouldQueue, writes the alert line for malformed and exhausted failures       | none             |
| DTOs      | ProfileData, CustomerAccountData, RegisterProfileData, ClaimProfilesData, ClaimResultData, DueProfileChunkData, RefreshProfileData, RefreshResultData, ProfileListPageData, ProfileListItemData, ProfileDetailData, AttemptData, RefreshMetricsData, RefreshIntervalInput, RefreshIntervalResult, BackoffInput, BackoffResult | final readonly | none |
| Enums     | RefreshOutcomeEnum, ProfileStatusEnum, RefreshHandlerEnum | values in 03 and 05                                                | none             |
| Policies  | ProfilesAccess, ProfilesPolicy                 | constants VIEW profiles.view, REFRESH profiles.refresh, MANAGE profiles.manage | none            |
| Http      | ListProfilesController, ShowProfileController, ListProfilesRequest | Inertia pages (14)                                         | none             |
| Console   | DispatchDueProfilesCommand, CooldownAccountCommand | profiles:dispatch-due every minute, profiles:cooldown {account_id} {seconds} | profiles.refresh, profiles.manage |
| Providers | ProfilesFeatureProvider                        | policy, routes, commands, listener, schedule, Contracts binding, config values injected into Actions | none |

- profiles.refresh and profiles.manage are held by the system actor only. profiles.view is held by guest and system when app.env is local or testing (D-28).

### Workload

| Layer     | Class                                           | Role                                                              | Ability        |
| --------- | ----------------------------------------------- | ----------------------------------------------------------------- | -------------- |
| Models    | WorkloadRun, WorkloadSample                     | run parameters and the per-second M-3 samples (03)                | none           |
| Actions   | ShowWorkloadAction                              | page read: last 10 runs and the active run counters               | workload.view  |
| Actions   | StartWorkloadAction                             | refuse unless local or testing and driver fake, create run, accounts and profiles through Profiles Actions, set scenario, claim with the run mode | workload.run |
| Actions   | SampleWorkloadAction                            | one M-3 sample and the counters for the active run                | workload.run   |
| Actions   | BuildWorkloadReportAction                       | M-1 to M-5 through Profiles Contracts/RefreshMetricsQuery, M-5 compared here with FakeProfileEngine | workload.view |
| Actions   | RenderFakeProfileAction                         | fake upstream response for a username under the active scenario  | workload.fake  |
| Engines   | Actions/Engines/FakeProfileEngine               | execute(FakeProfileInput): FakeProfileResult, deterministic payload from seed and username | none |
| Support   | WorkloadAuthorizer                              | Gate::forUser, passes ActorData as the policy argument, throws ForbiddenException | none |
| Support   | FakeScenarioStore                               | reads and writes the scenario in the default cache store (D-43), keys workload:fake:{run_id}:* | none |
| Jobs      | SampleWorkloadJob                               | samples a UI-started run once per second until it finishes        | none           |
| DTOs      | StartWorkloadData, WorkloadRunData, WorkloadReportData, FakeScenarioData, WorkloadCountersData, FakeProfileInput, FakeProfileResult | final readonly | none |
| Enums     | WorkloadModeEnum                                | Legacy legacy, Fixed fixed                                        | none           |
| Exceptions | WorkloadDisabledException, WorkloadAlreadyRunningException | extend ProblemException                                | none           |
| Policies  | WorkloadAccess, WorkloadPolicy                  | constants VIEW workload.view, RUN workload.run, FAKE workload.fake | none          |
| Http      | ShowWorkloadController, StartWorkloadController, ShowFakeProfileController, StartWorkloadRequest | pages, trigger, fake upstream | none |
| Console   | RunWorkloadCommand, WorkloadReportCommand       | workload:run, workload:report, system actor                       | workload.run, workload.view |
| Providers | WorkloadFeatureProvider                         | policy, routes (fake routes local or testing only), commands, Queue::after and RequestSending counters | none |

- workload.view, workload.run and workload.fake are held by guest and system only when app.env is local or testing. Every other env value, including an empty one, denies (D-28).

### Shared and app

| Path                                                 | Role                                                    |
| ---------------------------------------------------- | ------------------------------------------------------- |
| app/Shared/Http/Middleware/HandleInertiaRequests.php | Inertia root view and shared props. Reads the nonce from Vite::cspNonce(), never sets one |
| app/Shared/Logging/RedactSecretsProcessor.php        | Monolog processor on every channel (08 Redaction)       |
| app/Shared/Authorization/ActorKindEnum.php           | System, User, Guest (D-38)                              |
| app/Providers/HorizonServiceProvider.php             | published by horizon:install, authorization() overridden so only the viewHorizon gate decides |
| resources/views/app.blade.php                        | Inertia root template with @vite                        |
| resources/js/app.tsx, resources/js/Pages/Profiles/Index.tsx, Show.tsx, resources/js/Pages/Workload/Show.tsx | React pages (14) |
| config/upstream.php, config/refresh.php, config/workload.php | D- values. env() only here                      |

## Routes

| Name                       | Method | Path                                | Controller                | Action                  | Ability       | Limiter                    |
| -------------------------- | ------ | ----------------------------------- | ------------------------- | ----------------------- | ------------- | -------------------------- |
| profiles.profile.index     | GET    | /profiles                           | ListProfilesController    | ListProfilesAction      | profiles.view | prf-pages, 60 per minute   |
| profiles.profile.show      | GET    | /profiles/{profile} whereNumber     | ShowProfileController     | ShowProfileAction       | profiles.view | prf-pages, 60 per minute   |
| workload.run.show          | GET    | /workload                           | ShowWorkloadController    | ShowWorkloadAction      | workload.view | prf-pages, 60 per minute   |
| workload.run.store         | POST   | /workload/runs                      | StartWorkloadController   | StartWorkloadAction     | workload.run  | prf-workload, 5 per minute |
| workload.fake-profile.show | GET    | /fake-upstream/profiles/{username}  | ShowFakeProfileController | RenderFakeProfileAction | workload.fake | none                       |

- All routes register through WebRouteGroup from the owning provider boot(). routes/web.php stays empty.
- prf-workload and prf-pages are new limiter constants on App\Shared\Http\RateLimiters, built the same way as prf-api.
- {username} on the fake route is constrained with the D-35 pattern constant, so a mismatch is a 404 before any store access.
- The fake upstream route is registered only when app.env is local or testing and upstream.driver is fake (T-51).
- GET handlers never write. The workload page poll reads counters only. Samples come from RunWorkloadCommand or SampleWorkloadJob (T-73).
- Horizon serves /horizon behind the viewHorizon gate only (D-28, T-65).

## Sequences

### Page request

```mermaid
sequenceDiagram
    participant B as Browser
    participant C as ListProfilesController
    participant R as ListProfilesRequest
    participant A as ListProfilesAction
    participant Z as ProfilesAuthorizer
    participant Q as ProfileListQuery
    B->>C: GET /profiles?q=madison
    C->>R: validate, toData()
    C->>A: execute(actor, ListProfilesData)
    A->>Z: authorize profiles.view
    Z-->>A: allowed or ForbiddenException
    A->>Q: execute(search data)
    Q-->>A: ProfileListPageData
    A-->>C: ProfileListPageData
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
    S->>CL: execute(system actor, ClaimProfilesData)
    CL->>DB: per id, transaction: UPDATE profiles SET refresh_pending_since WHERE unclaimed and due
    CL->>J: dispatch after commit per claimed id, payload holds handler, seed, request_id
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
