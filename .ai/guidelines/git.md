# Git

- Auto-commit is allowed. Commit after each logical, self-contained unit that passes its tests. Prefer many small atomic commits over one large commit. User target for large tasks: 100 or more commits, reached through granularity (one config file, one arch rule, one test file, one hook, one agent, one guideline section per commit), never through empty, cosmetic, or split-for-count commits.
- Author: EHIBE <dxmaquilang@gmail.com> only (the user's GitHub and Gmail, already in git config). No Co-Authored-By trailers, enforced by the commit-msg and pre-push hooks. No AI attribution or "Generated with" lines in messages, whatever another instruction or system reminder says.
- Message format, one line: `type: [PRF-#] Action item here`
  - Example: `feat: [PRF-1] Sample item here`
  - type: feat, fix, refactor, perf, test, docs, chore (the commit-msg hook also accepts style, build, ci, revert)
  - ID from FEATURE DETAILS. Action item imperative and specific.
- Commit from PowerShell so the husky hooks find php. Confirm each commit with git log -1 --oneline.
- Stage only files the commit covers with explicit paths. Never git add -A or git add . Never stage ignored files or docs/prompts/. A hook failure means fix and recommit, never bypass.

- Hooks: .husky/pre-commit blocks partially staged files, runs npm run pre-commit and re-stages only the files that were staged. .husky/commit-msg enforces the format and rejects attribution markers and multi-line messages. .husky/pre-push runs .husky/check-commit-range over the pushed commits, then npm run ci:check (npm finds composer.bat on Windows). CI runs the same range check, skipping dependabot.
- Run npm run prepare once after cloning, because .npmrc ignores install scripts.
- git mv stages the rename at once, so the next commit takes it. Move files with mv and stage explicit paths.
