# FansAPI Threat Model

- Purpose: assets, trust boundaries, abuse cases and OWASP Top 10:2025 mitigations for the FansAPI build.
- Read before: any change to routes, abilities, the upstream client, parsing, logging, headers or packages.
- Owner ticket: PRF-0. Each mitigation names the ticket and test that enforce it.

## Assets

| ID   | Asset                                         | Why it matters                                    |
| ---- | --------------------------------------------- | ------------------------------------------------- |
| AS-1 | stored likes and revision per profile         | the product. Corruption is the incident           |
| AS-2 | upstream credentials (real adapter only)      | session takeover of a customer upstream account   |
| AS-3 | upstream quota per account                    | burning it starves the customer                   |
| AS-4 | worker capacity                               | starvation delays every account (S-4)             |
| AS-5 | logs and attempt history                      | may leak secrets or upstream text if unfiltered   |
| AS-6 | workload trigger and Horizon dashboard        | can flood the queue or expose job data            |

## Trust boundaries

| ID   | Boundary                                    | Untrusted side                                  |
| ---- | ------------------------------------------- | ----------------------------------------------- |
| TB-1 | upstream HTTP response into Upstream        | every byte of the body and every header         |
| TB-2 | browser into Laravel routes                 | query strings, form posts, headers, cookies     |
| TB-3 | queue payload into the worker               | payloads written by our own code. Trusted only while Redis is unpublished and password protected (D-37, T-64). Anyone who can write to Redis can run any job class with any arguments |
| TB-4 | env into config                             | trusted. Never logged                           |
| TB-5 | Laravel into the browser                    | upstream text rendered in React                 |


## Abuse cases

| ID   | Abuse case                                  | Mitigation                                                               | Tests            |
| ---- | ------------------------------------------- | ------------------------------------------------------------------------ | ---------------- |
| AB-1 | upstream schema drift                       | strict parser, malformed outcome, alert, no write (05)                   | T-10, T-20, T-62 |
| AB-2 | replayed or reordered responses             | revision guard, duplicate and stale outcomes (05)                         | T-21, T-22, T-39 |
| AB-3 | duplicate dispatch                          | claim, ShouldBeUnique, overlap lock, revision guard (06)                  | T-27, T-30       |
| AB-4 | hostile or huge payload                     | Content-Length precheck, 64 KiB stream cap, identity encoding, depth 16 decode, object check, no raw storage | T-11, T-12, T-16, T-70 |
| AB-5 | busy account starving others                | cooldown gate, per-account funnel (06)                                    | T-34, T-37       |
| AB-6 | workload trigger spam                       | workload.run local only, prf-workload limiter 5 per minute, one active run lock | T-47, T-49 |
| AB-7 | username crafted to reach another host or path | pattern D-35 before URL build, rawurlencode, scheme and host allowlist, no redirects | T-58, T-59 |
| AB-8 | secrets copied into logs                    | RedactSecretsProcessor on every channel, no bodies in logs, exception args ignored (08) | T-41, T-82 |
| AB-9 | upstream text used for XSS                  | React text children only, no dangerouslySetInnerHTML, escaped page object, one CSP nonce | T-53, T-68, T-69, PRF-13 grep check |
| AB-10 | LAN host reaches MySQL or Redis            | ports bound to 127.0.0.1, Redis unpublished with requirepass (D-37)       | T-64             |
| AB-11 | Horizon opened outside the gate             | local shortcut removed from HorizonServiceProvider, gate decides alone    | T-52, T-65       |
| AB-12 | workload run sent to a real platform or to real profiles | StartWorkloadAction refuses unless driver fake and env local or testing. Mode scoped to run accounts (D-36) | T-67 |
