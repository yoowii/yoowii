<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelCalculatorMode;

/** Validates the finishing controls observed on the French supplier form. */
final class LabelExpressFinishingValidator
{
    public function validate(
        LabelCalculatorMode $mode,
        ?string $treatment,
        ?string $varnishType,
        ?string $laminationType,
        ?string $specialVarnish,
        ?string $specialFoil,
        ?string $perforation,
    ): void {
        if (LabelCalculatorMode::Basic === $mode) {
            if (null !== $treatment || null !== $varnishType || null !== $laminationType || null !== $specialVarnish || null !== $specialFoil || null !== $perforation) {
                throw new \InvalidArgumentException('Les finitions ne sont pas proposées dans le mode de base.');
            }

            return;
        }

        if (LabelCalculatorMode::Premium === $mode) {
            if (null !== $treatment || null !== $varnishType || null !== $laminationType) {
                throw new \InvalidArgumentException('Cette finition n’est pas proposée dans le mode premium.');
            }
        } else {
            if (!in_array($treatment, ['lack', 'painting', 'lamination'], true)) {
                throw new \InvalidArgumentException('Choisissez une finition valide.');
            }
            if ('painting' === $treatment) {
                if (!in_array($varnishType, ['matt-varnish', 'flash-varnish'], true) || null !== $laminationType) {
                    throw new \InvalidArgumentException('Le type de vernis est invalide.');
                }
            } elseif ('lamination' === $treatment) {
                if (!in_array($laminationType, ['matt-foil', 'flash-foil', 'softtouch-foil'], true) || null !== $varnishType) {
                    throw new \InvalidArgumentException('Le type de lamination est invalide.');
                }
            } elseif (null !== $varnishType || null !== $laminationType) {
                throw new \InvalidArgumentException('Une sous-option de finition ne correspond pas à la finition choisie.');
            }
        }

        if (!in_array($specialVarnish, ['none', 'varnish-3d', 'varnish-3dmax'], true) || !in_array($specialFoil, ['none', 'foil-3d', 'foil-3dmax'], true)) {
            throw new \InvalidArgumentException('Le raffinement spécial est invalide.');
        }
        if (LabelCalculatorMode::Sheets === $mode) {
            if (null !== $perforation) {
                throw new \InvalidArgumentException('La perforation n’est pas proposée pour les feuilles.');
            }
        } elseif (!in_array($perforation, ['no', 'yes'], true)) {
            throw new \InvalidArgumentException('Choisissez une perforation valide.');
        }
    }
}
