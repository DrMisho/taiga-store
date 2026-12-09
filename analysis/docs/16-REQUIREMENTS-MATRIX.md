# 16 — Traceability Matrix (MVP Requirement → Implementation → Tests)

| Requirement ID | Functional requirement | Main docs | Proof / essential tests |
|---|---|---|---|
| AUTH-01 | Web auth Admin/Merchant, API auth Buyer | 01, 07, 09, 10 | AUTH-001..003, API-001 |
| MER-01 | Merchant application review | 03, 06, 08 | STORE-001, STORE-002 |
| SUB-01 | Manual cash-confirmed activation | 02, 03, 08 | STORE-003, STORE-004 |
| SUB-02 | Renewal and expiry gating | 02, 03, 08 | STORE-005..008 |
| STR-01 | One owner/one store + own store profile | 01, 04, 06 | PROD-004, STORE-007 |
| CAT-01 | Global category/tag creation | 02, 04, 08 | CAT-001..004 |
| PRD-01 | Digital/physical product CRUD with media/specs | 02, 04, 06, 08 | PROD-001..005 |
| BAN-01 | Merchant banners on mobile home | 02, 04, 06 | BAN-001..004 |
| BUY-01 | Browse/search/filter products/stores | 04, 07 | API-001, PROD-001 |
| CRT-01 | Server-side buyer cart | 05, 07, 08 | CART-001..002 |
| CHK-01 | Direct or cart checkout | 05, 07 | CHECK-001, CHECK-014 |
| CHK-02 | Group checkout by merchant and isolate | 05, 08, 10 | CHECK-001..004 |
| CHK-03 | Price snapshots/validation + atomic transaction | 02, 05, 08 | CHECK-008..013 |
| CHK-04 | Idempotent checkout | 05, 08 | CHECK-010..011 |
| ORD-01 | Independent store order status & cancellation | 02, 05, 06 | CHECK-004..007, CHECK-015 |
| SUP-01 | Buyer/Merchant complaints and admin replies | 06, 07, 08 | SUP-001..003 |
| ADM-01 | Merchant/buyer/user administration | 01, 06 | AUTH-001, ADMIN-001 |
| ADM-02 | Subscription expiring soon and cash receipt dashboard | 03, 06 | ADMIN-002, STORE-007 |
| SET-01 | Admin contact phone setting | 06, 07, 08 | ADMIN-001 |
| SEC-01 | Role + object/store authorization and input safety | 01, 10 | PROD-004, CHECK-003, UPLOAD-001 |
| OPS-01 | Deployment/tests/backups | 11, 14 | staging launch checks |

## Requirement coverage rule
- Each requirement can map to several use cases, migrations and tests. Implementing a page alone does not satisfy a requirement.
- On every milestone, Agent marks covered IDs in a progress report; no arbitrary new requirements without approved CR.
- Numbers 00..16 in doc links mean `docs/00-...` etc, not versions of API.
