<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteRequestBuilder;
use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteService;
use App\Yoowii\Pricing\Application\LabelExpressConfigurationValidator;
use App\Yoowii\Pricing\Application\LabelExpressFinishingValidator;
use App\Yoowii\Pricing\Application\LabelExpressLabelOptions;
use App\Yoowii\Pricing\Application\LabelExpressRetailPriceCalculator;
use App\Yoowii\Pricing\Application\LabelExpressRollValidator;
use App\Yoowii\Pricing\Application\LabelExpressSupplierPriceGateway;
use App\Yoowii\Pricing\Application\LabelExpressWebApiRules;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDesignDistribution;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDimensions;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelExpressSupplierPrice;
use App\Yoowii\Pricing\Domain\Print\PrintPricingPolicy;
use PHPUnit\Framework\TestCase;

final class LabelExpressBasicQuoteServiceTest extends TestCase
{
    public function testServerSideQuoteAppliesThePolicyToTheSupplierPrice(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->expects(self::once())->method('quote')->with(
            self::callback(static fn (mixed $parameters): bool => is_array($parameters) && 30 === ($parameters['width'] ?? null) && 'CL_PPKS' === ($parameters['material_type'] ?? null)),
            [12000],
            'server-token',
            'EUR',
        )->willReturn([new LabelExpressSupplierPrice(12000, 15209, 'EUR')]);

        $result = $this->service($gateway)->quote(new LabelDimensions(30, 30), new LabelDesignDistribution(12000, [12000]), 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED', 'server-token', new PrintPricingPolicy('test', 3500, 1200));

        self::assertSame(['currency' => 'EUR', 'selected_quantity' => 12000, 'offers' => [['quantity' => 12000, 'total' => 20533, 'from' => 15209]]], $result);
    }

    public function testQuantityOffersUseSupplierPricesAndApplyTheMarginIndividually(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->expects(self::once())->method('quote')->with(self::anything(), [500, 1000, 2500, 5000], 'server-token', 'EUR')->willReturn([
            new LabelExpressSupplierPrice(500, 10000, 'EUR'),
            new LabelExpressSupplierPrice(1000, 15000, 'EUR'),
            new LabelExpressSupplierPrice(2500, 20000, 'EUR'),
            new LabelExpressSupplierPrice(5000, 30000, 'EUR'),
        ]);
        $result = $this->service($gateway)->quote(new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]), 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED', 'server-token', new PrintPricingPolicy('test', 3500, 1200), true);

        self::assertSame([['quantity' => 500, 'total' => 13500, 'from' => 10000], ['quantity' => 1000, 'total' => 20250, 'from' => 15000], ['quantity' => 2500, 'total' => 27000, 'from' => 20000], ['quantity' => 5000, 'total' => 40500, 'from' => 30000]], $result['offers']);
    }

    public function testQuantityOffersDoNotExceedTheSupportedMaximum(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->expects(self::once())->method('quote')->with(self::anything(), [500000, 1000000], 'server-token', 'EUR')->willReturn([
            new LabelExpressSupplierPrice(500000, 10000, 'EUR'),
            new LabelExpressSupplierPrice(1000000, 15000, 'EUR'),
        ]);
        $this->service($gateway)->quote(new LabelDimensions(30, 30), new LabelDesignDistribution(500000, [500000]), 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED', 'server-token', new PrintPricingPolicy('test', 0, 0), true);
    }

    public function testInvalidConfigurationNeverCallsTheSupplier(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->expects(self::never())->method('quote');
        $this->expectException(\InvalidArgumentException::class);

        $this->service($gateway)->quote(new LabelDimensions(30, 30), new LabelDesignDistribution(499, [499]), 'CL_PPKS24', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED', 'server-token', new PrintPricingPolicy('test', 0, 0));
    }

    public function testSupplierFailureDoesNotReturnARetailPrice(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->method('quote')->willThrowException(new \RuntimeException('Supplier unavailable'));
        $this->expectException(\RuntimeException::class);

        $this->service($gateway)->quote(new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]), 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED', 'server-token', new PrintPricingPolicy('test', 0, 0));
    }

    private function service(LabelExpressSupplierPriceGateway $gateway): LabelExpressBasicQuoteService
    {
        return new LabelExpressBasicQuoteService(
            new LabelExpressBasicQuoteRequestBuilder(new LabelExpressConfigurationValidator(new LabelExpressLabelOptions()), new LabelExpressFinishingValidator(), new LabelExpressRollValidator(), new LabelExpressWebApiRules()),
            $gateway,
            new LabelExpressRetailPriceCalculator(),
        );
    }
}
