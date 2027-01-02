<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteRequestBuilder;
use App\Yoowii\Pricing\Application\LabelExpressConfigurationValidator;
use App\Yoowii\Pricing\Application\LabelExpressFinishingValidator;
use App\Yoowii\Pricing\Application\LabelExpressLabelOptions;
use App\Yoowii\Pricing\Application\LabelExpressRetailPriceCalculator;
use App\Yoowii\Pricing\Application\LabelExpressRollValidator;
use App\Yoowii\Pricing\Application\LabelExpressWebApiRules;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDesignDistribution;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDimensions;
use App\Yoowii\Pricing\Domain\Print\PrintPricingPolicy;
use App\Yoowii\Pricing\Infrastructure\Http\LabelExpressLegacyPriceClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class LabelExpressBasicQuoteRequestBuilderTest extends TestCase
{
    public function testTheObservedPaperConfigurationProducesTheLegacyFields(): void
    {
        $request = $this->builder()->build(new LabelDimensions(30, 30), new LabelDesignDistribution(12000, [12000]), 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED');

        self::assertSame([
            'width' => 30,
            'height' => 30,
            'material_type' => 'CL_PPKS',
            'type_of_printing' => 'printcmyk',
            'file_quantity' => 'one',
            'theme_count' => 1,
            'shape' => 'CL_KWADRAT_PROSTOKAT',
            'corner_type' => 'CORNER_ROUNDED',
            'treatment' => 'lack',
            'treatment_special_varnish' => 'none',
            'treatment_special_foil' => 'none',
            'perforation' => 'no',
            'application_method' => 'manual',
            'package' => 'thimble',
            'thimble_radius' => 76,
            'carton_count' => 0,
            'thimble_count' => 0,
            'winding_method' => 0,
            'resolution' => 'standard',
            'resolution_value' => 0,
            'sheet_size' => '',
        ], $request['parameters']);
        self::assertSame(12000, $request['quantity']);
        self::assertArrayNotHasKey('cost', $request['parameters']);
    }

    public function testFreeShapeUsesTheSupplierWebApiCode(): void
    {
        $request = $this->builder()->build(new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]), 'CL_PPKS', 'printcmyk', 'CL_DOWOLNY', null);

        self::assertSame('CL_ANY', $request['parameters']['shape']);
    }

    public function testRoundShapeDoesNotSendARectangularCorner(): void
    {
        $request = $this->builder()->build(new LabelDimensions(60, 40), new LabelDesignDistribution(1500, [1500]), 'CL_PPBKS', 'printcmyk', 'CL_KOLO_OWAL', null);

        self::assertSame('', $request['parameters']['corner_type']);
        self::assertSame('one', $request['parameters']['file_quantity']);
    }

    public function testValidatedFieldsCanProduceARetailPriceFromASimulatedSupplierResponse(): void
    {
        $request = $this->builder()->build(new LabelDimensions(30, 30), new LabelDesignDistribution(12000, [12000]), 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED');
        $gateway = new LabelExpressLegacyPriceClient(new MockHttpClient(new MockResponse('[{"quantity":12000,"price":{"amount":152.09}}]')));
        $supplierPrices = $gateway->quote($request['parameters'], [$request['quantity']], 'test-token', 'EUR');

        $result = (new LabelExpressRetailPriceCalculator())->calculate($request['quantity'], $supplierPrices, new PrintPricingPolicy('test', 3500, 1200));

        self::assertSame(['currency' => 'EUR', 'selected_quantity' => 12000, 'offers' => [['quantity' => 12000, 'total' => 20533, 'from' => 15209]]], $result);
    }

    public function testMultipleDesignsAreSentToTheSupplier(): void
    {
        $request = $this->builder()->build(new LabelDimensions(30, 30), new LabelDesignDistribution(500, [250, 250]), 'CL_PPKS', 'printcmyk', 'CL_KOLO_OWAL', null);
        self::assertSame('more', $request['parameters']['file_quantity']);
        self::assertSame(2, $request['parameters']['theme_count']);
    }

    public function testExpressMaterialCodeIsPreserved(): void
    {
        $request = $this->builder()->build(new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]), 'CL_PPKS24', 'printcmyk', 'CL_KOLO_OWAL', null);
        self::assertSame('CL_PPKS24', $request['parameters']['material_type']);
    }

    public function testUnsupportedPrintingIsRejectedBeforeRequestConstruction(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->builder()->build(new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]), 'CL_PPKS', 'printwhite', 'CL_KOLO_OWAL', null);
    }

    private function builder(): LabelExpressBasicQuoteRequestBuilder
    {
        return new LabelExpressBasicQuoteRequestBuilder(
            new LabelExpressConfigurationValidator(new LabelExpressLabelOptions()),
            new LabelExpressFinishingValidator(),
            new LabelExpressRollValidator(),
            new LabelExpressWebApiRules(),
        );
    }
}
