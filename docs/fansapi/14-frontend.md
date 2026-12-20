# FansAPI Frontend

- Purpose: Inertia React TypeScript pages, their props contracts, status rules, CSP needs and browser tests.
- Read before: any page, React component, Inertia middleware or frontend package change.
- Owner ticket: PRF-12 (Inertia UI), PRF-13 (browser tests). Install needs package approval first.

## Pages

| Component         | Route                  | Controller             | Purpose                                         |
| ----------------- | ---------------------- | ---------------------- | ----------------------------------------------- |
| Profiles/Index    | profiles.profile.index | ListProfilesController | Scout search, status badges, 25 per page        |
| Profiles/Show     | profiles.profile.show  | ShowProfileController  | profile state and the last 50 attempts, newest first |
| Workload/Show     | workload.run.show      | ShowWorkloadController | last 10 runs, trigger form, live counters       |

- Files: resources/js/Pages/Profiles/Index.tsx, resources/js/Pages/Profiles/Show.tsx, resources/js/Pages/Workload/Show.tsx. Shared pieces in resources/js/Components/StatusBadge.tsx and resources/js/Components/AttemptTimeline.tsx.
- Entry resources/js/app.tsx with createInertiaApp and an import.meta.glob page resolver (search-docs: Inertia, Client Side Setup). Root view resources/views/app.blade.php with the Inertia head and app slots and @vite.
- The Home welcome page stays Blade. Only the three pages above use Inertia.
