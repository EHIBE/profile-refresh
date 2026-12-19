# Project State

## State

- PRF-0 done: Laravel 13 on PHP 8.5 hardened into a vertical-slice modular monolith. Features: Accounts (User model), Home (welcome page). Shared kernel: Clock, problem+json errors, ActorData, RequiresAbility, route groups, rate limiters, request ids, security headers with a CSP nonce, SnakeCaseVariableRule. Gates: Architecture and AccessMatrix suites, PHPStan max, Rector, Pint, Prettier, husky commit-msg, pre-commit and pre-push hooks, CI workflow.

## Pending Queue

- None queued. The next ticket comes from FEATURE DETAILS.

## Known Bugs

- Windows: pest-plugin-browser closes the Playwright server's stdin, so the server exits at start and the Browser suite fails locally. Run it in CI or WSL.
- Boost drops pest-plugin-agent from boost.json skills because the package ships no Boost skill.
