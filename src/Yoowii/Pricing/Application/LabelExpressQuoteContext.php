<?php

declare(strict_types=1);

namespace App\Yoowii\Pricing\Application;

use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Model\SupplierRoute;

/** Bind the submitted form to the route and mapping displayed to the customer. */
final class LabelExpressQuoteContext
{
    public static function csrfId(string $productCode, SupplierProductMappingVersion $mapping, SupplierRoute $route): string
    {
        $mappingId = $mapping->id();
        $routeId = $route->id();
        if (null === $mappingId || null === $routeId) {
            throw new \DomainException('Le sourcing Label Express est indisponible.');
        }

        return sprintf('labelexpress_quote_%s_%d_%d', $productCode, $routeId, $mappingId);
    }
}
