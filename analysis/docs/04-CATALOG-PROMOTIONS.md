# 04 — Global Categories, Tags, Products & Banners

## 1. التصنيفات العالمية `categories`
- تصنيفات موحدة flat (بدون شجرة أصناف في MVP) لكل المجمع.
- الحقول: `id,name,normalized_name,slug,is_active,created_by_user_id,created_at,updated_at`.
- يمكن للتاجر المشترك والمدير إنشاء تصنيف جديد من شاشة إدارة التصنيفات، ويظهر في كل لوحات المتاجر والـAPI العامة مباشرة.
- قبل الإدراج: sanitize وnormalize الاسم، ثم تحقق من uniqueness على مستوى DB، وعند التصادم استخدم التصنيف الموجود بدلًا من إنشاء نسخة أخرى.
- التاجر يعرض قائمة كل التصنيفات العامة ويضيف فقط؛ الإدارة تعيد التسمية/تعطّل عندما لا تكون مرتبطة بمنتجات نشطة.
- كل منتج ملزم بـ `category_id` صالح وفعال.

## 2. الوسوم العالمية `tags`
- نفس مبدأ التصنيفات: قائمة عامة، إضافة تاجر، uniqueness، ولا حذف/تعديل عام من التاجر.
- لكل منتج 0..10 وسوم عامة (pivot `product_tag`).
- أي وسم معطّل يُستبعد من الفلترة العامة لكن لا يُحذف من سجل المنتج تلقائيًا.

## 3. المنتج
| Field | Required | Rule |
|---|---|---|
| `store_id` | server-assigned | من المتجر الخاص بالتاجر فقط |
| `title` | yes | 3..180 chars |
| `slug` | auto | فريد داخل المتجر |
| `sku` | no | فريد داخل المتجر إن وُجد |
| `type` | yes | `physical` / `digital` |
| `category_id` | yes | global active category |
| `tags[]` | no | max 10 ids, unique/global/active |
| `short_description` | yes | max 500 chars |
| `description` | yes | نص تفصيلي max 10000 chars |
| `price` | yes | decimal(12,2), > 0 |
| `sale_price` | no | > 0 and < price |
| `main_image` | yes | jpg/png/webp max 5 MB |
| `gallery[]` | no | 0..6 jpg/png/webp max 5 MB each |
| `specifications[]` | no | 0..20 `{label,value}` ordered pairs |
| `status` | yes | `active` / `inactive` |

- لا تتوفر إدارة مخزون تفصيلية، variants/sizes/colors, shipping methods, product digital-file upload في MVP.
- لا حقل `merchant_id` مرسل من العميل؛ يؤخذ Store ownership من Session.
- الأسعار تُعرض بعملة واحدة ثابتة؛ لا يتم احتساب ضرائب أو توصيل آلي.
- إزالة منتج من الواجهة = `inactive` أو soft-delete، وتبقى سجلات `order_items` وSnapshot سليمة.

## 4. العروض الترويجية `promotion_banners`
- Merchant ينشئ Banner باختيار **منتج من متجره** + صورة بانر + `is_active`; حتى 3 بانرات نشطة لكل متجر.
- النقر على البانر يفتح المنتج المشار إليه؛ لا URL حر خارجي ولا إعلان مدفوع.
- Admin يمكنه تعطيل بانر؛ يُخزّن `disabled_by_admin` حتى لا يعيد التاجر تنشيطه ما لم تُعِد الإدارة السماح.
- API يعرض بانرات متاجر نشطة مشتركة ومنتجات قابلة للشراء، بترتيب الأحدث وmax 12 في الصفحة الرئيسية.
- بنرات منتج غائب أو معطل لا تظهر، حتى لو ظل البانر فعالًا.
- أسعار الخصم للمنتجات ليست بالضرورة بانرات؛ `sale_price` وحده يكفي لإظهار السعر المشطوب.

## 5. البحث والفلاتر
- GET products: `q` (عنوان/وصف مختصر), `category_id`, `tag_id`, `governorate_id`, `type`, `on_sale`, `sort` = `newest|price_asc|price_desc`, pagination.
- لا البحث الدلالي ولا محرك Elasticsearch في MVP.
- GET stores: الاسم والمحافظة، ومتجر نشط مشترك فقط.
- تفاصيل المتجر: الاسم/الشعار/الوصف/العنوان/المحافظة/هاتف المتجر/منتجاته.

## 6. Upload storage
- paths مثل `stores/{storeId}/logo/...`, `stores/{storeId}/products/{productId}/...`, `stores/{storeId}/banners/...`.
- تُولّد أسماء عشوائية، تتحقق MIME فعليًا، ويحذف الملف السابق عند الاستبدال بعد نجاح المعاملة. استخدم `Storage` facade لا URL hardcoding.
