<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Block;

use Adeliom\SyliusEasyCrudPlugin\Form\SortableCollectionType;
use Adeliom\SyliusHappyCMSPlugin\Factory\Block\AbstractBlock;
use App\Entity\Product\Product;
use App\Entity\Taxonomy\Taxon;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Validator\Constraints\Range;

final class ProductSectionBlock extends AbstractBlock
{
    public function buildBlock(FormBuilderInterface $builder, array $options): void
    {
        $productChoices = [];
        foreach ($this->entityManager->getRepository(Product::class)->findAll() as $product) {
            $code = $product->getCode();
            if (null !== $code && '' !== $code) {
                $productChoices[($product->getName() ?? $code) . ' (' . $code . ')'] = $code;
            }
        }
        $taxonChoices = [];
        foreach ($this->entityManager->getRepository(Taxon::class)->findAll() as $taxon) {
            $code = $taxon->getCode();
            if (null !== $code && '' !== $code) {
                $taxonChoices[($taxon->getName() ?? $code) . ' (' . $code . ')'] = $code;
            }
        }
        $builder
            ->add('title', TextType::class, ['label' => 'Titre', 'required' => false])
            ->add('subtitle', TextType::class, ['label' => 'Sous-titre', 'required' => false])
            ->add('source', ChoiceType::class, ['label' => 'Source', 'choices' => ['Sélection manuelle' => 'manual', 'Taxon' => 'taxon', 'Nouveautés' => 'latest', 'Meilleures ventes' => 'best_sellers', 'Derniers produits commandés' => 'recently_ordered', 'Promotions catalogue' => 'promotions'], 'attr' => ['class' => 'yoowii-product-source']])
            ->add('products', SortableCollectionType::class, [
                'label' => 'Produits (ajouter, rechercher puis ordonner)', 'required' => false,
                'entry_type' => ChoiceType::class, 'entry_options' => ['choices' => $productChoices, 'placeholder' => 'Choisir un produit', 'attr' => ['class' => 'yoowii-product-choice']],
                'allow_add' => true, 'allow_delete' => true, 'allow_drag' => true,
            ])
            ->add('taxon', ChoiceType::class, ['label' => 'Taxon', 'required' => false, 'placeholder' => 'Choisir un taxon', 'choices' => $taxonChoices, 'attr' => ['class' => 'yoowii-product-choice']])
            ->add('descendants', CheckboxType::class, ['label' => 'Inclure les sous-catégories', 'required' => false])
            ->add('limit', IntegerType::class, ['label' => 'Nombre maximum', 'required' => false, 'empty_data' => '4', 'constraints' => [new Range(min: 1, max: 24)]])
            ->add('period', ChoiceType::class, ['label' => 'Période', 'required' => false, 'placeholder' => 'Toutes les périodes', 'choices' => ['7 jours' => '7', '30 jours' => '30', '90 jours' => '90'], 'row_attr' => ['class' => 'yoowii-product-period']])
            ->add('layout', ChoiceType::class, ['label' => 'Présentation', 'choices' => ['Grille' => 'grid', 'Carrousel' => 'carousel'], 'attr' => ['class' => 'yoowii-product-layout']])
            ->add('isAutoPlay', CheckboxType::class, ['label' => 'Lecture automatique', 'required' => false, 'row_attr' => ['class' => 'yoowii-carousel-option']])
            ->add('autoPlayDelay', IntegerType::class, ['label' => 'Délai de lecture automatique (ms)', 'required' => false, 'empty_data' => '5000', 'constraints' => [new Range(min: 1000, max: 60000)], 'row_attr' => ['class' => 'yoowii-carousel-option']])
            ->add('isLoop', CheckboxType::class, ['label' => 'Reprendre au début', 'required' => false, 'row_attr' => ['class' => 'yoowii-carousel-option']])
            ->add('showArrows', CheckboxType::class, ['label' => 'Afficher les flèches', 'required' => false, 'row_attr' => ['class' => 'yoowii-carousel-option']])
            ->add('showPagination', CheckboxType::class, ['label' => 'Afficher la pagination', 'required' => false, 'row_attr' => ['class' => 'yoowii-carousel-option']])
            ->add('pauseOnHover', CheckboxType::class, ['label' => 'Pause au survol', 'required' => false, 'row_attr' => ['class' => 'yoowii-carousel-option']])
            ->add('slidesPerViewDesktop', IntegerType::class, ['label' => 'Produits visibles sur ordinateur', 'required' => false, 'empty_data' => '4', 'constraints' => [new Range(min: 1, max: 6)], 'row_attr' => ['class' => 'yoowii-carousel-option']])
            ->add('slidesPerViewTablet', IntegerType::class, ['label' => 'Produits visibles sur tablette', 'required' => false, 'empty_data' => '2', 'constraints' => [new Range(min: 1, max: 6)], 'row_attr' => ['class' => 'yoowii-carousel-option']])
            ->add('slidesPerViewMobile', IntegerType::class, ['label' => 'Produits visibles sur mobile', 'required' => false, 'empty_data' => '1', 'constraints' => [new Range(min: 1, max: 3)], 'row_attr' => ['class' => 'yoowii-carousel-option']])
            ->add('show_price', CheckboxType::class, ['label' => 'Afficher le prix', 'required' => false])
            ->add('link_text', TextType::class, ['label' => 'Texte du lien', 'required' => false])
            ->add('link_url', TextType::class, ['label' => 'URL du lien', 'required' => false]);

        // Keep removed product codes editable so an editor can remove a stale selection.
        $builder->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event) use ($productChoices): void {
            $data = $event->getData();
            $defaults = ['isAutoPlay' => false, 'autoPlayDelay' => 5000, 'isLoop' => true, 'showArrows' => true, 'showPagination' => true, 'pauseOnHover' => true, 'slidesPerViewDesktop' => 4, 'slidesPerViewTablet' => 2, 'slidesPerViewMobile' => 1];
            $data = is_array($data) ? $data + $defaults : $defaults;
            $event->setData($data);
            $codes = $data['products'] ?? [];
            if (!is_array($codes)) {
                return;
            }
            foreach ($codes as $code) {
                if (is_string($code) && '' !== $code && !in_array($code, $productChoices, true)) {
                    $productChoices['Produit supprimé (' . $code . ')'] = $code;
                }
            }
            $event->getForm()->add('products', SortableCollectionType::class, [
                'label' => 'Produits (ajouter, rechercher puis ordonner)', 'required' => false,
                'entry_type' => ChoiceType::class, 'entry_options' => ['choices' => $productChoices, 'placeholder' => 'Choisir un produit', 'attr' => ['class' => 'yoowii-product-choice']],
                'allow_add' => true, 'allow_delete' => true, 'allow_drag' => true,
            ]);
        });
    }

    public function getName(): string
    {
        return 'Section produits Yoowii';
    }

    public function getIcon(): string
    {
        return '<i class="ti ti-shopping-bag"></i>';
    }

    public function getFrontEndTemplatePath(): string
    {
        return 'happy_cms/product_section.html.twig';
    }

    public function configureAssets(): array
    {
        return ['css' => ['/yoowii/product-section/product-section.css'], 'js' => ['/yoowii/product-section/product-section.js']];
    }

    public function configureAdminAssets(): array
    {
        $assets = parent::configureAdminAssets();
        $assets['js'][] = '/yoowii/product-section/admin.js';

        return $assets;
    }
}
