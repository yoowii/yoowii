<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;

/** Projects fields for the public calculator contract; this does not send or validate a quote. */
final class LabelExpressPublicFormFields
{
    private const FIELDS = [
        'width', 'height', 'material_type', 'package', 'file_quantity', 'type_of_printing', 'shape',
        'treatment_special_varnish', 'treatment_special_foil', 'treatment_foil_3d_color',
        'treatment_foil_3dmax_color', 'corner_type', 'treatment', 'treatment_lamination_type',
        'treatment_painting_type', 'perforation', 'application_method', 'resolution_value', 'sheet_size',
        'carton_count', 'thimble_count', 'thimble_radius', 'winding_method', 'theme_count',
        'sheet-label-count-value', 'sheet-count-value',
    ];

    /**
     * The product ID must come from trusted server configuration and the fields must already be validated.
     *
     * @param array<array-key, mixed> $fields
     *
     * @return array<string, int|string>
     */
    public function build(int $productId, LabelCalculatorMode $mode, int $quantity, array $fields): array
    {
        if ($productId < 1 || $quantity < 1) {
            throw new \InvalidArgumentException('Le produit ou la quantité est invalide.');
        }
        $result = [
            'product_id' => $productId,
            'calculator_type' => match ($mode) {
                LabelCalculatorMode::Basic => 'podstawowy',
                LabelCalculatorMode::Advanced => 'zaawansowany',
                LabelCalculatorMode::Premium => 'specjalny',
                LabelCalculatorMode::Sheets => 'arkusze',
            },
            'cost' => $quantity,
        ];
        foreach ($fields as $key => $value) {
            if (!is_string($key) || !in_array($key, self::FIELDS, true) || (!is_string($value) && !is_int($value))) {
                throw new \InvalidArgumentException('Un champ du calculateur public est invalide.');
            }
            $result[$key] = $value;
        }

        return $result;
    }
}
