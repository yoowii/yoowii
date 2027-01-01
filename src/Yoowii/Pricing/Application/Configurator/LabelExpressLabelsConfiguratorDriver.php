<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application\Configurator;

/** Dedicated basic-label storefront; advanced supplier modes are not exposed yet. */
final class LabelExpressLabelsConfiguratorDriver implements PrintConfiguratorDriver
{
    public function code(): string
    {
        return 'labelexpress_labels';
    }

    public function presentationMode(): string
    {
        return 'labelexpress-labels';
    }

    public function usesSupplierRefresh(): bool
    {
        return false;
    }

    public function usesMatrixCombinations(): bool
    {
        return false;
    }

    public function usesSupplierDocument(): bool
    {
        return false;
    }
}

