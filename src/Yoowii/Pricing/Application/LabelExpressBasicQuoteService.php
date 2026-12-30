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
    ) {
    }

    /** @return array{currency: string, selected_quantity: int, offers: list<array{quantity: int, total: int}>} */
    public function quote(
        LabelDimensions $dimensions,
        LabelDesignDistribution $designs,
        string $material,
        string $printingType,
        string $shape,
        ?string $corner,
        string $token,
        PrintPricingPolicy $policy,
    ): array {
        $request = $this->builder->build($dimensions, $designs, $material, $printingType, $shape, $corner);
        $quantity = $request['quantity'];
        $prices = $this->gateway->quote($request['parameters'], [$quantity], $token, 'EUR');

        return $this->retailCalculator->calculate($quantity, $prices, $policy);
    }
}
