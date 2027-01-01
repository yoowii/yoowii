<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDesignDistribution;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDimensions;

/** Prepares documented WebAPI fields; callers must retain the full design distribution. */
final readonly class LabelExpressExtendedQuoteRequestBuilder
{
    public function __construct(
        private LabelExpressConfigurationValidator $configurationValidator,
        private LabelExpressFinishingValidator $finishingValidator,
        private LabelExpressRollValidator $rollValidator,
        private LabelExpressWebApiRules $webApiRules,
        private LabelExpressWebApiSheetSize $sheetSizes,
    ) {
    }

    /** @return array{quantity: int, parameters: array<string, int|string>} */
    public function build(
        LabelCalculatorMode $mode,
        LabelDimensions $dimensions,
        LabelDesignDistribution $designs,
        string $material,
        string $printingType,
        string $shape,
        ?string $corner,
        ?string $application,
        ?string $packaging,
        ?string $sheetSize,
        ?string $treatment,
        ?string $varnishType,
        ?string $laminationType,
        ?string $specialVarnish,
        ?string $specialFoil,
        ?string $perforation,
        ?int $cartonCount,
        ?int $rollCount,
        ?int $coreDiameter,
        ?int $orientation,
    ): array {
        $this->webApiRules->validate($dimensions, $designs, $material);
        $this->configurationValidator->validate($mode, $material, $designs->total(), $printingType, $shape, $corner, $application, $packaging, $sheetSize);
        $this->finishingValidator->validate($mode, $treatment, $varnishType, $laminationType, $specialVarnish, $specialFoil, $perforation);
        $this->rollValidator->validate($application, $packaging, $rollCount, $coreDiameter, $orientation);
        if ('carton' === $packaging) {
            if (null === $cartonCount || $cartonCount < 0 || $cartonCount > 20) {
                throw new \InvalidArgumentException('Le nombre de boîtiers est invalide.');
            }
        } elseif (null !== $cartonCount) {
            throw new \InvalidArgumentException('Le nombre de boîtiers ne concerne que le conditionnement en boîtier.');
        }

        if (in_array(0, $designs->quantities(), true)) {
            throw new \InvalidArgumentException('Chaque motif doit recevoir au moins une étiquette.');
        }
        $count = count($designs->quantities());
        $parameters = [
            'width' => $dimensions->width(),
            'height' => $dimensions->height(),
            'material_type' => $material,
            'type_of_printing' => $printingType,
            'file_quantity' => 1 === $count ? 'one' : 'more',
            'theme_count' => $count,
            'shape' => $shape,
            'corner_type' => $corner ?? '',
            'treatment' => $treatment ?? 'lack',
            'treatment_special_varnish' => $specialVarnish ?? 'none',
            'treatment_special_foil' => $specialFoil ?? 'none',
            'perforation' => $perforation ?? 'no',
            'package' => $packaging ?? 'thimble',
            'thimble_radius' => $coreDiameter ?? 76,
            'carton_count' => $cartonCount ?? 0,
            'thimble_count' => $rollCount ?? 0,
            'winding_method' => $orientation ?? 0,
            'resolution' => 'standard',
            'resolution_value' => 0,
            'sheet_size' => null === $sheetSize ? '' : $this->sheetSizes->fromPublicCode($sheetSize),
        ];
        if (null !== $application) {
            $parameters['application_method'] = $application;
        }
        if (null !== $varnishType) {
            $parameters['treatment_painting_type'] = $varnishType;
        }
        if (null !== $laminationType) {
            $parameters['treatment_lamination_type'] = $laminationType;
        }

        return ['quantity' => $designs->total(), 'parameters' => $parameters];
    }
}
