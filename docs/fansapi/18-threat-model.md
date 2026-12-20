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
