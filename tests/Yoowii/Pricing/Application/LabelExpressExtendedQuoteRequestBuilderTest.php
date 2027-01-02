<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressConfigurationValidator;
use App\Yoowii\Pricing\Application\LabelExpressExtendedQuoteRequestBuilder;
use App\Yoowii\Pricing\Application\LabelExpressFinishingValidator;
use App\Yoowii\Pricing\Application\LabelExpressLabelOptions;
use App\Yoowii\Pricing\Application\LabelExpressRollValidator;
use App\Yoowii\Pricing\Application\LabelExpressWebApiRules;
use App\Yoowii\Pricing\Application\LabelExpressWebApiSheetSize;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDesignDistribution;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDimensions;
use PHPUnit\Framework\TestCase;

final class LabelExpressExtendedQuoteRequestBuilderTest extends TestCase
{
    public function testAdvancedLaminationAndAutomaticRollsAreMapped(): void
    {
        $result = $this->builder()->build(
            LabelCalculatorMode::Advanced, new LabelDimensions(30, 60), new LabelDesignDistribution(2500, [500, 500, 500, 500, 500]),
            'CL_PPKS', 'printcmyk', 'CL_KOLO_OWAL', null, 'auto', 'thimble', null, 'lamination', null, 'matt-foil', 'none', 'none', 'no', null, 4, 76, 3,
        );
        self::assertSame(2500, $result['quantity']);
        self::assertSame('more', $result['parameters']['file_quantity']);
        self::assertSame(5, $result['parameters']['theme_count']);
        self::assertSame('matt-foil', $result['parameters']['treatment_lamination_type']);
        self::assertSame(4, $result['parameters']['thimble_count']);
        self::assertSame(76, $result['parameters']['thimble_radius']);
        self::assertSame(3, $result['parameters']['winding_method']);
        self::assertSame(0, $result['parameters']['resolution_value']);
    }

