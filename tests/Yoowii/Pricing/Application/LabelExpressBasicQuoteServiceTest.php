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

        self::assertSame(['currency' => 'EUR', 'selected_quantity' => 12000, 'offers' => [['quantity' => 12000, 'total' => 20533]]], $result);
    }

    public function testInvalidConfigurationNeverCallsTheSupplier(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->expects(self::never())->method('quote');
        $this->expectException(\InvalidArgumentException::class);

        $this->service($gateway)->quote(new LabelDimensions(30, 30), new LabelDesignDistribution(499, [499]), 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED', 'server-token', new PrintPricingPolicy('test', 0, 0));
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
