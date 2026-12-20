# Project State

## State

- PRF-0 done: Laravel 13 on PHP 8.5 hardened into a vertical-slice modular monolith. Features: Accounts (User model), Home (welcome page). Shared kernel: Clock, problem+json errors, ActorData, RequiresAbility, route groups, rate limiters, request ids, security headers with a CSP nonce, SnakeCaseVariableRule. Gates: Architecture and AccessMatrix suites, PHPStan max, Rector, Pint, Prettier, husky commit-msg, pre-commit and pre-push hooks, CI workflow.

## Pending Queue

- None queued. The next ticket comes from FEATURE DETAILS.

## Known Bugs

- Boost drops pest-plugin-agent from boost.json skills because the package ships no Boost skill.
- pest-plugin-browser 5.3.0 lets Playwright 1.66.1 run-server exit on closed stdin. Tests\Support\StdinPlaywrightServer works around it until upstream PR 348 or 350 ships.
