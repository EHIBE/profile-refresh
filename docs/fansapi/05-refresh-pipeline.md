# FansAPI Refresh Pipeline

- Purpose: how one upstream response becomes a profile write or a recorded failure.
- Read before: ParseProfilePayloadEngine, ClassifyUpstreamResponseEngine, RefreshProfileAction, LegacyRefreshProfileAction.
- Owner ticket: PRF-5 (parser engine), PRF-6 (refresh Action). PRF-4 owns the legacy path.

## Parser rules

ParseProfilePayloadEngine runs only for a 2xx status. Rules run in this order. The first failing rule wins and nothing is written (R-3).

| Order | Rule                                                                                | ParseFailureEnum value  |
| ----- | ----------------------------------------------------------------------------------- | ----------------------- |
| 1     | body_bytes above 65536 (D-7) or truncated                                           | body_too_large          |
| 2     | json_decode with JSON_THROW_ON_ERROR, depth 16, fails. Empty body included          | not_json                |
| 3     | decoded value is not a JSON object (list, string, number, boolean, null)            | not_object              |
| 4     | username at top level or profile.username differs from the requested username       | username_mismatch       |
| 5     | likes absent at both top level and profile.likes. A null value counts as absent     | likes_missing           |
| 6     | a present likes value is not a PHP int after decoding (float, numeric string, boolean, integer past int64) | likes_not_integer |
| 7     | a present likes value is below 0                                                    | likes_negative          |
| 8     | likes present at both locations with different values                               | likes_conflict          |
| 9     | revision absent or null at the top level                                            | revision_missing        |
| 10    | revision is not a PHP int after decoding                                            | revision_not_integer    |
| 11    | revision is 0 or below                                                              | revision_not_positive   |

- Accepted: likes at top level only, at profile.likes only, or at both with equal values. 0 is accepted.
- name is optional. A string up to 255 characters is kept as display_name. Any other value becomes null and is not a failure.
- The engine decodes once and returns ParsedPayloadData holding only username, display_name, likes and revision. The decoded array is not returned or stored (D-32).
- A 3xx never reaches the parser. ClassifyUpstreamResponseEngine maps it to Malformed with code redirect_refused.


## Outcome classification

ClassifyUpstreamResponseEngine maps one ClassifyResponseInput to one UpstreamOutcomeEnum. Handling per outcome is in 06 Outcome classes.

| Input                                         | UpstreamOutcomeEnum | Failure code              |
| --------------------------------------------- | ------------------- | ------------------------- |
| transport_failure ConnectTimeout or ReadTimeout | Timeout           | timeout                   |
| transport_failure ConnectionFailed            | ServerError         | connection_failed         |
| 200 to 299 and parse_failure null             | Success             | none                      |
| 200 to 299 and parse_failure set              | Malformed           | the ParseFailureEnum value |
| 300 to 399                                    | Malformed           | redirect_refused          |
| 429                                           | RateLimited         | rate_limited              |
| 401, 403, 404, 410                            | Permanent           | http_<status>             |
| any other 400 to 499                          | Permanent           | http_<status>             |
| 500 to 599, empty body included               | ServerError         | http_<status>             |

- Success here means the response is valid. Whether it is applied is decided by the revision guard.


## Revision guard

One conditional UPDATE inside the transaction decides whether a valid response is applied (R-4, D-9).

```sql
UPDATE profiles
SET likes = :likes, revision = :revision, display_name = :display_name,
    last_attempted_at = :now, last_succeeded_at = :now, consecutive_failures = 0,
    next_refresh_due_at = :next_due, refresh_pending_since = NULL, updated_at = :now
WHERE id = :profile_id AND (revision IS NULL OR revision < :revision)
```

- Built with Profile::query()->whereKey()->where(closure)->update(). Bindings only, no raw SQL (RawSqlTest stays green).
- Affected rows 1: outcome Success.
- Affected rows 0: read the stored revision with lockForUpdate in the same transaction. Equal: outcome Duplicate. Greater: outcome Stale.
- Duplicate and Stale never touch likes, revision, display_name or last_succeeded_at. They set last_attempted_at, next_refresh_due_at from the stored likes, and refresh_pending_since null, so the profile is not immediately due again.
- No read-then-write path exists. Two workers racing on the same profile serialize on the row lock and the loser sees affected rows 0.
