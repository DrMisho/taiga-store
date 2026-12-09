# 15 — UI/UX Guidelines (MVP)

## Portal visual direction
- Arabic RTL by default. Clean commercial appearance, responsive layouts suitable for laptop and tablet.
- Side navigation for Merchant/Admin, clear heading, breadcrumb, stats cards with labels, filtering and table actions.
- Keep merchant data partitioned from admin data in layouts, route groups and controllers.
- Use one CSS system (Tailwind **or** Bootstrap), no unnecessary SPA.

## Merchant UX state-sensitive behavior
- New merchant sees a dedicated application screen (not empty dashboard).
- After approval and before cash payment, show “بانتظار تأكيد الدفع النقدي” with support phone.
- Active merchant sees products/requests/dashboard.
- Expired merchant sees subscription warning, renewal button, old orders still accessible; prevent active publishing.
- Suspended merchant sees support contact/instructions; prohibit order mutations except explicit admin handling.

## Product form design
- Sections: basic data, pricing/type/category, tags, media, descriptions, optional specification rows.
- Clear upload preview, main image distinguished from gallery, short vs long description labeled.
- On newly created global category/tag show “سيصبح متاحًا لجميع المتاجر” to avoid surprises.
- Price display explicitly original, discounted, effective and currency.

## Orders UX
- Merchant list filters by status/date, links to detail. Display **buyer phone** only in authorized own order details.
- Buyer group order screen visually shows **individual store cards/rows** and statuses; do not present a single misleading overall state.
- `Cancel` button appears only when that Store Order is `pending` and requires confirmation; server still enforces state.
- User-facing order notice: «سيقوم المتجر بالتواصل معك لتأكيد العنوان وإتمام الاتفاق على التسليم والدفع خارج التطبيق».
- On order placed show store order numbers and help phone; no misleading “payment successful”.

## Dashboard integrity
- Merchant `total_order_value` = total order values, **not paid turnover**.
- Admin cash subscription receipts separated from order volume.
- Default charts optional; simple KPI cards and tables are acceptable, avoid heavy chart dependencies when counts suffice.

## Empty/error states
- No products, no orders, no active subscription, no banners, no complaints each has a short actionable message.
- Validation errors adjacent to fields; invalid upload/price clearly explained.
- 401, 403, 404, 409, 422 handled gracefully; avoid exposing stack traces.
- Arabic labels, consistent status pill text (pending = بانتظار التأكيد, confirmed = مؤكد, processing = قيد المعالجة, completed = مكتمل, cancelled = ملغى).

## Accessibility/basic quality
- Semantic labels and keyboard focus, sufficient contrast, readable font size and mobile-responsive tables.
- Product images alt text from product title; banner alt text from product title.
- UI texts centralized in translations where practical, without expanding scope to multilingual CMS.
