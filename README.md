# Profile Refresh

By Derick Xerxes Maquilang

This is a small service that keeps creator profile data fresh. It fetches a full public profile, such as madison420ivy, stores it, and refreshes it on a schedule with Horizon queue workers. It also reproduces a real-world style incident where profiles went stale or empty while every job looked successful, and shows how I fixed it.


## What you need

Only Docker Desktop. You do not need PHP, Composer, Node or MySQL on your machine. Everything runs inside containers.

- Docker Desktop 4 or newer, running.
- About 4 GB of free disk space for the images.
- Ports 80 and 3306 free on localhost. If one is busy, see Troubleshooting.

## Quick start

```sh
unzip DerickXerxes_Maquilang.zip
cd DerickXerxes_Maquilang
docker compose up
```

The first start builds the images and installs everything, so it takes several minutes. You will see an `init` container run setup steps and exit, then the app, Horizon and the scheduler start. When you see a line like this, it is ready:

```text
init-1  exited with code 0
```

Later starts take seconds. To run it in the background, use `docker compose up -d` instead.


## What to open

| What                  | URL                              |
| --------------------- | -------------------------------- |
| Profiles              | http://localhost/profiles        |
| Workload page         | http://localhost/workload        |
| Horizon (the queue dashboard) | http://localhost/horizon |

The seeded profile madison420ivy starts with 120,000 likes at revision 10. The scheduler runs every minute. Its first run refreshes the profile from the fake upstream, and it then shows 121,000 likes at revision 11 with the full profile: bio, avatar, header, join date, verified flag, and post, photo, video and subscriber counts. A revision is the upstream's version number for a profile. Higher means newer.

## Fetch the live profile

The app starts on a fake upstream, so the demo and the tests need no account and always give the same result. The live path uses the FansAPI public profile endpoint, `GET /api/profiles/{username}`.

I checked the direct route first, on 2026-12-22. The page onlyfans.com/madison420ivy answers 200 but holds no profile data, only an empty app shell. The OnlyFans API answers a plain request with 400. Reading it directly would mean copying their private request signing, which can change without notice. The FansAPI endpoint is documented and needs only an API key.

To use it, put your key in `.env`:

```text
UPSTREAM_DRIVER=onlyfans
UPSTREAM_ALLOWED_HOSTS=laravel.test,app.fansapi.com
ONLYFANS_ENABLED=true
ONLYFANS_BASE_URL=https://app.fansapi.com/api
ONLYFANS_API_KEY=your-key
REFRESH_ACCOUNT_ALLOWLIST=2
```

The last line limits scheduled refreshes to the account that holds madison420ivy, so the made-up demo profiles of the other account do not use your API credits.

Then restart and check one fetch:

```sh
docker compose up -d --force-recreate
docker compose exec laravel.test php artisan upstream:probe madison420ivy
```

`outcome success` means the live response was accepted. The scheduler stores the profile when it is next due. The incident demo and the tests expect the fake upstream, so set `UPSTREAM_DRIVER=fake`, `ONLYFANS_ENABLED=false` and an empty `REFRESH_ACCOUNT_ALLOWLIST` to go back. After every change to these settings, run the `docker compose up -d --force-recreate` line again, because the scheduler and Horizon keep the old values until they restart. The live data stays, because its revision is newer than the fake one.

**I ran this with a real key on 2026-12-22.** The live response was 1,828 bytes after renaming its fields, and it answered in 1.4 s. The scheduler and Horizon then stored madison420ivy as a normal refresh, with likes, name and all 13 other profile fields. The worker peaked at 44.5 MB of memory. The live values are not in this repository, only made-up ones.

## Run the incident demo

The demo runs the same busy workload twice. Once with the old, broken handler, once with the fix.

```sh
docker compose exec laravel.test php artisan workload:run --mode=legacy
docker compose exec laravel.test php artisan workload:run --mode=fixed
docker compose exec laravel.test php artisan workload:report --last=2
```

Each run prints its run id when it finishes. The report prints a side-by-side table for the two runs. The numbers in that table are the evidence below.

## Run the tests

```sh
docker compose exec laravel.test php artisan test --compact --parallel
```

You should see every test pass, with a summary line at the end that counts passed tests and shows zero failures.

My last run on 2026-12-22: 450 passed, 0 failed, inside the containers. That covers both response formats, failed requests, duplicate jobs, an older response arriving last, and a replay after the database write.


## The failure in plain words

Here is what people saw. Profiles showed old or zero like counts. The queue dashboard said every job completed. The oldest job in the queue kept getting older. One busy customer account seemed to slow everyone down. And nobody had deployed anything.

Here is what was really going on, in three parts.

