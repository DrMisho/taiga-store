<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Support\Slug;
use App\Support\TaxonomyNormalizer;
use Illuminate\Database\Seeder;

/**
 * Seeds the complete two-level marketplace category hierarchy (parent & child
 * categories). Safe to run independently (`php artisan db:seed --class=CategorySeeder`)
 * and idempotent across repeated runs.
 */
class CategorySeeder extends Seeder
{
    /**
     * @var array<string, list<string>>
     */
    public const TREE = [
        'أجهزة الكترونية' => [
            'كمبيوتر و لابتوب',
            'هواتف و موبايلات',
            'آيباد و تابلت',
            'أجهزة ألعاب و كونسول',
            'تلفزيونات و شاشات',
            'كاميرات و معدات تصوير',
            'أجهزة إلكترونية متنوعة',
        ],
        'عقارات' => [
            'بيوت و شقق',
            'فلل و قصور',
            'محلات تجارية',
            'مكاتب و شركات',
            'مزارع و أراضٍ',
            'أبراج و عقارات',
            'مستودعات و مخازن',
        ],
        'ملابس و أزياء' => [
            'ملابس رجالية',
            'ملابس نسائية',
            'ملابس أطفال',
            'أحذية و حقائب',
            'ساعات و إكسسوارات',
            'ملابس رياضية',
        ],
        'سيارات و مركبات' => [
            'سيارات عادية و كهربائية',
            'دراجات نارية و كهربائية',
            'دراجات هوائية و سكوترات',
            'شاحنات و آليات ثقيلة',
            'قطع غيار و إكسسوارات',
        ],
        'أثاث و مفروشات' => [
            'غرف نوم',
            'كنبايات و مجالس',
            'طاولات و كراسي',
            'اثاث المطابخ',
            'سجاد و ستائر',
            'أثاث مكتبي',
        ],
        'أجهزة منزلية' => [
            'برادات و ثلاجات',
            'غسالات و نشافات',
            'أفران و غازات',
            'مكيفات و تدفئة',
            'أجهزة مطبخ',
            'أجهزة تنظيف',
            'أجهزة منزلية متنوعة',
        ],
        'مواد و ادوات لبناء' => [
            'مواد بناء',
            'أدوات كهربائية',
            'أدوات يدوية',
            'معدات صناعية',
            'معدات ورش',
            'أدوات زراعية',
            'مستلزمات صحية و كهربائية',
        ],
        'ذهب و مجوهرات' => [
            'ذهب و مجوهرات',
            'فضة',
            'ساعات',
            'قلادات',
            'إكسسوارات شخصية',
        ],
        'معدات و مستلزمات طبية' => [
            'أجهزة طبية',
            'مستلزمات طبية',
            'معدات منزلية',
            'مستلزمات المستشفيات',
            'أثاث و تجهيزات طبية',
        ],
        'الجمال و العناية الشخصية' => [
            'عطور',
            'مستحضرات تجميل',
            'العناية بالبشرة',
            'العناية بالشعر',
            'أدوات الحلاقة',
            'مستلزمات العناية الشخصية',
        ],
        'الرياضة والترفيه' => [
            'معدات رياضية',
            'أجهزة رياضة',
            'ألعاب أطفال',
            'أدوات التخييم و الرحلات',
            'مستلزمات الهوايات',
        ],
        'الكتب والقرطاسية' => [
            'كتب و روايات',
            'كتب تعليمية',
            'قرطاسية',
            'مستلزمات مدرسية',
            'مستلزمات مكتبية',
        ],
        'معدات و مستلزمات صناعية' => [
            'معدات مصانع',
            'معدات زراعية',
            'معدات بناء',
            'مولدات كهرباء',
        ],
        'أشياء متنوعة' => [
            'مقتنيات شخصية',
            'تحف و أنتيكات',
            'أدوات متنوعة',
            'منتجات غير مصنفة',
        ],
    ];

    public function run(): void
    {
        foreach (self::TREE as $parentName => $children) {
            $parent = $this->upsertCategory($parentName, null);

            foreach ($children as $childName) {
                $this->upsertCategory($childName, $parent->getKey());
            }
        }
    }

    private function upsertCategory(string $rawName, ?int $parentId): Category
    {
        $name = TaxonomyNormalizer::clean($rawName);
        $normalized = TaxonomyNormalizer::normalize($name);

        $existing = Category::query()
            ->where('normalized_name', $normalized)
            ->when($parentId === null, fn ($q) => $q->whereNull('parent_id'))
            ->when($parentId !== null, fn ($q) => $q->where('parent_id', $parentId))
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $category = new Category;
        $category->parent_id = $parentId;
        $category->name = $name;
        $category->normalized_name = $normalized;
        $category->slug = Slug::unique($name, 'category');
        $category->is_active = true;
        $category->save();

        return $category;
    }
}
