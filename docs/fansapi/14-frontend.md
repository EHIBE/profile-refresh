# FansAPI Frontend

- Purpose: Inertia React TypeScript pages, their props contracts, status rules, CSP needs and browser tests.
- Read before: any page, React component, Inertia middleware or frontend package change.
- Owner ticket: PRF-12 (Inertia UI), PRF-13 (browser tests). Install needs package approval first.

## Pages

| Component         | Route                  | Controller             | Purpose                                         |
| ----------------- | ---------------------- | ---------------------- | ----------------------------------------------- |
| Profiles/Index    | profiles.profile.index | ListProfilesController | Scout search, status badges, 25 per page        |
| Profiles/Show     | profiles.profile.show  | ShowProfileController  | profile state and the last 50 attempts, newest first |
| Workload/Show     | workload.run.show      | ShowWorkloadController | last 10 runs, trigger form, live counters       |

- Files: resources/js/Pages/Profiles/Index.tsx, resources/js/Pages/Profiles/Show.tsx, resources/js/Pages/Workload/Show.tsx. Shared pieces in resources/js/Components/StatusBadge.tsx and resources/js/Components/AttemptTimeline.tsx.
- Entry resources/js/app.tsx with createInertiaApp and an import.meta.glob page resolver (search-docs: Inertia, Client Side Setup). Root view resources/views/app.blade.php with the Inertia head and app slots and @vite.
- The Home welcome page stays Blade. Only the three pages above use Inertia.


## Props contracts

Exact keys. T-44 to T-46 assert them with assertInertia and no etc(). Timestamps are ISO 8601 UTC strings or null.

### Profiles/Index

| Prop                    | Type                                         |
| ----------------------- | -------------------------------------------- |
| filters.q               | string or null, max 100 characters           |
| profiles.data[]         | ProfileListItem                              |
| profiles.next_page_url  | string or null                               |
| profiles.prev_page_url  | string or null                               |

| ProfileListItem key | Type                        |
| ------------------- | --------------------------- |
| id                  | number                      |
| username            | string                      |
| display_name        | string or null              |
| likes               | number or null              |
| revision            | number or null              |
| status              | fresh, stale or failing     |
| last_succeeded_at   | string or null              |
| next_refresh_due_at | string or null              |

### Profiles/Show

| Prop      | Type                                                                                                  |
| --------- | ----------------------------------------------------------------------------------------------------- |
| profile   | ProfileListItem keys plus last_attempted_at, last_failed_at, last_failure_code, consecutive_failures, details |
| attempts[] | id, outcome, http_status, revision_seen, duration_ms, created_at                                     |

- payload_excerpt, payload_sha256, peak_memory_bytes and last_failure_detail are not sent to the browser.

### Workload/Show

| Prop        | Type                                                                                     |
| ----------- | ---------------------------------------------------------------------------------------- |
| runs[]      | id, mode, seed, busy_jobs, calm_profiles, started_at, finished_at, true_successes, completed_jobs |
| active      | null or run_id, mode, pending, true_successes, completed_jobs, oldest_pending_age_ms     |
| can_run     | boolean, workload.run allowed for this actor                                             |
| defaults    | mode, seed, busy_jobs, calm_profiles, rate_limit_seconds, latency_min, latency_max       |

- TypeScript types are hand-written in resources/js/types/fansapi.ts, one type per DTO, named after it: ProfileListItemData, ProfileDetailData, AttemptData, WorkloadRunData, WorkloadCountersData. The PHP props tests are the contract that keeps them honest. Generation is skipped because one TS file of five types costs less than a generator dependency.


## Status badges

ProfileStatusEnum, computed in ProfileListQuery from the Clock, never in the browser.

| Status  | Rule                                                                 | Badge text |
| ------- | -------------------------------------------------------------------- | ---------- |
| failing | consecutive_failures above 0                                         | Failing    |
| fresh   | not failing, last_succeeded_at set, next_refresh_due_at after now    | Fresh      |
| stale   | anything else, never-succeeded profiles included                     | Stale      |

