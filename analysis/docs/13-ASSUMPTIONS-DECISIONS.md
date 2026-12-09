# 13 — Assumptions, Decisions and Controlled Change Log

## Status of decisions
Every entry has an MVP default. Items marked **VERIFY BEFORE PRODUCTION** may require owner confirmation, but Agent can implement the documented reversible default without expanding scope.

| ID | Decision / MVP default | Rationale / open part |
|---|---|---|
| DEC-001 | Target market initially **Syria**, seed 14 governorates | User mentioned governorates, did not explicitly limit geography. VERIFY BEFORE PRODUCTION |
| DEC-002 | Single currency **SYP**, shown as currency code | No currency specified; make configurable setting, no multi-currency engine. VERIFY BEFORE PRODUCTION |
| DEC-003 | One merchant account → one store | Simplifies authorization/subscriptions; later multi-store optional, not implemented |
| DEC-004 | Laravel 13 + PHP 8.3+ and MySQL/MariaDB | Current official Laravel docs; verify hosting compatibility before scaffold |
| DEC-005 | Buyer + merchant login by email/password, phone mandatory | No SMS/OTP provider chosen; reset via SMTP, not OTP |
| DEC-006 | Arabic RTL web interface; mobile API JSON field keys English | Fast, consistent first release |
| DEC-007 | Monthly subscription = one calendar month; starts on paid confirmation; renewal appends from previous end | Avoids fixed 30-day ambiguity. VERIFY price and policy before launch |
| DEC-008 | One Admin-defined active monthly plan, fixed public price at request time | Not a full plans/billing catalog |
| DEC-009 | Category/tag created by merchant available globally immediately | Exact business need, protect using normalization/length/rate limits and Admin disabling |
| DEC-010 | Flat global categories (not hierarchy) | Keep MVP simple; category has one level |
| DEC-011 | Each product exactly one category + max 10 tags, max 6 gallery images | Prevents excessive unbounded payloads |
| DEC-012 | No inventory counts/stock tracking; merchant manually uses active/inactive availability | Avoids reservation/overselling complexity; business operational limitation |
| DEC-013 | No in-platform checkout payment/shipping; buyer phone and name available to that merchant | Required external fulfillment; transaction transparency |
| DEC-014 | Digital products fulfilled manually outside app, no downloadable files | No licensing/delivery portal in scope |
| DEC-015 | Buyer can cancel pending store order only | Consistent with merchant confirmation/contact; merchant cancel until processing |
| DEC-016 | Store expiry hides products/new checkout, but previous orders remain manageable | Preserves previously accepted obligations |
| DEC-017 | Ban on user-supplied external banner links; banner links to merchant product | Safer promotional MVP |
| DEC-018 | Up to 3 active banners per store, up to 12 homepage banners | Fairness/performance simple rule; VERIFY capacity if necessary |
| DEC-019 | Complaints & contact admin use minimal support tickets/messages | Two user-facing interfaces, no live chat |
| DEC-020 | Admin confirmed subscription payments represent collected cash; order totals are **not** revenue | Avoid financial misreporting |
| DEC-021 | Platform support phone is Admin editable setting | Buyer/merchant both can contact platform |
| DEC-022 | Buyer shipping governorate optional; exact final address confirmed externally | Requirement indicates contact after order, no in-app delivery workflow |
| DEC-023 | No automatic email/SMS/push order notification; status visible on page/API | Keep MVP launch scope; important to set merchant operational process to check dashboard |
| DEC-024 | No refund workflow inside software for subscriptions or product purchases | Cash collection and product payment are external. Policy must be defined operationally before release |

## Business policies that require operational confirmation before public launch
- Exact subscription monthly fee, cash collection channels, receipt/reference format, refund/cancellation policies and merchant contract.
- Actual country/currency and list of provinces/administrative divisions.
- Terms of use, privacy policy, minimum seller identity checks and rules for permitted product categories; especially legality of digital goods.
- Whether buyers can be contacted using phone/other agreed channels, business hours and complaint-handling SLA.
- Shipping/contact process managed by merchants, not by platform.

## Change request template
```md
### CR-YYYY-NNN — [short title]
- Requested by / date:
- Current requirement IDs affected:
- Why change is necessary:
- MVP scope impact (IN / defer to post-MVP):
- DB / API / web / mobile impact:
- Security / testing impact:
- Decision and approval:
```

**Rule:** update affected specs/tests and AGENTS.md before extending implementation. Never accept an AI-suggested feature just because it is common in e-commerce.
