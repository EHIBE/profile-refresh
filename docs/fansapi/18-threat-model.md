# FansAPI Threat Model

- Purpose: assets, trust boundaries, abuse cases and OWASP Top 10:2025 mitigations for the FansAPI build.
- Read before: any change to routes, abilities, the upstream client, parsing, logging, headers or packages.
- Owner ticket: PRF-0. Each mitigation names the ticket and test that enforce it.

## Assets

| ID   | Asset                                         | Why it matters                                    |
| ---- | --------------------------------------------- | ------------------------------------------------- |
| AS-1 | stored likes and revision per profile         | the product. Corruption is the incident           |
| AS-2 | upstream credentials (real adapter only)      | session takeover of a customer upstream account   |
| AS-3 | upstream quota per account                    | burning it starves the customer                   |
| AS-4 | worker capacity                               | starvation delays every account (S-4)             |
| AS-5 | logs and attempt history                      | may leak secrets or upstream text if unfiltered   |
| AS-6 | workload trigger and Horizon dashboard        | can flood the queue or expose job data            |

## Trust boundaries

| ID   | Boundary                                    | Untrusted side                                  |
| ---- | ------------------------------------------- | ----------------------------------------------- |
| TB-1 | upstream HTTP response into Upstream        | every byte of the body and every header         |
| TB-2 | browser into Laravel routes                 | query strings, form posts, headers, cookies     |
| TB-3 | queue payload into the worker               | payloads written by our own code. Trusted only while Redis is unpublished and password protected (D-37, T-64). Anyone who can write to Redis can run any job class with any arguments |
| TB-4 | env into config                             | trusted. Never logged                           |
| TB-5 | Laravel into the browser                    | upstream text rendered in React                 |


## Abuse cases

| ID   | Abuse case                                  | Mitigation                                                               | Tests            |
| ---- | ------------------------------------------- | ------------------------------------------------------------------------ | ---------------- |
| AB-1 | upstream schema drift                       | strict parser, malformed outcome, alert, no write (05)                   | T-10, T-20, T-62 |
| AB-2 | replayed or reordered responses             | revision guard, duplicate and stale outcomes (05)                         | T-21, T-22, T-39 |
| AB-3 | duplicate dispatch                          | claim, ShouldBeUnique, overlap lock, revision guard (06)                  | T-27, T-30       |
| AB-4 | hostile or huge payload                     | Content-Length precheck, 64 KiB stream cap, identity encoding, depth 16 decode, object check, no raw storage | T-11, T-12, T-16, T-70 |
| AB-5 | busy account starving others                | cooldown gate, per-account funnel (06)                                    | T-34, T-37       |
| AB-6 | workload trigger spam                       | workload.run local only, prf-workload limiter 5 per minute, one active run lock | T-47, T-49 |
| AB-7 | username crafted to reach another host or path | pattern D-35 before URL build, rawurlencode, scheme and host allowlist, no redirects | T-58, T-59 |
| AB-8 | secrets copied into logs                    | RedactSecretsProcessor on every channel, no bodies in logs, exception args ignored (08) | T-41, T-82 |
| AB-9 | upstream text used for XSS                  | React text children only, no dangerouslySetInnerHTML, escaped page object, one CSP nonce | T-53, T-68, T-69, PRF-13 grep check |
| AB-10 | LAN host reaches MySQL or Redis            | ports bound to 127.0.0.1, Redis unpublished with requirepass (D-37)       | T-64             |
| AB-11 | Horizon opened outside the gate             | local shortcut removed from HorizonServiceProvider, gate decides alone    | T-52, T-65       |
| AB-12 | workload run sent to a real platform or to real profiles | StartWorkloadAction refuses unless driver fake and env local or testing. Mode scoped to run accounts (D-36) | T-67 |


## OWASP Top 10:2025

### A01 Broken Access Control

- Deny by default. Every entry point names its ability, Authorizer and Access constant.

| Entry point                  | RequiresAbility on the Action | Authorizer         | Access constant          |
| ---------------------------- | ----------------------------- | ------------------ | ------------------------ |
| ListProfilesController       | profiles.view                 | ProfilesAuthorizer | ProfilesAccess::VIEW     |
| ShowProfileController        | profiles.view                 | ProfilesAuthorizer | ProfilesAccess::VIEW     |
| RefreshProfileJob            | profiles.refresh              | ProfilesAuthorizer | ProfilesAccess::REFRESH  |
| DispatchDueProfilesCommand   | profiles.refresh              | ProfilesAuthorizer | ProfilesAccess::REFRESH  |
| CooldownAccountCommand       | profiles.manage               | ProfilesAuthorizer | ProfilesAccess::MANAGE   |
| ProbeUpstreamCommand         | upstream.probe                | UpstreamAuthorizer | UpstreamAccess::PROBE    |
| ShowFakeProfileController    | workload.fake                 | WorkloadAuthorizer | WorkloadAccess::FAKE     |
| ShowWorkloadController       | workload.view                 | WorkloadAuthorizer | WorkloadAccess::VIEW     |
| StartWorkloadController      | workload.run                  | WorkloadAuthorizer | WorkloadAccess::RUN      |
| RunWorkloadCommand           | workload.run                  | WorkloadAuthorizer | WorkloadAccess::RUN      |

