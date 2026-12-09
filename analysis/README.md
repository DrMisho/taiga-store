# Multi-Vendor Marketplace — Project Seed / بذرة المشروع

> **الحالة:** مواصفات MVP مُعتمدة كبداية تطوير، وليست تطبيقًا مكتملًا.  
> **الهدف:** نظام مجمع تجاري متعدد المتاجر، بلوحتَي ويب باستخدام Laravel Blade وواجهة REST API لتطبيق المشترين.  
> **اللغة:** وثائق المتطلبات بالعربية؛ أسماء المكونات والواجهات البرمجية بالإنجليزية لسهولة التنفيذ.

## 1. ملخص النظام
- يسجّل التاجر حسابًا ويقدّم طلب افتتاح متجر، وتراجعه الإدارة؛ وبعد تحصيل اشتراك **نقدي يدويًا** تفعِّل المتجر.
- يدير كل تاجر **متجرًا واحدًا** في MVP ضمن مساحة معزولة منطقيًا عن بقية المتاجر.
- يسجّل المشتري بتطبيق الموبايل، ويتصفح **منتجات كل المتاجر** والتصنيفات والوسوم والعروض، ويستخدم سلة أو طلبًا مباشرًا.
- سلة تحتوي منتجات عدة متاجر تنتج **مجموعة شراء واحدة** (`checkout_group`) يتفرع منها **طلب مستقل لكل متجر** (`store_order`). كل طلب له حالته وإلغاؤه بشكل مستقل.
- **لا توجد مدفوعات مشتريات ولا شحن مُدار داخل المنصة** في النسخة الأولى. يتواصل التاجر مع المشتري خارجيًا، يثبت العنوان وطريقة التسليم والدفع عند الاستلام. المنتجات الرقمية تُسلَّم خارج المنصة أيضًا.

## 2. المسارات الرئيسية
- `/admin/*`: لوحة السوبر أدمن (Blade).
- `/merchant/*`: لوحة التاجر (Blade).
- `/merchant/register` و`/merchant/application`: تسجيل وتقديم طلب متجر.
- `/api/v1/*`: API للموبايل؛ المصادقة Bearer Token بواسطة Sanctum.

## 3. التكنولوجيا المقترحة
- Laravel **13.x** + PHP **8.3+** بعد التحقق من توافق بيئة الاستضافة.
- MySQL 8+ أو MariaDB حديثة متوافقة مع Laravel، InnoDB، UTF8MB4.
- Laravel Blade + Tailwind CSS أو Bootstrap (يختار الفريق **واحدًا** ولا يجمع الاثنين)؛ JavaScript بسيط / Alpine.js عند الحاجة فقط.
- Laravel Sanctum لرموز تطبيق الموبايل؛ Web Session Auth للوحتَي الويب.
- Filesystem محلي public في البداية، مع إمكانية استبداله بـ S3 مستقبلاً.
- اختبارات Feature/Unit باستخدام الاختبارات المدمجة في Laravel.

## 4. ترتيب قراءة الملفات — إلزامي للـ AI Agent
1. [`AGENTS.md`](AGENTS.md) — الحدود والتعليمات غير القابلة للتجاوز.
2. [`docs/00-VISION-SCOPE.md`](docs/00-VISION-SCOPE.md) — الهدف وما يدخل/يخرج عن MVP.
3. [`docs/01-ROLES-PERMISSIONS.md`](docs/01-ROLES-PERMISSIONS.md) — الصلاحيات.
4. [`docs/02-BUSINESS-RULES.md`](docs/02-BUSINESS-RULES.md) — القواعد المشتركة.
5. [`docs/03-ONBOARDING-SUBSCRIPTIONS.md`](docs/03-ONBOARDING-SUBSCRIPTIONS.md) — دورة التاجر والاشتراك.
6. [`docs/04-CATALOG-PROMOTIONS.md`](docs/04-CATALOG-PROMOTIONS.md) — المنتجات والتصنيفات والوسوم والعروض.
7. [`docs/05-CHECKOUT-ORDERS.md`](docs/05-CHECKOUT-ORDERS.md) — الطلبات متعددة المتاجر.
8. [`docs/06-WEB-SCREENS.md`](docs/06-WEB-SCREENS.md) — شاشات التاجر والإدارة.
9. [`docs/07-MOBILE-API.md`](docs/07-MOBILE-API.md) — عقد API.
10. [`docs/08-DATABASE.md`](docs/08-DATABASE.md) — مخطط قاعدة البيانات.
11. [`docs/09-ARCHITECTURE.md`](docs/09-ARCHITECTURE.md) — طبقات Laravel وهيكلية الملفات.
12. [`docs/10-SECURITY.md`](docs/10-SECURITY.md) — العزل والأمان.
13. [`docs/11-TEST-PLAN.md`](docs/11-TEST-PLAN.md) — قبول واختبارات.
14. [`docs/12-IMPLEMENTATION-PLAN.md`](docs/12-IMPLEMENTATION-PLAN.md) — مراحل تنفيذ الـAgent.
15. [`docs/13-ASSUMPTIONS-DECISIONS.md`](docs/13-ASSUMPTIONS-DECISIONS.md) — افتراضات تحتاج تثبيتًا.
16. [`docs/14-DEPLOYMENT.md`](docs/14-DEPLOYMENT.md) — الإعداد والنشر.
17. [`docs/15-UI-UX.md`](docs/15-UI-UX.md) — تجربة المستخدم.
18. [`docs/16-REQUIREMENTS-MATRIX.md`](docs/16-REQUIREMENTS-MATRIX.md) — ربط المتطلبات بالأدلة والاختبارات.

## 5. اتفاقيات العمل
- لا تحوّل الوثائق إلى قائمة ميزات إضافية؛ نفذ الوارد في النطاق فقط.
- أي اختلاف بين الملفات: **`AGENTS.md` ثم `00-VISION-SCOPE.md` ثم `02-BUSINESS-RULES.md`**، وسجّل التعارض في `docs/13-ASSUMPTIONS-DECISIONS.md` قبل التعديل.
- لا يوجد تطبيق موبايل ضمن مهمة Agent الويب؛ المطلوب بناء الـAPI المتوافقة معه، ويمكن تطوير الموبايل في مشروع مستقل لاحقًا.
- **التسليم الحقيقي** لا يكتمل دون Migrations, Seeders, Policies, Controllers, Views, API Resources, Tests, README محدث.

## 6. مصادر تقنية مرجعية
- Laravel 13 installation / deployment: https://laravel.com/docs/13.x/installation , https://laravel.com/docs/13.x/deployment
- API routing + Sanctum: https://laravel.com/docs/13.x/routing , https://laravel.com/docs/13.x/sanctum
- Authorization: https://laravel.com/docs/13.x/authorization
- Database transactions: https://laravel.com/docs/13.x/database
- Testing: https://laravel.com/docs/13.x/testing
- OWASP API Security Top 10: https://owasp.org/API-Security/
