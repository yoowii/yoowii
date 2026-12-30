<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDesignDistribution;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDimensions;

/** Prepares the restricted legacy request used by the initial supplier comparisons. */
final readonly class LabelExpressBasicQuoteRequestBuilder
{
    public function __construct(
        private LabelExpressConfigurationValidator $configurationValidator,
        private LabelExpressFinishingValidator $finishingValidator,
        private LabelExpressRollValidator $rollValidator,
        private LabelExpressWebApiRules $webApiRules,
    ) {
    }

    /** @return array{quantity: int, parameters: array<string, int|string>} */
    public function build(
        LabelDimensions $dimensions,
        LabelDesignDistribution $designs,
        string $material,
        string $printingType,
        string $shape,
        ?string $corner,
    ): array {
        $this->webApiRules->validate($dimensions, $designs, $material);

        // Express materials and multiple designs need their own verified supplier contract.
        if (1 !== count($designs->quantities()) || in_array($material, ['CL_PPKS24', 'CL_PPBKS24'], true)) {
            throw new \InvalidArgumentException('Cette configuration nécessite un parcours fournisseur complémentaire.');
        }

        $this->configurationValidator->validate(
            LabelCalculatorMode::Basic,
            $material,
            $designs->total(),
            $printingType,
            $shape,
            $corner,
            'manual',
            'thimble',
            null,
        );
        $this->finishingValidator->validate(LabelCalculatorMode::Basic, null, null, null, null, null, null);
        $this->rollValidator->validate('manual', 'thimble', null, null, null);

        return [
            'quantity' => $designs->total(),
            'parameters' => [
                'width' => $dimensions->width(),
                'height' => $dimensions->height(),
                'material_type' => $material,
                'type_of_printing' => $printingType,
                'file_quantity' => 'one',
                'theme_count' => 1,
                'shape' => $shape,
                'corner_type' => $corner ?? '',
                'treatment' => 'lack',
                'treatment_special_varnish' => 'none',
                'treatment_special_foil' => 'none',
                'perforation' => 'no',
                'application_method' => 'manual',
                'package' => 'thimble',
                'thimble_radius' => 0,
                'carton_count' => 0,
                'thimble_count' => 0,
                'winding_method' => 0,
                'resolution' => 'standard',
                'resolution_value' => 'standard',
                'sheet_size' => '',
            ],
        ];
    }
}
