<?php

declare(strict_types=1);

namespace App\Yoowii\Sourcing\Application;

use App\Entity\Product\Product;
use App\Yoowii\Pricing\Application\Message\CalculateLabelExpressBasicQuote;
use App\Yoowii\Sourcing\Domain\Model\SupplierProduct;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Model\SupplierRoute;
use App\Yoowii\Sourcing\Domain\Repository\SupplierRouteRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

final readonly class LabelExpressPublicationService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private SupplierRouteRepository $routes,
        private LabelExpressPublicationPolicy $policy,
        private MessageBusInterface $bus,
    ) {
    }

    /** Returns false when this mapping was already published. */
    public function publish(SupplierProductMappingVersion $mapping, \DateTimeImmutable $now): bool
    {
        $mappingId = $mapping->id();
        $supplierProductId = $mapping->supplierProduct()->id();
        if (null === $mappingId || null === $supplierProductId) {
            throw new \DomainException('Le mapping et la référence fournisseur doivent être enregistrés.');
        }
        $this->assertState($this->entityManager, $mapping, $this->routes->findCandidates($mapping->yoowiiProductCode(), $now), $now);
        $connection = $this->entityManager->getConnection();
        $state = $connection->fetchAssociative('SELECT active, published_at, archived_at FROM yoowii_supplier_product_mapping_version WHERE id = ?', [$mappingId]);
        if (!is_array($state) || !in_array($state['active'] ?? null, [1, '1', true], true) || null !== ($state['archived_at'] ?? null)) {
            throw new \DomainException('Le mapping doit être actif et non archivé.');
        }
        if (null !== ($state['published_at'] ?? null)) {
            return false;
        }

        try {
            $result = $this->bus->dispatch(new CalculateLabelExpressBasicQuote(30, 30, 12000, 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED'))->last(HandledStamp::class)?->getResult();
        } catch (\Throwable) {
            throw new \DomainException('Le contrôle du devis Label Express a échoué. Vérifiez la connexion et les accès fournisseur.');
        }
        $offers = is_array($result) ? ($result['offers'] ?? null) : null;
        $offer = is_array($offers) && array_is_list($offers) && 1 === count($offers) ? $offers[0] : null;
        if (!is_array($result) || 'EUR' !== ($result['currency'] ?? null) || 12000 !== ($result['selected_quantity'] ?? null) || !is_array($offer) || 12000 !== ($offer['quantity'] ?? null) || !is_int($offer['total'] ?? null) || $offer['total'] < 1) {
            throw new \DomainException('Le contrôle du devis Label Express a retourné un résultat invalide.');
        }

        // Serialize publications for the same supplier reference; never hold this lock during the HTTP call.
        return $connection->transactional(function () use ($connection, $mappingId, $supplierProductId): bool {
            // A fresh unit of work reads current rows without refreshing readonly entity properties.
            $fresh = new EntityManager($connection, $this->entityManager->getConfiguration());

            try {
                $supplierProduct = $fresh->find(SupplierProduct::class, $supplierProductId, LockMode::PESSIMISTIC_WRITE);
                $current = $fresh->find(SupplierProductMappingVersion::class, $mappingId, LockMode::PESSIMISTIC_WRITE);
                if (!$supplierProduct instanceof SupplierProduct || !$current instanceof SupplierProductMappingVersion || $current->supplierProduct() !== $supplierProduct) {
                    throw new \DomainException('Le mapping ou sa référence fournisseur est indisponible.');
                }
                $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
                /** @var list<SupplierRoute> $routes */
                $routes = $fresh->getRepository(SupplierRoute::class)->findBy(['yoowiiProductCode' => $current->yoowiiProductCode()]);
                $this->assertState($fresh, $current, $routes, $now);
                if (null !== $current->publishedAt()) {
                    return false;
                }
                $current->markPublished($now);
                $fresh->flush();

                return true;
            } finally {
                $fresh->close();
            }
        });
    }

    /** @param list<SupplierRoute> $routes */
    private function assertState(EntityManagerInterface $manager, SupplierProductMappingVersion $mapping, array $routes, \DateTimeImmutable $now): void
    {
        $product = $manager->getRepository(Product::class)->findOneBy(['code' => $mapping->yoowiiProductCode()]);
        /** @var list<SupplierProductMappingVersion> $mappings */
        $mappings = $manager->getRepository(SupplierProductMappingVersion::class)->findBy([
            'supplierProduct' => $mapping->supplierProduct(),
            'yoowiiProductCode' => $mapping->yoowiiProductCode(),
            'active' => true,
        ]);
        $this->policy->assertPublishable($mapping, $product instanceof Product ? $product : null, $routes, $mappings, $now);
    }
}
