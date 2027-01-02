<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

/** Validates the standard roll controls; material-specific constraints are checked separately. */
final class LabelExpressRollValidator
{
    public function validate(?string $application, ?string $packaging, ?int $rollCount, ?int $coreDiameter, ?int $orientation): void
    {
        if ('auto' !== $application || 'thimble' !== $packaging) {
            if (null !== $rollCount || null !== $coreDiameter || null !== $orientation) {
                throw new \InvalidArgumentException('Les paramètres de bobine ne sont pas applicables.');
            }

            return;
        }

        if (null === $rollCount || $rollCount < 0 || $rollCount > 120 || !in_array($coreDiameter, [25, 38, 40, 50, 76], true) || null === $orientation || $orientation < 0 || $orientation > 8) {
            throw new \InvalidArgumentException('Les paramètres de bobine sont invalides.');
        }
    }
}
