<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;

/** Validates the subset of supplier rules observed on the current form, not a complete quote. */
final readonly class LabelExpressConfigurationValidator
{
    public function __construct(private LabelExpressLabelOptions $options)
    {
    }

    public function validate(
        LabelCalculatorMode $mode,
        string $material,
        int $quantity,
        string $printingType,
        string $shape,
        ?string $corner,
        ?string $application,
        ?string $packaging,
        ?string $sheetSize,
    ): void {
        $minimum = $this->options->minimumQuantity($mode, $material);
        if ($quantity < $minimum) {
            throw new \InvalidArgumentException(sprintf('Ce matériau nécessite au moins %d étiquettes.', $minimum));
        }
        if (!in_array($printingType, $this->options->printingTypes($mode, $material), true)) {
            throw new \InvalidArgumentException('Le type d’impression ne correspond pas au matériau.');
        }
        if (!in_array($shape, ['CL_KWADRAT_PROSTOKAT', 'CL_KOLO_OWAL', 'CL_DOWOLNY'], true)) {
            throw new \InvalidArgumentException('La forme de l’étiquette est invalide.');
        }
        $express = in_array($material, ['CL_PPKS24', 'CL_PPBKS24'], true);
        if ($express && 'CL_DOWOLNY' === $shape) {
            throw new \InvalidArgumentException('La forme libre n’est pas disponible pour ce matériau 24 h.');
        }
        if ('CL_KWADRAT_PROSTOKAT' === $shape) {
            if (!in_array($corner, ['CORNER_ROUNDED', 'CORNER_STRAIGHT'], true)) {
                throw new \InvalidArgumentException('Choisissez le type de coins.');
            }
        } elseif (null !== $corner) {
            throw new \InvalidArgumentException('Le type de coins ne concerne que les étiquettes rectangulaires.');
        }

        if (LabelCalculatorMode::Sheets === $mode) {
            $sizes = array_column($this->options->sheetSizes(), 'code');
            if (null === $sheetSize || !in_array($sheetSize, $sizes, true) || null !== $application || null !== $packaging) {
                throw new \InvalidArgumentException('Les paramètres de feuilles sont invalides.');
            }

            return;
        }
        if (null !== $sheetSize || !in_array($application, ['manual', 'auto'], true) || !in_array($packaging, ['thimble', 'carton'], true)) {
            throw new \InvalidArgumentException('Les paramètres de conditionnement sont invalides.');
        }
        if ('carton' === $packaging && ('auto' === $application || $express)) {
            throw new \InvalidArgumentException('Le boîtier de distribution n’est pas disponible pour cette configuration.');
        }
    }
}