1. The upstream changed its format. Likes used to sit at the top of the response. They moved inside a `profile` section. That change happened on their side, which is why no deployment was involved.
2. The old handler looked for likes at the top, did not find them, and quietly used 0. Then it reported success. So a format change turned into data loss, and the success counter kept climbing.
3. When the upstream said "slow down" (HTTP 429) or failed (HTTP 500), the old code retried right away, again and again, with no limit per customer. One rate-limited account kept workers busy and everyone else waited.

The scary part is the combination. Success numbers went up while the stored data got worse. Nothing looked broken from the dashboard.


## Evidence

I reproduce each broken behaviour with a test before fixing it. These tests are tagged `legacy`, so anyone can rerun the before state:

```sh
docker compose exec laravel.test php artisan test --compact --group=legacy
```

| Response from upstream                     | What the old handler stored | What it reported |
| ------------------------------------------ | --------------------------- | ---------------- |
| old format, 120,000 likes, revision 10     | 120,000                     | success          |
| new format, 121,000 likes, revision 11     | 0                           | success          |
| 429 "slow down", no retry hint             | 0                           | success          |
| 500 error with an empty body               | 0                           | success          |
| revision 10 arriving after revision 11     | 120,000 over 121,000        | success          |

The workload report then measures the same busy scenario in both modes. "True successes" counts refreshes that stored correct data. It never trusts job completion.

## The fix

- **Read both formats, strictly.** Likes are accepted at the top level or inside `profile`. If they are missing, not a whole number, negative, or the two places disagree, the response is rejected and nothing is written.
- **Never erase what is already known.** A valid response can leave fields out, like the `profile: { likes: 121000 }` example. Only the fields it carries are updated. The rest keep their stored value.
- **Never go backwards.** A response is only applied if its revision is newer than what is stored. The database checks this in the same statement that writes, so two workers cannot race past it.
- **Retry only what retrying can fix.** Rate limits and server errors wait and retry with growing, randomised delays. A malformed response fails at once and raises an alert, because asking again returns the same bad data.
- **Keep accounts apart.** When one account gets a 429, its other jobs wait out the cooldown without calling the upstream. Each account can use at most 2 of the 4 workers, so a calm account always gets through.
- **Write down every attempt.** Each try is recorded with its outcome, HTTP status and revision. That is how the report can tell real success from a job that merely finished.
- **Log so a human can follow it.** Every log line carries the profile, account, job and attempt, with secrets removed.


## Before and after

Seeded workload with defaults: 40 busy profiles on one account that hits a 20 s rate limit, 10 calm profiles on another, 4 workers. Real output of `php artisan workload:report`, runs 8 and 9.

| Measure                                     | Broken | Fixed |
| ------------------------------------------- | ------ | ----- |
| Jobs that finished                          | 50     | 50    |
| Profiles that really refreshed              | 0      | 50    |
| Profiles left with wrong likes              | 50     | 0     |
| Upstream calls                              | 130    | 52    |
| Upstream calls per real success             | none   | 1.04  |
| Attempts per real success                   | none   | 1.80  |
| Oldest waiting job                          | 17 s   | 50 s  |

The broken run looks just as healthy if you only count finished jobs. That is the incident.

**Why the oldest waiting job got older.** The broken run empties the queue fast because it writes zeros and moves on. The fixed run keeps each busy job waiting until the 20 s rate limit clears and the data is real. The wait is limited to one account and it ends. Attempts per success is 1.80 because it counts 38 skips that waited out the cooldown without calling the upstream.

**The calm account keeps moving.** These are the two accounts in the same fixed run:

| Account | Real successes | First success | Last success |
| ------- | -------------- | ------------- | ------------ |
| Calm    | 10 of 10       | 6 s           | 12 s         |
| Busy    | 40 of 40       | 24 s          | 52 s         |

The calm account finished while the busy one was still rate limited. The busy one recovered once the limit cleared at 20 s. A run from a clean unzip on 2026-12-22 gave 11 s for the calm account and 27 s for the busy one, with 26 s for the oldest waiting job. In the broken run neither account had a real success.

## If a worker dies

Each timeout is shorter than the next: HTTP call 10 s, job 20 s, Horizon worker 25 s, Redis `retry_after` 40 s. So a stuck job is stopped before Redis hands it to a second worker. If `retry_after` were shorter than the job, two workers could run the same attempt. A lock per profile also blocks overlap, and the revision check makes any overlap that slips through harmless.

A test replays a job after its database write, as if the worker died before confirming it. The result is one profile, unchanged data and an attempt marked duplicate. I also killed Horizon in the middle of a run, and all 50 profiles recovered. That does not prove what happens when Redis itself fails or server clocks disagree.

## Remaining limits

