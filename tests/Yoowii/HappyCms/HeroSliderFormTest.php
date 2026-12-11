<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use Adeliom\SyliusHappyCMSPlugin\Form\MediaType;
use App\Yoowii\HappyCms\UI\Block\HeroSliderBlock;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\Forms;
use Symfony\Component\Validator\Validation;
use Symfony\Contracts\Translation\TranslatorInterface;

final class HeroSliderFormTest extends TestCase
{
    public function testCollectionOrderAndValidation(): void
    {
        $factory = Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->addType($this->createMock(MediaType::class))
            ->addType(new HeroSliderBlock($this->createMock(EntityManagerInterface::class), $this->createMock(TranslatorInterface::class), $this->createMock(FormFactoryInterface::class), $this->createMock(Packages::class)))
            ->getFormFactory();
        $form = $factory->create(HeroSliderBlock::class);
        $slide = ['alignment' => 'center', 'height' => '85', 'overlay' => '40'];
        $form->submit(['slides' => [0 => $slide + ['title' => 'Second'], 1 => $slide + ['title' => 'Premier']], 'interval' => 5000, 'speed' => 600, 'transition' => 'fade']);
        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        $data = $form->getData();
        if (!is_array($data) || !isset($data['slides']) || !is_array($data['slides'])) {
            self::fail('Les diapositives doivent être enregistrées dans un tableau.');
        }
        self::assertSame(['Second', 'Premier'], array_column($data['slides'], 'title'));
        $invalid = $factory->create(HeroSliderBlock::class);
        $invalid->submit(['slides' => [$slide + ['cta_one_url' => 'javascript:alert(1)']], 'interval' => 500, 'speed' => 600, 'transition' => 'fade']);
        self::assertFalse($invalid->isValid());
        self::assertGreaterThan(0, $invalid->get('slides')->get('0')->get('cta_one_url')->getErrors(true)->count());
        self::assertGreaterThan(0, $invalid->get('interval')->getErrors(true)->count());
        $empty = $factory->create(HeroSliderBlock::class);
        $empty->submit(['slides' => [], 'interval' => 5000, 'speed' => 600, 'transition' => 'slide']);
        self::assertFalse($empty->isValid());
    }
}
