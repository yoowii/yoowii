<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelExpressSupplierPrice;
use App\Yoowii\Pricing\Domain\Print\PrintPricingPolicy;

/** Builds customer prices from normalized supplier prices; it does not call the supplier. */
final class LabelExpressRetailPriceCalculator
{
    /**
     * @param array<array-key, mixed> $supplierPrices
     *
     * @return array{currency: string, selected_quantity: int, offers: list<array{quantity: int, total: int, from: int}>, sheet_details?: array{labels_per_sheet: int, sheet_count: int}}
     */
    public function calculate(int $selectedQuantity, array $supplierPrices, PrintPricingPolicy $policy): array
    {
        if ($selectedQuantity < 1 || !array_is_list($supplierPrices) || [] === $supplierPrices || count($supplierPrices) > 25) {
            throw new \InvalidArgumentException('Les propositions de prix sont invalides.');
        }

        $currency = null;
        $quantities = [];
        $offers = [];
        $sheetDetails = null;
        foreach ($supplierPrices as $price) {
            if (!$price instanceof LabelExpressSupplierPrice || isset($quantities[$price->quantity()])) {
                throw new \InvalidArgumentException('Une proposition de prix fournisseur est invalide ou dupliquée.');
            }
            if (null !== $currency && $currency !== $price->currency()) {
                throw new \InvalidArgumentException('Les propositions fournisseur utilisent des devises différentes.');
            }
            $currency = $price->currency();
            $labelsPerSheet = $price->labelsPerSheet();
            $sheetCount = $price->sheetCount();
            if ($price->quantity() === $selectedQuantity && null !== $labelsPerSheet && null !== $sheetCount) {
                $sheetDetails = ['labels_per_sheet' => $labelsPerSheet, 'sheet_count' => $sheetCount];
            }
            $cost = $price->amount();
            $margin = $policy->calculateMargin($cost);
            $fee = $policy->handlingFee();
            if ($margin > \PHP_INT_MAX - $cost || $fee > \PHP_INT_MAX - $cost - $margin) {
                throw new \InvalidArgumentException('Le prix de vente dépasse la limite autorisée.');
            }
            $quantities[$price->quantity()] = true;
            // TEMPORAIRE : retirer le coût fournisseur de la réponse avant publication.
            $offers[] = ['quantity' => $price->quantity(), 'total' => $cost + $margin + $fee, 'from' => $cost];
        }

        if (!isset($quantities[$selectedQuantity])) {
            throw new \InvalidArgumentException('Le prix de la quantité demandée est absent.');
        }
        usort($offers, static fn (array $left, array $right): int => $left['quantity'] <=> $right['quantity']);

        return ['currency' => $currency, 'selected_quantity' => $selectedQuantity, 'offers' => $offers, ...($sheetDetails === null ? [] : ['sheet_details' => $sheetDetails])];
    }
}
