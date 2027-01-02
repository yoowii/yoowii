<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressFinishingValidator;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;
use PHPUnit\Framework\TestCase;

final class LabelExpressFinishingValidatorTest extends TestCase
{
    public function testAdvancedLaminationAndSheetVarnishAreAccepted(): void
    {
        $validator = new LabelExpressFinishingValidator();
        $validator->validate(LabelCalculatorMode::Advanced, 'lamination', null, 'softtouch-foil', 'none', 'foil-3d', 'no');
        $validator->validate(LabelCalculatorMode::Sheets, 'painting', 'matt-varnish', null, 'none', 'none', null);
        $this->addToAssertionCount(1);
    }

    public function testMismatchedSubOptionIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressFinishingValidator())->validate(LabelCalculatorMode::Advanced, 'painting', 'matt-varnish', 'matt-foil', 'none', 'none', 'no');
    }

    public function testUnknownSpecialFinishingIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressFinishingValidator())->validate(LabelCalculatorMode::Premium, null, null, null, 'varnish-unknown', 'none', 'no');
    }

    public function testSheetPerforationIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressFinishingValidator())->validate(LabelCalculatorMode::Sheets, 'lack', null, null, 'none', 'none', 'yes');
    }

    public function testBasicModeRejectsHiddenFinishing(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressFinishingValidator())->validate(LabelCalculatorMode::Basic, 'painting', 'matt-varnish', null, null, null, null);
    }
}
