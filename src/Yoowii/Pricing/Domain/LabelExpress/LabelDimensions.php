<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Domain\LabelExpress;

/** Dimensions in millimetres. Further mode and material constraints are supplier-specific. */
final readonly class LabelDimensions
{
    public function __construct(
        private int $width,
        private int $height,
    ) {
        if ($width < 20 || $height < 20) {
            throw new \InvalidArgumentException('Les dimensions doivent être au minimum de 20 mm.');
        }

        if (min($width, $height) > 320) {
            throw new \InvalidArgumentException('Le plus petit côté ne peut pas dépasser 320 mm.');
        }
    }

    public function width(): int
    {
        return $this->width;
    }

    public function height(): int
    {
        return $this->height;
    }
}
