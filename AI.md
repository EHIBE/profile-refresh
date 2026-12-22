# How I Used AI

By Derick Xerxes Maquilang

I used AI heavily on this project, for the plan, the code, the tests and the docs, including this page. AI also made mistakes along the way. This page shows how the work was checked, which mistakes were caught, and what is still not proven.

```mermaid
flowchart LR
    T[Task] --> A[AI drafts the plan,<br/>code, tests and docs]
    A --> C[Automatic checks<br/>tests, types, style, security]
    C --> R[Run it for real<br/>Docker, database, live API]
    R --> K[Commit]
    C -.->|problem found| A
    R -.->|problem found| A
```

## Tools

| Tool                             | Used for                                                          |
| -------------------------------- | ----------------------------------------------------------------- |
| Claude Code (Opus 5.5, Opus 5.6) | Planning, writing and reviewing the code, tests and docs          |
| Laravel Boost                    | Looking up the Laravel docs for the exact versions installed      |
| Project AI agents                | Finding code, planning, and reviewing correctness and security    |
| Project AI skills                | Laravel, queue and testing guidance, and running the checks       |

## What was checked

**By tools**

- 452 tests, including browser tests on desktop and mobile sizes.
- Static analysis at its strictest level, code style, and known security problems in the packages.
- Queue timeouts against the rules in the Laravel and Horizon docs.

**By running it and looking at the result**

- The three pages in screenshots at desktop and phone width.
- The numbers of the reported runs against the rows in MySQL.
- Horizon killed in the middle of a run, then every profile checked.
- A clean unzip into an empty folder, followed by the commands in the README.
- The real madison420ivy profile, fetched with a real key and stored through Horizon.

## AI mistakes that were caught

The most important one: **the AI's first version stored only the name, likes and revision.** The task asks for the full profile. The final review against the task text caught it, and the app now stores every public profile field it supports from the response.

| AI suggestion                                             | Why it was wrong                                                                                    | What replaced it                                              |
| --------------------------------------------------------- | --------------------------------------------------------------------------------------------------- | ------------------------------------------------------------- |
| Replace the name with whatever the response has           | The task's own example has no name, so a valid refresh erased the stored one                        | Missing fields keep their stored value, with a test           |
| Fetch live data with a session cookie and copied signing  | It could not have worked as written                                                                 | The documented FansAPI endpoint                               |
| Trust the README test command, since tests passed outside Docker | Inside Docker it pointed at the demo database, and the command for the bug found no tests    | Both fixed, then run from a clean unzip                       |
| Blame failed cache reads on old local settings            | Redis returns numbers as text and the code rejected them, so account pauses were ignored            | Fixed the reads and added tests                               |
| Save the raw start of a bad response for debugging        | Broken characters made the database reject it and undid the whole refresh                           | Clean the text before saving                                  |
| Trust the README because every command had passed once | Running the tests before the first refresh left log files Horizon could not write, so refresh jobs failed | The containers now set the log file owner at startup |
| Restart only Horizon after changing to live mode          | The scheduler kept its old settings and sent 28 extra live requests for made-up profiles            | The README now restarts everything                            |

## What is not proven

- The live client under heavy load or a real rate limit. Only one real profile was fetched.
- That `favoritedCount` in the live response is the like count shown on the profile page. That comes from its name.
- A start on a second computer. The clean unzip was on the same one, with part of the Docker image already cached.
- Anything marked UNVERIFIED in `docs/fansapi/`.
