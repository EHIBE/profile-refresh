# Project State

## State

- PRF-0 done: Laravel 13 on PHP 8.5 hardened into a vertical-slice modular monolith. Features: Accounts (User model), Home (welcome page). Shared kernel: Clock, problem+json errors, ActorData, RequiresAbility, route groups, rate limiters, request ids, security headers with a CSP nonce, SnakeCaseVariableRule. Gates: Architecture and AccessMatrix suites, PHPStan max, Rector, Pint, Prettier, husky commit-msg, pre-commit and pre-push hooks, CI workflow.
- PRF-0 docs done: the FansAPI profile-fetch docs set in docs/fansapi/ (00-index to 20-interview-prep), README.md and AI.md. Docs only, no code. 01-brief.md still needs the verbatim brief text.

## Pending Queue

- PRF-1 to PRF-15 from docs/fansapi/16-build-plan.md, in order, one at a time. Each ticket that needs a FeatureMap edge, a package or a shared kernel change stops for approval first.

## Known Bugs

- Boost drops pest-plugin-agent from boost.json skills because the package ships no Boost skill.
- pest-plugin-browser 5.3.0 lets Playwright 1.66.1 run-server exit on closed stdin. Tests\Support\StdinPlaywrightServer works around it until upstream PR 348 or 350 ships.
