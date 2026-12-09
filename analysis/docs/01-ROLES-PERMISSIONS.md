# 01 — Roles & Permissions Matrix

## الأدوار
- `super_admin`: دخول `/admin`; يستطيع إدارة المجمع بحسب الصلاحيات أدناه. **لا يمكن التسجيل الذاتي كمسؤول**؛ يُنشأ عبر Seeder/CLI آمن.
- `merchant`: حساب تاجر واحد، يمتلك متجرًا واحدًا بعد التفعيل؛ دخول `/merchant` حتى لو كان طلبه معلقًا مع وصول محدود.
- `buyer`: حساب مشتري واحد؛ الدخول عبر تطبيق الموبايل باستخدام API.

> نموذج بسيط للحسابات `users.role`، وليس RBAC ديناميكيًا في MVP. لا يمكن للمستخدم العادي تغيير دوره.

| Ability | Super Admin | Merchant | Buyer | Public |
|---|:---:|:---:|:---:|:---:|
| View public stores/products/promos | ✓ | ✓ | ✓ | ✓ |
| Submit store application | — | ✓ before store | — | — |
| Approve/reject applications | ✓ | — | — | — |
| Confirm manual subscription cash | ✓ | — | — | — |
| Edit own store | ✓ admin ops | ✓ own | — | — |
| CRUD own products/banners | moderation only | ✓ own and active | — | — |
| Create global categories/tags | ✓ | ✓ active | — | — |
| Rename/deactivate global categories/tags | ✓ | — | — | — |
| Manage all merchants/buyers/users | ✓ | — | — | — |
| View own store orders | all | ✓ own | — | — |
| Update store-order status | admin exception support | ✓ own | — | — |
| View own buyer orders | all | — | ✓ own | — |
| Cancel pending store order | admin support | ✓ own (pending/confirmed) | ✓ own (pending only) | — |
| Use cart & checkout | — | — | ✓ | — |
| Submit/read own tickets | admin all | ✓ own | ✓ own | — |
| Reply to all support tickets | ✓ | — | — | — |
| Change platform support phone | ✓ | — | — | — |

## قواعد التفويض
- Merchant product, banner, store order, ticket: **لا يكفي `role=merchant`**؛ يجب فحص `store.owner_user_id = auth.id` أو `store_id` المتصل بهذا التاجر.
- Merchant `store_id` يؤخذ من المستخدم المصادق عليه فقط، ولا يُقبل من FormRequest لإنشاء منتجات/عروض.
- Buyer order read/cancel: `store_orders.buyer_id = auth.id`، مع فحص صحة حالة الإلغاء.
- Public API: لا تُعرض أرقام هواتف المشترين، ولا تفاصيل طلبيات غير مالكيها.
- Super Admin administrative actions audit logged، وخاصة الاستلام النقدي، تعليق المتجر، إلغاء الطلب نيابة عن المستخدم.
- تعليق حساب تاجر يمنعه من لوحة التاجر ومن ظهور متجره؛ **لكن** لا تُحذف بيانات الطلبات السابقة. الإجراء الإداري يُوثق ويحتاج معالجة يدوية للطلبات الجارية.
- لا يتم السماح بإضافة مستخدم Super Admin آخر من لوحة التحكم في MVP؛ حساب/حسابات الإدارة تتم إدارتها إداريًا خارج الواجهة العامة.

## صلاحيات التاجر قبل وبعد الاشتراك
| Store/Subscription state | Account/profile | Application/renewal | Existing orders | Catalog write | New checkout |
|---|---|---|---|---|---|
| Pending application | ✓ | ✓ status only | N/A | ✕ | ✕ |
| Active subscribed store | ✓ | ✓ | ✓ | ✓ | ✓ |
| Expired subscription | ✓ | ✓ renew | ✓ | ✕ | ✕ |
| Suspended store | ✓ basic | contact admin | Read only (admin handling) | ✕ | ✕ |

يجب فحص التفويض داخل Controller/Policy **وعند تنفيذ Service** الحسّاس؛ الاختفاء من القوائم لا يحمي الطلبات المباشرة عبر URL.
