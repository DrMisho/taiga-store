# 09 — Laravel Architecture & Repository Structure

## 1. Guiding choice: Modular Monolith
تطبيق Laravel واحد + قاعدة بيانات واحدة + HTTP APIs؛ لا Microservices ولا Separate databases per store. تشترك Blade وMobile API بخدمات domain نفسها، مع اختلاف طبقة Controllers/Presentation.

## 2. Proposed directory conventions
```text
app/
  Enums/                  # UserRole, StoreStatus, OrderStatus, ApplicationStatus, ...
  Http/
    Controllers/
      Admin/              # Blade controllers
      Merchant/           # Blade controllers
      Api/V1/             # buyer API + public catalog
    Requests/
      Admin/
      Merchant/
      Api/V1/
    Resources/Api/V1/     # stable JSON response shapes
    Middleware/           # role and store subscription gating as needed
  Models/                 # Eloquent models and relations
  Policies/               # Store, Product, PromotionBanner, StoreOrder, ...
  Services/
    MerchantOnboardingService.php
    SubscriptionService.php
    CatalogService.php
    CheckoutService.php
    OrderTransitionService.php
    SupportTicketService.php
    PromotionBannerService.php
  Support/                # MoneyDecimal, TaxonomyNormalizer, MarketAccess checks
  Providers/
config/
database/
  migrations/
  seeders/
  factories/
resources/views/
  layouts/
  auth/
  merchant/
  admin/
routes/
  web.php
  api.php
  admin.php              # optional, explicitly included by web route loader
  merchant.php           # optional, explicitly included by web route loader
tests/
  Feature/
    Admin/
    Merchant/
    Api/V1/
    Security/
  Unit/
    Services/
public/
storage/app/public/
docs/
AGENTS.md
README.md
```

> Routing simplification: Start with `routes/web.php` + `routes/api.php`; split routes into `admin.php`/`merchant.php` only if they become long; ensure web middleware/session remains applied. Do not prematurely introduce modules/packages.

## 3. Boundary of responsibilities
- **Controller:** accept HTTP, call authorize, validate through FormRequest, invoke service, return redirect/View/Resource. No checkout algorithm here.
- **FormRequest:** field types/limits/conditional payload schema; cannot replace authorization on model ownership.
- **Policy:** who may read/update entity, per-store ownership and role.
- **Service:** business transactions and state machine (cash confirm, checkout group creation, order transition, taxonomy creation).
- **Model:** relationships, casts, scopes (`scopeVisibleToBuyers` central reusable query for all catalog endpoints), lightweight accessors.
- **Resource:** centralized API JSON shape; exclude private/administrative fields.
- **Blade View:** render data/forms, no queries or permission decisions.

## 4. Authentication
- Laravel web session guard for `/admin` and `/merchant` + CSRF.
- Sanctum Personal Access Tokens for buyer API; `auth:sanctum` plus buyer role gating.
- Central role field. One user's role immutable via ordinary profile operations.
- Create initial Admin using secure seeder/CLI, no self-service role escalation.

## 5. Reuse policies/queries
Examples:
```php
// Conceptual; exact code belongs in implementation.
$store = $request->user()->store; // derive from authenticated merchant
$this->authorize('update', $product); // ProductPolicy checks product.store_id

Product::query()->visibleToBuyers()->paginate();
// visibleToBuyers must filter status, active category, active store, effective active subscription.
```

## 6. Currency/time formatting
- Store UTC times; use `Carbon` for month-accurate subscription intervals, exclusive `ends_at`.
- Store money as DECIMAL, use scaled integer or decimal-string-safe arithmetic rather than floats, validate two decimal places max; API prices as strings.
- Display currency code explicitly to avoid ambiguity.

## 7. Infrastructure now vs later
- Now: DB + local object storage, synchronous critical writes, queue optional for email notifications, Laravel Scheduler for expiry visibility updates if needed (but subscription access is calculated from time regardless).
- Later only with need: S3, Redis caching, queue worker for bulk async processing, CDN. Don't require Redis before MVP.
- Do not send notifications before DB transaction commits; use after-commit jobs/events when added.

## 8. Dependency constraints
- Use first-party Laravel features preferentially. No new commerce/framework package unless necessity is documented and approved.
- Document exact framework/PHP/DB versions in project's composer.json and README after initial scaffold.