- The page Actions read through Queries, so the ability sits on a thin read Action per page (ListProfilesAction, ShowProfileAction, ShowWorkloadAction, planned in PRF-12) to keep the RequiresAbility rule.
- Workload trigger and Horizon are local only by ability and gate, never by hiding a button (T-47, T-52). HorizonServiceProvider overrides authorization() so the framework local shortcut is gone and only viewHorizon decides (T-65).
- Policies decide on ActorKindEnum. A guest is never treated as system (D-38, T-66). Every system-only Action refuses user and guest (T-74).
- Every feature route has an AccessMatrix row, guest routes included (T-56).
- Outbound requests go only to upstream.allowed_hosts, https only outside local and testing. The username is validated before it enters a URL. Redirects are not followed (T-58, T-59).

### A02 Security Misconfiguration

- APP_DEBUG false in every documented non-local env. .env.example ships APP_DEBUG true only with APP_ENV local.
- Fake upstream routes register only when app.env is local or testing (T-51).
- The existing SecurityHeaders middleware stays the only caller of Vite::useCspNonce. Everything else reads Vite::cspNonce(). Dev server origins are added only when app.env is local (T-68).
- Published ports bound to 127.0.0.1, Redis unpublished with requirepass (D-37, T-64).
- zend.exception_ignore_args On in the Docker php.ini.
- TrustProxies stays explicit: no proxy is trusted unless a deploy names it, so X-Forwarded-For cannot spoof the limiter key.

### A03 Software Supply Chain Failures

- Every planned package is listed with its reason and marked needs approval: 00 Resolved versions, 14 Packages to approve.
- composer.lock and package-lock.json stay committed. composer audit and npm audit --omit=dev are on the 19 checklist.
- .npmrc already ignores install scripts. npm run prepare stays a manual step.

### A04 Cryptographic Failures

- Upstream credentials come only from env through config/upstream.php. If ever stored, the column uses the encrypted cast.
- Payload fingerprints use sha256.

### A05 Injection

- Upstream JSON is untrusted. Shape and types are validated before use (05 Parser rules).
- No dangerouslySetInnerHTML. Upstream text renders as React text.
- Eloquent and the query builder with bindings only. RawSqlTest stays green.
- The username never reaches a shell or a file path. In logs it is escaped by the JSON formatter.
- Fillable allowlists on every model (03). HygieneTest bans $guarded, Model::unguard and ->all() in app/Features (T-71).
- The Inertia page object escapes < and > so upstream text cannot close its script block (T-69).


### A06 Insecure Design

- Abuse cases AB-1 to AB-12 each map to a mitigation and a T-.
- The trigger route has the prf-workload limiter (T-49). Page GETs have the prf-pages limiter 60 per minute (T-72) and never write (T-73).

### A07 Authentication Failures

- No new auth system is added. No login scaffold.
- CSRF through the web middleware. Inertia sends X-XSRF-TOKEN from the XSRF-TOKEN cookie on every state-changing request (T-50).

### A08 Software or Data Integrity Failures

- Upstream data is decoded with json_decode only. Nothing from the upstream is ever unserialized.
- The revision guard stops older data overwriting newer data (T-21).
- Queue payloads hold ids and scalars only, never upstream bodies.

### A09 Security Logging and Alerting Failures

| Event                         | Log line                | Level    |
| ----------------------------- | ----------------------- | -------- |
| 429 burst on an account       | refresh.cooldown_set    | warning  |
| malformed response            | refresh.alert           | critical |
| retry budget exhausted        | refresh.alert           | critical |
| denied trigger attempt        | workload.trigger_denied | warning  |

- Redaction list in 08 Redaction.

### A10 Mishandling of Exceptional Conditions

- Fail closed. A failed or malformed response never counts as success and never writes likes or revision (05 State transitions).
- Missing profile ids return 404 through NotFoundException. An empty search returns an empty list, not an error.
- Unexpected exceptions count against maxExceptions 3 and end in failed() with the claim released.


## Always

- Synthetic fixtures and seed data only. madison420ivy is the only real-looking value and it is a target handle, not personal data.
- No real credentials, no real personal data, no screenshots of the real site.

## Laravel specifics to watch

| Trap                                          | Where it would bite                          | Guard                                         |
| --------------------------------------------- | -------------------------------------------- | --------------------------------------------- |
| mass assignment                               | Profile state columns from input             | fillable lists in 03, state written by Actions only |
| $guarded = [] or unguard                      | any model                                    | HygieneTest (T-71)                            |
| unvalidated $request->all()                   | trigger and search                           | Form Requests with toData()                   |
| retry_after shorter than the worker timeout   | double processing                            | T-38                                          |
| Queue::fake hiding uniqueness bugs            | T-27                                         | database queue in T-27                        |
| cache locks without expiry                    | WithoutOverlapping, funnel, active run lock  | expireAfter 30, releaseAfter 30, lock expiry timeout plus 60 |
| SQLite locking hiding MySQL concurrency       | revision guard and claim tests               | MySQL in Pest (D-2)                           |
