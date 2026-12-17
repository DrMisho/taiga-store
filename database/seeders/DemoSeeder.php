<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\ProductCurrency;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\TicketType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreApplication;
use App\Models\StoreOrder;
use App\Models\User;
use App\Services\AccountService;
use App\Services\CheckoutService;
use App\Services\MerchantOnboardingService;
use App\Services\OrderTransitionService;
use App\Services\ProductService;
use App\Services\PromotionBannerService;
use App\Services\SubscriptionService;
use App\Services\SupportTicketService;
use App\Services\TaxonomyService;
use Database\Factories\PlaceholderImage;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Sample content for a developer's machine:
 * `php artisan db:seed --class=DemoSeeder`.
 *
 * Everything is created through the same services the portals and the API
 * use, so the demo data obeys every business rule (cash confirmation opens
 * the subscription, checkout splits orders per store, and so on).
 *
 * Refuses to run outside the local environment. All demo accounts share the
 * DEMO_PASSWORD from .env; when it is not set a random one is generated and
 * printed once.
 */
class DemoSeeder extends Seeder
{
    private const PLAN_PRICE = '150000.00';

    private const ADMIN_EMAIL = 'admin@taiga.test';

    /** Each product: [title, price, currency, type, tags]. */
    private const STORES = [
        [
            'name' => 'الياسمين للإلكترونيات', 'governorate' => 'Damascus', 'city' => 'دمشق', 'color' => [15, 118, 110],
            'category' => 'إلكترونيات',
            'description' => 'هواتف وإكسسوارات وأجهزة ذكية بضمان حقيقي.',
            'products' => [
                ['سماعات لاسلكية عازلة للضجيج', '45', ProductCurrency::Usd, ProductType::Physical, ['سماعات', 'بلوتوث']],
                ['شاحن سريع 65 واط', '120000', ProductCurrency::Syp, ProductType::Physical, ['شواحن']],
                ['ساعة ذكية رياضية', '85', ProductCurrency::Usd, ProductType::Physical, ['ساعات', 'رياضة']],
                ['حافظة هاتف جلدية', '45000', ProductCurrency::Syp, ProductType::Physical, ['إكسسوارات']],
                ['مكبر صوت محمول', '310000', ProductCurrency::Syp, ProductType::Physical, ['بلوتوث']],
            ],
        ],
        [
            'name' => 'بيت الشام للأزياء', 'governorate' => 'Aleppo', 'city' => 'حلب', 'color' => [180, 83, 9],
            'category' => 'ملابس وأزياء',
            'description' => 'أزياء رجالية ونسائية بأقمشة محلية فاخرة.',
            'products' => [
                ['قميص قطني كلاسيكي', '79000', ProductCurrency::Syp, ProductType::Physical, ['قطن', 'رجالي']],
                ['عباءة مطرزة يدوياً', '520000', ProductCurrency::Syp, ProductType::Physical, ['نسائي', 'تطريز']],
                ['وشاح حرير دمشقي', '210000', ProductCurrency::Syp, ProductType::Physical, ['حرير', 'نسائي']],
                ['حذاء جلد طبيعي', '289000', ProductCurrency::Syp, ProductType::Physical, ['جلد', 'رجالي']],
            ],
        ],
        [
            'name' => 'مكتبة المعرفة الرقمية', 'governorate' => 'Homs', 'city' => 'حمص', 'color' => [67, 56, 202],
            'category' => 'منتجات رقمية',
            'description' => 'كتب ودورات وقوالب رقمية جاهزة للاستخدام.',
            'products' => [
                ['دورة تصميم الواجهات', '175000', ProductCurrency::Syp, ProductType::Digital, ['دورات', 'تصميم']],
                ['قوالب سيرة ذاتية احترافية', '35000', ProductCurrency::Syp, ProductType::Digital, ['قوالب']],
                ['كتاب أساسيات البرمجة', '60000', ProductCurrency::Syp, ProductType::Digital, ['كتب', 'برمجة']],
            ],
        ],
    ];

