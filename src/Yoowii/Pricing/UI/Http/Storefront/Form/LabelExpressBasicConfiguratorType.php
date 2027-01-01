<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\UI\Http\Storefront\Form;

use App\Yoowii\Pricing\Application\LabelExpressLabelOptions;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

/** Limited to the supported WebAPI basic-roll quote. */
final class LabelExpressBasicConfiguratorType extends AbstractType
{
    public function __construct(private readonly LabelExpressLabelOptions $labelOptions)
    {
    }

    /** @param array<string, mixed> $options */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $materials = [];
        foreach (LabelCalculatorMode::cases() as $mode) {
            foreach ($this->labelOptions->materials($mode) as $material) {
                if (!in_array($material['code'], ['CL_PPKS24', 'CL_PPBKS24', 'WS_HOLO'], true)) {
                    $materials[$material['label']] = $material['code'];
                }
            }
        }
        $builder
            ->add('extended', HiddenType::class, ['required' => false])
            ->add('width', IntegerType::class, ['label' => 'Largeur (mm)', 'attr' => ['min' => 20, 'max' => 1000, 'class' => 'input input-bordered w-full'], 'constraints' => [new Assert\NotBlank(), new Assert\Range(min: 20, max: 1000)]])
            ->add('height', IntegerType::class, ['label' => 'Hauteur (mm)', 'attr' => ['min' => 20, 'max' => 1000, 'class' => 'input input-bordered w-full'], 'constraints' => [new Assert\NotBlank(), new Assert\Range(min: 20, max: 1000)]])
            ->add('quantity', IntegerType::class, ['label' => 'Quantité', 'attr' => ['min' => 500, 'max' => 1000000, 'class' => 'input input-bordered w-full'], 'constraints' => [new Assert\NotBlank(), new Assert\Range(min: 500, max: 1000000)]])
            ->add('material', ChoiceType::class, ['label' => 'Type de matériau', 'choices' => $materials, 'placeholder' => 'Choisissez un matériau', 'attr' => ['class' => 'select select-bordered w-full'], 'constraints' => [new Assert\NotBlank()]])
            ->add('printing_type', ChoiceType::class, ['label' => 'Type d’impression', 'choices' => ['CMYK' => 'printcmyk', 'Blanc' => 'printwhite', 'CMYK + blanc' => 'printcmyk-white'], 'placeholder' => 'Choisissez une impression', 'attr' => ['class' => 'select select-bordered w-full'], 'constraints' => [new Assert\NotBlank()]])
            ->add('shape', ChoiceType::class, ['label' => 'Forme de l’étiquette', 'choices' => ['Carré / rectangle' => 'CL_KWADRAT_PROSTOKAT', 'Cercle / ovale' => 'CL_KOLO_OWAL', 'Forme libre' => 'CL_DOWOLNY'], 'placeholder' => 'Choisissez une forme', 'attr' => ['class' => 'select select-bordered w-full'], 'constraints' => [new Assert\NotBlank()]])
            ->add('corner', ChoiceType::class, ['label' => 'Type de coins', 'choices' => ['Coins arrondis' => 'CORNER_ROUNDED', 'Coins droits' => 'CORNER_STRAIGHT'], 'placeholder' => 'Sans objet / choisissez les coins', 'required' => false, 'attr' => ['class' => 'select select-bordered w-full']])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['csrf_protection' => true]);
    }
}
