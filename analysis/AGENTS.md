# AGENTS.md — AI Coding Agent Operating Contract

## MISSION
Implement **only** the MVP described in `README.md` and `docs/`. Code must be production-aware, secure, readable, tested, and consistent with existing Laravel conventions. The target deliverable is one Laravel application containing two **Blade** web portals and a **versioned REST API** for the buyer mobile application. Do not build the mobile client in this repository.

## SCOPE LOCK — NON-NEGOTIABLE
1. **No features outside docs**: no online checkout/payment, delivery/courier engine, marketplace commissions, taxes, wallet, coupon engine, seller chat, reviews/ratings, multi-warehouse, analytics SaaS, microservices, separate seller frontend SPA, advanced ACL or multi-language CMS.
2. Manual subscription cash verification by admin is **not** mobile purchase payment. Keep these flows separate.
3. One merchant owns one store for MVP; one buyer account may order from multiple stores.
4. Classifications (`categories`, `tags`) are **globally shared**. Merchant creation is immediately shared, not private.
5. All merchant-scoped data must be authorized with **policy + server-side store ownership checks**; never trust store_id from client payloads.
6. `checkout_group` is only a customer-facing grouping; each `store_order` belongs to one store and is independent.
7. A disabled/expired store must not receive new orders; existing orders remain accessible for fulfillment.
8. Unavailable products, price changes, and state transitions must be checked **server-side**, not only in Blade or the app.
9. Every completed slice needs tests. Do not remove failed tests to pass CI.
10. Do not silently make business decisions outside docs; log open choices in `docs/13-ASSUMPTIONS-DECISIONS.md` and apply the documented MVP default.

## IMPLEMENTATION STYLE
- Keep HTTP controllers thin; use FormRequests, Policies, API Resources, domain Services/Actions, DB transactions.
- Conventional Eloquent Models/Migrations; avoid adding domain packages unnecessarily.
- Laravel Blade for admin and merchant (web session + CSRF); Sanctum bearer tokens for buyer API.
- Avoid giant controllers, SQL in views, N+1 queries, or directly trusting client prices.
- All datetimes UTC in database, render in configured local timezone; money DECIMAL + configured currency, never binary floats.
- Use soft delete for business records needing historical traceability; retain order snapshots.
- Use indexes and unique constraints for integrity; derive status rather than blindly trusting mutable flags where possible.
- Use `DB::transaction` for checkout and cash subscription confirmation, with idempotency protection for repeated checkout/cash-confirm actions.
- Treat uploads as untrusted files; validate type, size, filename and ownership.
- Keep APIs compatible; document payload changes before coding them.

## DEFINITION OF DONE FOR EACH FEATURE
- Route(s), authorization, request validation, models/migrations, service, view/API resource as applicable.
- Success, invalid input, unauthorized access, forbidden cross-store access, race/idempotency tests where needed.
- Updated relevant Markdown documentation, migration/seed execution verified, no abandoned TODO in core paths.

## WORK SEQUENCE (do not skip ahead)
- Phase 0: baseline Laravel, auth, roles, settings, seed data.
- Phase 1: merchant application + manual cash subscriptions + merchant access enforcement.
- Phase 2: globally shared catalog/tags/categories, merchant store/products, banners.
- Phase 3: buyer auth/public catalog/cart and grouped checkout via API.
- Phase 4: merchant/store-order lifecycle + buyer order/cancel + support tickets.
- Phase 5: dashboards, admin tools, testing, deployment hardening.

## BEFORE EVERY CHANGE
1. State requirement IDs from `docs/16-REQUIREMENTS-MATRIX.md`.
2. Check the matching business-rule page(s) for exact statuses and constraints.
3. Modify only required modules.
4. Run tests and report what passed/failed.

## IF A FEATURE IS AMBIGUOUS
Choose the **smallest reversible implementation** aligned with the documented assumption; mention it in your change summary. Do **not** invent scope.

## SECURITY AND TESTING
Follow `docs/10-SECURITY.md` and `docs/11-TEST-PLAN.md`. The critical acceptance test is **buyer orders 3 items from store X and 2 from store Y → exactly one checkout group, two isolated store orders, independent tracking and cancellation**.
