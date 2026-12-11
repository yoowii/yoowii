<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Block;

use Adeliom\SyliusHappyCMSPlugin\Factory\Block\AbstractBlock;
use Adeliom\SyliusHappyCMSPlugin\Form\MediaType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Validator\Constraints\Regex;

final class HeroBlock extends AbstractBlock
{
    public function buildBlock(FormBuilderInterface $builder, array $options): void
    {
        self::addHeroFields($builder);
    }

    public static function addHeroFields(FormBuilderInterface $builder): void
    {
        $url = ['required' => false, 'constraints' => [new Regex(pattern: '~^(?:/(?!/)[^\s\\\\]*|#[^\s\\\\]*|https?://[^\s\\\\]+|mailto:[^\s\\\\]+|tel:[^\s\\\\]+)$~i', message: 'Utilisez une URL relative ou une URL http, https, mailto ou tel valide.')]];
        $builder
            ->add('desktop_image', MediaType::class, ['label' => 'Image ordinateur', 'required' => false])
            ->add('mobile_image', MediaType::class, ['label' => 'Image mobile', 'required' => false])
            ->add('title', TextType::class, ['label' => 'Titre', 'required' => false])
            ->add('subtitle', TextType::class, ['label' => 'Sous-titre', 'required' => false])
            ->add('description', TextareaType::class, ['label' => 'Description', 'required' => false])
            ->add('cta_one_label', TextType::class, ['label' => 'Texte du premier bouton', 'required' => false])
            ->add('cta_one_url', TextType::class, ['label' => 'URL du premier bouton'] + $url)
            ->add('cta_two_label', TextType::class, ['label' => 'Texte du second bouton', 'required' => false])
            ->add('cta_two_url', TextType::class, ['label' => 'URL du second bouton'] + $url)
            ->add('alignment', ChoiceType::class, ['label' => 'Alignement', 'choices' => ['Centré' => 'center', 'Gauche' => 'left', 'Droite' => 'right']])
            ->add('height', ChoiceType::class, ['label' => 'Hauteur', 'choices' => ['Standard' => '85', 'Moyenne' => '60', 'Plein écran' => '100']])
            ->add('overlay', ChoiceType::class, ['label' => 'Assombrissement', 'choices' => ['40 %' => '40', 'Aucun' => '0', '20 %' => '20', '60 %' => '60', '80 %' => '80']]);
    }

    public function getName(): string
    {
        return 'Hero Yoowii';
    }

    public function getIcon(): string
    {
        return '<i class="ti ti-photo"></i>';
    }

    public function getFrontEndTemplatePath(): string
    {
        return 'happy_cms/hero.html.twig';
    }
}
