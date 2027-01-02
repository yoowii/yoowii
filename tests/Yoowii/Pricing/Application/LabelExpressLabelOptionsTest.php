<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressLabelOptions;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;
use PHPUnit\Framework\TestCase;

final class LabelExpressLabelOptionsTest extends TestCase
{
    public function testTheBasicModeIncludesTheObservedExpressMaterials(): void
    {
        $codes = array_column((new LabelExpressLabelOptions())->materials(LabelCalculatorMode::Basic), 'code');

        self::assertCount(7, $codes);
        self::assertContains('CL_PPKS24', $codes);
        self::assertContains('CL_PPBKS24', $codes);
        self::assertNotContains('WS_HOLO', $codes);
    }

    public function testPremiumAndAdvancedModesExposeHolographicFilm(): void
    {
        $catalog = new LabelExpressLabelOptions();

        self::assertContains('WS_HOLO', array_column($catalog->materials(LabelCalculatorMode::Premium), 'code'));
        self::assertContains('WS_HOLO', array_column($catalog->materials(LabelCalculatorMode::Advanced), 'code'));
        self::assertSame($catalog->materials(LabelCalculatorMode::Advanced), $catalog->materials(LabelCalculatorMode::Sheets));
    }

    public function testSheetCodesMatchTheCurrentSupplierForm(): void
    {
        $sizes = (new LabelExpressLabelOptions())->sheetSizes();

        self::assertCount(8, $sizes);
        self::assertSame(['code' => '1', 'label' => 'A6'], $sizes[0]);
        self::assertSame(['code' => '4', 'label' => 'A3'], $sizes[3]);
        self::assertSame(['code' => '8', 'label' => '300 x 300 mm'], $sizes[7]);
    }
}
