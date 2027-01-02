<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelDesignDistribution;

/** Customer allocations are retained for production; only the count is sent to Label Express. */
#[\Symfony\Component\DependencyInjection\Attribute\Exclude]
final readonly class LabelExpressDesignSelection
{
    /** @param list<array{name: string, quantity: int|null}> $items */
    private function __construct(private int $total, private array $items)
    {
    }

    /** @param array<array-key, mixed>|null $items */
    public static function fromItems(int $total, ?array $items): self
    {
        $items ??= [['name' => '', 'quantity' => $total]];
        // TODO Label Express: confirm whether WebAPI accepts the form's 31–50 motifs.
        if ($total < 1 || !array_is_list($items) || count($items) < 1 || count($items) > 50 || count($items) > $total) {
            throw new \InvalidArgumentException('Le nombre de motifs est invalide.');
        }
        $validated = [];
        $sum = 0;
        foreach ($items as $item) {
            if (!is_array($item) || array_diff(array_keys($item), ['name', 'quantity']) || !is_string($item['name'] ?? null) || strlen($item['name']) > 200 || preg_match('/[\x00-\x1F\x7F]/', $item['name'])) {
                throw new \InvalidArgumentException('Le nom du motif est invalide.');
            }
            $quantity = $item['quantity'] ?? null;
            if (null !== $quantity && (!is_int($quantity) || $quantity < 1 || $quantity > $total)) {
                throw new \InvalidArgumentException('La quantité du motif est invalide.');
            }
            $sum += $quantity ?? 0;
            $validated[] = ['name' => trim($item['name']), 'quantity' => $quantity];
        }
        if ($sum > $total) {
            throw new \InvalidArgumentException('La répartition dépasse la quantité commandée.');
        }

        return new self($total, $validated);
    }

    public function complete(): bool
    {
        if (1 === count($this->items)) {
            return $this->items[0]['quantity'] === $this->total;
        }
        $sum = 0;
        foreach ($this->items as $item) {
            if ('' === $item['name'] || null === $item['quantity']) {
                return false;
            }
            $sum += $item['quantity'];
        }

        return $sum === $this->total;
    }

    public function distribution(): LabelDesignDistribution
    {
        // An incomplete allocation is only a price preview; it is never issued as a cart quote.
        $quantities = $this->complete() ? array_column($this->items, 'quantity') : array_fill(0, count($this->items), 1);
        if (!$this->complete()) {
            $quantities[0] = $this->total - count($this->items) + 1;
        }

        return new LabelDesignDistribution($this->total, $quantities);
    }

    /** @return list<array{name: string, quantity: int|null}> */
    public function items(): array
    {
        return $this->items;
    }
}
