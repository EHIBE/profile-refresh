# FansAPI Interview Prep

- Purpose: script for the 30 minute review call.
- Read before: the call. Also skim 11-incident-report.md and README.md.
- Owner ticket: PRF-0. PRF-14 updates numbers once results exist.

## Call plan

| Minutes  | Segment                                   | Material                         |
| -------- | ----------------------------------------- | -------------------------------- |
| 0 to 3   | what I built, in three sentences          | README.md opening                |
| 3 to 5   | live reproduction of one failure          | Live reproduction below          |
| 5 to 15  | fix walkthrough by file                   | Fix walkthrough below            |
| 15 to 20 | investigating a new symptom               | Method below                     |
| 20 to 24 | undocumented integration approach         | Integration approach below       |
| 24 to 28 | support engineer angle                    | Support angle below              |
| 28 to 30 | their questions                           | none                             |

## Live reproduction

Target under two minutes. Stack already up with docker compose up -d before the call.

```sh
docker compose exec laravel.test php artisan test --compact --group=legacy --filter='stores zero for the new format'
docker compose exec laravel.test php artisan test --compact app/Features/Profiles/Tests/Feature/Actions/RefreshProfileActionTest.php --filter='applies the new format'
```

- First command: green. The assertions read likes 0, the handler reported success, the job completed, and the attempt row says corrupted. That is the bug, pinned.
- Second command: green, likes 121000 revision 11. That is the fix on the same fixture.
- Backup if Docker is slow: open tests/Fixtures/upstream/new_format_rev11.json and Support/LegacyLikesHandler side by side and point at the default of 0.
