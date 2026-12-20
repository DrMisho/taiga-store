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
use App\Support\TaxonomyNormalizer;
use Database\Factories\PlaceholderImage;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Populates 4 active stores across Syrian governorates, 10 products per store
 * (40 products total across the parent/child category hierarchy), 2 active
 * promotional banners per store (8 total), sample orders and support tickets.
 *
 * Everything is created through the application's real services so every
 * business rule and constraint is respected. Idempotent and local-only.
 */
class DemoSeeder extends Seeder
{
    private const PLAN_PRICE = '150000.00';

    private const ADMIN_EMAIL = 'admin@taiga.test';

    /**
     * Each product: [title, parentCategory, childCategory, price, currency, type, image, tags, specs].
     *
     * Images are read from public/images/seed/{stores,banners,products}/.
     *
     * @var list<array<string, mixed>>
     */
    private const STORES = [
        [
            'name' => 'الياسمين للإلكترونيات',
            'governorate' => 'Damascus',
            'city' => 'دمشق',
            'address' => 'شارع البحصة، مركز الياسمين التجاري، الطابق الثاني',
            'color' => [15, 39, 68],
            'logo' => 'stores/store-electronics.jpg',
            'banners' => ['banners/banner-electronics-1.jpg', 'banners/banner-electronics-2.jpg'],
            'description' => 'هواتف ذكية، حواسيب محمولة، شاشات وإكسسوارات تقنية أصلية بضمان حقيقي.',
            'products' => [
                [
                    'لابتوب ألترابوك 14 بوصة بمعالج حديث وذاكرة 16GB',
                    'أجهزة الكترونية', 'كمبيوتر و لابتوب',
                    '680', ProductCurrency::Usd, ProductType::Physical,
                    'products/electronics-laptop.jpg',
                    ['لابتوب', 'كمبيوتر', 'عمل'],
                    [['name' => 'المعالج', 'value' => 'Intel Core i7'], ['name' => 'الذاكرة العشوائية (RAM)', 'value' => '16GB'], ['name' => 'التخزين', 'value' => '512GB NVMe SSD'], ['name' => 'الضمان', 'value' => 'سنة واحدة']],
                ],
                [
                    'هاتف ذكي بشاشة AMOLED سعة 256GB',
                    'أجهزة الكترونية', 'هواتف و موبايلات',
                    '320', ProductCurrency::Usd, ProductType::Physical,
                    'products/electronics-phone.jpg',
                    ['هواتف', 'موبايل', 'ذكي'],
                    [['name' => 'حجم الشاشة', 'value' => '6.67 بوصة AMOLED'], ['name' => 'التخزين', 'value' => '256GB'], ['name' => 'البطارية', 'value' => '5000 mAh'], ['name' => 'الضمان', 'value' => 'سنة واحدة']],
                ],
                [
                    'جهاز لوحي للدراسة والرسم مع قلم ذكي',
                    'أجهزة الكترونية', 'آيباد و تابلت',
                    '260', ProductCurrency::Usd, ProductType::Physical,
                    'products/electronics-desk.jpg',
                    ['تابلت', 'آيباد', 'دراسة'],
                    [['name' => 'حجم الشاشة', 'value' => '11 بوصة'], ['name' => 'التخزين', 'value' => '128GB'], ['name' => 'اللون', 'value' => 'رمادي فلكي']],
                ],
                [
                    'ذراع تحكم لاسلكية احترافية للألعاب',
                    'أجهزة الكترونية', 'أجهزة ألعاب و كونسول',
                    '55', ProductCurrency::Usd, ProductType::Physical,
                    'products/electronics-headphones.jpg',
                    ['ألعاب', 'كونسول', 'بلوتوث'],
                    [['name' => 'الاتصال', 'value' => 'Bluetooth 5.1 / USB-C'], ['name' => 'اللون', 'value' => 'أبيض وأسود']],
                ],
                [
                    'تلفزيون ذكي 55 بوصة بدقة 4K HDR',
                    'أجهزة الكترونية', 'تلفزيونات و شاشات',
                    '390', ProductCurrency::Usd, ProductType::Physical,
                    'products/electronics-desk.jpg',
                    ['تلفزيون', 'شاشات', '4K'],
                    [['name' => 'حجم الشاشة', 'value' => '55 بوصة'], ['name' => 'الدقة', 'value' => '4K UHD'], ['name' => 'الضمان', 'value' => 'سنتان']],
                ],
                [
                    'شاشة ألعاب منحنية 27 بوصة بمعدل 165Hz',
                    'أجهزة الكترونية', 'كمبيوتر و لابتوب',
                    '210', ProductCurrency::Usd, ProductType::Physical,
                    'products/electronics-laptop.jpg',
                    ['شاشات', 'ألعاب', 'كمبيوتر'],
                    [['name' => 'حجم الشاشة', 'value' => '27 بوصة منحنية'], ['name' => 'معدل التحديث', 'value' => '165Hz'], ['name' => 'الدقة', 'value' => '2K QHD']],
                ],
                [
                    'كاميرا رقمية ميرورليس مع عدسة 18-55mm',
                    'أجهزة الكترونية', 'كاميرات و معدات تصوير',
                    '540', ProductCurrency::Usd, ProductType::Physical,
                    'products/electronics-camera.jpg',
                    ['كاميرات', 'تصوير', 'احترافي'],
                    [['name' => 'الدقة', 'value' => '24.2 ميجابكسل'], ['name' => 'الفيديو', 'value' => '4K 30fps']],
                ],
                [
                    'سماعات رأس لاسلكية بعزل ضجيج نشط',
                    'أجهزة الكترونية', 'أجهزة إلكترونية متنوعة',
                    '48', ProductCurrency::Usd, ProductType::Physical,
                    'products/electronics-headphones.jpg',
                    ['سماعات', 'بلوتوث', 'عزل'],
                    [['name' => 'الاتصال', 'value' => 'Bluetooth 5.3'], ['name' => 'البطارية', 'value' => '40 ساعة تشغيل']],
                ],
                [
                    'شاحن سريع GaN بقدرة 65 واط ثلاثي المنافذ',
                    'أجهزة الكترونية', 'هواتف و موبايلات',
                    '18000', ProductCurrency::Syp, ProductType::Physical,
                    'products/electronics-phone.jpg',
                    ['شواحن', 'إكسسوارات'],
                    [['name' => 'القدرة', 'value' => '65 واط PD'], ['name' => 'المنافذ', 'value' => '2× USB-C + 1× USB-A']],
                ],
                [
                    'ساعة ذكية رياضية مقاومة للماء مع GPS',
                    'أجهزة الكترونية', 'أجهزة إلكترونية متنوعة',
                    '75', ProductCurrency::Usd, ProductType::Physical,
                    'products/fashion-watch.jpg',
                    ['ساعات', 'ذكية', 'رياضة'],
                    [['name' => 'مقاومة الماء', 'value' => '5ATM'], ['name' => 'البطارية', 'value' => '14 يومًا']],
                ],
            ],
        ],
        [
            'name' => 'بيت الشام للأزياء والعناية',
            'governorate' => 'Aleppo',
            'city' => 'حلب',
            'address' => 'شارع العزيزية، بناء الشام للأزياء',
            'color' => [38, 116, 82],
            'logo' => 'stores/store-fashion.jpg',
            'banners' => ['banners/banner-fashion-1.jpg', 'banners/banner-fashion-2.jpg'],
            'description' => 'تشكيلة منتقاة من الأزياء الرجالية والنسائية والأحذية الجلدية والعطور الشرقية الفاخرة.',
            'products' => [
                [
                    'قميص قطني كلاسيكي بقصّة مريحة',
                    'ملابس و أزياء', 'ملابس رجالية',
                    '9500', ProductCurrency::Syp, ProductType::Physical,
                    'products/fashion-shirt.jpg',
                    ['رجالي', 'قطن', 'قميص'],
                    [['name' => 'الخامة', 'value' => 'قطن طبيعي 100%'], ['name' => 'المقاس', 'value' => 'M / L / XL'], ['name' => 'بلد المنشأ', 'value' => 'سوريا']],
                ],
                [
                    'عباءة مطرزة يدويًا بخيوط حريرية',
                    'ملابس و أزياء', 'ملابس نسائية',
                    '45000', ProductCurrency::Syp, ProductType::Physical,
                    'products/fashion-scarf.jpg',
                    ['نسائي', 'تطريز', 'فاخر'],
                    [['name' => 'الخامة', 'value' => 'كريب فاخر'], ['name' => 'اللون', 'value' => 'أسود ملكي'], ['name' => 'بلد المنشأ', 'value' => 'سوريا']],
                ],
                [
                    'سترة شتوية مبطنة بتصميم عصري',
                    'ملابس و أزياء', 'ملابس رجالية',
                    '24000', ProductCurrency::Syp, ProductType::Physical,
                    'products/fashion-shirt.jpg',
                    ['رجالي', 'شتوي'],
                    [['name' => 'الخامة', 'value' => 'قطن وبوليستر مبطن'], ['name' => 'اللون', 'value' => 'كحلي']],
                ],
                [
                    'وشاح حرير دمشقي طبيعي بألوان هادئة',
                    'ملابس و أزياء', 'ملابس نسائية',
                    '16500', ProductCurrency::Syp, ProductType::Physical,
                    'products/fashion-scarf.jpg',
                    ['نسائي', 'حرير'],
                    [['name' => 'الخامة', 'value' => 'حرير طبيعي'], ['name' => 'بلد المنشأ', 'value' => 'دمشق']],
                ],
                [
                    'طقم قطني مريح للأطفال قطعتين',
                    'ملابس و أزياء', 'ملابس أطفال',
                    '8500', ProductCurrency::Syp, ProductType::Physical,
                    'products/fashion-shirt.jpg',
                    ['أطفال', 'قطن'],
                    [['name' => 'الخامة', 'value' => 'قطن ناعم 100%'], ['name' => 'الفئة العمرية', 'value' => '4 إلى 10 سنوات']],
                ],
                [
                    'حذاء جلد طبيعي رسمي مبطن',
                    'ملابس و أزياء', 'أحذية و حقائب',
                    '28000', ProductCurrency::Syp, ProductType::Physical,
                    'products/fashion-shoes.jpg',
                    ['جلد', 'رجالي', 'أحذية'],
                    [['name' => 'الخامة', 'value' => 'جلد طبيعي'], ['name' => 'المقاس', 'value' => '40 - 45']],
                ],
                [
                    'حقيبة يد جلدية أنيقة للاستخدام اليومي',
                    'ملابس و أزياء', 'أحذية و حقائب',
                    '22500', ProductCurrency::Syp, ProductType::Physical,
                    'products/fashion-handbag.jpg',
                    ['حقائب', 'نسائي', 'جلد'],
                    [['name' => 'الخامة', 'value' => 'جلد طبيعي معالج'], ['name' => 'اللون', 'value' => 'بني جملي']],
                ],
                [
                    'ساعة يد كلاسيكية بسوار ستانلس ستيل',
                    'ملابس و أزياء', 'ساعات و إكسسوارات',
                    '42', ProductCurrency::Usd, ProductType::Physical,
                    'products/fashion-watch.jpg',
                    ['ساعات', 'إكسسوارات'],
                    [['name' => 'الخامة', 'value' => 'ستانلس ستيل مقاوم للصدأ'], ['name' => 'الضمان', 'value' => 'سنة واحدة']],
                ],
                [
                    'عطر شرقي فاخر بعبق العود والياسمين 100ml',
                    'الجمال و العناية الشخصية', 'عطور',
                    '35', ProductCurrency::Usd, ProductType::Physical,
                    'products/beauty-perfume.jpg',
                    ['عطور', 'عود', 'هدايا'],
                    [['name' => 'الحجم', 'value' => '100 مل'], ['name' => 'التركيز', 'value' => 'Eau de Parfum']],
                ],
                [
                    'مجموعة العناية اليومية بالبشرة بزيت الغار الطبيعي',
                    'الجمال و العناية الشخصية', 'العناية بالبشرة',
                    '14500', ProductCurrency::Syp, ProductType::Physical,
                    'products/beauty-skincare.jpg',
                    ['عناية', 'طبيعي', 'غار'],
                    [['name' => 'المكونات', 'value' => 'زيت غار وزيت زيتون بكر'], ['name' => 'بلد المنشأ', 'value' => 'حلب']],
                ],
            ],
        ],
        [
            'name' => 'دار الشرق للأثاث والمنزل',
            'governorate' => 'Homs',
            'city' => 'حمص',
            'address' => 'حي الحمرا، شارع الملعب البلدي، صالة دار الشرق',
            'color' => [146, 64, 14],
            'logo' => 'stores/store-home.jpg',
            'banners' => ['banners/banner-home-1.jpg', 'banners/banner-home-2.jpg'],
            'description' => 'أثاث منزلي ومكتبي عصري وأجهزة كهربائية منزلية عالية الاعتمادية.',
            'products' => [
                [
                    'أريكة ثلاثية حديثة بقماش مخملي فاخر',
                    'أثاث و مفروشات', 'كنبايات و مجالس',
                    '340', ProductCurrency::Usd, ProductType::Physical,
                    'products/home-sofa.jpg',
                    ['كنبايات', 'أثاث', 'صالون'],
                    [['name' => 'الخامة', 'value' => 'خشب زان وقماش مخمل'], ['name' => 'الأبعاد', 'value' => '220 × 90 × 85 سم']],
                ],
                [
                    'براد منزلي نوفروست سعة 420 لتر ستانلس',
                    'أجهزة منزلية', 'برادات و ثلاجات',
                    '460', ProductCurrency::Usd, ProductType::Physical,
                    'products/appliance-fridge.jpg',
                    ['برادات', 'مطبخ', 'توفير طاقة'],
                    [['name' => 'السعة', 'value' => '420 لتر'], ['name' => 'الضمان', 'value' => 'سنتان']],
                ],
                [
                    'طاولة طعام عائلية لستة أشخاص من خشب الجوز',
                    'أثاث و مفروشات', 'طاولات و كراسي',
                    '290', ProductCurrency::Usd, ProductType::Physical,
                    'products/home-table-rug.jpg',
                    ['طاولات', 'خشب', 'أثاث'],
                    [['name' => 'الخامة', 'value' => 'خشب جوز طبيعي'], ['name' => 'عدد الكراسي', 'value' => '6 كراسي']],
                ],
                [
                    'طاولة جانبية لسرير من خشب الزان بدرجين',
                    'أثاث و مفروشات', 'غرف نوم',
                    '65', ProductCurrency::Usd, ProductType::Physical,
                    'products/home-sidetable.jpg',
                    ['غرف نوم', 'خشب'],
                    [['name' => 'الخامة', 'value' => 'خشب زان'], ['name' => 'اللون', 'value' => 'بني طبيعي']],
                ],
                [
                    'سجادة شرقية منسوجة 2×3 متر بنقوش هادئة',
                    'أثاث و مفروشات', 'سجاد و ستائر',
                    '110', ProductCurrency::Usd, ProductType::Physical,
                    'products/home-table-rug.jpg',
                    ['سجاد', 'مفروشات'],
                    [['name' => 'المقاس', 'value' => '200 × 300 سم'], ['name' => 'الخامة', 'value' => 'صوف وأكريليك عالي الكثافة']],
                ],
                [
                    'كرسي مكتب مريح داعم للفقرات القطنية',
                    'أثاث و مفروشات', 'أثاث مكتبي',
                    '95', ProductCurrency::Usd, ProductType::Physical,
                    'products/home-living.jpg',
                    ['مكتبي', 'كراسي', 'عمل'],
                    [['name' => 'الخامة', 'value' => 'شبك مسامي وقاعدة معدنية'], ['name' => 'اللون', 'value' => 'أسود']],
                ],
                [
                    'غسالة أوتوماتيك 8 كغ بمحرك إنفرتر هادئ',
                    'أجهزة منزلية', 'غسالات و نشافات',
                    '380', ProductCurrency::Usd, ProductType::Physical,
                    'products/appliance-washer.jpg',
                    ['غسالات', 'أجهزة منزلية'],
                    [['name' => 'السعة', 'value' => '8 كغ'], ['name' => 'سرعة العصر', 'value' => '1400 دورة/دقيقة']],
                ],
                [
                    'مكيف سبليت 1.5 طن موفر للطاقة حار وبارد',
                    'أجهزة منزلية', 'مكيفات و تدفئة',
                    '410', ProductCurrency::Usd, ProductType::Physical,
                    'products/appliance-suite.jpg',
                    ['مكيفات', 'تكييف', 'إنفرتر'],
                    [['name' => 'القدرة', 'value' => '1.5 طن (18000 BTU)'], ['name' => 'التقنية', 'value' => 'Inverter موفر للطاقة']],
                ],
                [
                    'خلاط ومحضّر طعام متعدد الوظائف 1000 واط',
                    'أجهزة منزلية', 'أجهزة مطبخ',
                    '58', ProductCurrency::Usd, ProductType::Physical,
                    'products/appliance-kitchen.jpg',
                    ['مطبخ', 'خلاط'],
                    [['name' => 'القدرة', 'value' => '1000 واط'], ['name' => 'السعة', 'value' => '2.5 لتر']],
                ],
                [
                    'مكنسة كهربائية قوية بدون كيس 2200 واط',
                    'أجهزة منزلية', 'أجهزة تنظيف',
                    '88', ProductCurrency::Usd, ProductType::Physical,
                    'products/appliance-suite.jpg',
                    ['تنظيف', 'أجهزة منزلية'],
                    [['name' => 'القدرة', 'value' => '2200 واط'], ['name' => 'الفلتر', 'value' => 'HEPA قابل للغسل']],
                ],
            ],
        ],
        [
            'name' => 'مكتبة المعرفة والرياضة',
            'governorate' => 'Latakia',
            'city' => 'اللاذقية',
            'address' => 'شارع 8 آذار، مقابل المركز الثقافي',
            'color' => [55, 48, 163],
            'logo' => 'stores/store-books-sports.jpg',
            'banners' => ['banners/banner-books-sports-1.jpg', 'banners/banner-books-sports-2.jpg'],
            'description' => 'كتب ورقية ورقمية، قرطاسية فاخرة، مستلزمات رياضية ورحلات وتخيييم.',
            'products' => [
                [
                    'دورة تصميم واجهات المستخدم العملية (محتوى رقمي)',
                    'الكتب والقرطاسية', 'كتب تعليمية',
                    '25000', ProductCurrency::Syp, ProductType::Digital,
                    'products/books-sports-set.jpg',
                    ['دورات', 'تصميم', 'رقمي'],
                    [['name' => 'صيغة التسليم', 'value' => 'وصول مباشر + ملفات مشروع'], ['name' => 'اللغة', 'value' => 'العربية']],
                ],
                [
                    'دراجة تمارين منزلية ثابتة بشاشة قياس نبض',
                    'الرياضة والترفيه', 'أجهزة رياضة',
                    '195', ProductCurrency::Usd, ProductType::Physical,
                    'products/sports-dumbbells.jpg',
                    ['رياضة', 'لياقة', 'منزلي'],
                    [['name' => 'الوزن الأقصى للمستخدم', 'value' => '130 كغ'], ['name' => 'المستويات', 'value' => '8 مستويات مقاومة']],
                ],
                [
                    'مجموعة روايات عربية مختارة (3 مجلدات فاخرة)',
                    'الكتب والقرطاسية', 'كتب و روايات',
                    '12000', ProductCurrency::Syp, ProductType::Physical,
                    'products/books-stack.jpg',
                    ['كتب', 'روايات', 'قراءة'],
                    [['name' => 'عدد الصفحات', 'value' => '1120 صفحة إجمالًا'], ['name' => 'التغليف', 'value' => 'غلاف فني مقوّى']],
                ],
                [
                    'دليل تعلم تطوير الويب الحديث (كتاب إلكتروني PDF)',
                    'الكتب والقرطاسية', 'كتب تعليمية',
                    '7500', ProductCurrency::Syp, ProductType::Digital,
                    'products/books-stack.jpg',
                    ['كتب', 'برمجة', 'رقمي'],
                    [['name' => 'الصيغة', 'value' => 'PDF + أمثلة برمجية'], ['name' => 'اللغة', 'value' => 'العربية']],
                ],
                [
                    'دفتر ملاحظات جلدي فاخر مع قلم معدني',
                    'الكتب والقرطاسية', 'قرطاسية',
                    '5500', ProductCurrency::Syp, ProductType::Physical,
                    'products/books-notebook.jpg',
                    ['قرطاسية', 'هدايا', 'دفتر'],
                    [['name' => 'المقاس', 'value' => 'A5'], ['name' => 'عدد الأوراق', 'value' => '200 صفحة ورق كريمي']],
                ],
                [
                    'منظم مكتب خشبي متعدد الأقسام والأدراج',
                    'الكتب والقرطاسية', 'مستلزمات مكتبية',
                    '9800', ProductCurrency::Syp, ProductType::Physical,
                    'products/books-organizer.jpg',
                    ['مكتبي', 'تنظيم'],
                    [['name' => 'الخامة', 'value' => 'خشب طبيعي مطلي'], ['name' => 'الأبعاد', 'value' => '32 × 20 × 18 سم']],
                ],
                [
                    'طقم أثقال منزلية قابل للتعديل 20 كغ مع حقيبة',
                    'الرياضة والترفيه', 'معدات رياضية',
                    '45', ProductCurrency::Usd, ProductType::Physical,
                    'products/sports-dumbbells.jpg',
                    ['رياضة', 'أثقال', 'لياقة'],
                    [['name' => 'الوزن', 'value' => '20 كغ'], ['name' => 'الخامة', 'value' => 'حديد مطلي بطبقة واقية']],
                ],
                [
                    'سجادة تمارين يوغا مضادة للانزلاق سماكة 8 مم',
                    'الرياضة والترفيه', 'معدات رياضية',
                    '8200', ProductCurrency::Syp, ProductType::Physical,
                    'products/sports-yoga.jpg',
                    ['يوغا', 'رياضة'],
                    [['name' => 'الأبعاد', 'value' => '183 × 61 سم'], ['name' => 'السماكة', 'value' => '8 مم']],
                ],
                [
                    'خيمة تخييم مقاومة للماء لأربعة أشخاص سريعة النصب',
                    'الرياضة والترفيه', 'أدوات التخييم و الرحلات',
                    '78', ProductCurrency::Usd, ProductType::Physical,
                    'products/sports-yoga.jpg',
                    ['تخييم', 'رحلات'],
                    [['name' => 'السعة', 'value' => '4 أشخاص'], ['name' => 'مقاومة الماء', 'value' => 'طبقة مزدوجة مقاومة للمطر']],
                ],
                [
                    'صندوق موزاييك دمشقي مشغول يدويًا بالصدف الطبيعي',
                    'أشياء متنوعة', 'تحف و أنتيكات',
                    '52', ProductCurrency::Usd, ProductType::Physical,
                    'products/books-organizer.jpg',
                    ['تحف', 'موزاييك', 'هدايا'],
                    [['name' => 'الخامة', 'value' => 'خشب جوز وصدف طبيعي'], ['name' => 'بلد المنشأ', 'value' => 'دمشق']],
                ],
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

        $password = config('marketplace.demo_password') ?: 'password';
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
            $this->subscriptions->requestRenewal($stores[2]);
        }

        $this->command?->table(['الدور', 'البريد الإلكتروني', 'كلمة المرور'], [
            ['مدير', $admin->email, $admin->wasRecentlyCreated ? $password : '(كلمة مرور المدير الحالية)'],
            ['تاجر', $this->email('merchant', 1).' … '.$this->email('merchant', count(self::STORES)), $password],
            ['تاجر بلا متجر', $this->email('applicant', 1).' … '.$this->email('applicant', 3), $password],
            ['مشتري', $this->email('buyer', 1).' … '.$this->email('buyer', 3), $password],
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

        $bannerImages = $definition['banners'] ?? [];

        foreach ($definition['products'] as $position => [$title, $parentCat, $childCat, $price, $currency, $type, $imagePath, $tags, $specs]) {
            $category = $this->findCategory($parentCat, $childCat);

            $gallery = [];
            if ($position < 3 && isset($definition['logo'])) {
                $gallery[] = $this->seedImage($definition['logo'], $definition['color'], 800, 800);
            }

            $product = $this->products->create($store, [
                'category_id' => $category->getKey(),
                'title' => $title,
                'sku' => sprintf('TG-S%d-P%02d', $number, $position + 1),
                'type' => $type,
                'status' => ProductStatus::Active,
                'short_description' => "{$title} من {$definition['name']}، جودة مضمونة وسعر واضح بالليرة السورية.",
                'description' => "منتج أصلي مقدّم من متجر «{$definition['name']}» ({$definition['city']}).\n\nيتوفر التوصيل والدفع نقدًا عند الاستلام، وسيتواصل معك فريق المتجر فور تأكيد الطلب لتحديد موعد التسليم المناسب.",
                'price' => $price,
                'currency' => $currency,
                'specifications' => $specs,
                'tags' => $this->taxonomies->resolveTags($tags, $merchant),
            ], $this->seedImage($imagePath, $definition['color'], 800, 800), $gallery);

            // 2 promotional banners for every store (8 banners total on home carousel).
            if ($position < 2) {
                $bannerPath = $bannerImages[$position] ?? $imagePath;

                $this->banners->create(
                    $store,
                    $product,
                    $this->seedImage($bannerPath, $definition['color'], 1200, 500),
                );
            }
        }

        return $store;
    }

    private function findCategory(string $parentName, string $childName): Category
    {
        $parent = Category::query()
            ->whereNull('parent_id')
            ->where('normalized_name', TaxonomyNormalizer::normalize($parentName))
            ->firstOrFail();

        return Category::query()
            ->where('parent_id', $parent->getKey())
            ->where('normalized_name', TaxonomyNormalizer::normalize($childName))
            ->firstOrFail();
    }

    private function seedOnboardingQueue(User $admin, string $password): void
    {
        $definition = fn (string $name, string $governorate, string $city): array => [
            'name' => $name, 'governorate' => $governorate, 'city' => $city, 'color' => [71, 85, 105],
            'logo' => 'stores/store-applicant.jpg',
            'address' => 'الشارع الرئيسي، بناء 12',
            'description' => 'طلب متجر تجريبي بانتظار قرار الإدارة.',
        ];

        $this->apply($this->register('applicant', 1, UserRole::Merchant, $password), $definition('عطارة الشرق', 'Latakia', 'اللاذقية'));

        if (SubscriptionService::isEnabled()) {
            $this->onboarding->approve(
                $this->apply($this->register('applicant', 2, UserRole::Merchant, $password), $definition('ركن الهدايا', 'Hama', 'حماة')),
                $admin,
            );
        }

        $this->onboarding->reject(
            $this->apply($this->register('applicant', 3, UserRole::Merchant, $password), $definition('سوق الجملة', 'Tartus', 'طرطوس')),
            $admin,
            'بيانات العنوان غير مكتملة، يرجى تحديد الحي واسم الشارع ثم إعادة التقديم.',
        );
    }

    /**
     * @param  list<Store>  $stores
     */
    private function seedOrders(array $stores, User $admin, string $password): void
    {
        $buyers = array_map(fn (int $number): User => $this->register('buyer', $number, UserRole::Buyer, $password), [1, 2, 3]);
        $catalogue = array_map(fn (Store $store) => $store->products()->orderBy('id')->get(), $stores);

        $first = $this->placeOrder($buyers[0], [
            [$catalogue[0][0], 1], [$catalogue[0][1], 1],
            [$catalogue[1][0], 2], [$catalogue[1][2], 1],
        ]);
        $this->advance($first[0], OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Completed);
        $this->advance($first[1], OrderStatus::Confirmed);

        $second = $this->placeOrder($buyers[1], [
            [$catalogue[2][0], 1], [$catalogue[3][0], 1], [$catalogue[3][2], 2],
        ]);
        $this->advance($second[0], OrderStatus::Confirmed, OrderStatus::Processing);
        $this->advance($second[1], OrderStatus::Confirmed, OrderStatus::Processing, OrderStatus::Completed);

        $third = $this->placeOrder($buyers[2], [[$catalogue[1][1], 1], [$catalogue[1][5], 1]]);
        $this->orders->transition($third[0], OrderStatus::Cancelled, $buyers[2], 'غيّرت رأيي بالمقاس.');

        $this->placeOrder($buyers[2], [[$catalogue[0][4], 1], [$catalogue[3][1], 1]]);
        $this->placeOrder($buyers[0], [[$catalogue[2][2], 1]]);

        $complaint = $this->tickets->open($buyers[0], [
            'type' => TicketType::Complaint->value,
            'subject' => 'تأخر تجهيز الطلب',
            'body' => 'تم تأكيد طلبي منذ أيام ولم يتواصل معي المتجر حتى الآن.',
        ], $first[1]->getKey());
        $this->tickets->reply($complaint, $admin, 'نعتذر عن التأخير، تواصلنا مع المتجر وسيتم الرد عليك اليوم.');

        $this->tickets->open($stores[0]->owner, [
            'type' => TicketType::Inquiry->value,
            'subject' => 'استفسار عن إضافة تصنيف فرعي',
            'body' => 'هل يمكننا إضافة تصنيفات فرعية جديدة لمنتجاتنا التقنية؟',
        ]);
    }

    /**
     * @param  list<array{Product, int}>  $lines
     * @return list<StoreOrder>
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
            'address_line' => $definition['address'] ?? 'الشارع الرئيسي، بناء 12',
        ], $this->seedImage($definition['logo'] ?? 'stores/store-applicant.jpg', $definition['color'], 600, 600));
    }

    /**
     * Load an expressive pre-generated image from public/images/seed/ without
     * modifying the source file, falling back to a generated gradient PNG if missing.
     *
     * @param  array{int, int, int}  $fallbackRgb
     */
    private function seedImage(string $relativePath, array $fallbackRgb, int $width = 800, int $height = 800): UploadedFile
    {
        $cleanPath = ltrim(str_replace('..', '', $relativePath), '/');
        $fullPath = public_path('images/seed/'.$cleanPath);

        if (is_file($fullPath)) {
            $contents = file_get_contents($fullPath);

            if ($contents !== false) {
                return UploadedFile::fake()->createWithContent(basename($fullPath), $contents);
            }
        }

        return PlaceholderImage::upload(basename($cleanPath), $width, $height, $fallbackRgb);
    }

    private function email(string $kind, int $number): string
    {
        return "{$kind}{$number}@taiga.test";
    }
}
