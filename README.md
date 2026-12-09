# Taiga Store

سوق متعدد المتاجر (MVP) مبني على Laravel 13:

- **لوحة الإدارة** `/admin` ولوحة **التاجر** `/merchant` — Blade، عربية RTL، بأقل قدر من JavaScript.
- **واجهة المشتري** `/api/v1` — JSON مع Laravel Sanctum (لتطبيق الجوال).

المتطلبات والتحليل في [`analysis/`](analysis/)، والقرارات وما تم بناؤه في [`decisions/`](decisions/):

1. [المعمارية وما تم بناؤه](decisions/01-architecture.md)
2. [قاعدة البيانات والأداء](decisions/02-database-and-performance.md)
3. [الأمان والتزامن](decisions/03-security-and-concurrency.md)

شرح عمل النظام ودورة حياة كل كيان جاهز للعرض في [`presentation/`](presentation/): مستند PDF وعرض تقديمي PPTX.

## المتطلبات

PHP 8.3+ (مع `pdo_mysql`, `intl`, `fileinfo`)، Composer، Node 20+، MySQL 8 أو MariaDB 10.4+.

## التشغيل

```bash
composer install
cp .env.example .env
php artisan key:generate
```

أنشئ قاعدة بيانات (`utf8mb4`) واضبط `DB_*` في `.env`، ثم اضبط `ADMIN_EMAIL` و`ADMIN_PASSWORD` لإنشاء أول مدير:

```bash
php artisan migrate --seed      # المحافظات، تصنيفات البداية، خطة الاشتراك، الإعدادات، المدير
php artisan storage:link
npm install && npm run build
php artisan serve
```

- لوحة الإدارة: <http://localhost:8000/admin> — لوحة التاجر: <http://localhost:8000/merchant>
- إنشاء مدير لاحقًا: `php artisan taiga:create-admin`
- سعر الاشتراك الشهري يبدأ بصفر (قيمة مؤقتة): يجب أن يضبطه المدير من شاشة «الاشتراكات والقبض» قبل الموافقة على أي متجر.
- المهام المجدولة (تنظيف): `php artisan schedule:work` محليًا، أو cron لـ `schedule:run` في الإنتاج.

### بيانات تجريبية (بيئة local فقط)

```bash
php artisan db:seed --class=DemoSeeder
```

ينشئ 3 متاجر فعّالة بمنتجاتها وبانراتها، طلبات انضمام بحالات مختلفة، مشترين وطلبات متعددة المتاجر وتذاكر دعم. كلمة مرور كل الحسابات التجريبية هي `DEMO_PASSWORD` في `.env` (وإن لم تُضبط تُولَّد عشوائيًا وتُطبع مرة واحدة).

## الاختبارات

```bash
php artisan test --compact
```

تعمل على قاعدة مستقلة (`taiga_store_testing` في `phpunit.xml`) وترفض العمل على أي قاعدة لا ينتهي اسمها بـ `_testing`. اختبارات التزامن تشغّل عمليات PHP متوازية حقيقية، لذلك تحتاج قاعدة MySQL/MariaDB فعلية.

## قبل النشر

`APP_ENV=production`، `APP_DEBUG=false`، `SESSION_SECURE_COOKIE=true`، `APP_URL` الصحيح، وضبط trusted proxies إن كان التطبيق خلف load balancer. التفاصيل في [decisions/03](decisions/03-security-and-concurrency.md).
