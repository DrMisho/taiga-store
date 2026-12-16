<?php

namespace Tests\Feature\Api;

use Tests\Concerns\BuildsMarketplace;
use Tests\Concerns\UsesCommittedData;
use Tests\TestCase;

/**
 * Keyword search runs on a FULLTEXT index, which only sees committed rows,
 * so these tests commit their data instead of wrapping it in a transaction.
 */
class ProductSearchApiTest extends TestCase
{
    use BuildsMarketplace;
    use UsesCommittedData;

    /**
     * @return list<string>
     */
    private function search(string $term): array
    {
        return $this->getJson(route('api.products.index', ['q' => $term]))
            ->assertOk()
            ->json('data.*.title');
    }

    /** CAT-005 */
    public function test_search_matches_every_word_as_a_prefix_in_title_or_description(): void
    {
        $store = $this->merchantStore();
        $this->productIn($store, ['title' => 'قهوة عربية فاخرة', 'short_description' => 'محمصة طازجة']);
        $this->productIn($store, ['title' => 'شاي أخضر', 'short_description' => 'يقدم مع قهوة الصباح']);
        $this->productIn($store, ['title' => 'Wireless Headphones', 'short_description' => 'Noise cancelling']);

        $this->assertEqualsCanonicalizing(['قهوة عربية فاخرة', 'شاي أخضر'], $this->search('قهوة'));
        $this->assertSame(['قهوة عربية فاخرة'], $this->search('قهو عرب'));
        $this->assertSame(['قهوة عربية فاخرة'], $this->search('محمصة'));
        $this->assertSame(['Wireless Headphones'], $this->search('headph'));
        $this->assertSame([], $this->search('قهوة headphones'));
        $this->assertSame([], $this->search('غير موجود'));
    }

    public function test_very_short_words_fall_back_to_a_title_prefix_lookup(): void
    {
        $store = $this->merchantStore();
        $this->productIn($store, ['title' => 'تي شيرت قطني']);
        $this->productIn($store, ['title' => 'قميص تي']);

        $this->assertSame(['تي شيرت قطني'], $this->search('تي'));
    }

    public function test_search_operators_typed_by_the_buyer_are_treated_as_plain_text(): void
    {
        $store = $this->merchantStore();
        $this->productIn($store, ['title' => 'قهوة عربية فاخرة']);
        $this->productIn($store, ['title' => 'شاي أخضر']);

        $this->assertSame(['قهوة عربية فاخرة'], $this->search('+قهوة -عربية* "فاخرة" @4 ~()<>'));
        $this->assertEqualsCanonicalizing(['قهوة عربية فاخرة', 'شاي أخضر'], $this->search('%_*+-'));
    }

    public function test_search_never_reveals_products_buyers_may_not_see(): void
    {
        config()->set('marketplace.subscriptions_enabled', true);

        $this->productIn($this->merchantStore(), ['title' => 'قهوة ظاهرة']);
        $this->productIn($this->merchantStore('suspended'), ['title' => 'قهوة متجر موقوف']);
        $this->productIn($this->merchantStore('expired'), ['title' => 'قهوة متجر منتهي']);
        $this->productIn($this->merchantStore(), ['title' => 'قهوة مخفية', 'status' => 'inactive']);

        $this->assertSame(['قهوة ظاهرة'], $this->search('قهوة'));
    }
}
