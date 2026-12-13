<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Block;

use Adeliom\SyliusEasyCrudPlugin\Form\SortableCollectionType;
use Adeliom\SyliusHappyCMSPlugin\Factory\Block\AbstractBlock;
use Adeliom\SyliusHappyCMSPlugin\Form\MediaType;
use App\Yoowii\HappyCms\UI\Form\HeroSlideType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Validator\Constraints\Count;
use Symfony\Component\Validator\Constraints\Range;

final class HeroSliderBlock extends AbstractBlock
{
    public function buildBlock(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('slides', SortableCollectionType::class, [
                'label' => 'Diapositives (ajouter puis réordonner)', 'required' => false,
                'entry_type' => HeroSlideType::class, 'allow_add' => true, 'allow_delete' => true, 'allow_drag' => true,
                'constraints' => [new Count(min: 1, max: 20, minMessage: 'Ajoutez au moins une diapositive.')],
            ])
            ->add('autoplay', CheckboxType::class, ['label' => 'Lecture automatique', 'required' => false])
            ->add('interval', IntegerType::class, ['label' => 'Délai (ms)', 'empty_data' => '5000', 'constraints' => [new Range(min: 1000, max: 60000)]])
            ->add('loop', CheckboxType::class, ['label' => 'Boucle', 'required' => false])
            ->add('transition', ChoiceType::class, ['label' => 'Transition', 'choices' => ['Glissement' => 'slide', 'Fondu' => 'fade']])
            ->add('speed', IntegerType::class, ['label' => 'Durée de transition (ms)', 'empty_data' => '600', 'constraints' => [new Range(min: 0, max: 5000)]])
            ->add('arrows', CheckboxType::class, ['label' => 'Afficher les flèches', 'required' => false])
            ->add('pagination', CheckboxType::class, ['label' => 'Afficher la pagination', 'required' => false])
            ->add('pause_hover', CheckboxType::class, ['label' => 'Pause au survol', 'required' => false])
            ->add('pause_focus', CheckboxType::class, ['label' => 'Pause au focus', 'required' => false]);
        $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event): void {
            $data = $event->getData();
            $event->setData((is_array($data) ? $data : []) + [
                'autoplay' => false, 'interval' => 5000, 'loop' => false, 'transition' => 'slide', 'speed' => 600,
                'arrows' => true, 'pagination' => true, 'pause_hover' => true, 'pause_focus' => true,
            ]);
        });
    }

    public function getName(): string
    {
        return 'Slider Hero Yoowii';
    }

    public function getIcon(): string
    {
        return '<i class="ti ti-carousel-horizontal"></i>';
    }

    public function getFrontEndTemplatePath(): string
    {
        return 'happy_cms/hero_slider.html.twig';
    }

    public function configureAssets(): array
    {
        return ['css' => ['/yoowii/hero-slider/splide.min.css', '/yoowii/hero-slider/hero-slider.css'], 'js' => ['/yoowii/hero-slider/hero-slider.js']];
    }

    public function configureAdminAssets(): array
    {
        return array_merge_recursive(parent::configureAdminAssets(), MediaType::configureAdminAssets());
    }

    public function configureAdminFormThemes(): array
    {
        return array_merge(MediaType::configureAdminFormThemes(), parent::configureAdminFormThemes());
    }
}
