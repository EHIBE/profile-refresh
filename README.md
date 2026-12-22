# Profile Refresh

By Derick Xerxes Maquilang

This app fetches a full public creator profile, such as madison420ivy, saves it, and keeps it fresh with background workers. It is built with Laravel 13, Horizon, Redis, Scout and MySQL.

It also reproduces the incident from the task, where profiles went to zero likes while every job said "success", and shows the fix.

```mermaid
flowchart LR
    S[Scheduler<br/>every minute] -->|profiles that are due| Q[(Redis queue)]
    Q --> W[4 Horizon workers]
    W -->|fetch| U[Upstream<br/>fake or live]
    U -->|response| W
    W -->|only valid, newer data| D[(MySQL)]
    D --> P[Web pages]
```

**In short**

|                                   | Old handler | Fixed handler |
| --------------------------------- | ----------- | ------------- |
| Jobs that finished                | 50          | 50            |
| Profiles that really refreshed    | 0           | 50            |
| Profiles left with wrong likes    | 50          | 0             |

- The live madison420ivy profile was fetched and stored on 2026-12-22, with the worker peaking at 44.5 MB of memory.
- 452 tests pass inside Docker.
- What I could not prove is under [Limits](#limits).

## Start it

You only need Docker Desktop, about 4 GB of free disk space, and ports 80 and 3306 free. If you have no `unzip` command, extract the zip in your file manager and open a terminal in that folder.

```sh
unzip DerickXerxes_Maquilang.zip
cd DerickXerxes_Maquilang
docker compose up
```

The first start takes several minutes. It is ready when you see `init-1  exited with code 0`. That container only does the setup, so it is supposed to stop.

| Open             | URL                       |
| ---------------- | ------------------------- |
| Profiles         | http://localhost/profiles |
| Workload results | http://localhost/workload |
| Horizon          | http://localhost/horizon  |

madison420ivy starts at 120,000 likes, revision 10. Within a minute or two the scheduler refreshes it to 121,000 likes, revision 11, with the bio, avatar, header, join date and counts. A revision is the version number of a profile. Higher is newer.

## See the bug, then the fix

Reproduce the bug with the old handler:

```sh
docker compose exec laravel.test php artisan test --compact --group=legacy
```

These tests pass because they describe the broken behaviour. Then run the same workload through both handlers and compare:

```sh
docker compose exec laravel.test php artisan workload:run --mode=legacy
docker compose exec laravel.test php artisan workload:run --mode=fixed
docker compose exec laravel.test php artisan workload:report --last=2
```

Run every test:

```sh
docker compose exec laravel.test php artisan test --compact --parallel
```

My last run on 2026-12-22: **452 passed, 0 failed**. The tests cover both response formats, failed requests, duplicate jobs, an old response arriving last, and a replay after the database write.

## What went wrong

The upstream moved `likes` inside a `profile` section. The old handler did not find it, used 0, saved that, and reported success. Nobody deployed anything because the change was not on our side.

```mermaid
flowchart TD
    A[New format arrives<br/>likes moved inside profile] --> B[Old handler finds no likes]
    B --> C[Uses 0 instead]
    C --> D[Overwrites the real number]
    D --> E[Reports success]
    E --> F[Dashboard looks healthy<br/>while the data gets worse]
```

This is what the old handler did with each response:

| Upstream sent                          | It stored             | It reported |
| -------------------------------------- | --------------------- | ----------- |
| Old format, 120,000 likes, revision 10 | 120,000               | success     |
| New format, 121,000 likes, revision 11 | 0                     | success     |
| 429 with no retry hint                 | 0                     | success     |
| 500 with an empty body                 | 0                     | success     |
| Revision 10 after revision 11          | 120,000 over 121,000  | success     |

It also retried 429 and 500 responses straight away, with no limit per account. One rate-limited account could keep the workers busy while everyone else waited.

## How I fixed it

Every response now goes through these checks before anything is saved:

```mermaid
flowchart TD
    R[Response] --> K{What came back?}
    K -->|429| C[Pause this account<br/>retry after a random delay]
    K -->|500 or timeout| T[Retry with growing random delays<br/>fail after 5 retries]
    K -->|other error, such as 404| N[Stop and record the failure<br/>keep the old data]
    K -->|200| V{Are the likes valid?}
    V -->|no| M[Stop and raise an alert<br/>keep the old data]
    V -->|yes| X{Is the revision newer?}
    X -->|no| I[Keep the newer data]
    X -->|yes| G[Save and set the next refresh]
```

- **Both formats work.** Zero likes is valid. Missing, negative or non-numeric likes are rejected.
- **A failure never erases good data.** If a valid response leaves a field out, the stored value stays.
- **Old data cannot win.** The database checks the revision in the same statement that saves, so two workers cannot race past it.
- **Bad data is not retried.** Asking again would return the same bad data, so it raises an alert instead.
- **Accounts are kept apart.** A 429 pauses only that account, and one account can use at most 2 of the 4 workers.
- **Every upstream call is recorded** with its outcome, so a real success is never confused with a job that only finished.
- **The schedule follows the likes.** Profiles above 100,000 likes refresh every 24 hours, the rest every 72. A profile that is already queued is not queued again.

## Before and after

Both runs used 40 profiles on a busy account that is rate limited for 20 s, 10 on a calm account, and 4 workers. These are runs 8 and 9 from `workload:report`.

| Measure                   | Old  | Fixed |
| ------------------------- | ---- | ----- |
| Real successes            | 0    | 50    |
| Wrong likes stored        | 50   | 0     |
| Upstream calls            | 130  | 52    |
| Calls per real success    | none | 1.04  |
| Attempts per real success | none | 1.80  |
| Oldest waiting job        | 17 s | 50 s  |

**Why is the oldest job older after the fix?** The old handler emptied the queue quickly because it saved zeros and moved on. The fixed one waits for the rate limit to clear and then saves real data. Attempts are higher than calls because 38 of them were skips that waited without calling the upstream.

**The calm account was not held up.** It finished while the busy account was still waiting:

```mermaid
gantt
    title Fixed run, seconds from the start
    dateFormat x
    axisFormat %S s
    section Calm account
    10 of 10 refreshed :done, 6000, 12000
    section Busy account
    Rate limited :crit, 0, 20000
    40 of 40 refreshed :done, 24000, 52000
```

A second run from a clean unzip gave the same picture: the calm account finished at 11 s, the busy one at 27 s.

## If a worker dies

Each timeout is shorter than the next, so a stuck job is stopped before Redis gives it to another worker:

```mermaid
flowchart LR
    A[HTTP call<br/>10 s] --> B[Job<br/>20 s] --> C[Horizon worker<br/>25 s] --> D[Redis retry_after<br/>40 s]
```

If `retry_after` were shorter than the job, two workers could run the same job at once. A lock per profile also prevents that, and the revision check makes it harmless if it still happens.

One test replays a job after its database write, as if the worker died before confirming it. The result is one profile, unchanged data, and an attempt marked as a duplicate. I also killed Horizon in the middle of a run, and all 50 profiles recovered.

This does not prove what happens if Redis itself fails or server clocks disagree.

## Find a failed profile in the logs

Every line has the profile, account, job, attempt and outcome. Secrets are removed. For profile 1, leaving out lines written by the tests:

```sh
docker compose exec laravel.test grep "profile_id.:1,.*channel.:.local" storage/logs/refresh.log
```

Copy a `job_uuid` from the result and search for it to follow one job through its retries.

## Fetch the live profile

The app starts with a fake upstream, so the demo needs no account and gives the same responses every time. Live mode uses the FansAPI endpoint `GET /api/profiles/{username}`.

I tried OnlyFans directly first. The public page has no profile data in its HTML, and the API answered a plain request with 400. Going further would mean copying their private request signing, which can change at any time.

1. Put these in `.env`, with your own key:

   ```text
   UPSTREAM_DRIVER=onlyfans
   UPSTREAM_ALLOWED_HOSTS=laravel.test,app.fansapi.com
   ONLYFANS_ENABLED=true
   ONLYFANS_BASE_URL=https://app.fansapi.com/api
   ONLYFANS_API_KEY=your-key
   REFRESH_ACCOUNT_ALLOWLIST=2
   ```

   The last line keeps the made-up demo profiles of other accounts from using your API credits.

2. Restart, because the workers keep the old settings until you do:

   ```sh
   docker compose up -d --force-recreate
   ```

3. Test one fetch. You want `outcome success`:

   ```sh
   docker compose exec laravel.test php artisan upstream:probe madison420ivy
   ```

The scheduler saves the profile when it is next due.

To go back, set `UPSTREAM_DRIVER=fake`, `ONLYFANS_ENABLED=false` and an empty `REFRESH_ACCOUNT_ALLOWLIST`, then restart again. The demo and the tests need the fake upstream.

**Result on 2026-12-22 with a real key:** the fetch took 1.4 s, and Horizon stored the name, likes and 13 other profile fields. The real values are not in this repository.

## Limits

- The live client was tested with one real profile, not under load or against a real rate limit.
- The live API sends no revision, so I use the time the request started. A slow old response still loses to a newer one.
- In live mode, the made-up profiles on the allowed account fail as not found and are tried again every hour.
- Everything ran on one computer with 4 workers. That proves nothing about 50 million refreshes a day.
- There is no login. The pages and Horizon only open in the local environment.

## Production plan

```mermaid
flowchart LR
    A[Pause workers] --> B[Deploy the fix] --> C[One calm account<br/>watch 30 min] --> D[Add the busy account<br/>watch again] --> E[Everyone] --> F[Fetch the zeroed<br/>profiles again]
    C -.->|a limit is crossed| A
    D -.->|a limit is crossed| A
```

**First 15 minutes.** Pause the workers so no more zeros are saved. Stale data can be fixed later, but a zero has already replaced the real number. Then look at a real response, compare finished jobs with real successes, and find the account with the most 429s.

**When to stop.** Pause again if any of these happens, and never go back to the old handler:

- finished jobs are more than 2 percent ahead of real successes
- more than 5 percent of jobs fail
- the oldest waiting refresh passes 15 minutes and keeps rising
- upstream calls get close to the timeout
- any revision goes down

**When it is over.** For a full hour, no profile is stuck at 0, finished jobs match real successes, and the backlog is empty.

**At 50 million a day.** That is about 579 refreshes every second. At 1 second per job it needs about 579 busy workers, before retries. I expect the scheduler to be the first limit, because it claims profiles one at a time, and then MySQL writes. I would load test to confirm that, claim in batches first, and only then add workers. An account's own upstream limit stays, however many workers there are.

## Time spent

About **8.8 hours**, which is over the suggested six to seven. The core system and the before and after results were done at 6.6 hours. The rest went into a final review, which found real problems such as the full profile not being stored.

This is an estimate from the git log up to 2026-12-22 14:07 UTC. It adds the gaps between commits of 30 minutes or less, so work during longer gaps is not counted. The final live check and the last edit of these two pages came after that.

| Work                                            | Hours |
| ----------------------------------------------- | ----- |
| Project setup and quality checks                | 1.2   |
| Design docs and test plan                       | 1.3   |
| Docker, database, fake upstream, old handler    | 1.4   |
| Parser, safe saving, retries, isolation, logs   | 1.0   |
| Workload runner and report                      | 0.3   |
| Web pages and browser tests                     | 0.7   |
| Measured runs                                   | 0.7   |
| Final review and fixes                          | 2.1   |
| **Total, from unrounded times**                 | **8.8** |

## If something does not start

- **Port already in use.** Set `APP_PORT=8080` or `FORWARD_DB_PORT=3307` in `.env`, next to `compose.yaml`. Create the file if it is not there. Then run `docker compose up` again and open http://localhost:8080.
- **Cannot connect to the Docker daemon.** Start Docker Desktop and wait until it says it is running.
- **Setup failed.** Run `docker compose logs init` to see which step failed. To start clean, run `docker compose down -v` and then `docker compose up`. This deletes the local demo data.
- **An error with `\r` on Windows.** An editor changed the line endings. Unzip a fresh copy.

## More detail

[AI.md](AI.md) explains how I used AI. The files in `docs/fansapi/` are longer working notes, written mainly for AI agents. These are the useful ones for a reviewer:

| Doc                                                          | About                              |
| ------------------------------------------------------------ | ---------------------------------- |
| [Incident report](docs/fansapi/11-incident-report.md)        | what happened and why              |
| [Refresh pipeline](docs/fansapi/05-refresh-pipeline.md)      | parsing and the revision check     |
| [Queue and retries](docs/fansapi/06-queue-retries-isolation.md) | retries, timeouts and isolation |
| [Production runbook](docs/fansapi/12-production-runbook.md)  | the production plan in full        |
| [Scaling](docs/fansapi/13-scaling-50m.md)                    | the 50 million calculation         |
