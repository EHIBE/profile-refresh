---
version: 1
slug: "resources-js-pages-profiles-index-tsx"
primary_target: "resources/js/Pages/Profiles/Index.tsx"
related_targets: ["resources/js/Pages/Profiles/Show.tsx","resources/js/Pages/Workload/Show.tsx"]
---

# Surface: FansAPI refresh dashboard

Mode: Operate. Scope: Profiles/Index, Profiles/Show, Workload/Show.
Audience: reviewers checking that the refresh fix holds. Task: scan profile state, read one attempt history, compare legacy and fixed runs.

## Direction contract

seed: 6970ea45adc65c4c203e08368708a783 (pick card: auditor's ledger)

THESIS: The dashboard is an audit, not a status wall. It refuses the card grid of KPI tiles; every number sits in a ruled column beside the number it must reconcile with.

OWN-WORLD: Accountant's columnar pad. Pale green-grey ruled ground, green column rules, blue-black ink, tabular figures right aligned, red ink only where a figure disagrees (failing status, completions above true successes). Status written as a stamped word in a ruled box. System sans, tabular numerals.

STORY: The reviewer sees each profile as a ledger line, opens one to read its entries newest first, then reads the workload sheet where completions and true successes stand in adjacent columns and the difference is entered in red.

FIRST VIEWPORT: Masthead rule with FansAPI and three tab links, page title, search line, then the ledger table directly. No hero.

SIGNATURE: The reconciliation column on the workload sheet: completions minus true successes, red when nonzero, ink when it balances.

RISK: Close to a standard admin table; the ledger rules and reconciliation column carry the identity.
