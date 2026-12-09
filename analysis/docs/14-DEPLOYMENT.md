# 14 — Environments, Deployment, Backups and Operation

## Environments
- **Local:** Laravel, DB, filesystem, SMTP testing provider.
- **Staging:** mirrored production PHP/DB versions, demo data, private testing API base URL.
- **Production:** isolated database, HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, secure credentials.

## Prerequisites
- PHP 8.3+ and extensions required by Laravel 13, Composer, Node/npm for Blade assets, MySQL/MariaDB, Nginx/Apache.
- Document actual server version using `php -v`, `php -m`, `composer --version`, `php artisan --version`.
- Correct web root is Laravel `/public`, not repository root.
- Active SSL, SMTP for password reset, persistent media storage, scheduled job/cron optional.

## Example `.env` configuration names (never commit real secrets)
```dotenv
APP_NAME="Marketplace"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
APP_TIMEZONE=UTC
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=marketplace
DB_USERNAME=marketplace_user
DB_PASSWORD=
MAIL_MAILER=log
MARKETPLACE_CURRENCY=SYP
MARKETPLACE_DISPLAY_TIMEZONE=Asia/Damascus
MARKETPLACE_INITIAL_PLAN_PRICE=0
```
Set actual plan price through Admin before accepting store payments. `0` here is **placeholder only**, not a free production subscription. Application and schema should reject activation/payment requests if configured plan amount <= 0.

## First deployment checklist
1. Provision DB/user with least privileges and backups enabled.
2. Install dependencies via Composer/npm; copy `.env` (outside version control) and set secrets/URL/mail/DB.
3. `php artisan key:generate` **once** for a fresh deployment, keep APP_KEY backed up; never regenerate on an existing live app.
4. `php artisan migrate --force`, seed controlled governorates/plan/admin only if not already seeded.
5. `php artisan storage:link`, verify media paths, `php artisan config:cache`, `route:cache`, `view:cache` where suitable.
6. Set HTTPS, web root `/public`, PHP worker/user write access to `storage/` and `bootstrap/cache/`.
7. Configure nightly backup of DB **and** uploaded images; secure offsite backup and perform restore test.
8. Test an application approval, cash receipt, product, multi-store checkout and ticket in staging before production.
9. Check production logs/alerts, rate limits, and account suspension behavior.

## Scheduler & subscription expiry
- Important: effective subscription check is **live and time-based**, not dependent on scheduled job success.
- Laravel scheduler may generate notification/dashboard summaries, but is optional for correctness.
- Configure daily backup/housekeeping cron in the infrastructure rather than manually deleting records.

## Failure/recovery
- On deployment failures, retain last known working release and DB migration compatibility plan.
- Never `migrate:fresh`, run destructive reseeding, or delete real order/receipt history in production.
- If uploaded files are missing, restore both media directory/object storage and DB consistently.
- Support process: Admin can inspect ticket/order and contact merchant; never force fake payment confirmation to close a complaint.

## Official references
- https://laravel.com/docs/13.x/deployment
- https://laravel.com/docs/13.x/filesystem
- https://laravel.com/docs/13.x/scheduling
- https://laravel.com/docs/13.x/configuration