- The live client was checked with one real profile, not under load or against a real rate limit.
- The live API sends no revision, so the client uses the time the request started. A slow old response still loses to a newer one.
- In live mode the made-up profiles of the allowed account are looked up too. They fail as not found and retry hourly. Without the allowlist, every leftover incident demo profile would do the same and use API credits.
- Locks make double processing rare, not impossible. The revision check is what makes the rare case harmless.
- The workload runs 4 workers on one machine. It says nothing about running at 50 million refreshes a day. The scaling doc explains what I would measure first.
- The page, trigger and Horizon dashboard only open in the local environment. There is no login.


## Production plan

**First 15 minutes.** Pause the queue workers so no more zeros get written. Stale data can be fixed later. Zeros cannot. Then check a sample upstream response, compare finished jobs with true successes, look at the oldest waiting job, find the account with the most 429s and give it a cooldown.

**Rollout.** Deploy the fix with workers still paused. Turn it on for one calm account, watch for 30 minutes, add the busy account, watch again, then turn it on for everyone. Finally, re-fetch every profile that was stored as 0 during the incident.

**Rollback triggers.** Any of these means pause again, never switch back to the old handler: finished jobs running ahead of true successes by more than 2 percent, more than 5 percent of jobs failing, the oldest waiting refresh passing 15 minutes and rising, slow upstream calls near the timeout, or any profile whose revision went down.

**Recovery check.** No profiles stuck at 0, finished jobs equal true successes, revisions only move forward and the backlog has drained, all holding for an hour.

The full runbook with queries and thresholds is in docs/fansapi/12-production-runbook.md.


## Time spent

Active hours add up the gaps between consecutive commits that are 30 minutes or shorter. Longer pauses, such as waiting on approvals or a usage limit, are left out. Times are UTC. This is an estimate, and it is over the suggested six to seven hours. The core system and the before and after results were done at 6.6 hours.

| Phase | Hours | From git log |
| ----- | ----- | ------------ |
| Scaffold and hardening | 1.2 | 2026-12-19 19:05 to 20:57, 141 commits |
| Docs set | 1.3 | 2026-12-19 20:57 to 2026-12-20 06:21, 176 commits |
| PRF-1 to PRF-4 | 1.4 | 2026-12-20 06:21 to 09:45, 110 commits |
| PRF-5 to PRF-10 | 1.0 | 2026-12-20 09:45 to 10:46, 117 commits |
| PRF-11 | 0.3 | 2026-12-20 10:46 to 11:06, 40 commits |
| PRF-12 | 0.6 | 2026-12-20 11:06 to 14:44, 61 commits |
| PRF-13 | 0.1 | 2026-12-20 14:44 to 14:50, 6 commits |
| PRF-14 | 0.7 | 2026-12-20 14:50 to 15:34, 5 commits before the results |
| Results, final review and fixes | 2.1 | 2026-12-20 15:34 to 2026-12-22 14:07, 37 commits |
| Total | 8.8 | 2026-12-19 19:05 to 2026-12-22 14:07 |

## Troubleshooting

**A port is already in use.** Something else is using port 80 or 3306. Create a `.env` file next to `compose.yaml`, or edit the one the first start created, and set `APP_PORT=8080` or `FORWARD_DB_PORT=3307`. Then run `docker compose up` again and open http://localhost:8080.

**Docker is not running.** You will see an error like `Cannot connect to the Docker daemon`. Start Docker Desktop, wait until it says it is running, then try again.

**Apple Silicon Macs.** The images build for arm64 natively. If a build fails on an image, update Docker Desktop and try again.

**Windows.** Use Docker Desktop with the WSL2 backend. If you edited files on Windows and setup fails with a message about `\r`, your editor changed line endings. Unzip a fresh copy, or set your editor to LF line endings. Unzipping inside your WSL home folder makes everything faster.

**Setup failed.** Run `docker compose logs init` to see which step failed. Then `docker compose down -v` and `docker compose up` to start clean.


## Where the deeper docs live

Everything under docs/fansapi/ is written for AI agents and for reviewers who want the details. Start with docs/fansapi/00-index.md. The most useful ones for a human:

| Doc                                     | What it covers                          |
| --------------------------------------- | --------------------------------------- |
| docs/fansapi/11-incident-report.md      | the postmortem                          |
| docs/fansapi/05-refresh-pipeline.md     | parsing rules and the revision check    |
| docs/fansapi/06-queue-retries-isolation.md | retries, timeouts and account isolation |
| docs/fansapi/12-production-runbook.md   | the production plan in full             |
| docs/fansapi/13-scaling-50m.md          | what 50 million refreshes a day would take |

How I used AI tools is in AI.md.