- Badges carry text, not colour alone (accessibility). Colours come from Tailwind 4 theme tokens in resources/css/app.css.

## Live counters

- Workload/Show uses Inertia usePoll every 2000 ms with only active, a partial reload. No JSON API and no websocket is added.
- Polling stops when active is null.
- The poll only reads. A UI-started run is sampled by SampleWorkloadJob, so no GET ever writes (T-73). Page GETs go through the prf-pages limiter (T-72).
- The trigger form uses useForm and posts to workload.run.store. Validation errors render under each field from the 422 response.


## Security and CSP

- Upstream text (display_name) renders as React text children only. dangerouslySetInnerHTML is banned by review and by a grep check in PRF-13 (18 A05).
- App\Shared\Http\Middleware\SecurityHeaders already generates the nonce and stays the only caller of Vite::useCspNonce. HandleInertiaRequests and every other piece read Vite::cspNonce(). A second useCspNonce call would mint a new nonce that the header does not allow, and every script would be blocked (T-68).
- Inertia 3 puts the page object in a script element of type application/json (search-docs: Inertia, The Protocol). A JSON script block is not executed, so it needs no script-src exception. UNVERIFIED for every browser, checked by T-53 with assertNoConsoleLogs catching CSP violations.
- display_name is upstream text inside that JSON block. It must be embedded with < and > escaped, or a closing script tag in a name would end the block and inject markup. Inertia 3 escaping is UNVERIFIED and pinned by T-69.
- Local dev with npm run dev needs script-src and connect-src for the Vite dev server origin, including ws. Those origins are added only when app.env is local, never because a public/hot file exists (T-68). Production serves built assets from self.
- No inline style attributes in components, so style-src needs no unsafe-inline.
- Inertia sends X-XSRF-TOKEN from the XSRF-TOKEN cookie on every non-GET request, and the web middleware checks it (search-docs: Csrf, X-XSRF-TOKEN). T-50 pins the 419.


## Packages to approve

All need approval before PRF-12. Versions from 00 Resolved versions.

| Package                    | Side     | Reason                                    |
| -------------------------- | -------- | ----------------------------------------- |
| inertiajs/inertia-laravel  | composer | server adapter, assertInertia             |
| @inertiajs/react           | npm      | client adapter, usePoll, useForm          |
| @inertiajs/vite            | npm      | Inertia Vite plugin. UNVERIFIED whether it is required with laravel-vite-plugin. Skip it if the install docs do not need it |
| react, react-dom           | npm      | UI                                        |
| @vitejs/plugin-react       | npm      | JSX transform in Vite                     |
| typescript                 | npm      | type checking                             |
| @types/react, @types/react-dom | npm  | React types                               |

- K-13: TypeScript 7 is the native compiler line. Its compatibility with the Vite, React and Prettier toolchain is UNVERIFIED. PRF-12 runs tsc --noEmit and npm run build before committing the install. If either fails, pin the newest 5.x and record it in 17.

## Guideline changes

Needs approval. PRF-12 edits .ai/guidelines/*.md and runs php artisan boost:update --no-interaction only after approval. CLAUDE.md is never hand-edited.

| File                         | Rule today                                           | Rule after                                                                 |
| ---------------------------- | ---------------------------------------------------- | -------------------------------------------------------------------------- |
| .ai/guidelines/architecture.md | Presentation: Blade views in the feature Views folder | Presentation: Inertia pages in resources/js/Pages/<Feature>/, Blade only for the root view and legacy pages |
| .ai/guidelines/architecture.md | Entry point returns a view, redirect, or resource    | adds Inertia::render responses                                             |
| .ai/guidelines/testing.md    | Every Blade page: a Pest browser test                | Every page, Blade or Inertia: a Pest browser test                          |
| .ai/guidelines/testing.md    | Real Actions, models, and SQLite otherwise           | Real Actions, models, and MySQL otherwise (D-29, owned by PRF-1)           |

## Browser tests

T-53 to T-55 in 10. Each runs at desktop size and at a 375 by 812 mobile viewport and asserts assertNoJavaScriptErrors and assertNoConsoleLogs.
