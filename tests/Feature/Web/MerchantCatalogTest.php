<?php

namespace Tests\Feature\Web;

use App\Enums\ProductCurrency;
use App\Enums\ProductStatus;
use App\Models\Category;
use App\Models\Product;
use App\Models\PromotionBanner;
use App\Models\Tag;
use App\Services\ExchangeRateService;
use App\Support\ProductSpecifications;
use Database\Factories\PlaceholderImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MerchantCatalogTest extends TestCase
{
    use RefreshDatabase;

    /** PROD-001 */
    public function test_a_merchant_creates_a_product_with_images_specifications_and_tags(): void
    {
        $store = $this->actingAsMerchant();
        $other = $this->merchantStore();
        $existingTag = Tag::factory()->withName('رياضة')->create();

        $this->get('/merchant/products/create')->assertOk();

        $this->post('/merchant/products', $this->productForm([
            'price' => '120000.50',
            'sku' => 'SHOE-001',
            'tags' => 'رياضة، جديد , ريـاضة',
            'specifications' => [
                ['preset' => 'اللون', 'custom_name' => '', 'value' => 'أسود'],
                ['preset' => ProductSpecifications::CUSTOM_OPTION, 'custom_name' => 'ملاحظة خاصة', 'value' => 'إصدار محدود'],
                ['preset' => '', 'custom_name' => '', 'value' => ''],
            ],
            'gallery' => [PlaceholderImage::upload('a.png'), PlaceholderImage::upload('b.png')],
            // The store is never taken from the form.
            'store_id' => $other->id,
        ]))->assertRedirect(route('merchant.products.index'))->assertSessionHas('success');

        $product = Product::query()->with(['tags', 'images'])->sole();

        $this->assertSame($store->id, $product->store_id);
        $this->assertSame('120000.50', $product->price);
        $this->assertSame(ProductCurrency::Syp, $product->currency);
        $this->assertSame('120000.50', $product->effective_price);
        $this->assertSame([
            ['name' => 'اللون', 'value' => 'أسود'],
            ['name' => 'ملاحظة خاصة', 'value' => 'إصدار محدود'],
        ], $product->specifications);
        $this->assertCount(2, $product->images);
        Storage::disk('public')->assertExists($product->main_image_path);
        $this->assertStringStartsWith("stores/{$store->id}/products/", $product->main_image_path);

        // "رياضة" and "ريـاضة" (tatweel) are the same tag; the existing one is reused.
        $this->assertEqualsCanonicalizing(['رياضة', 'جديد'], $product->tags->pluck('name')->all());
        $this->assertTrue($product->tags->contains($existingTag));
        $this->assertSame(2, Tag::query()->count());

        $this->get('/merchant/products')->assertOk()->assertSee($product->title);
        $this->get('/merchant/products?q=SHOE')->assertOk()->assertSee($product->title);
        $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.price', '120000.50')
            ->assertJsonPath('data.effective_price', '120000.50')
            ->assertJsonPath('data.currency', 'SYP')
            ->assertJsonMissingPath('data.sale_price');
    }

    public function test_a_merchant_can_price_a_product_in_usd_and_buyers_see_the_converted_syp_price(): void
    {
        $this->actingAsMerchant();

        $this->get('/merchant/products/create')
            ->assertOk()
            ->assertSee('السعر بالدولار الأمريكي (USD)')
            ->assertSee('سعر الصرف اليوم: 1$ = 150 ل.س');

        $this->post('/merchant/products', $this->productForm([
            'price' => '100.50',
            'is_usd' => '1',
        ]))->assertRedirect(route('merchant.products.index'))->assertSessionHas('success');

        $product = Product::query()->sole();

        $this->assertSame('100.50', $product->price);
        $this->assertSame(ProductCurrency::Usd, $product->currency);
        $this->assertSame('15075.00', $product->effective_price);

        // Merchant list and edit form show USD alongside the SYP conversion preview.
        $this->get('/merchant/products')->assertOk()->assertSee('100.50 USD')->assertSee('15,075 SYP');
        $this->get("/merchant/products/{$product->id}/edit")
            ->assertOk()
            ->assertSee('السعر بالليرة السورية: 15,075 ل.س')
            ->assertSee('سعر الصرف اليوم: 1$ = 150 ل.س');

        // Buyers always receive the SYP price.
        $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.price', '15075.00')
            ->assertJsonPath('data.effective_price', '15075.00')
            ->assertJsonPath('data.currency', 'SYP');

        // Updating the unified rate (e.g. via cronjob) updates buyer prices and stored SYP column.
        app(ExchangeRateService::class)->updateUsdToSypRate('200');

        $this->assertSame('20100.00', $product->refresh()->getRawOriginal('effective_price'));
        $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.price', '20100.00')
            ->assertJsonPath('data.effective_price', '20100.00');
    }

    /** PROD-002 */
    public function test_a_merchant_updates_a_product_and_replaced_files_are_removed(): void
    {
        $store = $this->actingAsMerchant();
        $this->post('/merchant/products', $this->productForm(['gallery' => [PlaceholderImage::upload('a.png'), PlaceholderImage::upload('b.png')]]));

        $product = Product::query()->with('images')->sole();
        $oldMain = $product->main_image_path;
        $removed = $product->images->first();

        $this->get("/merchant/products/{$product->id}/edit")->assertOk()->assertSee($product->title);

        $this->put("/merchant/products/{$product->id}", $this->productForm([
            'title' => 'حذاء جلدي كلاسيكي',
            'status' => 'inactive',
            'category_id' => $product->category_id,
            'main_image' => PlaceholderImage::upload('new.png'),
            'remove_images' => [$removed->id],
            'tags' => '',
        ]))->assertRedirect(route('merchant.products.edit', $product))->assertSessionHas('success');

        $product->refresh();

        $this->assertSame('حذاء جلدي كلاسيكي', $product->title);
        $this->assertSame(ProductStatus::Inactive, $product->status);
        $this->assertSame($store->id, $product->store_id);
        $this->assertNotSame($oldMain, $product->main_image_path);
        $this->assertSame(1, $product->images()->count());
        Storage::disk('public')->assertMissing($oldMain);
        Storage::disk('public')->assertMissing($removed->path);
        Storage::disk('public')->assertExists($product->main_image_path);

        // An inactive product is hidden from buyers.
        $this->getJson("/api/v1/products/{$product->id}")->assertNotFound();

        // Without a new main image the current one is kept.
        $this->put("/merchant/products/{$product->id}", $this->productForm(['category_id' => $product->category_id, 'main_image' => null]))
            ->assertSessionHasNoErrors();
        $this->assertSame($product->main_image_path, $product->refresh()->main_image_path);
    }

    /** PROD-003 */
    public function test_a_merchant_cannot_see_or_change_another_stores_product(): void
    {
        $this->actingAsMerchant();
        $foreign = $this->productIn($this->merchantStore(), ['title' => 'منتج متجر آخر']);

        $this->get('/merchant/products')->assertOk()->assertDontSee('منتج متجر آخر');
        $this->get("/merchant/products/{$foreign->id}/edit")->assertForbidden();
        $this->put("/merchant/products/{$foreign->id}", $this->productForm(['title' => 'تم الاختراق']))->assertForbidden();
        $this->delete("/merchant/products/{$foreign->id}")->assertForbidden();

        $this->assertSame('منتج متجر آخر', $foreign->refresh()->title);
        $this->assertNull($foreign->deleted_at);
    }

    /** PROD-004 */
    public function test_product_rules_are_enforced(): void
    {
        $store = $this->actingAsMerchant();
        $inactiveCategory = Category::factory()->inactive()->create();

        $this->post('/merchant/products', $this->productForm(['currency' => 'EUR']))->assertSessionHasErrors('currency');
        $this->post('/merchant/products', $this->productForm(['price' => '999999999', 'is_usd' => '1']))->assertSessionHasErrors('price');
        $this->post('/merchant/products', $this->productForm(['price' => '0']))->assertSessionHasErrors('price');
        $this->post('/merchant/products', $this->productForm(['price' => '12.345']))->assertSessionHasErrors('price');
        $this->post('/merchant/products', $this->productForm(['specifications' => [['preset' => ProductSpecifications::CUSTOM_OPTION, 'custom_name' => '', 'value' => 'قيمة بدون اسم']]]))
            ->assertSessionHasErrors('specifications.0.name');
        $this->post('/merchant/products', $this->productForm(['category_id' => $inactiveCategory->id]))->assertSessionHasErrors('category_id');
        $this->post('/merchant/products', $this->productForm(['main_image' => null]))->assertSessionHasErrors('main_image');
        $this->post('/merchant/products', $this->productForm(['type' => 'service']))->assertSessionHasErrors('type');
        $this->post('/merchant/products', $this->productForm(['tags' => implode(',', array_map(fn (int $i): string => "وسم {$i}", range(1, 11)))]))
            ->assertSessionHasErrors('tag_names');

        $this->assertSame(0, Product::query()->count());

        // A SKU is unique inside one store, and free again in another.
        $this->post('/merchant/products', $this->productForm(['sku' => 'A-1']))->assertSessionHas('success');
        $this->post('/merchant/products', $this->productForm(['sku' => 'A-1']))->assertSessionHas('error');
        $this->assertSame(1, $store->products()->count());

        $this->actingAsMerchant();
        $this->post('/merchant/products', $this->productForm(['sku' => 'A-1']))->assertSessionHas('success');
    }

    /** UPLOAD-001 */
    public function test_only_real_images_within_the_limits_are_accepted(): void
    {
        $this->actingAsMerchant();

        $disguisedScript = UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo shell_exec($_GET["c"]);');
        $svg = UploadedFile::fake()->createWithContent('vector.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $tooLarge = UploadedFile::fake()->createWithContent('big.png', PlaceholderImage::png().str_repeat('0', 5200 * 1024));
        $tooWide = PlaceholderImage::upload('wide.png', 6100, 10);

        foreach ([$disguisedScript, $svg, $tooLarge, $tooWide] as $file) {
            $this->post('/merchant/products', $this->productForm(['main_image' => $file]))->assertSessionHasErrors('main_image');
        }

        $this->post('/merchant/products', $this->productForm(['gallery' => [$disguisedScript]]))->assertSessionHasErrors('gallery.0');

        $this->assertSame(0, Product::query()->count());
        $this->assertSame([], Storage::disk('public')->allFiles());

        // Stored names are generated: the client's file name is never used.
        $this->post('/merchant/products', $this->productForm(['main_image' => PlaceholderImage::upload('../../evil name.png')]))->assertSessionHas('success');
        $path = Product::query()->sole()->main_image_path;
        $this->assertMatchesRegularExpression('#^stores/\d+/products/[A-Za-z0-9]{40}\.png$#', $path);
    }

    /** PROD-005 */
    public function test_an_expired_store_cannot_change_its_catalogue_but_keeps_read_access(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        $store = $this->actingAsMerchant($this->merchantStore('expired'));
        $product = $this->productIn($store);

        $this->get('/merchant')->assertOk()->assertSee('انتهى اشتراك المتجر');
        $this->get('/merchant/products')->assertOk()->assertSee($product->title);
        $this->get('/merchant/orders')->assertOk();

        $this->post('/merchant/products', $this->productForm())->assertSessionHas('error');
        $this->put("/merchant/products/{$product->id}", $this->productForm(['title' => 'عنوان آخر', 'main_image' => null]))->assertSessionHas('error');
        $this->delete("/merchant/products/{$product->id}")->assertSessionHas('error');
        $this->post('/merchant/taxonomies/categories', ['name' => 'تصنيف جديد'])->assertSessionHas('error');

        $this->assertSame(1, Product::query()->count());
        $this->assertNotSame('عنوان آخر', $product->refresh()->title);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    /** CAT-001, CAT-002, CAT-003 */
    public function test_taxonomies_are_global_and_deduplicated_by_normalized_name(): void
    {
        $this->actingAsMerchant();

        $this->post('/merchant/taxonomies/categories', ['name' => 'أحذية'])->assertSessionHas('success');
        $this->post('/merchant/taxonomies/categories', ['name' => '  احذية  '])->assertSessionHas('status');
        $this->post('/merchant/taxonomies/tags', ['name' => 'Summer Sale'])->assertSessionHas('success');
        $this->post('/merchant/taxonomies/tags', ['name' => 'summer   sale'])->assertSessionHas('status');
        $this->post('/merchant/taxonomies/tags', ['name' => 'x'])->assertSessionHasErrors('name');

        $this->assertSame(1, Category::query()->count());
        $this->assertSame(1, Tag::query()->count());

        // Another merchant sees and uses the very same entries.
        $this->actingAsMerchant();
        $this->get('/merchant/taxonomies/categories')->assertOk()->assertSee('أحذية');
        $this->get('/merchant/taxonomies/tags?q=Sum')->assertOk()->assertSee('Summer Sale');
        $this->get('/merchant/taxonomies/brands')->assertNotFound();

        // Merchants can add, never rename or deactivate.
        $category = Category::query()->sole();
        $this->put("/admin/taxonomies/categories/{$category->id}", ['name' => 'اسم آخر'])->assertForbidden();
        $this->post("/admin/taxonomies/categories/{$category->id}/toggle")->assertForbidden();
        $this->assertSame('أحذية', $category->refresh()->name);
    }

    /** CAT-004 */
    public function test_an_administrator_renames_and_deactivates_taxonomies(): void
    {
        $category = Category::factory()->withName('أحذية')->create();
        $taken = Category::factory()->withName('ملابس')->create();
        $store = $this->merchantStore();
        $product = $this->productIn($store, ['category_id' => $category->id]);
        $admin = $this->actingAsAdmin();

        $this->get('/admin/taxonomies/categories')->assertOk()->assertSee('أحذية');

        $this->put("/admin/taxonomies/categories/{$category->id}", ['name' => 'ملابس'])->assertSessionHas('error');
        $this->put("/admin/taxonomies/categories/{$category->id}", ['name' => 'أحذية رجالية'])->assertSessionHas('success');
        $this->assertSame('أحذية رجالية', $category->refresh()->name);
        $this->assertSame('ملابس', $taken->refresh()->name);

        // A category that still classifies an available product stays active (BR-024).
        $this->post("/admin/taxonomies/categories/{$category->id}/toggle")->assertSessionHas('error');
        $this->assertTrue($category->refresh()->is_active);

        $product->forceFill(['status' => ProductStatus::Inactive])->save();
        $this->post("/admin/taxonomies/categories/{$category->id}/toggle")->assertSessionHas('success');
        $this->assertFalse($category->refresh()->is_active);
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => $admin->id, 'entity_id' => $category->id]);

        // Existing products keep it; it is no longer offered or accepted for new ones.
        $this->assertSame($category->id, $product->refresh()->category_id);
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonMissing(['id' => $category->id]);

        $this->actingAsMerchant($store);
        $this->get('/merchant/taxonomies/categories')->assertOk()->assertDontSee('أحذية رجالية');
        $this->post('/merchant/products', $this->productForm(['category_id' => $category->id]))->assertSessionHasErrors('category_id');

        $this->actingAs($admin);
        $this->post("/admin/taxonomies/categories/{$category->id}/toggle")->assertSessionHas('success');
        $this->assertTrue($category->refresh()->is_active);
    }

    /** BAN-001, BAN-002, BAN-003 */
    public function test_a_store_has_at_most_three_active_banners_for_its_own_products(): void
    {
        $store = $this->actingAsMerchant();
        $product = $this->productIn($store);
        $foreignProduct = $this->productIn($this->merchantStore());
        $banner = fn (array $overrides = []): array => ['product_id' => $product->id, 'image' => PlaceholderImage::upload('banner.png', 1200, 500), 'is_active' => '1', ...$overrides];

        $this->get('/merchant/banners')->assertOk();

        foreach (range(1, 3) as $ignored) {
            $this->post('/merchant/banners', $banner())->assertSessionHas('success');
        }

        // The fourth active banner is refused; an inactive one is fine.
        $this->post('/merchant/banners', $banner())->assertSessionHas('error');
        $this->post('/merchant/banners', $banner(['is_active' => '0']))->assertSessionHas('success');
        $this->assertSame(3, $store->banners()->where('is_active', true)->count());
        $this->assertSame(4, $store->banners()->count());

        // Activating the fourth is refused until another one is switched off.
        $inactive = $store->banners()->where('is_active', false)->sole();
        $this->put("/merchant/banners/{$inactive->id}")->assertSessionHas('error');
        $this->put('/merchant/banners/'.$store->banners()->where('is_active', true)->value('id'))->assertSessionHas('success');
        $this->put("/merchant/banners/{$inactive->id}")->assertSessionHas('success');
        $this->assertSame(3, $store->banners()->where('is_active', true)->count());

        // A banner can only promote the store's own product.
        $this->post('/merchant/banners', $banner(['product_id' => $foreignProduct->id, 'is_active' => '0']))->assertSessionHas('error');
        $this->post('/merchant/banners', $banner(['image' => UploadedFile::fake()->create('doc.pdf', 10)]))->assertSessionHasErrors('image');
        $this->assertSame(4, PromotionBanner::query()->count());

        $this->getJson('/api/v1/banners')->assertOk()->assertJsonCount(3, 'data');
        $this->get('/merchant/banners')->assertOk();
    }

    /** BAN-004 */
    public function test_a_banner_disabled_by_the_administration_cannot_be_switched_back_on_by_the_merchant(): void
    {
        $store = $this->merchantStore();
        $banner = PromotionBanner::factory()->forProduct($this->productIn($store))->create();
        $foreignBanner = PromotionBanner::factory()->forProduct($this->productIn($this->merchantStore()))->create();
        $admin = $this->actingAsAdmin();

        $this->get('/admin/banners')->assertOk()->assertSee($store->name);
        $this->post("/admin/banners/{$banner->id}/disable")->assertSessionHas('success');

        $this->assertFalse($banner->refresh()->is_active);
        $this->assertTrue($banner->disabled_by_admin);
        $this->assertDatabaseHas('admin_audit_logs', ['actor_user_id' => $admin->id, 'entity_id' => $banner->id]);
        $this->getJson('/api/v1/banners')->assertOk()->assertJsonMissing(['id' => $banner->id]);

        $this->actingAsMerchant($store);
        $this->put("/merchant/banners/{$banner->id}")->assertSessionHas('error');
        $this->assertFalse($banner->refresh()->is_active);

        // Another store's banner is out of reach altogether.
        $this->put("/merchant/banners/{$foreignBanner->id}")->assertForbidden();
        $this->delete("/merchant/banners/{$foreignBanner->id}")->assertForbidden();
        $this->post("/admin/banners/{$banner->id}/allow")->assertForbidden();

        $this->actingAs($admin);
        $this->post("/admin/banners/{$banner->id}/allow")->assertSessionHas('success');

        $this->actingAsMerchant($store);
        $this->put("/merchant/banners/{$banner->id}")->assertSessionHas('success');
        $this->assertTrue($banner->refresh()->is_active);

        $this->delete("/merchant/banners/{$banner->id}")->assertSessionHas('success');
        $this->assertModelMissing($banner);
        $this->assertModelExists($foreignBanner);
    }

    public function test_deleting_a_product_removes_its_banners_and_keeps_past_orders_readable(): void
    {
        $store = $this->actingAsMerchant();
        $product = $this->productIn($store, ['sku' => 'KEEP-1', 'title' => 'ساعة يد']);
        PromotionBanner::factory()->forProduct($product)->create();
        $order = $this->placeOrder($this->buyer(), [$product->id => 2])->storeOrders->first();

        $this->delete("/merchant/products/{$product->id}")->assertRedirect(route('merchant.products.index'))->assertSessionHas('success');

        $this->assertSoftDeleted($product);
        $this->assertSame(0, PromotionBanner::query()->count());
        $this->getJson("/api/v1/products/{$product->id}")->assertNotFound();
        $this->get("/merchant/products/{$product->id}/edit")->assertNotFound();

        // The order keeps its own snapshot of the product.
        $this->get("/merchant/orders/{$order->id}")->assertOk()->assertSee('ساعة يد');

        // The SKU is free to be used again.
        $this->post('/merchant/products', $this->productForm(['sku' => 'KEEP-1']))->assertSessionHas('success');
    }
}
