<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressConfigurationValidator;
use App\Yoowii\Pricing\Application\LabelExpressLabelOptions;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;
use PHPUnit\Framework\TestCase;

final class LabelExpressConfigurationValidatorTest extends TestCase
{
    public function testTheObservedStandardConfigurationIsAccepted(): void
    {
        $this->validator()->validate(LabelCalculatorMode::Basic, 'CL_PPKS', 1, 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED', 'manual', 'carton', null);
        $this->addToAssertionCount(1);
    }

    public function testExpressMaterialRequiresAtLeastFiveHundred(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->validator()->validate(LabelCalculatorMode::Basic, 'CL_PPKS24', 499, 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED', 'manual', 'thimble', null);
    }

    public function testWhiteInkIsRejectedForAStandardWhitePaper(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->validator()->validate(LabelCalculatorMode::Basic, 'CL_PPKS', 500, 'printwhite', 'CL_KOLO_OWAL', null, 'manual', 'thimble', null);
    }

    public function testTransparentMaterialAllowsWhiteInk(): void
    {
        $this->validator()->validate(LabelCalculatorMode::Basic, 'CL_PPTKS', 500, 'printcmyk-white', 'CL_KOLO_OWAL', null, 'manual', 'thimble', null);
        $this->addToAssertionCount(1);
    }

    public function testPremiumMaterialCannotBeUsedInTheBasicMode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->validator()->validate(LabelCalculatorMode::Basic, 'WS_HOLO', 500, 'printcmyk', 'CL_KOLO_OWAL', null, 'manual', 'thimble', null);
    }

    public function testExpressMaterialCannotUseFreeShape(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->validator()->validate(LabelCalculatorMode::Basic, 'CL_PPKS24', 500, 'printcmyk', 'CL_DOWOLNY', null, 'manual', 'thimble', null);
    }

    public function testExpressMaterialCannotUseADispenser(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->validator()->validate(LabelCalculatorMode::Basic, 'CL_PPKS24', 500, 'printcmyk', 'CL_KOLO_OWAL', null, 'manual', 'carton', null);
    }

    public function testAnAutomaticApplicationCannotUseADispenser(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->validator()->validate(LabelCalculatorMode::Basic, 'CL_PPKS', 500, 'printcmyk', 'CL_KOLO_OWAL', null, 'auto', 'carton', null);
    }

    public function testSheetModeRequiresASheetSizeWithoutRollParameters(): void
    {
        $this->validator()->validate(LabelCalculatorMode::Sheets, 'CL_PPKS', 500, 'printcmyk', 'CL_KOLO_OWAL', null, null, null, '3');
        $this->addToAssertionCount(1);
    }

    public function testSheetModeRejectsRollParameters(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->validator()->validate(LabelCalculatorMode::Sheets, 'CL_PPKS', 500, 'printcmyk', 'CL_KOLO_OWAL', null, 'auto', 'thimble', '3');
    }

    public function testCircleRejectsARectangularCorner(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->validator()->validate(LabelCalculatorMode::Basic, 'CL_PPKS', 500, 'printcmyk', 'CL_KOLO_OWAL', 'CORNER_ROUNDED', 'manual', 'thimble', null);
    }

    private function validator(): LabelExpressConfigurationValidator
    {
        return new LabelExpressConfigurationValidator(new LabelExpressLabelOptions());
    }
}
