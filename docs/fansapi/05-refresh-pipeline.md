# FansAPI Refresh Pipeline

- Purpose: how one upstream response becomes a profile write or a recorded failure.
- Read before: ParseProfilePayloadEngine, ClassifyUpstreamResponseEngine, RefreshProfileAction, LegacyRefreshProfileAction.
- Owner ticket: PRF-5 (parser engine), PRF-6 (refresh Action). PRF-4 owns the legacy path.

## Parser rules

ParseProfilePayloadEngine runs only for a 2xx status. Its input is ParsePayloadInput: body, body_bytes, truncated, requested_username and max_bytes (65536, D-7). Rules run in this order. The first failing rule wins and nothing is written (R-3).

| Order | Rule                                                                                                        | ParseFailureEnum value |
| ----- | ----------------------------------------------------------------------------------------------------------- | ---------------------- |
| 1     | body_bytes above max_bytes or truncated                                                                     | body_too_large         |
| 2     | json_decode with JSON_THROW_ON_ERROR, depth 16, fails. Empty body included                                  | not_json               |
| 3     | decoded value is not a JSON object (list, string, number, boolean, null)                                    | not_object             |
| 4     | username at top level or profile.username differs from requested_username                                  | username_mismatch      |
| 5     | likes absent at both top level and profile.likes. A null value counts as absent                             | likes_missing          |
| 6     | a present likes value is not a PHP int after decoding (float, numeric string, boolean, integer past int64)  | likes_not_integer      |
| 7     | a present likes value is below 0                                                                            | likes_negative         |
| 8     | likes present at both locations with different values                                                       | likes_conflict         |
| 9     | revision absent or null at the top level                                                                    | revision_missing       |
| 10    | revision is not a PHP int after decoding                                                                    | revision_not_integer   |
| 11    | revision is 0 or below                                                                                      | revision_not_positive  |

- Accepted: likes at top level only, at profile.likes only, or at both with equal values. 0 is accepted.
- name is optional. A string up to 255 characters is kept as display_name. Any other value is left out, keeps the stored name and is not a failure. The other optional fields follow the same rule.
- The engine decodes once and returns ParsedPayloadData holding username, display_name, likes, revision and the allowlisted details. The decoded array is not returned or stored (D-55).
- A 3xx never reaches the parser. ClassifyUpstreamResponseEngine maps it to Malformed with redirect_refused.

## Outcome classification

ClassifyUpstreamResponseEngine maps one ClassifyResponseInput to one ClassificationResultData holding an UpstreamOutcomeEnum and a failure code. Handling per outcome is in 06 Outcome classes.

| Input                                           | UpstreamOutcomeEnum | Failure code                       |
| ----------------------------------------------- | ------------------- | ---------------------------------- |
| transport_failure ConnectTimeout or ReadTimeout | Timeout             | FailureCodeEnum Timeout            |
| transport_failure ConnectionFailed              | ServerError         | FailureCodeEnum ConnectionFailed   |
| 200 to 299 and parse_failure null               | Success             | null                               |
| 200 to 299 and parse_failure set                | Malformed           | the ParseFailureEnum value         |
| 300 to 399                                      | Malformed           | FailureCodeEnum RedirectRefused    |
| 429                                             | RateLimited         | FailureCodeEnum RateLimited        |
| 401                                             | Permanent           | FailureCodeEnum Unauthorized       |
| 403                                             | Permanent           | FailureCodeEnum Forbidden          |
| 404                                             | Permanent           | FailureCodeEnum NotFound           |
| 410                                             | Permanent           | FailureCodeEnum Gone               |
| any other 400 to 499                            | Permanent           | FailureCodeEnum ClientError        |
| 500 to 599, empty body included                 | ServerError         | FailureCodeEnum ServerError        |

- Success here means the response is valid. Whether it is applied is decided by the revision guard.
- FailureCodeEnum values are listed in 03 FailureCodeEnum. The exact status is kept in the attempt row.

## Revision guard

One conditional UPDATE inside the transaction decides whether a valid response is applied (R-4, D-9).

```sql
UPDATE profiles
SET likes = :likes, revision = :revision, display_name = :display_name, details = :details,
    last_attempted_at = :now, last_succeeded_at = :now, consecutive_failures = 0,
    next_refresh_due_at = :next_due, refresh_pending_since = NULL, updated_at = :now
WHERE id = :profile_id AND (revision IS NULL OR revision < :revision)
```

- Built with Profile::query()->whereKey()->where(closure)->update(). Bindings only, no raw SQL (RawSqlTest stays green).
- Affected rows 1: outcome Success.
- The row is read with lockForUpdate first, in the same transaction, to merge details. Affected rows 0: compare with that revision. Equal: outcome Duplicate. Greater: outcome Stale.
- Duplicate and Stale never touch likes, revision, display_name or last_succeeded_at. They set last_attempted_at, next_refresh_due_at from the stored likes, and refresh_pending_since null, so the profile is not immediately due again.
- Two workers racing on the same profile serialize on the row lock and the loser sees affected rows 0.


## Transaction boundaries

| Step | Inside transaction | What                                                           |
| ---- | ------------------ | -------------------------------------------------------------- |
| 1    | no                 | middleware: log context, overlap lock, cooldown gate, funnel  |
| 2    | no                 | UpstreamProfileClient::fetch, bounded by D-14 timeouts         |
| 3    | no                 | classify and parse (pure engines)                              |
| 4    | yes                | conditional UPDATE or failure state UPDATE                     |
| 5    | yes                | INSERT profile_refresh_attempts row                            |
| 6    | after commit       | ProfileRefreshSucceeded or ProfileRefreshFailed                |

