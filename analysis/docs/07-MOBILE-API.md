# 07 — Mobile REST API Contract v1

## 1. المعايير
- Prefix `/api/v1`; JSON UTF-8، REST-style URLs، جميع أوقات الاستجابة ISO8601 UTC.
- Public endpoints بدون توكن؛ buyer endpoints تحت `auth:sanctum` و`role:buyer`.
- لا تكشف endpoint للموبايل يسمح بتحديث متجر أو طلب تاجر.
- Pagination: `?page=1&per_page=20` (max 50), envelope `data`, `meta`.
- **All prices are strings** (`"25000.00"`) لمنع Float rounding؛ العملة `SYP` عند الإطلاق (راجع decisions).
- Error envelope موحد: `{ "message": "...", "code": "...", "errors": {...} }`.
- Success detail envelope: `{ "data": {...} }`، list envelope `{ "data": [...], "meta": {...}, "links": {...} }`.
- هوية مشتري الطلب والاسم ورقمه تستمد من `auth()->user()`، وليس من store_id أو user_id مرسلين.

## 2. Authentication & profile
| HTTP | Path | Auth | Purpose |
|---|---|---|---|
| POST | `/auth/register` | public | buyer `{name,email,phone,password,password_confirmation}` |
| POST | `/auth/login` | public | `{email,password,device_name}` → Sanctum token |
| POST | `/auth/logout` | buyer | revoke current token |
| GET | `/me` | buyer | buyer profile |
| PATCH | `/me` | buyer | name, phone, email |
| PATCH | `/me/password` | buyer | current_password + password confirmation |
| POST | `/auth/forgot-password` | public | email → reset instructions (no account enumeration) |
| POST | `/auth/reset-password` | public | email, token, password, confirmation |

JWT غير مطلوب؛ اعتمد Laravel Sanctum Personal Access Tokens.

## 3. Public marketplace
| HTTP | Path | Filters / content |
|---|---|---|
| GET | `/settings/public` | `marketplace_name`, `support_phone`, `currency` |
| GET | `/governorates` | فعال فقط |
| GET | `/categories` | فعال فقط |
| GET | `/tags` | فعال فقط |
| GET | `/home` | `banners[]`, `latest_products[]`, `categories[]` |
| GET | `/banners` | banner + linked product summary |
| GET | `/stores` | `q`, `governorate_id`, pagination |
| GET | `/stores/{id}` | public store details |
| GET | `/stores/{id}/products` | paginated public products |
| GET | `/products` | `q`, `category_id`, `tag_id`, `governorate_id`, `type`, `on_sale`, `sort`, page |
| GET | `/products/{id}` | public product details and gallery/specs |

> Response product includes `id,title,type,short_description,description,price,sale_price,effective_price,currency,main_image_url,gallery_urls,specifications,category,tags,store,is_available` where details appropriate. Store public includes city/address/contact; never include owner credentials.

## 4. Cart (Buyer)
| HTTP | Path | Body |
|---|---|---|
| GET | `/cart` | group items by store in response; include stale/unavailable indicators |
| POST | `/cart/items` | `{product_id, quantity}`; if exists update or add (documented behavior: add quantity up to 99) |
| PATCH | `/cart/items/{id}` | `{quantity}` absolute quantity |
| DELETE | `/cart/items/{id}` | remove item |

- Ownership checks on cart item IDs mandatory.
- `POST` behaves as add-to-cart (increment when same product already in cart); `PATCH` sets absolute quantity.

## 5. Checkout and orders (Buyer)
| HTTP | Path | Body/Behavior |
|---|---|---|
| POST | `/checkouts` | required `Idempotency-Key`; source cart/direct; optional note/governorate, `expected_prices` |
| GET | `/orders` | paginated checkout groups ordered newest |
| GET | `/orders/{checkout_group_id}` | group detail + individual store orders |
| GET | `/store-orders/{id}` | single buyer-owned store order with history |
| POST | `/store-orders/{id}/cancel` | only if buyer-owned & pending |

### Example request: multi-store cart checkout
```http
POST /api/v1/checkouts
Authorization: Bearer <token>
Idempotency-Key: 16e2bcc1-866e-40bd-b2db-7a3c33025859
Content-Type: application/json
```
```json
{
  "source": "cart",
  "governorate_id": 1,
  "buyer_note": "اتصل قبل الشحن",
  "expected_prices": [
    {"product_id": 11, "unit_price": "12000.00"},
    {"product_id": 12, "unit_price": "8000.00"}
  ]
}
```
`expected_prices` mandatory on mobile checkout confirmation screen for **all distinct checkout products**; they are used ONLY for comparison, never to calculate the authoritative price. If differing, return 409.

### Example response: created, `201`
```json
{
  "data": {
    "id": 101,
    "code": "CG-000101",
    "total_amount": "20000.00",
    "active_total_amount": "20000.00",
    "currency": "SYP",
    "store_orders": [
      {"id":201,"code":"SO-000201","store":{"id":3,"name":"متجر X"},"status":"pending","total_amount":"12000.00","items":[{"product_id":11,"name":"منتج 1","quantity":1,"unit_price":"12000.00","line_total":"12000.00"}]},
      {"id":202,"code":"SO-000202","store":{"id":4,"name":"متجر Y"},"status":"pending","total_amount":"8000.00","items":[{"product_id":12,"name":"منتج 2","quantity":1,"unit_price":"8000.00","line_total":"8000.00"}]}
    ]
  }
}
```
*الأرقام تجريبية، وليست seed data أو أسعارًا حقيقية.*

### Example conflict, `409`
```json
{
  "message": "Some products or prices changed. Review your cart.",
  "code": "CART_CHANGED",
  "errors": {
    "items": [
      {"product_id":11,"reason":"PRICE_CHANGED","current_price":"13000.00"},
      {"product_id":12,"reason":"STORE_SUBSCRIPTION_EXPIRED"}
    ]
  }
}
```

## 6. Support / complaints (Buyer)
| HTTP | Path | Behavior |
|---|---|---|
| GET | `/support-tickets` | buyer-owned tickets |
| POST | `/support-tickets` | `{type:"complaint|inquiry",subject,body,store_order_id?:number}` |
| GET | `/support-tickets/{id}` | own ticket and messages |
| POST | `/support-tickets/{id}/messages` | append buyer message if ticket open |

## 7. HTTP & Error codes
- `200/201/204` success, `401` auth missing, `403` ownership/role, `404` not found (or masked unauthorized), `409` conflict/state/idempotency, `422` invalid data, `429` rate-limit, `500` unexpected.
- Error `code`: `VALIDATION_FAILED`, `UNAUTHENTICATED`, `FORBIDDEN`, `NOT_FOUND`, `CART_CHANGED`, `INVALID_ORDER_TRANSITION`, `IDEMPOTENCY_KEY_REUSED`, `ACCOUNT_SUSPENDED`, `RATE_LIMITED`.
- Private field names, stack traces, SQL errors must not appear in production responses.

## 8. Contract implementation
- Use Laravel `JsonResource` / resource collections for response stability.
- All API endpoints must have HTTP Feature tests; **never expose merchant/admin-only endpoints through buyer token.**
- API change requiring mobile adjustment → update this document and tests before code merge.
