<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelDesignDistribution;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDimensions;

/** Limits documented for Label Express WebAPI on 17 March 2025. */
final class LabelExpressWebApiRules
{
    private const MATERIALS = [
        'CL_PPKS', 'CL_PPKM', 'CL_PPKO', 'CL_PPKZ', 'CL_PRKM', 'CL_PPBKS', 'CL_PPBKM',
        'CL_PPBKSS', 'CL_PPBKO', 'CL_PPTKS', 'CL_PPSKM', 'CL_PPBKOP', 'CL_PETBKS',
        'WS_PEARLY', 'WS_MARTELE', 'WS_IVORY_300', 'WS_ICY', 'WS_IVORY_305', 'WS_VERGE_CREME',
        'WS_VERGE_BLANC', 'WS_CREAM', 'WS_ECO',
        // TODO Label Express: confirm WebAPI support for these 24 h and holographic material codes.
        'CL_PPKS24', 'CL_PPBKS24', 'WS_HOLO',
    ];

    public function validate(LabelDimensions $dimensions, LabelDesignDistribution $designs, string $material): void
    {
        if ($dimensions->width() > 1000 || $dimensions->height() > 1000) {
            throw new \InvalidArgumentException('Les dimensions WebAPI ne doivent pas dépasser 1 000 mm.');
        }
        // TODO Label Express: confirm quantities below 500, available in the supplier form.
        if (count($designs->quantities()) > 50) {
            throw new \InvalidArgumentException('Le formulaire accepte au maximum 50 motifs.');
        }
        if (!in_array($material, self::MATERIALS, true)) {
            throw new \InvalidArgumentException('Ce matériau n’est pas documenté pour cette version de la WebAPI.');
        }
    }
}