    public function testPremiumMaterialAndSpecialFinishAreMapped(): void
    {
        $result = $this->builder()->build(
            LabelCalculatorMode::Premium, new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]),
            'WS_PEARLY', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED', 'manual', 'thimble', null, null, null, null, 'varnish-3d', 'none', 'no', null, null, null, null,
        );
        self::assertSame('WS_PEARLY', $result['parameters']['material_type']);
        self::assertSame('varnish-3d', $result['parameters']['treatment_special_varnish']);
        self::assertSame('lack', $result['parameters']['treatment']);
    }

    public function testFreeShapeUsesTheSupplierWebApiCode(): void
    {
        $result = $this->builder()->build(
            LabelCalculatorMode::Sheets, new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]),
            'CL_PPKS', 'printcmyk', 'CL_DOWOLNY', null, null, null, '1', 'lack', null, null, 'none', 'none', null, null, null, null, null,
        );

        self::assertSame('CL_ANY', $result['parameters']['shape']);
    }

    public function testPublicSheetCodesMapToDocumentedWebApiCodes(): void
    {
        $builder = $this->builder();
        foreach (['1' => 0, '2' => 1, '3' => 2, '4' => 3, '5' => 4, '6' => 5, '7' => 6, '8' => 7] as $publicCode => $apiCode) {
            $result = $builder->build(
                LabelCalculatorMode::Sheets, new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]),
                'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED', null, null, (string) $publicCode, 'lack', null, null, 'none', 'none', null, null, null, null, null,
            );
            self::assertSame($apiCode, $result['parameters']['sheet_size']);
            self::assertSame('thimble', $result['parameters']['package']);
            self::assertArrayNotHasKey('application_method', $result['parameters']);
        }
    }

    public function testRejectsCartonWithAutomaticApplication(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->builder()->build(
            LabelCalculatorMode::Advanced, new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]),
            'CL_PPKS', 'printcmyk', 'CL_KOLO_OWAL', null, 'auto', 'carton', null, 'lack', null, null, 'none', 'none', 'no', 1, null, null, null,
        );
    }

    public function testPassesFiftyDesigns(): void
    {
        $result = $this->builder()->build(
            LabelCalculatorMode::Advanced, new LabelDimensions(30, 30), new LabelDesignDistribution(1000, array_fill(0, 50, 20)),
            'CL_PPKS', 'printcmyk', 'CL_KOLO_OWAL', null, 'manual', 'thimble', null, 'lack', null, null, 'none', 'none', 'no', null, null, null, null,
        );
        self::assertSame(50, $result['parameters']['theme_count']);
    }

    public function testRejectsDesignsWithoutAnyLabels(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->builder()->build(
            LabelCalculatorMode::Advanced, new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500, 0]),
            'CL_PPKS', 'printcmyk', 'CL_KOLO_OWAL', null, 'manual', 'thimble', null, 'lack', null, null, 'none', 'none', 'no', null, null, null, null,
        );
    }

    public function testRejectsUndocumentedFoilColourRatherThanIgnoringIt(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->builder()->buildFromPayload([
            'mode' => 'advanced', 'application' => 'auto', 'packaging' => 'thimble', 'sheet_size' => null,
            'treatment' => 'lack', 'varnish_type' => null, 'lamination_type' => null, 'special_varnish' => 'none',
            'special_foil' => 'foil-3d', 'perforation' => 'no', 'carton_count' => null,
            'roll_count' => 0, 'core_diameter' => 76, 'orientation' => 0,
        ], new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]), 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED');
    }

    public function testFoilColourIsPassedToTheSupplier(): void
    {
        $result = $this->builder()->buildFromPayload([
            'mode' => 'advanced', 'application' => 'auto', 'packaging' => 'thimble', 'sheet_size' => null,
            'treatment' => 'lack', 'varnish_type' => null, 'lamination_type' => null, 'special_varnish' => 'none',
            'special_foil' => 'foil-3d', 'foil_color' => 'silver-foil-3d', 'perforation' => 'no', 'carton_count' => null,
            'roll_count' => 0, 'core_diameter' => 76, 'orientation' => 0,
        ], new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]), 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED');
        self::assertSame('silver-foil-3d', $result['parameters']['treatment_foil_3d_color']);
    }

    public function testRejectsUnknownOptionsInsteadOfIgnoringThem(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->builder()->buildFromPayload(['mode' => 'advanced', 'price' => 1], new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]), 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED');
    }

    public function testRejectsAnOversizedLabelForTheSelectedSheet(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->builder()->build(
            LabelCalculatorMode::Sheets, new LabelDimensions(200, 200), new LabelDesignDistribution(500, [500]),
            'CL_PPKS', 'printcmyk', 'CL_KOLO_OWAL', null, null, null, '1', 'lack', null, null, 'none', 'none', null, null, null, null, null,
        );
    }

    public function testBasicApplicationAndDispenserAreMapped(): void
    {
        $base = [
            'mode' => 'basic', 'application' => 'auto', 'packaging' => 'thimble', 'sheet_size' => null,
            'treatment' => null, 'varnish_type' => null, 'lamination_type' => null, 'special_varnish' => null,
            'special_foil' => null, 'perforation' => null, 'carton_count' => null,
            'roll_count' => 4, 'core_diameter' => 76, 'orientation' => 3,
        ];
        $dimensions = new LabelDimensions(30, 30);
        $designs = new LabelDesignDistribution(500, [500]);
        $result = $this->builder()->buildFromPayload($base, $dimensions, $designs, 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED');
        self::assertSame('auto', $result['parameters']['application_method']);
        self::assertSame(4, $result['parameters']['thimble_count']);
        self::assertSame(3, $result['parameters']['winding_method']);

        $base['application'] = 'manual';
        $base['packaging'] = 'carton';
        $base['carton_count'] = 50;
        $base['roll_count'] = null;
        $base['core_diameter'] = null;
        $base['orientation'] = null;
        $result = $this->builder()->buildFromPayload($base, $dimensions, $designs, 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED');
        self::assertSame('manual', $result['parameters']['application_method']);
        self::assertSame('carton', $result['parameters']['package']);
        self::assertSame(50, $result['parameters']['carton_count']);
    }

    public function testDispenserRejectsALabelAtTheSupplierSizeLimit(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->builder()->build(
            LabelCalculatorMode::Basic, new LabelDimensions(120, 30), new LabelDesignDistribution(500, [500]),
            'CL_PPKS', 'printcmyk', 'CL_KOLO_OWAL', null, 'manual', 'carton', null, null, null, null, null, null, null, 1, null, null, null,
        );
    }

    private function builder(): LabelExpressExtendedQuoteRequestBuilder
    {
        return new LabelExpressExtendedQuoteRequestBuilder(
            new LabelExpressConfigurationValidator(new LabelExpressLabelOptions()),
            new LabelExpressFinishingValidator(),
            new LabelExpressRollValidator(),
            new LabelExpressWebApiRules(),
            new LabelExpressWebApiSheetSize(),
        );
    }
}
