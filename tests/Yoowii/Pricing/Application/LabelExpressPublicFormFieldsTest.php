<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressPublicFormFields;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;
use PHPUnit\Framework\TestCase;

final class LabelExpressPublicFormFieldsTest extends TestCase
{
    public function testTheFourModesUseThePublicCalculatorCodes(): void
    {
        $builder = new LabelExpressPublicFormFields();

        self::assertSame('podstawowy', $builder->build(84, LabelCalculatorMode::Basic, 500, [])['calculator_type']);
        self::assertSame('zaawansowany', $builder->build(84, LabelCalculatorMode::Advanced, 500, [])['calculator_type']);
        self::assertSame('specjalny', $builder->build(84, LabelCalculatorMode::Premium, 500, [])['calculator_type']);
        self::assertSame('arkusze', $builder->build(84, LabelCalculatorMode::Sheets, 500, [])['calculator_type']);
    }

    public function testAFormUsesOneQuantityAndTheSuppliedProductId(): void
    {
        $result = (new LabelExpressPublicFormFields())->build(84, LabelCalculatorMode::Basic, 1500, ['width' => 60, 'height' => 40, 'material_type' => 'CL_PPBKS']);

        self::assertSame(['product_id' => 84, 'calculator_type' => 'podstawowy', 'cost' => 1500, 'width' => 60, 'height' => 40, 'material_type' => 'CL_PPBKS'], $result);
    }

    public function testFieldsCannotOverrideTheProductOrQuantity(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressPublicFormFields())->build(84, LabelCalculatorMode::Basic, 1500, ['cost' => 1]);
    }

    public function testUnrecognizedFieldsAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressPublicFormFields())->build(84, LabelCalculatorMode::Basic, 1500, ['price_netto' => '0.01']);
    }
}