    public function __construct(
        private readonly AccountService $accounts,
        private readonly MerchantOnboardingService $onboarding,
        private readonly SubscriptionService $subscriptions,
        private readonly ProductService $products,
        private readonly TaxonomyService $taxonomies,
        private readonly PromotionBannerService $banners,
        private readonly CheckoutService $checkout,
        private readonly OrderTransitionService $orders,
        private readonly SupportTicketService $tickets,
    ) {}

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('DemoSeeder only runs in the local environment.');
        }

        if (User::query()->where('email', $this->email('merchant', 1))->exists()) {
            $this->command?->info('Demo data already exists: nothing to do.');

            return;
        }

        $this->call(PlatformSeeder::class);

        $password = config('marketplace.demo_password') ?: Str::password(16, symbols: false);
        $admin = $this->administrator($password);

        if (SubscriptionService::isEnabled() && ! $this->subscriptions->currentPlan()?->hasRealPrice()) {
            $this->subscriptions->updatePlanPrice($this->subscriptions->currentPlan(), self::PLAN_PRICE, $admin);
        }

        $stores = [];

        foreach (self::STORES as $index => $definition) {
            $stores[] = $this->openStore($index + 1, $definition, $admin, $password);
        }

        $this->seedOnboardingQueue($admin, $password);
        $this->seedOrders($stores, $admin, $password);

        if (SubscriptionService::isEnabled()) {
            // One store is about to expire and has already asked to renew.
            $this->subscriptions->requestRenewal($stores[2]);
        }

        $this->command?->table(['الدور', 'البريد الإلكتروني', 'كلمة المرور'], [
            ['مدير', $admin->email, $admin->wasRecentlyCreated ? $password : '(كلمة مرور المدير الحالية)'],
            ['تاجر', $this->email('merchant', 1).' … '.$this->email('merchant', count(self::STORES)), $password],
            ['تاجر بلا متجر', $this->email('applicant', 1).' … '.$this->email('applicant', 3), $password],
            ['مشتري (API)', $this->email('buyer', 1).' … '.$this->email('buyer', 3), $password],
        ]);
    }

    private function administrator(string $password): User
    {
        return User::query()->where('role', UserRole::SuperAdmin)->oldest('id')->first()
            ?? $this->accounts->createAdministrator([
                'name' => 'مدير المنصة', 'email' => self::ADMIN_EMAIL, 'phone' => '0911000000', 'password' => $password,
            ]);
    }

    /**
     * The full onboarding path: register, apply, approval, cash confirmation,
     * then the catalogue and its banners.
     *
     * @param  array<string, mixed>  $definition
     */
    private function openStore(int $number, array $definition, User $admin, string $password): Store
    {
        $merchant = $this->register('merchant', $number, UserRole::Merchant, $password);
        $application = $this->apply($merchant, $definition);

        $this->onboarding->approve($application, $admin);

        if (SubscriptionService::isEnabled()) {
            $request = $this->subscriptions->confirmCash(
                $application->subscriptionRequest()->firstOrFail(), $admin, self::PLAN_PRICE, 'DEMO-'.Str::padLeft((string) $number, 4, '0'),
            );

            $store = Store::query()->findOrFail($request->store_id);
        } else {
            $store = $merchant->store()->firstOrFail();
        }
        $category = Category::query()->where('name', $definition['category'])->firstOrFail();

        foreach ($definition['products'] as $position => [$title, $price, $currency, $type, $tags]) {
            $product = $this->products->create($store, [
                'category_id' => $category->getKey(),
                'title' => $title,
                'type' => $type,
                'status' => ProductStatus::Active,
                'short_description' => "{$title} من {$definition['name']}، جودة مضمونة وسعر مناسب.",
                'description' => "وصف تفصيلي لمنتج «{$title}». هذه بيانات تجريبية لعرض شكل صفحة المنتج في التطبيق ولوحة التاجر.",
                'price' => $price,
                'currency' => $currency,
                'specifications' => [['name' => 'بلد المنشأ', 'value' => 'سوريا'], ['name' => 'الضمان', 'value' => 'سنة واحدة']],
                'tags' => $this->taxonomies->resolveTags($tags, $merchant),
            ], $this->image("product-{$position}.png", 800, 800, $definition['color'], $position));

            if ($position < 2) {
                $this->banners->create($store, $product, $this->image("banner-{$position}.png", 1200, 500, $definition['color'], $position + 3));
            }
        }

        return $store;
    }

    /**
     * Applications in each state the administrator's queue can show.
     */
    private function seedOnboardingQueue(User $admin, string $password): void
    {
        $definition = fn (string $name, string $governorate, string $city): array => [
            'name' => $name, 'governorate' => $governorate, 'city' => $city, 'color' => [71, 85, 105],
            'description' => 'طلب متجر تجريبي بانتظار قرار الإدارة.',
        ];

        // Waiting for review.
        $this->apply($this->register('applicant', 1, UserRole::Merchant, $password), $definition('عطارة الشرق', 'Latakia', 'اللاذقية'));

        if (SubscriptionService::isEnabled()) {
            // Approved, waiting for the cash payment.
            $this->onboarding->approve(
                $this->apply($this->register('applicant', 2, UserRole::Merchant, $password), $definition('ركن الهدايا', 'Hama', 'حماة')),
                $admin,
            );
        }

        // Rejected: the merchant sees the reason and may apply again.
        $this->onboarding->reject(
            $this->apply($this->register('applicant', 3, UserRole::Merchant, $password), $definition('سوق الجملة', 'Tartus', 'طرطوس')),
            $admin,
            'بيانات العنوان غير مكتملة، يرجى تحديد الحي واسم الشارع ثم إعادة التقديم.',
        );
    }

    /**
     * Multi-store checkouts moved through the order lifecycle, plus the
     * support conversations around them.
     *
     * @param  list<Store>  $stores
     */
    private function seedOrders(array $stores, User $admin, string $password): void
    {
        $buyers = array_map(fn (int $number): User => $this->register('buyer', $number, UserRole::Buyer, $password), [1, 2, 3]);
        $catalogue = array_map(fn (Store $store) => $store->products()->orderBy('id')->get(), $stores);

        // One confirmation, two isolated store orders (the core MVP scenario).
        $first = $this->placeOrder($buyers[0], [
            [$catalogue[0][0], 1], [$catalogue[0][1], 2], [$catalogue[0][3], 1],
            [$catalogue[1][0], 2], [$catalogue[1][2], 1],
        ]);
        $this->advance($first[0], OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Completed);
        $this->advance($first[1], OrderStatus::Confirmed);

        $second = $this->placeOrder($buyers[1], [[$catalogue[0][2], 1], [$catalogue[2][0], 1], [$catalogue[2][1], 3]]);
        $this->advance($second[0], OrderStatus::Confirmed, OrderStatus::Processing);
        $this->advance($second[1], OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Completed);

        $third = $this->placeOrder($buyers[2], [[$catalogue[1][1], 1], [$catalogue[1][3], 1]]);
        $this->orders->transition($third[0], OrderStatus::Cancelled, $buyers[2], 'غيّرت رأيي بالمقاس.');

        // Left pending so each merchant has something to act on.
        $this->placeOrder($buyers[2], [[$catalogue[0][4], 1], [$catalogue[2][2], 2]]);
        $this->placeOrder($buyers[0], [[$catalogue[1][0], 1]]);

        $complaint = $this->tickets->open($buyers[0], [
            'type' => TicketType::Complaint->value,
            'subject' => 'تأخر تجهيز الطلب',
            'body' => 'تم تأكيد طلبي منذ أيام ولم يتواصل معي المتجر حتى الآن.',
        ], $first[1]->getKey());
        $this->tickets->reply($complaint, $admin, 'نعتذر عن التأخير، تواصلنا مع المتجر وسيتم الرد عليك اليوم.');

        $this->tickets->open($stores[0]->owner, [
            'type' => TicketType::Inquiry->value,
            'subject' => 'استفسار عن تجديد الاشتراك',
            'body' => 'هل يمكن دفع رسوم التجديد قبل انتهاء الاشتراك بأسبوع؟',
        ]);
    }

    /**
     * @param  list<array{Product, int}>  $lines
     * @return list<StoreOrder> The resulting store orders, in store order.
     */
    private function placeOrder(User $buyer, array $lines): array
    {
        $group = $this->checkout->checkout($buyer, [
            'source' => CheckoutService::SOURCE_DIRECT,
            'items' => array_map(fn (array $line): array => ['product_id' => $line[0]->getKey(), 'quantity' => $line[1]], $lines),
            'expected_prices' => array_map(fn (array $line): array => ['product_id' => $line[0]->getKey(), 'unit_price' => $line[0]->effective_price], $lines),
        ], (string) Str::uuid());

        return $group->storeOrders()->orderBy('store_id')->get()->all();
    }

    /**
     * The merchant moves an order through the given statuses, one by one.
     */
    private function advance(StoreOrder $order, OrderStatus ...$statuses): void
    {
        $merchant = User::query()->whereRelation('store', 'id', $order->store_id)->firstOrFail();

        foreach ($statuses as $status) {
            $this->orders->transition($order, $status, $merchant);
        }
    }

    private function register(string $kind, int $number, UserRole $role, string $password): User
    {
        $names = ['merchant' => 'تاجر تجريبي', 'applicant' => 'متقدم تجريبي', 'buyer' => 'مشتري تجريبي'];
        $prefixes = ['merchant' => '0933', 'applicant' => '0944', 'buyer' => '0955'];

        return $this->accounts->register([
            'name' => "{$names[$kind]} {$number}",
            'email' => $this->email($kind, $number),
            'phone' => $prefixes[$kind].Str::padLeft((string) $number, 6, '0'),
            'password' => $password,
        ], $role);
    }

    /**
     * @param  array<string, mixed>  $definition
     */
    private function apply(User $merchant, array $definition): StoreApplication
    {
        return $this->onboarding->submit($merchant, [
            'name' => $definition['name'],
            'description' => $definition['description'],
            'phone' => '011'.Str::padLeft((string) $merchant->getKey(), 7, '0'),
            'governorate_id' => Governorate::query()->where('name_en', $definition['governorate'])->valueOrFail('id'),
            'city' => $definition['city'],
            'address_line' => 'الشارع الرئيسي، بناء 12',
        ], $this->image('logo.png', 400, 400, $definition['color']));
    }

    /**
     * A placeholder picture in the store's colour; `$variant` shifts the hue a
     * little so a store's pictures are not all identical.
     *
     * @param  array{int, int, int}  $rgb
     */
    private function image(string $name, int $width, int $height, array $rgb, int $variant = 0): UploadedFile
    {
        $shifted = array_map(fn (int $channel): int => min(255, $channel + $variant * 14), $rgb);

        return PlaceholderImage::upload($name, $width, $height, $shifted);
    }

    private function email(string $kind, int $number): string
    {
        return "{$kind}{$number}@taiga.test";
    }
}
