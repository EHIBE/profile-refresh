# FansAPI Upstream Contract

- Purpose: what the upstream returns, the fixtures that pin it, the fake endpoint and the real adapter.
- Read before: any change to Upstream, the fake upstream, fixtures or upstream config.
- Owner ticket: PRF-3 (fixtures and fake upstream). PRF-5 uses the fixtures in the parser.

## Client contract

- Interface App\Features\Upstream\Contracts\UpstreamProfileClient, one method fetch(string $username): UpstreamResponseData.
- The client never throws on HTTP status or transport failure. It returns UpstreamResponseData with status null and transport_failure set. It throws only for misconfiguration: UpstreamDisabledException, UpstreamHostNotAllowedException, InvalidUsernameException. Exception messages never carry the URL, headers or body.
- Binding in UpstreamFeatureProvider register() by config upstream.driver.

| upstream.driver | Bound class               | Default |
| --------------- | ------------------------- | ------- |
| fake            | HttpUpstreamProfileClient | yes     |
| onlyfans        | OnlyFansProfileClient     | no      |

### GuardedUpstreamRequest rules

Both clients and the legacy path build every request through Support/GuardedUpstreamRequest.

| Rule               | Value                                                                                    | Source        |
| ------------------ | ---------------------------------------------------------------------------------------- | ------------- |
| Base URL           | config upstream.base_url, default http://laravel.test/fake-upstream in Docker           | D-26          |
| Scheme             | https, or http only when the host is in upstream.allowed_hosts and app.env is local or testing | 18 A01  |
| Host allowlist     | parsed scheme, host and port must match an upstream.allowed_hosts entry exactly         | D-35, 18 A01  |
| Username check     | pattern D-35 before the URL is built, then rawurlencode                                  | 18 A05        |
| Redirects          | not followed. A 3xx is classified Malformed with redirect_refused                       | 18 A01        |
| Connect timeout    | 3 s                                                                                      | D-14          |
| Total timeout      | 10 s                                                                                     | D-14          |
| Client-side retry  | none in the fixed path. Retries belong to the job (06)                                   | D-12          |
| Encoding           | Accept-Encoding identity, decode_content false, so no decompression bomb is possible     | 18 AB-4       |
| Body cap           | stream true. A Content-Length above D-7 is refused before reading. Otherwise read at most D-7 plus 1 bytes, then close, set truncated when exceeded | D-7 |
| Headers kept       | Retry-After only                                                                         | D-23          |
| throw()            | never called, so RequestException text with URL and body never reaches a log             | 08 Redaction  |

- Timeouts use Http::connectTimeout and Http::timeout. A breach raises ConnectionException, mapped to TransportFailureEnum (search-docs: Http Client, Timeout).
- The stream option, decode_content and the Content-Length precheck are Guzzle request options passed through Http::withOptions. UNVERIFIED until T-70 proves at most 65537 bytes are read from a 10 MB stream.

## Payload shape

Full synthetic profile shape. Only username, name, likes and revision are kept (D-32).

| Field             | Type    | Kept | Notes                         |
| ----------------- | ------- | ---- | ----------------------------- |
| id                | integer | no   | upstream id, synthetic        |
| username          | string  | yes  | must equal the requested name |
| name              | string  | yes  | stored as display_name        |
| about             | string  | no   |                               |
| avatar_url        | string  | no   | never fetched or rendered     |
| header_url        | string  | no   |                               |
| posts_count       | integer | no   |                               |
| photos_count      | integer | no   |                               |
| videos_count      | integer | no   |                               |
| likes             | integer | yes  | old format location           |
| subscribers_count | integer | no   |                               |
| is_verified       | boolean | no   |                               |
| joined_at         | string  | no   | ISO 8601                      |
| revision          | integer | yes  | monotonic per profile         |

| Format | likes location  | Example fixture        |
| ------ | --------------- | ---------------------- |
| old    | top level likes | old_format_rev10.json  |
| new    | profile.likes   | new_format_rev11.json  |

- In the new format every non-revision field sits under profile. revision stays at the top level in both formats.
- The drift from old to new is C-1. Nothing else in the shape changed.


