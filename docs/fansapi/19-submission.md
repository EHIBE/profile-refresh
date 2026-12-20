# FansAPI Submission

- Purpose: what goes into the submission, how the zip is built and how it is verified.
- Read before: PRF-15, or any time a zip is built.
- Owner ticket: PRF-15.

## Checklist

The "What to submit" list of the brief maps here. Until the brief text is in 01, the mapping is UNVERIFIED and limited to the items the docs prompt names.

| ID   | Item                                         | Evidence                                              | R-   |
| ---- | -------------------------------------------- | ----------------------------------------------------- | ---- |
| SB-1 | Firstname_Lastname.zip built from tracked files | Zip command below, file list check passes          | R-21 |
| SB-2 | README.md for humans                         | README dry run in 6. VERIFY passes, only Docker assumed | R-21 |
| SB-3 | AI.md                                        | tools, hand checks, caught mistakes, unverified items | R-21 |
| SB-4 | Incident explanation                         | 11-incident-report.md, README failure section         | R-23 |
| SB-5 | Before and after evidence                    | 09 Results and README before and after filled with real output | R-14 |
| SB-6 | Tests pass                                   | composer ci:check output, zero failures               | all  |
| SB-7 | Dependencies audited                         | composer audit and npm audit --omit=dev, zero high or critical | 18 A03 |
| SB-8 | No secrets, no real personal data            | git grep checks below return nothing                  | 18 Always |

- Firstname_Lastname is a placeholder. The candidate fills the real name at zip time. It is never guessed.


## Zip command

Run from the repository root on a clean tree.

```sh
git status --short
git archive --format=zip --prefix=Firstname_Lastname/ -o ../Firstname_Lastname.zip HEAD
```

- git archive packs tracked files of HEAD only. vendor/, node_modules/, .env and public/build are untracked, so they are excluded. docs/prompts/ is in .gitignore and never tracked, so it is excluded.
- composer.lock and package-lock.json are tracked, so they are included.
- .gitattributes marks /.github export-ignore, so the CI workflow is not in the zip. That is intended: reviewers run Docker, not CI.

### File list check

```sh
tar -tf ../Firstname_Lastname.zip | grep -E '(^|/)(vendor|node_modules|docs/prompts)/|(^|/)\.env$'
tar -tf ../Firstname_Lastname.zip | grep -E 'composer\.lock$|package-lock\.json$'
```

- The first command prints nothing. The second prints both lockfiles.
- tar reads zip files on Windows 10 and later, macOS and Linux.


## Secret and data checks

```sh
git grep -nE 'ONLYFANS_(SESSION_COOKIE|SIGNING_RULES_URL|USER_ID)=.+' -- . ':!docs'
git grep -nIiE 'authorization: bearer|set-cookie:' -- tests app config
composer audit
npm audit --omit=dev
```

- The two git grep commands print nothing. .env.example keeps those keys empty.
- Audit output with a high or critical finding blocks submission until fixed or documented in 17 with a reason.

## Final verification

1. Unzip into an empty folder outside the repository.
2. Follow README.md word for word with only Docker Desktop running.
3. Open the app URL and the Horizon URL from README.md.
4. Run the broken run, the fixed run and the report from README.md and compare with 09 Results.
5. Run the test command from README.md. Zero failures.
6. Delete the folder and the Docker volumes with docker compose down -v.
