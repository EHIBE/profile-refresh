# FansAPI Upstream Contract

- Purpose: what the upstream returns, the fixtures that pin it, the fake endpoint and the real adapter.
- Read before: any change to Upstream, the fake upstream, fixtures or upstream config.
- Owner ticket: PRF-3 (fixtures and fake upstream). PRF-5 uses the fixtures in the parser.

## Client contract

- Interface App\Features\Upstream\Contracts\UpstreamProfileClient, one method fetch(string $username): UpstreamResponseData.
- The client never throws on HTTP status or transport failure. It returns UpstreamResponseData with status null and transport_failure set. It throws only for misconfiguration: UpstreamDisabledException, UpstreamHostNotAllowedException, InvalidUsernameException.
- Binding in UpstreamFeatureProvider register() by config upstream.driver.

| upstream.driver | Bound class               | Default |
| --------------- | ------------------------- | ------- |
| fake            | HttpUpstreamProfileClient | yes     |
| onlyfans        | OnlyFansProfileClient     | no      |

### HttpUpstreamProfileClient rules

| Rule                    | Value                                                        | Source               |
| ----------------------- | ------------------------------------------------------------ | -------------------- |
| Base URL                | config upstream.base_url, default http://laravel.test/fake-upstream in Docker | D-26 |
| Host allowlist          | config upstream.allowed_hosts, request refused when the base URL host is absent | D-35, 18 A01 |
| Username check          | pattern D-35 before the URL is built, then rawurlencode     | 18 A05               |
| Redirects               | not followed. A 3xx is classified Malformed                 | 18 A01               |
| Connect timeout         | 3 s                                                          | D-14                 |
| Total timeout           | 10 s                                                         | D-14                 |
| Client-side retry       | none. Retries belong to the job (06)                         | D-12                 |
| Body cap                | read at most D-7 plus 1 bytes from the stream, set truncated when exceeded | D-7  |
| Headers kept            | Retry-After only                                             | D-23                 |

- Timeouts use Http::connectTimeout and Http::timeout. A breach raises ConnectionException, mapped to TransportFailureEnum (search-docs: Http Client, Timeout).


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