## Fixture catalogue

Path tests/Fixtures/upstream/. Every value is synthetic except the target handle madison420ivy.

| File                      | Status | Headers           | Body summary                                       | Expected outcome | Tests |
| ------------------------- | ------ | ----------------- | -------------------------------------------------- | ---------------- | ----- |
| old_format_rev10.json     | 200    | none              | likes 120000 top level, revision 10                | Success          | T-1, T-6, T-19 |
| new_format_rev11.json     | 200    | none              | profile.likes 121000, revision 11                  | Success          | T-2, T-7, T-19 |
| zero_likes.json           | 200    | none              | profile.likes 0, revision 12                       | Success          | T-8   |
| missing_likes.json        | 200    | none              | no likes anywhere, revision 12                     | Malformed likes_missing | T-10 |
| negative_likes.json       | 200    | none              | profile.likes -5, revision 12                      | Malformed likes_negative | T-10 |
| string_likes.json         | 200    | none              | profile.likes "121000", revision 12                | Malformed likes_not_integer | T-10 |
| float_likes.json          | 200    | none              | profile.likes 121000.5, revision 12                | Malformed likes_not_integer | T-10 |
| both_formats_conflict.json | 200   | none              | likes 120000 and profile.likes 121000, revision 12 | Malformed likes_conflict | T-10 |
| not_json.txt              | 200    | none              | the text upstream unavailable                      | Malformed not_json | T-16 |
| empty_body.txt            | 500    | none              | zero bytes                                         | ServerError      | T-4, T-20 |
| oversized.json            | 200    | none              | valid JSON padded past 65536 bytes                 | Malformed body_too_large | T-11 |

Inline Http::fake responses cover the rest, no file needed:

| Case                    | Status | Headers          | Expected outcome |
| ----------------------- | ------ | ---------------- | ---------------- |
| rate limited bare       | 429    | none             | RateLimited      |
| rate limited with hint  | 429    | Retry-After 30   | RateLimited      |
| server error with body  | 503    | none             | ServerError      |
| connect timeout         | none   | ConnectionException | Timeout       |
| not found               | 404    | none             | Permanent        |
| gone                    | 410    | none             | Permanent        |
| unauthorized            | 401    | none             | Permanent        |
| forbidden               | 403    | none             | Permanent        |
| redirect                | 302    | Location elsewhere | Malformed redirect_refused |
| top-level JSON list     | 200    | none             | Malformed not_object |
| null likes              | 200    | none             | Malformed likes_missing |
| boolean likes           | 200    | none             | Malformed likes_not_integer |
| revision missing        | 200    | none             | Malformed revision_missing |
| revision 0              | 200    | none             | Malformed revision_not_positive |
| revision string         | 200    | none             | Malformed revision_not_integer |
| username mismatch       | 200    | none             | Malformed username_mismatch |

- Fixtures load through a tests/Support helper UpstreamFixtures::body(string $file) so tests never hand-build JSON for the catalogued cases.


## Fake upstream

- Route workload.fake-profile.show, GET /fake-upstream/profiles/{username}. Registered by WorkloadFeatureProvider only when app.env is local or testing and upstream.driver is fake (D-26, T-51).
- {username} is constrained with the D-35 pattern constant. A mismatch is a 404 before any store access.
- Controller ShowFakeProfileController calls RenderFakeProfileAction (workload.fake), which reads the active FakeScenarioData from FakeScenarioStore (default cache store) and builds the body with FakeProfileEngine.

| Scenario field      | Meaning                                                                          |
| ------------------- | -------------------------------------------------------------------------------- |
| run_id              | active workload run, part of every store key: workload:fake:{run_id}:*           |
| rate_limited_prefix | busy-r{run_id}- : usernames with it return 429 while the clock is before rate_limited_until |
| rate_limited_until  | epoch seconds, run start plus W                                                  |
| latency_min_ms      | lower bound of injected latency                                                  |
| latency_max_ms      | upper bound of injected latency                                                  |
| seed                | seeds FakeProfileEngine and the latency choice                                   |
| format              | new by default. old serves the old format                                        |

