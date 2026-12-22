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
- The build arg WWWGROUP and the runtime env WWWUSER default to 1000 in compose.yaml, so the first build works before any .env exists.
- node_modules and vendor are named volumes, so Linux packages never land in the Windows checkout and PHP never loads classes over the slow bind mount. start-container hands both to sail before the installs run. Measured 2026-12-22 from a clean unzip on Windows: vendor on the bind mount hit the 300 s Composer timeout, on the volume the whole start took 83 s.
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
| mysql        | mysqladmin ping -h 127.0.0.1          | 5 s      | 20      |
| redis        | redis-cli -a $REDIS_PASSWORD ping     | 5 s      | 20      |
| laravel.test | curl -f http://localhost/up           | 10 s     | 10      |
| horizon      | php artisan horizon:status            | 30 s     | 3       |

- /up is the framework health route already set in bootstrap/app.php.


## MySQL everywhere

D-2 and D-29. The app, Pest and CI all use MySQL 9.7.

| Context          | DB_HOST   | DB_DATABASE | Set by                                      |
| ---------------- | --------- | ----------- | ------------------------------------------- |
| app in Docker    | mysql     | laravel     | .env from .env.example                      |
| Pest in Docker   | mysql     | testing     | compose env DB_HOST, phpunit.xml DB_DATABASE |
| Pest on the host | 127.0.0.1 | testing     | phpunit.xml defaults                        |
| CI               | 127.0.0.1 | testing     | mysql:9.7 service container in tests.yml    |

- phpunit.xml sets DB_CONNECTION mysql, DB_HOST 127.0.0.1 and DB_DATABASE testing without force, so the compose env value mysql wins inside Docker.
- docker/mysql/create-testing-database.sql is mounted into /docker-entrypoint-initdb.d. It creates the testing database and grants the sail user rights on every database whose name starts with testing, which covers the per-process testing_test_1 databases of --parallel (search-docs: Testing, Parallel Testing and Databases). The grant pattern is UNVERIFIED until PRF-1 runs the parallel suite (K-12).
- The SQL file replaces the Sail shell script on purpose: SQL is not broken by CRLF line endings.
- CI drops touch database/database.sqlite and gains a mysql:9.7 service with a health check. composer ci:check and the pre-push hook now need MySQL reachable (K-1).


## Commands

| Task                    | Command                                                          |
| ----------------------- | ---------------------------------------------------------------- |
| start                   | docker compose up -d                                             |
| follow setup            | docker compose logs -f init                                      |
| stop                    | docker compose down                                              |
| reset data              | docker compose down -v                                           |
| artisan                 | docker compose exec laravel.test php artisan <command>           |
| tests                   | docker compose exec laravel.test php artisan test --compact --parallel |
| one test                | docker compose exec laravel.test php artisan test --compact <path> --filter='<name>' |
| full gate               | docker compose exec laravel.test composer ci:check               |
| Horizon logs            | docker compose logs -f horizon                                   |

## Windows notes

- Docker Desktop with the WSL2 backend is required. Hyper-V only mode is not tested.
- .gitattributes already forces eol=lf, so a git clone or git archive zip carries LF endings. An editor that rewrites files as CRLF can still break shell entrypoints inside the image. Nothing in the init step depends on a repo shell script.
- Bind mounts from C:\ are slow. Unzipping inside the WSL filesystem, for example under \\wsl$\Ubuntu\home, is faster. Both work.
- Port 80 is often taken on Windows by IIS or another local server. Set APP_PORT=8080 in .env and open http://localhost:8080.
- The host has Herd PHP with the redis extension but without pcntl. That is why Horizon only runs in Docker.
- The mysql healthcheck pings 127.0.0.1, so the socket-only init server is never reported healthy.
- If a host MySQL already owns 3306, set FORWARD_DB_PORT=3307 and run host Pest with DB_PORT=3307.
