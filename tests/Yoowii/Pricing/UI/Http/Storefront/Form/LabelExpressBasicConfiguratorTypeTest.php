<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\UI\Http\Storefront\Form;

use App\Yoowii\Pricing\Application\LabelExpressLabelOptions;
use App\Yoowii\Pricing\UI\Http\Storefront\Form\LabelExpressBasicConfiguratorType;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\PreloadedExtension;
use Symfony\Component\Form\Test\TypeTestCase;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Validator\Validation;

final class LabelExpressBasicConfiguratorTypeTest extends TypeTestCase
{
    public function testValidBasicConfigurationIsAccepted(): void
    {
        $form = $this->factory->create(LabelExpressBasicConfiguratorType::class, null, ['csrf_protection' => false]);
        $form->submit(['width' => '30', 'height' => '30', 'quantity' => '12000', 'material' => 'CL_PPKS', 'printing_type' => 'printcmyk', 'shape' => 'CL_KWADRAT_PROSTOKAT', 'corner' => 'CORNER_ROUNDED']);

        self::assertTrue($form->isValid());
        $data = $form->getData();
        self::assertIsArray($data);
        self::assertSame(12000, $data['quantity']);
    }

    public function testClientPriceIsRejected(): void
    {
        $form = $this->factory->create(LabelExpressBasicConfiguratorType::class, null, ['csrf_protection' => false]);
        $form->submit(['width' => '30', 'height' => '30', 'quantity' => '12000', 'material' => 'CL_PPKS', 'printing_type' => 'printcmyk', 'shape' => 'CL_KWADRAT_PROSTOKAT', 'corner' => 'CORNER_ROUNDED', 'price' => '1']);

        self::assertFalse($form->isValid());
    }

    public function testExpressMaterialIsNotYetAvailable(): void
    {
        $form = $this->factory->create(LabelExpressBasicConfiguratorType::class, null, ['csrf_protection' => false]);
        $form->submit(['width' => '30', 'height' => '30', 'quantity' => '12000', 'material' => 'CL_PPKS24', 'printing_type' => 'printcmyk', 'shape' => 'CL_KWADRAT_PROSTOKAT', 'corner' => 'CORNER_ROUNDED']);

        self::assertFalse($form->isValid());
    }

    public function testQuantityBelowWebApiMinimumIsRejected(): void
    {
        $form = $this->factory->create(LabelExpressBasicConfiguratorType::class, null, ['csrf_protection' => false]);
        $form->submit(['width' => '30', 'height' => '30', 'quantity' => '499', 'material' => 'CL_PPKS', 'printing_type' => 'printcmyk', 'shape' => 'CL_KOLO_OWAL', 'corner' => '']);

        self::assertFalse($form->isValid());
    }

    protected function getExtensions(): array
    {
        return [
            new PreloadedExtension([new LabelExpressBasicConfiguratorType(new LabelExpressLabelOptions())], []),
            new ValidatorExtension(Validation::createValidator()),
            new CsrfExtension(new CsrfTokenManager()),
        ];
    }
}