- RefreshProfileAction runs steps 3 to 6. It receives the UpstreamResponseData from the job, so the transaction holds no lock during network I/O.
- One $this->database->transaction() call on the injected ConnectionInterface wraps steps 4 and 5. A failure in step 5 rolls back step 4 (T-23).
- RefreshProfileAction carries #[RequiresAbility('profiles.refresh')] and calls ProfilesAuthorizer first. Only the system actor holds profiles.refresh (D-28).


## State transitions

Columns not listed in a row stay unchanged. now comes from the injected Clock.

| Outcome          | likes, revision, display_name | last_attempted_at | last_succeeded_at | last_failed_at, last_failure_code, last_failure_detail | consecutive_failures | next_refresh_due_at        | refresh_pending_since | Attempt row      |
| ---------------- | ----------------------------- | ----------------- | ----------------- | ------------------------------------------------------ | -------------------- | -------------------------- | --------------------- | ---------------- |
| Success          | new values                    | now               | now               | unchanged                                              | 0                    | RefreshIntervalEngine      | null                  | success          |
| Duplicate        | unchanged                     | now               | unchanged         | unchanged                                              | unchanged            | interval from stored likes | null                  | duplicate        |
| Stale            | unchanged                     | now               | unchanged         | unchanged                                              | unchanged            | interval from stored likes | null                  | stale            |
| RateLimited      | unchanged                     | now               | unchanged         | now, rate_limited, Retry-After value                   | plus 1               | unchanged                  | kept, job releases    | rate_limited     |
| ServerError      | unchanged                     | now               | unchanged         | now, server_error or connection_failed, status         | plus 1               | unchanged                  | kept, job releases    | server_error     |
| Timeout          | unchanged                     | now               | unchanged         | now, timeout, connect or read                          | plus 1               | unchanged                  | kept, job releases    | timeout          |
| Malformed        | unchanged                     | now               | unchanged         | now, ParseFailureEnum value or redirect_refused        | plus 1               | now plus 3600 s (D-19)     | null                  | malformed        |
| Permanent        | unchanged                     | now               | unchanged         | now, unauthorized, forbidden, not_found, gone or client_error | plus 1        | now plus 3600 s (D-19)     | null                  | permanent        |
| CooldownSkipped  | unchanged                     | unchanged         | unchanged         | unchanged                                              | unchanged            | unchanged                  | kept, job releases    | cooldown_skipped |
| Budget exhausted | unchanged                     | unchanged         | unchanged         | now, retry_exhausted                                   | unchanged            | now plus 3600 s (D-19)     | null                  | none (FinalizeFailedRefreshAction) |

- A failure never writes likes or revision (18 A10).
- last_failure_detail is built from the outcome, the status and the code. It never holds body text.
- last_failure_* columns keep the last failure as history after a later success. Status uses consecutive_failures, not last_failure_code (14 Status badges).
- CooldownSkipped writes only the attempt row, through RecordCooldownSkipAction. The profile row is not touched because no upstream call happened.

## Memory rules

- Body read from the stream up to 65536 plus 1 bytes (D-7), with Accept-Encoding identity and a Content-Length precheck (04 Client contract). The client never buffers more.
- Decode once. Keep four fields. Drop the decoded array before the transaction starts.
- Store sha256 of the bytes read and the byte count on every attempt row. Store a 512 byte redacted excerpt only on failure outcomes (D-23).
- Log peak_memory_bytes from memory_get_peak_usage(true) on every attempt line (08).
- Scheduling walks ids with chunkById(500) into DueProfileChunkData. No collection of models is built (07).
- Horizon restarts workers by memory 128 MB and maxJobs 1000 (06 Horizon).

## Events after commit

| Event                   | Implements                | Payload                                                  | Listener                  |
| ----------------------- | ------------------------- | -------------------------------------------------------- | ------------------------- |
| ProfileRefreshSucceeded | ShouldDispatchAfterCommit | profile_id, account_id, likes, revision                  | none planned              |
| ProfileRefreshFailed    | ShouldDispatchAfterCommit | profile_id, account_id, outcome, failure_code, terminal  | RaiseRefreshAlertListener |

- RaiseRefreshAlertListener implements ShouldQueue on queue alerts. It writes one alert line at critical level on the refresh channel when outcome is Malformed or the failure code is retry_exhausted (D-34).
- Payloads hold ids and enum values only. No upstream body text crosses the event boundary.


## Legacy path

Exists only to reproduce the incident (R-15). Selected per job by the handler value in the job payload (D-36). config refresh.handler sets the default for the scheduler and is fixed. A workload run sets legacy only for its own two accounts (T-67).

- LegacyRefreshProfileJob: tries 1, no middleware, no uniqueness. The HTTP call goes through GuardedUpstreamRequest with Http::retry(3, 0, throw: false), so 429 and 500 are retried immediately inside one job with no isolation, and the last response still reaches the handler (C-3).
- LegacyRefreshProfileAction: classifies and parses with the fixed engines first, without writing, to record the true outcome. Then calls Support/LegacyLikesHandler.
- LegacyLikesHandler: reads top-level likes, defaults a missing value to 0, writes likes and revision with a plain update and no guard, sets last_succeeded_at, clears refresh_pending_since and returns success for every response (C-2).
- The attempt row records success when the legacy write equals the parsed values, corrupted otherwise, with the real http_status (03 RefreshOutcomeEnum).
- The table in 01 Legacy handler behaviour is the contract. T-1 to T-5 pin it.
