<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Form;

use App\Yoowii\HappyCms\UI\Block\HeroBlock;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;

final class HeroSlideType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        HeroBlock::addHeroFields($builder);
    }
}
