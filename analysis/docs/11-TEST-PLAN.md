# 11 — Acceptance Test Cases & Quality Gates

## Testing strategy
- Laravel Feature Tests for HTTP + DB + role/ownership + form validation + API contract.
- Unit Tests for decimal calculations, taxonomy normalization, state transition policies, subscription date rollover.
- Factories for admin, merchant, buyer, stores, subscriptions, products, orders; no external payment service mocking necessary.
- Use test DB only; production/seeding tests must not mutate real user data.

| TC | Scenario | Expected result |
|---|---|---|
| AUTH-001 | Admin tries to register through public form | 403/422; no admin account created |
| AUTH-002 | Merchant not yet activated tries to create a product | forbidden |
| AUTH-003 | Buyer token tries `/merchant/*` / admin route | unauthorized/forbidden |
| STORE-001 | Submit valid store application | pending_review, no live store |
| STORE-002 | Reject application with reason | rejected, reason visible, no store |
| STORE-003 | Approve then confirm cash once | one active store + one subscription + admin audit |
| STORE-004 | Duplicate cash confirmation | no duplicated store/subscription |
| STORE-005 | Renewal while active | new subscription starts at previous `ends_at` |
| STORE-006 | Renewal after expiry | new subscription starts now |
| STORE-007 | Expire subscription | no new checkout/catalog writes; existing order visible/updatable |
| STORE-008 | Suspended store with valid subscription | not public; no checkout; admin audit |
| CAT-001 | Merchant X creates new category | visible immediately to Merchant Y and mobile API |
| CAT-002 | Two merchants create same normalized tag concurrently | one global tag, no duplicated name |
| CAT-003 | Merchant tries rename another merchant-created global category | blocked, Admin only |
| CAT-004 | Deactivate category linked to active product | blocked until reassignment |
| PROD-001 | Active product with valid fields | publicly visible + filterable |
| PROD-002 | sale_price >= price | rejected |
| PROD-003 | 7th gallery photo or 21st spec | validation rejects |
| PROD-004 | Merchant X edits store Y product by ID | 403/404, no mutation |
| PROD-005 | Product digital with no file | accepted; no digital file storage required |
| BAN-001 | Merchant promotes own product | eligible public banner shown |
| BAN-002 | Merchant promotes other store's product | forbidden |
| BAN-003 | Four active banners same store | fourth rejected |
| BAN-004 | Admin disables banner | removed from API and cannot be re-enabled by merchant |
| CART-001 | Add same product twice | one cart row, quantity increments capped at 99 |
| CART-002 | Buyer A accesses Buyer B cart item | blocked |
| CHECK-001 | 3 items Store X + 2 items Store Y | 1 checkout group, exactly 2 store orders, correct snapshots and totals |
| CHECK-002 | Buyer A sees the group and both store orders | grouped independently with states |
| CHECK-003 | Merchant X reads store Y order URL | 403/404 |
| CHECK-004 | Buyer cancels pending Store X only | X cancelled, Y remains pending, group remains |
| CHECK-005 | Buyer cancels confirmed order | 409 conflict |
| CHECK-006 | Merchant confirms then processes and completes own order | histories stored, valid states |
| CHECK-007 | Skip confirmed and directly complete pending | 409 conflict |
| CHECK-008 | Price changes after user confirmation | 409 CART_CHANGED, zero new orders |
| CHECK-009 | One store's subscription expires before checkout | 409, zero partial orders |
| CHECK-010 | Same idempotency key + same payload twice | same group response, no duplicate |
| CHECK-011 | Same idempotency key + different payload | 409 conflict |
| CHECK-012 | Buyer tries to change price in request | server uses DB price; rejects stale expected_prices |
| CHECK-013 | Checkout empty cart | 422 |
| CHECK-014 | Direct-order checkout | store order created; existing cart untouched |
| CHECK-015 | Order with mixed physical/digital products from same store | single Store Order with shared allowed lifecycle |
| SUP-001 | Buyer opens complaint linked to own order | visible to owner and Admin only |
| SUP-002 | Buyer links other buyer's order to complaint | forbidden |
| SUP-003 | Admin replies to merchant ticket | merchant sees answer; buyer doesn't |
| ADMIN-001 | Non-admin changes support phone | forbidden |
| ADMIN-002 | Admin cash receipts stat | includes **only confirmed cash receipts** |
| API-001 | Public browsing without login | works, no buyer personal fields returned |
| API-002 | Error JSON shape | stable `code,message,errors` |
| UPLOAD-001 | malicious executable disguised as image | rejected by MIME validation |

## Required CI smoke run
```bash
php artisan migrate:fresh --seed --env=testing
php artisan test
```
Run only against isolated test DB; destructive `migrate:fresh` is **never** run in production.

## Release acceptance
- All P0 tests pass.
- Manually verify RTL web screens and critical mobile JSON with API client.
- No unsolved cross-store data leak; no silent partial checkout.
- Admin cash collection and subscription expiry tested with fake clock.
- Database indexes, backups, HTTPS, prod `APP_DEBUG=false` verified.
