<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressRetailPriceCalculator;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelExpressSupplierPrice;
use App\Yoowii\Pricing\Domain\Print\PrintPricingPolicy;
use PHPUnit\Framework\TestCase;

final class LabelExpressRetailPriceCalculatorTest extends TestCase
{
    public function testEveryOfferReceivesTheServerPricingPolicyAndTemporarilyExposesCosts(): void
    {
        $result = (new LabelExpressRetailPriceCalculator())->calculate(1500, [
            new LabelExpressSupplierPrice(3000, 11181, 'EUR'),
            new LabelExpressSupplierPrice(1500, 8075, 'EUR'),
        ], new PrintPricingPolicy('test', 2500, 0, 200));

        self::assertSame([
            'currency' => 'EUR',
            'selected_quantity' => 1500,
            'offers' => [
                ['quantity' => 1500, 'total' => 10294, 'from' => 8075],
                ['quantity' => 3000, 'total' => 14177, 'from' => 11181],
            ],
        ], $result);
    }

    public function testSheetCountsBelongToTheSelectedQuantity(): void
    {
        $result = (new LabelExpressRetailPriceCalculator())->calculate(500, [
            new LabelExpressSupplierPrice(1000, 2000, 'EUR', 15, 67),
            new LabelExpressSupplierPrice(500, 1000, 'EUR', 15, 34),
        ], new PrintPricingPolicy('test', 0, 0));

        self::assertSame(['labels_per_sheet' => 15, 'sheet_count' => 34], $result['sheet_details'] ?? null);
        self::assertSame(1000, $result['offers'][0]['total']);
    }

    public function testTheMinimumMarginAppliesToEachOffer(): void
    {
        $result = (new LabelExpressRetailPriceCalculator())->calculate(500, [
            new LabelExpressSupplierPrice(500, 1000, 'EUR'),
        ], new PrintPricingPolicy('test', 1000, 500));

        self::assertSame(1500, $result['offers'][0]['total']);
    }

    public function testAMissingSelectedQuantityIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressRetailPriceCalculator())->calculate(1000, [new LabelExpressSupplierPrice(500, 1000, 'EUR')], new PrintPricingPolicy('test', 0, 0));
    }

    public function testDuplicateQuantitiesAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressRetailPriceCalculator())->calculate(500, [new LabelExpressSupplierPrice(500, 1000, 'EUR'), new LabelExpressSupplierPrice(500, 1100, 'EUR')], new PrintPricingPolicy('test', 0, 0));
    }

    public function testMixedCurrenciesAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressRetailPriceCalculator())->calculate(500, [new LabelExpressSupplierPrice(500, 1000, 'EUR'), new LabelExpressSupplierPrice(1000, 1200, 'USD')], new PrintPricingPolicy('test', 0, 0));
    }

    public function testZeroSupplierPriceIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new LabelExpressSupplierPrice(500, 0, 'EUR');
    }

    public function testOverflowingSupplierPriceIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new LabelExpressSupplierPrice(500, PHP_INT_MAX, 'EUR');
    }

    public function testOverflowingHandlingFeeIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressRetailPriceCalculator())->calculate(500, [new LabelExpressSupplierPrice(500, 1000, 'EUR')], new PrintPricingPolicy('test', 0, 0, PHP_INT_MAX));
    }
}
