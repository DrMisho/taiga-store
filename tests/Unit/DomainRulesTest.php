<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use App\Support\Money;
use App\Support\ProductSpecifications;
use App\Support\TaxonomyNormalizer;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Pure rules with no database: decimal arithmetic, taxonomy normalisation and
 * the order state machine (docs/11-TEST-PLAN.md, "Unit Tests").
 */
class DomainRulesTest extends TestCase
{
    public function test_money_is_computed_exactly_without_floats(): void
    {
        $this->assertSame('0.30', Money::sum(['0.10', '0.20']));
        $this->assertSame('36000.00', Money::multiply('12000.00', 3));
        $this->assertSame('989999999999.01', Money::multiply('9999999999.99', 99));
        $this->assertSame('12000.00', Money::normalize('12000'));
        $this->assertSame('12000.50', Money::normalize('12000.5'));
        $this->assertTrue(Money::equals('12000', '12000.00'));
        $this->assertFalse(Money::equals('12000.01', '12000.00'));
    }

    public function test_money_rejects_anything_that_is_not_a_plain_decimal(): void
    {
        foreach (['-1', '1.234', '1e3', 'abc', '', ' ', '12,000', '99999999999.00', 12.5, null, []] as $invalid) {
            $this->assertFalse(Money::isValid($invalid), var_export($invalid, true).' must be invalid');
        }

        $this->assertTrue(Money::isValid('9999999999.99'));

        $this->expectException(InvalidArgumentException::class);
        Money::toMinor('1.234');
    }

    public function test_money_is_formatted_for_display(): void
    {
        $this->assertSame('12,500 SYP', Money::format('12500.00', 'SYP'));
        $this->assertSame('1,250,000.50 SYP', Money::format('1250000.50', 'SYP'));
        $this->assertSame('—', Money::format(null, 'SYP'));
    }

    public function test_money_converts_currencies_exactly_without_floats(): void
    {
        $this->assertSame('1500.00', Money::convert('10', '150'));
        $this->assertSame('225.75', Money::convert('1.50', '150.50'));
        $this->assertSame('49.68', Money::convert('0.33', '150.55'));
        $this->assertSame('49.69', Money::convert('0.33', '150.57'));
        $this->assertTrue(Money::canConvertToPrice('1000', '150'));
        $this->assertFalse(Money::canConvertToPrice('999999999', '150'));
    }

    public function test_product_specifications_cover_major_store_domains(): void
    {
        $groups = ProductSpecifications::grouped();

        $this->assertGreaterThanOrEqual(8, count($groups));
        $this->assertTrue(ProductSpecifications::isPreset('اللون'));
        $this->assertTrue(ProductSpecifications::isPreset('كرت الشاشة (GPU)'));
        $this->assertTrue(ProductSpecifications::isPreset('المنصة المتوافقة'));
        $this->assertTrue(ProductSpecifications::isPreset('حجم الإطارات / العجلات'));
        $this->assertFalse(ProductSpecifications::isPreset('مواصفة غير موجودة إطلاقًا'));
    }

    #[DataProvider('equivalentTaxonomyNames')]
    public function test_equivalent_taxonomy_names_normalise_to_the_same_value(string $first, string $second): void
    {
        $this->assertSame(TaxonomyNormalizer::normalize($first), TaxonomyNormalizer::normalize($second));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function equivalentTaxonomyNames(): array
    {
        return [
            'case' => ['Electronics', 'ELECTRONICS'],
            'outer and repeated spaces' => ['  هواتف   ذكية ', 'هواتف ذكية'],
            'hamza forms' => ['إلكترونيات', 'الكترونيات'],
            'alef maqsura' => ['مقهى', 'مقهي'],
            'diacritics' => ['عُطُور', 'عطور'],
            'tatweel' => ['عطـــور', 'عطور'],
        ];
    }

    public function test_different_taxonomy_names_stay_different(): void
    {
        $this->assertNotSame(TaxonomyNormalizer::normalize('هواتف'), TaxonomyNormalizer::normalize('حواسيب'));
        $this->assertSame('هواتف ذكية', TaxonomyNormalizer::clean("  هواتف \t ذكية  "));
    }

    public function test_order_status_graph_allows_only_the_documented_transitions(): void
    {
        $allowed = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['processing', 'cancelled'],
            'processing' => ['completed'],
            'completed' => [],
            'cancelled' => [],
        ];

        foreach (OrderStatus::cases() as $from) {
            foreach (OrderStatus::cases() as $to) {
                $this->assertSame(
                    in_array($to->value, $allowed[$from->value], true),
                    $from->canTransitionTo($to),
                    "{$from->value} -> {$to->value}",
                );
            }
        }

        $this->assertTrue(OrderStatus::Completed->isFinal());
        $this->assertTrue(OrderStatus::Cancelled->isFinal());
        $this->assertFalse(OrderStatus::Pending->isFinal());
    }
}
