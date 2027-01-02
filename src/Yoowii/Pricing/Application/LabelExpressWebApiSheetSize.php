<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

/** Converts the currently observed public form codes to the March 2025 WebAPI codes. */
final class LabelExpressWebApiSheetSize
{
    public function fromPublicCode(string $code): int
    {
        return match ($code) {
            '1' => 0,
            '2' => 1,
            '3' => 2,
            '4' => 3,
            '5' => 4,
            '6' => 5,
            '7' => 6,
            '8' => 7,
            default => throw new \InvalidArgumentException('Le format de feuille est invalide.'),
        };
    }
}
