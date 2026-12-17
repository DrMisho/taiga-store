<?php

namespace Tests\Feature\Api;

use App\Enums\ProductCurrency;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\ProductImage;
use App\Models\PromotionBanner;
use App\Models\Tag;
use App\Services\CatalogService;
use App\Services\StoreService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogApiTest extends TestCase
{
    use RefreshDatabase;

    /** PROD-001, API-001 */
    public function test_active_product_is_public_with_string_prices_and_no_personal_data(): void
    {
        $store = $this->merchantStore();
        $product = $this->productIn($store, ['title' => 'سماعة لاسلكية', 'price' => '20000.00', 'specifications' => [['name' => 'اللون', 'value' => 'أسود']]]);
        $product->tags()->attach($tag = Tag::factory()->create());
        ProductImage::query()->forceCreate(['product_id' => $product->id, 'path' => 'stores/1/products/a.png', 'sort_order' => 1]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.price', '20000.00')
            ->assertJsonPath('data.0.effective_price', '20000.00')
            ->assertJsonPath('data.0.currency', 'SYP')
            ->assertJsonMissingPath('data.0.sale_price')
            ->assertJsonPath('data.0.is_available', true)
            ->assertJsonPath('data.0.store.id', $store->id)
            ->assertJsonMissingPath('data.0.description')
            ->assertJsonStructure(['data', 'links', 'meta']);

        $detail = $this->getJson("/api/v1/products/{$product->id}")
            ->assertOk()
            ->assertJsonPath('data.specifications.0.value', 'أسود')
            ->assertJsonPath('data.tags.0.id', $tag->id)
            ->assertJsonCount(1, 'data.gallery_urls')
            ->assertJsonPath('data.store.phone', $store->phone);

        // Nothing about the owner account or any buyer leaks into public responses.
        $owner = $store->owner;
        foreach ([$owner->email, $owner->phone, 'owner_user_id', 'password'] as $private) {
            $this->assertStringNotContainsString($private, $detail->getContent());
        }
    }

    /** BR-010, STORE-007, STORE-008 */
    public function test_products_of_hidden_stores_inactive_products_and_inactive_categories_are_not_public(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        $visible = $this->productIn($this->merchantStore());
        $hidden = [
            'expired store' => $this->productIn($this->merchantStore('expired')),
            'suspended store' => $this->productIn($this->merchantStore('suspended')),
            'inactive product' => $this->productIn($this->merchantStore(), ['status' => 'inactive']),
            'inactive category' => $this->productIn($this->merchantStore(), ['category_id' => Category::factory()->inactive()->create()->id]),
        ];
        $deleted = $this->productIn($this->merchantStore());
        $deleted->delete();

        $this->getJson('/api/v1/products')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $visible->id);

        foreach ([...$hidden, 'deleted product' => $deleted] as $product) {
            $this->getJson("/api/v1/products/{$product->id}")->assertNotFound()->assertJsonPath('code', 'NOT_FOUND');
        }

        $this->getJson("/api/v1/stores/{$hidden['expired store']->store_id}")->assertNotFound();
        $this->getJson("/api/v1/stores/{$hidden['suspended store']->store_id}/products")->assertNotFound();
        $this->getJson('/api/v1/stores')->assertOk()->assertJsonCount(4, 'data');
    }

    public function test_a_store_disappears_the_moment_it_is_suspended_and_returns_when_reactivated(): void
    {
        $store = $this->merchantStore();
        $this->productIn($store);
        $admin = $this->admin();

        app(StoreService::class)->suspend($store, $admin, 'مخالفة');
        $this->getJson('/api/v1/products')->assertJsonCount(0, 'data');
        $this->assertDatabaseHas('admin_audit_logs', ['action' => 'store.suspended', 'entity_id' => $store->id, 'actor_user_id' => $admin->id]);

        app(StoreService::class)->reactivate($store, $admin);
        $this->getJson('/api/v1/products')->assertJsonCount(1, 'data');
    }

    public function test_products_can_be_filtered_and_sorted(): void
    {
        $damascus = Governorate::factory()->create();
        $aleppo = Governorate::factory()->create();
        $storeA = $this->merchantStore();
        $storeA->update(['governorate_id' => $damascus->id]);
        $storeB = $this->merchantStore();
        $storeB->update(['governorate_id' => $aleppo->id]);

        $phones = Category::factory()->create();
        $books = Category::factory()->create();
        $tag = Tag::factory()->create();

        $cheap = $this->productIn($storeA, ['category_id' => $phones->id, 'price' => '1000.00']);
        // $4 USD at the default 150 SYP/USD rate = 600.00 SYP (the lowest SYP price).
        $usdDigital = $this->productIn($storeA, ['category_id' => $books->id, 'price' => '4.00', 'currency' => ProductCurrency::Usd, 'type' => 'digital']);
        $costly = $this->productIn($storeB, ['category_id' => $phones->id, 'price' => '5000.00']);
        $costly->tags()->attach($tag);

        $ids = fn (string $query): array => $this->getJson("/api/v1/products?{$query}")->assertOk()->json('data.*.id');

        $this->assertEqualsCanonicalizing([$cheap->id, $costly->id], $ids("category_id={$phones->id}"));
        $this->assertSame([$costly->id], $ids("tag_id={$tag->id}"));
        $this->assertSame([$costly->id], $ids("governorate_id={$aleppo->id}"));
        $this->assertSame([$usdDigital->id], $ids('type=digital'));
        $this->assertSame([$usdDigital->id, $cheap->id, $costly->id], $ids('sort=price_asc'));
        $this->assertSame([$costly->id, $cheap->id, $usdDigital->id], $ids('sort=price_desc'));
        $this->assertSame([$costly->id, $usdDigital->id, $cheap->id], $ids('sort=newest'));
        $this->assertSame([$costly->id], $this->getJson("/api/v1/stores/{$storeB->id}/products")->json('data.*.id'));

        $this->getJson("/api/v1/products/{$usdDigital->id}")
            ->assertOk()
            ->assertJsonPath('data.price', '600.00')
            ->assertJsonPath('data.effective_price', '600.00')
            ->assertJsonPath('data.currency', 'SYP');

        $this->getJson('/api/v1/products?sort=drop+table')->assertStatus(422);
        $this->getJson('/api/v1/products?per_page=51')->assertStatus(422);
        $this->getJson('/api/v1/products?page=501')->assertStatus(422);
        $this->getJson('/api/v1/products?per_page=2')->assertJsonCount(2, 'data')->assertJsonPath('meta.per_page', 2);
    }

    /**
     * Guards the query shape that keeps listings fast on large tables: the
     * database must start from `products` (STRAIGHT_JOIN) and every ORDER BY
     * must run in one direction so an index can deliver it.
     */
    public function test_listing_queries_start_from_products_and_sort_in_one_direction(): void
    {
        $catalog = app(CatalogService::class);

        $newest = $catalog->products(['category_id' => 1, 'governorate_id' => 2])->toSql();
        $this->assertStringContainsString('from `products` straight_join `stores`', $newest);
        $this->assertStringContainsString('straight_join `categories`', $newest);
        $this->assertStringNotContainsString('exists (', $newest);
        $this->assertStringEndsWith('order by `products`.`id` desc', $newest);

        $this->assertStringEndsWith(
            'order by `products`.`effective_price` asc, `products`.`id` asc',
            $catalog->products(['sort' => CatalogService::SORT_PRICE_ASC])->toSql(),
        );
        $this->assertStringEndsWith(
            'order by `products`.`effective_price` desc, `products`.`id` desc',
            $catalog->products(['sort' => CatalogService::SORT_PRICE_DESC])->toSql(),
        );
    }

    public function test_reference_lists_and_public_settings(): void
    {
        Governorate::factory()->create(['name_ar' => 'دمشق']);
        Governorate::factory()->create(['is_active' => false]);
        $category = Category::factory()->create();
        Category::factory()->inactive()->create();
        Tag::factory()->create();
        app(Settings::class)->set(Settings::SUPPORT_PHONE, '+963911000000');

        $this->getJson('/api/v1/governorates')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name_ar', 'دمشق');
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $category->id);
        $this->getJson('/api/v1/tags')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/settings/public')->assertOk()->assertExactJson(['data' => [
            'marketplace_name' => config('marketplace.name'),
            'support_phone' => '+963911000000',
            'currency' => 'SYP',
        ]]);
    }

    /** BAN-001, BAN-004 */
    public function test_home_shows_only_eligible_banners(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        $product = $this->productIn($this->merchantStore());
        $shown = PromotionBanner::factory()->forProduct($product)->create();
        PromotionBanner::factory()->forProduct($product)->create(['is_active' => false]);
        PromotionBanner::factory()->forProduct($product)->create(['disabled_by_admin' => true, 'is_active' => false]);
        PromotionBanner::factory()->forProduct($this->productIn($this->merchantStore('expired')))->create();

        $this->getJson('/api/v1/home')
            ->assertOk()
            ->assertJsonCount(1, 'data.banners')
            ->assertJsonPath('data.banners.0.id', $shown->id)
            ->assertJsonPath('data.banners.0.product.id', $product->id)
            ->assertJsonCount(1, 'data.latest_products')
            ->assertJsonStructure(['data' => ['categories']]);

        $this->getJson('/api/v1/banners')->assertOk()->assertJsonCount(1, 'data');
    }
}
