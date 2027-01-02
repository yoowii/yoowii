<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelDesignDistribution;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDimensions;
use App\Yoowii\Pricing\Domain\Print\PrintPricingPolicy;

/** Experimental server-side path; callers must supply trusted credentials and pricing policy. */
final readonly class LabelExpressBasicQuoteService
{
    public function __construct(
        private LabelExpressBasicQuoteRequestBuilder $builder,
        private LabelExpressSupplierPriceGateway $gateway,
        private LabelExpressRetailPriceCalculator $retailCalculator,
        private ?LabelExpressExtendedQuoteRequestBuilder $extendedBuilder = null,
    ) {
    }

    /**
     * @param array<string, mixed>|null $extended
     *
     * @return array{currency: string, selected_quantity: int, offers: list<array{quantity: int, total: int, from: int}>, sheet_details?: array{labels_per_sheet: int, sheet_count: int}, shipping_date?: string}
     */
    public function quote(
        LabelDimensions $dimensions,
        LabelDesignDistribution $designs,
        string $material,
        string $printingType,
        string $shape,
        ?string $corner,
        string $token,
        PrintPricingPolicy $policy,
        bool $includeQuantityOffers = false,
        ?array $extended = null,
    ): array {
        if (null !== $extended && null === $this->extendedBuilder) {
            throw new \LogicException('Le calcul étendu est indisponible.');
        }
        $request = null === $extended
            ? $this->builder->build($dimensions, $designs, $material, $printingType, $shape, $corner)
            : $this->extendedBuilder->buildFromPayload($extended, $dimensions, $designs, $material, $printingType, $shape, $corner);
        $quantity = $request['quantity'];
        $quantities = [$quantity];
        if ($includeQuantityOffers) {
            foreach ([2, 5, 10] as $factor) {
                if ($quantity <= intdiv(1000000, $factor)) {
                    $quantities[] = $quantity * $factor;
                }
            }
        }
        $prices = $this->gateway->quote($request['parameters'], $quantities, $token, 'EUR');

        $result = $this->retailCalculator->calculate($quantity, $prices, $policy);
        $shippingDate = $this->gateway->shippingDate($request['parameters'], $quantity);

        return null === $shippingDate ? $result : [...$result, 'shipping_date' => $shippingDate];
    }
}
