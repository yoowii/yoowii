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

    /**
     * @param array<string, mixed> $payload
     *
     * @return array{quantity: int, parameters: array<string, int|string>}
     */
    public function buildFromPayload(array $payload, LabelDimensions $dimensions, LabelDesignDistribution $designs, string $material, string $printingType, string $shape, ?string $corner): array
    {
        // TODO Label Express: confirm whether WebAPI accepts the same foil colour fields as its public calculator.
        $foilColor = $payload['foil_color'] ?? null;
        unset($payload['foil_color']);
        if (null !== $foilColor && !is_string($foilColor)) {
            throw new \InvalidArgumentException('La couleur de dorure est invalide.');
        }
        $keys = ['mode', 'application', 'packaging', 'sheet_size', 'treatment', 'varnish_type', 'lamination_type', 'special_varnish', 'special_foil', 'perforation', 'carton_count', 'roll_count', 'core_diameter', 'orientation'];
        if ([] !== array_diff(array_keys($payload), $keys) || [] !== array_diff($keys, array_keys($payload))) {
            throw new \InvalidArgumentException('Les options du configurateur sont invalides.');
        }
        foreach (array_slice($keys, 0, 10) as $key) {
            if (null !== $payload[$key] && !is_string($payload[$key])) {
                throw new \InvalidArgumentException('Une option du configurateur est invalide.');
            }
        }
        foreach (array_slice($keys, 10) as $key) {
            if (null !== $payload[$key] && !is_int($payload[$key])) {
                throw new \InvalidArgumentException('Une quantité ou orientation est invalide.');
            }
        }
        /** @var array{mode: string|null, application: string|null, packaging: string|null, sheet_size: string|null, treatment: string|null, varnish_type: string|null, lamination_type: string|null, special_varnish: string|null, special_foil: string|null, perforation: string|null, carton_count: int|null, roll_count: int|null, core_diameter: int|null, orientation: int|null} $validated */
        $validated = $payload;
        $mode = is_string($validated['mode']) ? LabelCalculatorMode::tryFrom($validated['mode']) : null;
        if (null === $mode) {
            throw new \InvalidArgumentException('Ce mode ou cette dorure ne sont pas disponibles.');
        }

        $result = $this->build(
            $mode,
            $dimensions,
            $designs,
            $material,
            $printingType,
            $shape,
            $corner,
            $validated['application'],
            $validated['packaging'],
            $validated['sheet_size'],
            $validated['treatment'],
            $validated['varnish_type'],
            $validated['lamination_type'],
            $validated['special_varnish'],
            $validated['special_foil'],
            $validated['perforation'],
            $validated['carton_count'],
            $validated['roll_count'],
            $validated['core_diameter'],
            $validated['orientation'],
        );
        $foil = $validated['special_foil'];
        if ('foil-3d' === $foil || 'foil-3dmax' === $foil) {
            if (!in_array($foilColor, ['gold-' . $foil, 'silver-' . $foil], true)) {
                throw new \InvalidArgumentException('Choisissez une couleur de dorure valide.');
            }
            $key = 'foil-3d' === $foil ? 'treatment_foil_3d_color' : 'treatment_foil_3dmax_color';
            $result['parameters'][$key] = $foilColor;
        } elseif (null !== $foilColor) {
            throw new \InvalidArgumentException('La couleur ne correspond pas à la dorure.');
        }

        return $result;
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
        if (LabelCalculatorMode::Sheets === $mode && null !== $sheetSize) {
            $sheetDimensions = [[105, 148], [148, 210], [210, 297], [297, 420], [100, 100], [150, 150], [210, 210], [300, 300]];
            [$sheetWidth, $sheetHeight] = $sheetDimensions[$this->sheetSizes->fromPublicCode($sheetSize)] ?? throw new \LogicException('Format de feuille indisponible.');
            $width = $dimensions->width();
            $height = $dimensions->height();
            if (!(($width <= $sheetWidth && $height <= $sheetHeight) || ($width <= $sheetHeight && $height <= $sheetWidth))) {
                throw new \InvalidArgumentException('Les dimensions de l’étiquette dépassent le format de la feuille.');
            }
        }
        if ('carton' === $packaging) {
            // Same dispenser size constraint as the WordPress supplier form.
            if ($dimensions->width() >= 120 || $dimensions->height() >= 120) {
                throw new \InvalidArgumentException('Le boîtier nécessite des dimensions inférieures à 120 mm.');
            }
            // TODO Label Express: confirm the WebAPI limit for the 1–50 dispensers offered by the supplier form.
            if (null === $cartonCount || $cartonCount < 1 || $cartonCount > 50) {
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
            'shape' => 'CL_DOWOLNY' === $shape ? 'CL_ANY' : $shape,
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
