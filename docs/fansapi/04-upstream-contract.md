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
