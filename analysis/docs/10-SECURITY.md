# 10 — Security, Privacy & Integrity Baseline

## Core threat: cross-store/BOLA
- OWASP API1 Broken Object Level Authorization: changing a resource ID must **never** grant access to another store's order, product, ticket or buyer's order.
- Merchant controllers derive store identity from session, then use `Policy` or scoped queries; `GET /merchant/orders/{id}` must return 403/404 for other stores.
- Buyer APIs require buyer ownership per order, ticket, cart item and checkout group.
- Admin actions only through role authorization; sensitive mutations logged in `admin_audit_logs`.

## Authentication & session
- Hash passwords with Laravel's supported hasher; never plaintext or encrypted-reversible passwords.
- CSRF enabled for Blade forms, cookies `Secure/HttpOnly/SameSite` as appropriate, regenerate session on login, invalidate on logout.
- Sanctum bearer token for buyer, revoke on logout, use per-device tokens, secure storage required in mobile implementation.
- Rate limits for login/register/reset, store application, checkout, support creation; generic forgot-password response against account enumeration.
- Suspend a user → deny new authenticated requests and revoke tokens as part of suspend action.

## Input/output validation
- Strict FormRequest validation, limit lengths and nested array size, not only required flags.
- No arbitrary HTML from products/specs; render escaped text with Blade `{{ }}` and safe JSON serialisation, no untrusted raw HTML.
- Avoid user-selected server URLs in images/banner redirects; ban external promotional redirects in MVP.
- Validate upload content MIME and image dimensions if appropriate; jpg/png/webp max 5 MB. Store outside public web root except files published via Laravel storage link; generated names only.
- Validate `sale_price < price`, foreign keys belong to active global catalog, banner product belongs to requesting store.

## Checkout safety
- Server computes totals and merchant split; ignore client totals, seller IDs and `buyer_id`.
- DB transactions for groups/child orders/items, manual cash receipts and status transitions.
- Idempotency-Key required checkout, unique per buyer, request hash avoids duplicate checkout on retries.
- Status change uses allowlisted state transitions and atomic write; no status updates via generic mass assignment.
- Ensure subscription validity in checkout even if storefront API cached yesterday's product availability.

## Privacy/data minimization
- Public APIs show **store business phone/address** but never buyer phone or personal details.
- Merchant may see buyer name/phone **only** for its own orders. Admin may see for support/operations.
- Buyer's final address obtained outside platform; avoid collecting/storing it at MVP checkout.
- Tickets only visible to owner and Admin; support messages not public.
- Define production retention, privacy notice, terms and lawful data handling before launch in target jurisdiction; not legal advice.
- No CVV/card data stored (no in-platform product payments).

## Operational security
- `.env` not committed, `APP_DEBUG=false` on production, TLS only, DB private network, least-privilege credentials.
- Laravel `php artisan optimize` during deploy, correct storage permissions, nightly backup DB and uploaded media, periodic restore drill.
- Log errors with request ID but redact passwords/tokens and buyer phone where not needed.
- Keep package dependencies updated, review CVEs, monitor 401/403/429 rates, verify backups.

## Test gates
- Unauthorized visitor blocked from private routes.
- Merchant X cannot read/change Merchant Y's product/order/banner/ticket.
- Buyer A cannot access Buyer B's orders/cart/tickets.
- Non-admin cannot confirm cash, suspend store, edit support phone, change role.
- Repeated checkout same idempotency key results in one group, one set of Store Orders.
- Concurrent double-cash confirmation yields one subscription period only.
- Archived/expired store cannot accept new checkout.

## Official references
- Laravel authorization: https://laravel.com/docs/13.x/authorization
- Laravel security/authentication: https://laravel.com/docs/13.x/authentication
- Laravel filesystem: https://laravel.com/docs/13.x/filesystem
- OWASP API Security Top 10: https://api-security.owasp.org/editions/2023/en/0x11-t10/
