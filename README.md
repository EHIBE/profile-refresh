# Profile Refresh

By Firstname Lastname

This is a small service that keeps creator profile data fresh. It fetches a profile, such as madison420ivy, from an upstream platform, stores the like count, and refreshes it on a schedule. It also reproduces a real-world style incident where profiles went stale or empty while every job looked successful, and shows how I fixed it.

> Status: this README describes the finished build. The commands start working as build tickets PRF-1 to PRF-15 land. PRF-14 removes this note.


## What you need

Only Docker Desktop. You do not need PHP, Composer, Node or MySQL on your machine. Everything runs inside containers.

- Docker Desktop 4 or newer, running.
- About 4 GB of free disk space for the images.
- Ports 80 and 3306 free on localhost. If one is busy, see Troubleshooting.

## Quick start

```sh
unzip Firstname_Lastname.zip
cd Firstname_Lastname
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

The seeded profile madison420ivy starts with 120,000 likes at revision 10. Once the scheduler runs (it is expected to run every minute, timing not yet measured) it refreshes it from the fake upstream and it shows 121,000 likes at revision 11. A revision is the upstream's version number for a profile. Higher means newer.

## Run the incident demo

The demo runs the same busy workload twice. Once with the old, broken handler, once with the fix. Run time is filled by the build run with real output.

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


## The failure in plain words

Here is what people saw. Profiles showed old or zero like counts. The queue dashboard said every job completed. The oldest job in the queue kept getting older. One busy customer account seemed to slow everyone down. And nobody had deployed anything.

Here is what was really going on, in three parts.

1. The upstream changed its format. Likes used to sit at the top of the response. They moved inside a `profile` section. That change happened on their side, which is why no deployment was involved.
2. The old handler looked for likes at the top, did not find them, and quietly used 0. Then it reported success. So a format change turned into data loss, and the success counter kept climbing.
3. When the upstream said "slow down" (HTTP 429) or failed (HTTP 500), the old code retried right away, again and again, with no limit per customer. One rate-limited account kept workers busy and everyone else waited.

The scary part is the combination. Success numbers went up while the stored data got worse. Nothing looked broken from the dashboard.
