# 12 — AI Agent Implementation Roadmap (Incremental)

## Execution guardrails
- Each stage must deliver **working code** and tests; no empty controllers/pages without data flows.
- Before coding, read AGENTS.md, scope, rules, data model and API contract.
- For each milestone: list requirements covered, files created/changed, migrations run, test results, any deviation/assumption.
- Keep git commits small and meaningful; never redesign earlier interfaces without docs update.

## Milestone 0 — Bootstrap / Foundation
**Deliver:** Laravel 13 app + PHP 8.3+ verification, DB, Blade layout RTL, admin & merchant web auth, buyer Sanctum API auth, roles and access middlewares, users, governorates, settings, seeders, basic factories.
**Tests:** role gates, auth, admin bootstrap, buyer token.
**Exit:** all routes unauthenticated/forbidden behave correctly; migration works from empty DB.

## Milestone 1 — Merchant onboarding and subscriptions
**Deliver:** Merchant signup, store application and status, Admin approve/reject, `subscription_plans`, cash requests, `Confirm cash received`, store creation, current subscription, renewal, expiration gating, admin expiring list.
**Tests:** pending/approval/rejection, no activation before cash, duplicate confirmation, renewal before/after expiry, expired gating.
**Exit:** unactivated merchant cannot publish products, account can request renewal and view old orders.

## Milestone 2 — Store and global catalog
**Deliver:** own store edit, global categories/tags create/list, Admin taxonomy moderation, product CRUD, upload main/gallery, optional specs, promotion banners, public API listing/filter/details.
**Tests:** global visibility/normalization, cross-store 403, product and gallery validation, banner restrictions.
**Exit:** two merchants publish distinct products; buyer public catalog lists only eligible products.

## Milestone 3 — Buyer cart and checkout API
**Deliver:** public home API, buyer profile, cart API, direct checkout, grouped multi-store order DB transaction, monetary snapshots, idempotency, buyer order list/details/cancel.
**Tests:** 3+2 multi-store, independent cancellation, stale prices, expired merchant, repeated submits, no partial data, all API envelope shapes.
**Exit:** demo sequence API creates exactly two merchant orders, buyer sees both within one group.

## Milestone 4 — Merchant orders + support
**Deliver:** merchant orders list/detail, status transitions, audit history, merchant-buyer external call UX hints, merchant and buyer support tickets, Admin reply/close.
**Tests:** forbidden order ID, transition graph, post-expiry existing order access, ticket ownership.
**Exit:** full end-to-end order processed without an in-platform payment.

## Milestone 5 — Admin operations, dashboards, hardening
**Deliver:** Admin merchants/buyers/users/requests/subscriptions/expiring/promotions/taxonomy/orders/support; dashboards based on real queries; account suspend, platform support phone, backups/logging/deployment docs.
**Tests:** permissions, cash dashboard, public settings, file safety, SEO no requirement.
**Exit:** all test-plan P0 pass, staging smoke test signed off.

## Recommended Agent prompts
### First task
> Read `AGENTS.md`, `README.md`, and all `docs/*.md`. Implement **Milestone 0 only**. Before coding, list schema, routes, and requirement IDs included. Use Laravel 13 + Blade + Sanctum. Do not introduce non-MVP features. Run migrations and tests, then report any assumptions or failures.

### Next stage
> Read `AGENTS.md` plus all affected requirements. Implement **Milestone N only**, reusing domain services and keeping routes and API contract unchanged. Add tests required in `docs/11-TEST-PLAN.md`; run `php artisan test` and report the result.

### Review prompt
> Compare implemented code against `docs/16-REQUIREMENTS-MATRIX.md`. Identify missing P0 requirements, unsafe cross-store access, mismatched order transitions, schema drift and unintended scope. Do not add features; propose smallest fixes and tests.

## No-go conditions
- Agent wants to add Stripe/PayPal, commissions, stock reservation, courier integration, React SPA, mobile app code, role permissions UI, delivery of digital downloads or real-time chat → **Reject as out of scope**.
- Agent wants to expose all merchant orders in generic CRUD without scoped authorization → **Reject as security bug**.
- Agent wants to store floating prices or trust client computed order totals → **Reject as financial integrity bug**.
