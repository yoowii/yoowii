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

        // TODO Label Express: confirm 24 h material codes and motif counts above 30 in WebAPI.
        if (in_array(0, $designs->quantities(), true)) {
            throw new \InvalidArgumentException('Chaque motif doit recevoir au moins une étiquette.');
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
                'file_quantity' => 1 === count($designs->quantities()) ? 'one' : 'more',
                'theme_count' => count($designs->quantities()),
                'shape' => 'CL_DOWOLNY' === $shape ? 'CL_ANY' : $shape,
                'corner_type' => $corner ?? '',
                'treatment' => 'lack',
                'treatment_special_varnish' => 'none',
                'treatment_special_foil' => 'none',
                'perforation' => 'no',
                'application_method' => 'manual',
                'package' => 'thimble',
                'thimble_radius' => 76,
                'carton_count' => 0,
                'thimble_count' => 0,
                'winding_method' => 0,
                'resolution' => 'standard',
                'resolution_value' => 0,
                'sheet_size' => '',
            ],
        ];
    }
}
