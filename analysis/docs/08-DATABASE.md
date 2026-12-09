# 08 — Database Schema Blueprint (MySQL / MariaDB)

## Guiding rules
- InnoDB, UTF8MB4, indexed FKs. PK bigint unsigned auto-increment (`id`) except where Laravel conventions differ.
- `created_at`,`updated_at` on mutable tables, UTC timestamps.
- Monetary values `DECIMAL(12,2)` and currency code consistent with platform setting; don't use float.
- Unique normalized catalog values, SKU within store, owner/store isolation, no polymorphic tables unless required.
- Use schema migrations, foreign keys, sensible `restrictOnDelete` where order history depends on entities.

## Entities and primary columns
| Table | Core columns | Constraints / notes |
|---|---|---|
| `users` | `id,name,email,phone,password,role,status,remember_token,timestamps` | `email` unique; role enum `super_admin`,`merchant`,`buyer`; status active/suspended |
| `governorates` | `id,name_ar,name_en,is_active` | seed 14 Syrian governorates after validation |
| `store_applications` | `id,merchant_user_id,name,description,phone,logo_path,governorate_id,city,address_line,status,rejection_reason,reviewed_by,reviewed_at,timestamps` | request states; `merchant_user_id` one pending or existing store logic |
| `stores` | `id,owner_user_id,name,slug,description,phone,logo_path,governorate_id,city,address_line,status,activated_at,timestamps` | unique `owner_user_id`, unique slug, status active/suspended |
| `subscription_plans` | `id,name,duration_months,price,currency,is_active,timestamps` | one active monthly plan in MVP |
| `subscription_requests` | `id,store_application_id nullable,store_id nullable,plan_id,type,quoted_amount,currency,status,confirmed_amount nullable,confirmed_by nullable,confirmed_at nullable,cash_reference nullable,notes nullable,timestamps` | either initial/application OR renewal/store; status awaiting_cash/confirmed/rejected |
| `subscriptions` | `id,store_id,subscription_request_id,starts_at,ends_at,timestamps` | unique request FK, timestamps period with exclusive end |
| `categories` | `id,name,normalized_name,slug,is_active,created_by_user_id,timestamps` | normalized + slug unique globally |
| `tags` | `id,name,normalized_name,slug,is_active,created_by_user_id,timestamps` | normalized + slug unique globally |
| `products` | `id,store_id,category_id,title,slug,sku nullable,type,short_description,description,price,sale_price nullable,main_image_path,status,specifications json,timestamps,deleted_at nullable` | unique `(store_id,slug)`, `(store_id,sku)`; soft delete |
| `product_images` | `id,product_id,path,sort_order,timestamps` | max 6 enforced application-side; gallery only |
| `product_tag` | `product_id,tag_id` | composite unique PK/index |
| `promotion_banners` | `id,store_id,product_id,image_path,is_active,disabled_by_admin,timestamps` | max 3 active/store enforced inside service/transaction |
| `cart_items` | `id,buyer_id,product_id,quantity,timestamps` | unique `(buyer_id,product_id)` |
| `checkout_groups` | `id,buyer_id,code,total_amount,currency,timestamps` | unique code, historical total |
| `store_orders` | `id,checkout_group_id,store_id,buyer_id,code,buyer_name_snapshot,buyer_phone_snapshot,buyer_governorate_id nullable,buyer_note nullable,total_amount,currency,status,confirmed_at nullable,processing_at nullable,completed_at nullable,cancelled_at nullable,cancelled_by nullable,timestamps` | unique code; store/buyer indexes; buyer ID redundant for efficient ownership but must match group |
| `order_items` | `id,store_order_id,product_id nullable,product_title_snapshot,product_type_snapshot,quantity,unit_price,line_total,timestamps` | preserve snapshots; product FK optional, no hard delete of order |
| `order_status_histories` | `id,store_order_id,actor_user_id,from_status nullable,to_status,note nullable,created_at` | immutable audit of transitions |
| `checkout_idempotency_keys` | `id,buyer_id,idempotency_key,request_hash,checkout_group_id,created_at` | unique `(buyer_id,idempotency_key)`, populated atomically |
| `support_tickets` | `id,user_id,store_order_id nullable,type,subject,body,status,timestamps` | buyer or merchant owner; open/closed |
| `support_messages` | `id,support_ticket_id,sender_user_id,body,created_at` | first post in `support_tickets.body`; subsequent messages here |
| `settings` | `id,key,value,updated_at` | unique key; required `platform_support_phone`, `marketplace_name`, `currency` |
| `admin_audit_logs` | `id,actor_user_id,action,entity_type,entity_id,metadata json nullable,created_at` | cash confirmation, suspension, overrides, catalogue disabling |
| `personal_access_tokens` | Sanctum columns | Laravel-installed migration |
| `password_reset_tokens` | Laravel columns | standard password reset |

