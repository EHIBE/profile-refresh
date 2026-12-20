---
name: prf-quality-gate
description: 'Runs the profile-refresh quality gate in order and fixes failures at the root cause. Use before every commit, at the end of a task, or when Pest, Pint, Rector, PHPStan (level max, strict rules), Prettier, the Vite build, a husky hook or composer ci:check fails. Not for writing new tests (testing-best-practices) or security review (prf-security-review).'
---

# profile-refresh quality gate

Run every step from PowerShell: `php`, `composer` and the husky hooks need it on this machine. Bash is for read-only `grep`, `cat` and `sed -n`.

## Never

- Never skip, weaken or delete a test.
- Never add a PHPStan baseline, an inline `@phpstan-ignore` or a `@var` that lies. A new `ignoreErrors` entry in `phpstan.neon` needs an identifier, a path and the owner's approval.
- Never bypass a hook with `--no-verify` or `HUSKY=0`. A hook failure means fix and commit again.
- Never run tests with cached config. Run `php artisan optimize:clear` first.
- Never use sleeps, the network or unseeded randomness in a test. Use `FrozenClock` for time.

## Order: narrowest first

| Step | Command                                                                       | When                                    |
| ---- | ----------------------------------------------------------------------------- | --------------------------------------- |
| 1    | `php artisan optimize:clear`                                                  | Before any test run                     |
| 2    | `php artisan test --compact <path>` or `--filter=<name>`                      | After each change                       |
| 3    | `vendor/bin/pint --dirty --format agent`                                      | After any PHP edit                      |
| 4    | `composer refactor:check`                                                     | After any PHP edit (Rector dry run)     |
| 5    | `composer types:check`                                                        | After any PHP edit (PHPStan max)        |
| 6    | `npm run format:check`                                                        | After any CSS or JS edit                |
| 7    | `npm run build`                                                               | After any Blade, CSS or JS edit         |
| 8    | `composer ci:check`                                                           | Once before the last commit of a ticket |

Filter test output to failures: `php artisan test --compact --parallel 2>&1 | Select-String -Pattern 'FAIL|ERROR|Exception' -Context 0,5 | Select-Object -First 60`.

## Fix at the root

- PHPStan `mixed`: narrow at the boundary with `is_string`, `is_int`, `instanceof`, `config()->string()` or a typed DTO, then pass the typed value on.
- PHPStan arrays: give each one a shape or a generic (`list<int>`, `array{id: int, name: string}`). Prefer a DTO over a wide shape.
- Model `@property` tags come from `php artisan ide-helper:models -RW` in the pre-commit hook. Never hand-edit them.
- Rector: accept its change with `composer rector`, then re-read the diff. If a rule is wrong for the code, restructure the code.
- Pint and Prettier: run the fixer and keep the result.
- A failing test: quote the assertion with `file:line`, decide whether the code or the test is wrong against the requirement, fix that one.

## Windows traps

| Symptom                                                         | Fix                                                                     |
| --------------------------------------------------------------- | ----------------------------------------------------------------------- |
| The pre-commit hook refuses a partly staged file                | Stage the rest of the file or undo the unstaged part                    |
| Browser tests fail with `Connection to 127.0.0.1:<port> failed` | Check `tests/Pest.php` still calls `WindowsPlaywrightServer::install()` |
| Laravel Pao reshapes tool JSON inside a child process           | Pass `PAO_DISABLE=1` to the child process                               |
| A frontend change does not show                                 | Run `npm run build`, or ask the owner to run `npm run dev`              |

## Done when

- Every step above that the change touches passes, with its counts.
- `git status` shows only the files of the change, with no hook rewrites left over.
- The report lists each command with its result and quotes any remaining failure with `file:line`.
