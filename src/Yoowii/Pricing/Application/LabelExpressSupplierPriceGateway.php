<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelExpressSupplierPrice;

/** Server-side supplier boundary. Call only with a validated supplier configuration. */
interface LabelExpressSupplierPriceGateway
{
    /**
     * @param array<array-key, mixed> $parameters
     * @param array<array-key, mixed> $quantities
     *
     * @return list<LabelExpressSupplierPrice>
     */
    public function quote(array $parameters, array $quantities, string $token, string $currency): array;

    /**
     * @param array<string, int|string> $parameters
     *
     * @return string|null Estimated shipping date in ISO 8601 format (Y-m-d).
     */
    public function shippingDate(array $parameters, int $quantity): ?string;
}
