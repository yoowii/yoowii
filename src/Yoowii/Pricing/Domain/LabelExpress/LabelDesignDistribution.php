<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Domain\LabelExpress;

/** Quantity allocated to each design, in customer-visible order. */
final readonly class LabelDesignDistribution
{
    /** @var list<int> */
    private array $quantities;

    /** @param array<array-key, mixed> $quantities */
    public function __construct(
        private int $total,
        array $quantities,
    ) {
        if ($total < 1 || !array_is_list($quantities) || count($quantities) < 1 || count($quantities) > 50) {
            throw new \InvalidArgumentException('La quantité ou le nombre de motifs est invalide.');
        }

        $allocated = 0;
        $validated = [];
        foreach ($quantities as $quantity) {
            if (!is_int($quantity) || $quantity < 0 || $quantity > $total - $allocated) {
                throw new \InvalidArgumentException('La répartition des étiquettes est invalide.');
            }
            $allocated += $quantity;
            $validated[] = $quantity;
        }

        if ($allocated !== $total) {
            throw new \InvalidArgumentException('La totalité des étiquettes doit être répartie entre les motifs.');
        }
        $this->quantities = $validated;
    }

    public function total(): int
    {
        return $this->total;
    }

    /** @return list<int> */
    public function quantities(): array
    {
        return $this->quantities;
    }
}