## Relationships
```mermaid
erDiagram
  USERS ||--o| STORES : owns
  USERS ||--o{ STORE_APPLICATIONS : applies
  STORES ||--o{ PRODUCTS : contains
  CATEGORIES ||--o{ PRODUCTS : classifies
  PRODUCTS ||--o{ PRODUCT_IMAGES : gallery
  PRODUCTS ||--o{ PRODUCT_TAG : tagged
  TAGS ||--o{ PRODUCT_TAG : applied
  STORES ||--o{ SUBSCRIPTIONS : covered
  SUBSCRIPTION_REQUESTS ||--o| SUBSCRIPTIONS : confirms
  USERS ||--o{ CHECKOUT_GROUPS : purchases
  CHECKOUT_GROUPS ||--o{ STORE_ORDERS : splits
  STORES ||--o{ STORE_ORDERS : receives
  STORE_ORDERS ||--o{ ORDER_ITEMS : includes
  STORE_ORDERS ||--o{ ORDER_STATUS_HISTORIES : audit
  USERS ||--o{ CART_ITEMS : stores
  PRODUCTS ||--o{ CART_ITEMS : selected
  USERS ||--o{ SUPPORT_TICKETS : opens
  SUPPORT_TICKETS ||--o{ SUPPORT_MESSAGES : contains
```

## Relevant indexes (in addition to FKs)
- `products(store_id,status)`, `products(category_id,status)`, `products(type,status)`, `products(created_at)`; text title search with `LIKE` for MVP, consider FULLTEXT only if measured need.
- `stores(status,governorate_id)`, `subscriptions(store_id,starts_at,ends_at)`.
- `store_orders(store_id,status,created_at)`, `store_orders(buyer_id,created_at)`, `store_orders(checkout_group_id)`.
- `subscription_requests(status,type,created_at)`, `support_tickets(user_id,status)`.
- `checkout_idempotency_keys(buyer_id,idempotency_key)` unique.

## DB integrity & handling
- `store_orders.buyer_id` set from same `checkout_groups.buyer_id`; enforce by Service & tests.
- `promotion_banners.store_id` must equal `products.store_id`; enforce in Service + tests.
- DB-level CHECK constraints where supported; business constraints involving references require policies/transactions.
- Avoid directly deleting referenced users, stores, products, subscriptions; suspend/deactivate or soft-delete where defined.
- `normalized_name`: application computes `trim`, collapses whitespace, Unicode casefold if supported, standardizes Arabic Alef/Yeh variants according to documented normalizer (avoid overly aggressive deletion of meaningful text), then database unique enforces.
- Subscriptions do **not** rely on mutable `status=active` to establish validity: `starts_at <= now AND ends_at > now` of confirmed intervals.
- `store.status=active` administrative state independent of subscription validity.

## Seeders
1. Initial super admin credentials read from environment only during secure bootstrap; **never hard-code password** or commit it.
2. One monthly plan configured via `.env` / seed placeholders; Admin sets the real price before production.
3. Syrian governorates (14) and starter global categories as editable illustrative values (not hard-coded to restrict future additions).
4. `settings` defaults; test data via factories only, **not** customer/merchant production records.
