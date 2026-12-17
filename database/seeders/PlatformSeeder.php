<?php

namespace Database\Seeders;

use App\Enums\TaxonomyType;
use App\Models\Governorate;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\AccountService;
use App\Support\Money;
use App\Support\Settings;
use App\Support\Slug;
use App\Support\TaxonomyNormalizer;
use Illuminate\Database\Seeder;

/**
 * What the platform needs before its first user arrives
 * (docs/08-DATABASE.md, "Seed data"). Idempotent: existing rows are kept.
 */
class PlatformSeeder extends Seeder
{
    private const GOVERNORATES = [
        'دمشق' => 'Damascus', 'ريف دمشق' => 'Rif Dimashq', 'حلب' => 'Aleppo', 'حمص' => 'Homs',
        'حماة' => 'Hama', 'اللاذقية' => 'Latakia', 'طرطوس' => 'Tartus', 'إدلب' => 'Idlib',
        'دير الزور' => 'Deir ez-Zor', 'الرقة' => 'Raqqa', 'الحسكة' => 'Al-Hasakah', 'درعا' => 'Daraa',
        'السويداء' => 'As-Suwayda', 'القنيطرة' => 'Quneitra',
    ];

    private const STARTER_CATEGORIES = [
        'إلكترونيات', 'ملابس وأزياء', 'المنزل والمطبخ', 'الجمال والعناية', 'كتب وقرطاسية', 'منتجات رقمية',
    ];

    public function run(AccountService $accounts, Settings $settings): void
    {
        foreach (self::GOVERNORATES as $arabic => $english) {
            Governorate::query()->firstOrCreate(['name_en' => $english], ['name_ar' => $arabic]);
        }

        foreach (self::STARTER_CATEGORIES as $name) {
            TaxonomyType::Category->modelClass()::query()->firstOrCreate(
                ['normalized_name' => TaxonomyNormalizer::normalize($name)],
                ['name' => $name, 'slug' => Slug::unique($name, 'category')],
            );
        }

        // A price of 0 is a placeholder: nothing can be billed until an
        // administrator sets the real price (docs/03-ONBOARDING-SUBSCRIPTIONS.md).
        if (SubscriptionPlan::query()->doesntExist()) {
            $plan = new SubscriptionPlan;
            $plan->name = 'الخطة الشهرية';
            $plan->duration_months = 1;
            $plan->price = Money::normalize((string) config('marketplace.initial_plan_price'));
            $plan->currency = config('marketplace.currency');
            $plan->is_active = true;
            $plan->save();
        }

        foreach ([
            Settings::SUPPORT_PHONE => config('marketplace.support_phone'),
            Settings::MARKETPLACE_NAME => config('marketplace.name'),
            Settings::CURRENCY => config('marketplace.currency'),
            Settings::USD_TO_SYP_RATE => Money::normalize((string) config('marketplace.usd_to_syp_rate', '150.00')),
        ] as $key => $value) {
            Setting::query()->firstOrCreate(['key' => $key], ['value' => $value]);
        }

        $settings->flush();

        $this->seedAdministrator($accounts);
    }

    /**
     * The first administrator comes from the environment, never from code.
     */
    private function seedAdministrator(AccountService $accounts): void
    {
        $admin = config('marketplace.admin');

        if (blank($admin['email']) || blank($admin['password'])) {
            $this->command?->warn('ADMIN_EMAIL / ADMIN_PASSWORD are not set: no administrator was created. Run `php artisan taiga:create-admin`.');

            return;
        }

        if (User::query()->where('email', mb_strtolower($admin['email']))->doesntExist()) {
            $accounts->createAdministrator($admin);
        }
    }
}
