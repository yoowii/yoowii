<?php

declare(strict_types=1);

namespace App\Yoowii\Sourcing\Application;

use App\Entity\Product\Product;
use App\Entity\Product\ProductVariant;
use App\Yoowii\Commerce\Domain\FulfillmentType;
use App\Yoowii\Sourcing\Domain\FixedSupplierRouter;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Model\SupplierRoute;
use App\Yoowii\Sourcing\Domain\SupplierIntegrationMode;

/** Publication never activates unrelated products, routes or mappings. */
final readonly class LabelExpressPublicationPolicy
{
    public function __construct(private FixedSupplierRouter $router)
    {
    }

    /** @param list<SupplierRoute> $routes
     *  @param list<SupplierProductMappingVersion> $mappings
     */
    public function assertPublishable(SupplierProductMappingVersion $mapping, ?Product $product, array $routes, array $mappings, \DateTimeImmutable $now): void
    {
        $supplierProduct = $mapping->supplierProduct();
        $supplier = $supplierProduct->supplier();
        if ('labelexpress' !== $supplier->code() || !$supplier->isActive() || !$supplierProduct->isActive() || !in_array($supplier->integrationMode(), [SupplierIntegrationMode::Api, SupplierIntegrationMode::Hybrid], true)) {
            throw new \DomainException('Le fournisseur et sa référence Label Express doivent être actifs en mode API.');
        }
        $configuration = $mapping->configurationMapping();
        if (['yoowii' => ['configurator_driver' => 'labelexpress_labels']] !== $configuration) {
            throw new \DomainException('Le mapping de base doit contenir uniquement le driver Label Express attendu.');
        }
        if (!$mapping->isEffectiveAt($now) || null !== $mapping->archivedAt()) {
            throw new \DomainException('Le mapping doit être actif, applicable et non archivé.');
        }
        if (!$product instanceof Product || $product->getCode() !== $mapping->yoowiiProductCode() || !$product->isEnabled() || FulfillmentType::Print !== $product->getFulfillmentType()) {
            throw new \DomainException('Le produit Sylius print correspondant doit être actif.');
        }
        $variant = $product->getEnabledVariants()->first();
        $variantCode = $variant instanceof ProductVariant ? $variant->getCode() : null;
        if (!is_string($variantCode) || 1 !== preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/D', $variantCode)) {
            throw new \DomainException('Le produit doit posséder une variante commerciale active.');
        }
        $definition = $mapping->printProductDefinition();
        $definitionCode = $definition?->productCode() ?? $product->getPrintDefinitionCode();
        if (!is_string($definitionCode) || 1 !== preg_match('/^PRINT_[A-Z0-9_]+$/D', $definitionCode) || (null !== $definition && !$definition->active())) {
            throw new \DomainException('La définition de configurateur doit être valide et active.');
        }

        try {
            $ranked = $this->router->rank($mapping->yoowiiProductCode(), $now, $routes);
        } catch (\DomainException) {
            throw new \DomainException('Configurez des routes actives et des priorités sans conflit.');
        }
        $matching = array_filter($ranked, static fn (SupplierRoute $route): bool => $route->supplierProduct() === $supplierProduct);
        if ([] === $matching) {
            throw new \DomainException('Une route active vers cette référence fournisseur est nécessaire.');
        }
        foreach ($mappings as $other) {
            if ($other === $mapping || !$other->isActive() || null === $other->publishedAt() || null !== $other->archivedAt()) {
                continue;
            }
            if ($other->supplierProduct() !== $supplierProduct || $other->yoowiiProductCode() !== $mapping->yoowiiProductCode()) {
                continue;
            }
            if ((null === $mapping->effectiveUntil() || $other->effectiveFrom() < $mapping->effectiveUntil()) && (null === $other->effectiveUntil() || $mapping->effectiveFrom() < $other->effectiveUntil())) {
                throw new \DomainException('Une autre version publiée couvre cette période. Désactivez-la avant publication.');
            }
        }
    }
}