| Username                          | Active run                                                      | No active run                              |
| --------------------------------- | --------------------------------------------------------------- | ------------------------------------------ |
| madison420ivy                     | new_format_rev11.json body                                      | new_format_rev11.json body                 |
| busy-r{run_id}-{n}                | 429 before rate_limited_until, then new format from FakeProfileEngine | 404                                  |
| calm-r{run_id}-{n}                | new format from FakeProfileEngine                               | 404                                        |
| busy-demo-{n}, calm-demo-{n}      | new format from FakeProfileEngine with seed 2026                | new format from FakeProfileEngine with seed 2026 |
| any other valid name              | 404                                                             | 404                                        |

- Latency uses usleep in the local env only. With app.env testing the latency is 0 so no test sleeps.
- FakeProfileEngine derives likes as crc32 of seed and username mod 300000. Revision is 1 plus the fetch count for that username in the run, kept under workload:fake:{run_id}:{username}. Pure inputs only, no random calls (D-22).
- Without an active run no counter is written, so stray GETs cannot skew a run.
- Laravel serves the fake from the same laravel.test container. PHP_CLI_SERVER_WORKERS 8 gives 2 server processes per Horizon worker, so a fake request never waits behind another worker's injected latency plus the page and Horizon requests a reviewer makes during a run. UNVERIFIED that the Sail runtime passes this variable to artisan serve.

## Real adapter

Every statement about the real OnlyFans API in this section is UNVERIFIED. No real request is made in this project.

- Class App\Features\Upstream\Support\OnlyFansProfileClient implements UpstreamProfileClient.
- Disabled by default. fetch() throws UpstreamDisabledException unless upstream.driver is onlyfans and upstream.onlyfans.enabled is true (T-59).
- Every request goes through GuardedUpstreamRequest: https only, ONLYFANS_BASE_URL host in upstream.allowed_hosts, redirects refused, D-14 timeouts, D-7 cap. The session cookie is never sent to any other host.
- UNVERIFIED: profile endpoints need a logged-in session cookie, a matching user agent and per-request signing headers derived from a rotating rule set.
- The signing rule set is data. It is fetched through the same guard, schema-validated, pinned by a sha256 in config upstream.onlyfans.signing_rules_sha256 and never evaluated as code.
- UNVERIFIED: signing rules change without notice, so a signing failure must classify as Permanent and alert, never retry in a loop.

| .env.example key            | Placeholder                       | Purpose (UNVERIFIED)              |
| --------------------------- | --------------------------------- | --------------------------------- |
| UPSTREAM_DRIVER             | fake                              | fake or onlyfans                  |
| UPSTREAM_BASE_URL           | http://laravel.test/fake-upstream | client base URL                   |
| UPSTREAM_ALLOWED_HOSTS      | laravel.test                      | comma list for the host allowlist |
| ONLYFANS_ENABLED            | false                             | second opt-in switch              |
| ONLYFANS_BASE_URL           | empty                             | real API base URL, https only     |
| ONLYFANS_SESSION_COOKIE     | empty                             | session cookie value              |
| ONLYFANS_USER_AGENT         | empty                             | user agent bound to the session   |
| ONLYFANS_USER_ID            | empty                             | account id the session belongs to |
| ONLYFANS_SIGNING_RULES_URL  | empty                             | source of the signing rule set    |
| ONLYFANS_SIGNING_RULES_SHA256 | empty                           | pin for the signing rule set      |

- Values come only from env through config/upstream.php. Credentials are never committed, never logged (08 Redaction) and never stored in the database. If a later ticket stores them, the column uses the encrypted cast (18 A04).

### Compliance

- Respect the platform terms of service before enabling the adapter.
- Fetch only public profile fields. The parser keeps username, name, likes and revision and drops the rest (D-32).
- No scraping of private content, messages or media. No credential sharing between customers.
- Rate limits from the platform win over local settings. 429 handling (06) applies unchanged.
- The workload refuses to run unless upstream.driver is fake (T-67), so no synthetic load ever reaches the real platform.
