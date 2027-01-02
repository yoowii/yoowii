<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;

/** Snapshot of values observed on the French Label Express calculator on 2026-12-30. */
final class LabelExpressLabelOptions
{
    /** @var list<string> */
    private const SMALL_QUANTITY_MATERIALS = ['CL_PPKS', 'CL_PPKM', 'CL_PPBKS', 'CL_PPBKM', 'CL_PPTKS'];

    /** @var list<string> */
    private const WHITE_INK_MATERIALS = ['CL_PPKZ', 'CL_PRKM', 'CL_PPTKS', 'CL_PPSKM', 'WS_HOLO'];

    /** @return list<array{code: string, label: string}> */
    public function materials(LabelCalculatorMode $mode): array
    {
        $basic = [
            ['code' => 'CL_PPKS', 'label' => 'Papier blanc mi-brillant, colle standard'],
            ['code' => 'CL_PPKM', 'label' => 'Papier blanc mi-brillant, colle forte'],
            ['code' => 'CL_PPKS24', 'label' => 'Papier blanc mi-brillant, colle standard (24h)'],
            ['code' => 'CL_PPBKS', 'label' => 'Film PP blanc, colle standard'],
            ['code' => 'CL_PPBKM', 'label' => 'Film PP blanc, colle forte'],
            ['code' => 'CL_PPTKS', 'label' => 'Film PP transparent, colle standard'],
            ['code' => 'CL_PPBKS24', 'label' => 'Film PP blanc, colle standard (24h)'],
        ];
        $advanced = [
            ['code' => 'CL_PPKS', 'label' => 'Papier blanc mi-brillant, colle standard'],
            ['code' => 'CL_PPKM', 'label' => 'Papier blanc mi-brillant, colle forte'],
            ['code' => 'CL_PPKO', 'label' => 'Papier blanc mi-brillant, colle enlevable'],
            ['code' => 'CL_PPKZ', 'label' => 'Papier doré, colle forte'],
            ['code' => 'CL_PRKM', 'label' => 'Papier argenté, colle forte'],
            ['code' => 'CL_PPBKS', 'label' => 'Film PP blanc, colle standard'],
            ['code' => 'CL_PPBKM', 'label' => 'Film PP blanc, colle forte'],
            ['code' => 'CL_PPBKSS', 'label' => 'Film PP blanc, colle standard spéciale'],
            ['code' => 'CL_PPBKO', 'label' => 'Film PP blanc, colle enlevable'],
            ['code' => 'CL_PPTKS', 'label' => 'Film PP transparent, colle standard'],
            ['code' => 'CL_PPSKM', 'label' => 'Film PP argenté, colle forte'],
            ['code' => 'WS_HOLO', 'label' => 'Film holographique, colle standard'],
            ['code' => 'CL_PPBKOP', 'label' => 'Film PP blanc, colle opaque'],
            ['code' => 'CL_PETBKS', 'label' => 'Film blanc PET, colle standard'],
        ];
        $premium = [
            ['code' => 'WS_PEARLY', 'label' => 'Pearly sun, colle forte'],
            ['code' => 'WS_MARTELE', 'label' => 'Martelé cream, colle forte'],
            ['code' => 'WS_IVORY_300', 'label' => 'Ivory 300, colle forte'],
            ['code' => 'WS_ICY', 'label' => 'Icy white, colle standard'],
            ['code' => 'WS_IVORY_305', 'label' => 'Ivory 305, colle forte'],
            ['code' => 'WS_VERGE_CREME', 'label' => 'Verge creme, colle standard'],
            ['code' => 'WS_VERGE_BLANC', 'label' => 'Verge blanc, colle standard'],
            ['code' => 'WS_CREAM', 'label' => 'Cream felt, colle forte'],
            ['code' => 'WS_ECO', 'label' => 'Eco craft, colle forte'],
            ['code' => 'CL_PPKZ', 'label' => 'Papier doré, colle forte'],
            ['code' => 'CL_PRKM', 'label' => 'Papier argenté, colle forte'],
            ['code' => 'CL_PPTKS', 'label' => 'Film PP transparent, colle standard'],
            ['code' => 'WS_HOLO', 'label' => 'Film holographique, colle standard'],
        ];

        return match ($mode) {
            LabelCalculatorMode::Basic => $basic,
            LabelCalculatorMode::Advanced, LabelCalculatorMode::Sheets => $advanced,
            LabelCalculatorMode::Premium => $premium,
        };
    }

    /** @return list<array{code: string, label: string}> */
    public function sheetSizes(): array
    {
        return [
            ['code' => '1', 'label' => 'A6'],
            ['code' => '2', 'label' => 'A5'],
            ['code' => '3', 'label' => 'A4'],
            ['code' => '4', 'label' => 'A3'],
            ['code' => '5', 'label' => '100 x 100 mm'],
            ['code' => '6', 'label' => '150 x 150 mm'],
            ['code' => '7', 'label' => '210 x 210 mm'],
            ['code' => '8', 'label' => '300 x 300 mm'],
        ];
    }

    public function minimumQuantity(LabelCalculatorMode $mode, string $material): int
    {
        $this->assertMaterial($mode, $material);

        return in_array($material, self::SMALL_QUANTITY_MATERIALS, true) ? 1 : 500;
    }

    /** @return list<string> */
    public function printingTypes(LabelCalculatorMode $mode, string $material): array
    {
        $this->assertMaterial($mode, $material);

        return in_array($material, self::WHITE_INK_MATERIALS, true)
            ? ['printcmyk', 'printwhite', 'printcmyk-white']
            : ['printcmyk'];
    }

    private function assertMaterial(LabelCalculatorMode $mode, string $material): void
    {
        foreach ($this->materials($mode) as $option) {
            if ($option['code'] === $material) {
                return;
            }
        }

        throw new \InvalidArgumentException('Le matériau ne correspond pas au mode sélectionné.');
    }
}
