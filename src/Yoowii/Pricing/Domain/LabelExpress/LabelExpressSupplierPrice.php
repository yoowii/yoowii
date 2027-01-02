<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Domain\LabelExpress;

/** A normalized supplier price for one complete run, in minor currency units. */
final readonly class LabelExpressSupplierPrice
{
    public function __construct(
        private int $quantity,
        private int $amount,
        private string $currency,
        private ?int $labelsPerSheet = null,
        private ?int $sheetCount = null,
    ) {
        // The pricing policy multiplies costs by up to 100000 basis points.
        $maxAmount = intdiv(\PHP_INT_MAX - 9999, 100000);
        if ((null === $labelsPerSheet) !== (null === $sheetCount) || (null !== $labelsPerSheet && $labelsPerSheet < 1) || (null !== $sheetCount && $sheetCount < 1)) {
            throw new \InvalidArgumentException('Les informations de feuilles sont invalides.');
        }
        if ($quantity < 1 || $amount < 1 || $amount > $maxAmount || 1 !== preg_match('/^[A-Z]{3}$/D', $currency)) {
            throw new \InvalidArgumentException('Le prix fournisseur normalisé est invalide.');
        }
    }

    public function quantity(): int
    {
        return $this->quantity;
    }

    public function amount(): int
    {
        return $this->amount;
    }

    public function labelsPerSheet(): ?int
    {
        return $this->labelsPerSheet;
    }

    public function sheetCount(): ?int
    {
        return $this->sheetCount;
    }

    public function currency(): string
    {
        return $this->currency;
    }
}
