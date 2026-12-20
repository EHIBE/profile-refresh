# FansAPI Docker Setup

- Purpose: the Sail-based compose stack that makes docker compose up the only command a reviewer runs.
- Read before: compose.yaml, docker/, .env.example, phpunit.xml database settings, the CI workflow.
- Owner ticket: PRF-1 (Docker and dependencies).

## Services

| Service      | Image                                  | Command                         | Depends on                                    | Restart        |
| ------------ | -------------------------------------- | ------------------------------- | --------------------------------------------- | -------------- |
| init         | sail-8.5/app, built from docker/8.5    | one-shot setup, see Init step   | mysql healthy, redis healthy                  | no             |
| laravel.test | sail-8.5/app                           | Sail default, artisan serve on 80 | init completed successfully                 | unless-stopped |
| horizon      | sail-8.5/app                           | php artisan horizon             | init completed successfully                   | unless-stopped |
| scheduler    | sail-8.5/app                           | php artisan schedule:work       | init completed successfully                   | unless-stopped |
| mysql        | mysql:9.7                              | image default                   | none                                          | unless-stopped |
| redis        | redis:7-alpine                         | redis-server --requirepass ${REDIS_PASSWORD:-sail-local-redis} | none           | unless-stopped |

- The Sail runtime is published into docker/ with php artisan sail:publish in PRF-1, so the build context exists in a fresh unzip with no vendor folder. A PHP 8.5 runtime in Sail 1.72.0 is UNVERIFIED (K-7). If it is missing, PRF-1 copies the newest runtime folder and sets the PHP version argument to 8.5.
- horizon gets stop_grace_period 35s, above the 20 s job timeout, so docker compose stop lets running jobs finish (06 Timeout chain).
- Build args WWWUSER and WWWGROUP default to 1000 in compose.yaml, so the first build works before any .env exists.
- docker/8.5/php.ini sets zend.exception_ignore_args On, so stack traces never carry argument values into logs or failed_jobs (08 Redaction).


## Init step

The init service runs these steps in order, inline in compose.yaml. Each step is safe to rerun.

| Step | Command                                                     | Rerun behaviour                         |
| ---- | ----------------------------------------------------------- | --------------------------------------- |
| 1    | copy .env.example to .env when .env is missing              | skipped when .env exists                |
| 2    | composer install --no-interaction --prefer-dist             | no-op when vendor matches composer.lock |
| 3    | php artisan key:generate --force when APP_KEY is empty      | skipped when a key exists               |
| 4    | php artisan migrate --seed --force                          | migrations no-op. ProfilesSeeder uses firstOrCreate, so reruns neither duplicate rows nor reset refreshed data |
| 5    | npm ci                                                      | reinstalls from package-lock.json       |
| 6    | npm run build                                               | rebuilds public/build                   |

- Steps live inline, not in a shell script file, so Windows line endings cannot break them (Windows notes).
- The playwright Chromium binary for browser tests is installed in the image at build time with npx playwright install --with-deps chromium, pinned to the playwright version in package.json (D-30).
- docker compose up waits for init to exit 0 before laravel.test, horizon and scheduler start. A failing step stops the stack with the failing command in docker compose logs init.


## Ports

| Port | Service      | Override env    | Binding        | URL                               |
| ---- | ------------ | --------------- | -------------- | --------------------------------- |
| 80   | laravel.test | APP_PORT        | 127.0.0.1 only | http://localhost                  |
| 80   | laravel.test | APP_PORT        | 127.0.0.1 only | http://localhost/horizon          |
| 5173 | laravel.test | VITE_PORT       | 127.0.0.1 only | dev server, only with npm run dev |
| 3306 | mysql        | FORWARD_DB_PORT | 127.0.0.1 only | host access for host-side Pest    |
| none | redis        | none            | not published  | reachable only inside the compose network |

- Every published port is written as 127.0.0.1:${VAR:-default}:container, so nothing is reachable from the LAN (D-37, T-64). The Sail default binds all interfaces, which would expose MySQL with the default sail password and let anyone push queue payloads into Redis.
- Redis is never published and runs with requirepass. REDIS_PASSWORD has a local-only default in compose.yaml and .env.example.

## Healthchecks

| Service      | Test                                  | Interval | Retries |
| ------------ | ------------------------------------- | -------- | ------- |
| mysql        | mysqladmin ping -h localhost          | 5 s      | 20      |
| redis        | redis-cli -a $REDIS_PASSWORD ping     | 5 s      | 20      |
| laravel.test | curl -f http://localhost/up           | 10 s     | 10      |
| horizon      | php artisan horizon:status            | 30 s     | 3       |

- /up is the framework health route already set in bootstrap/app.php.
