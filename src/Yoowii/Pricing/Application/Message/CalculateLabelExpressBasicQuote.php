<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application\Message;

/** Input only: credentials and pricing policy are resolved on the server. */
final readonly class CalculateLabelExpressBasicQuote
{
    /** @param array<string, mixed>|null $extended
     * @param array<array-key, mixed>|null $designs
     */
    public function __construct(
        public int $width,
        public int $height,
        public int $quantity,
        public string $material,
        public string $printingType,
        public string $shape,
        public ?string $corner,
        public bool $includeQuantityOffers = false,
        public ?array $extended = null,
        public ?array $designs = null,
    ) {
    }
}
