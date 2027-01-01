<?php

declare(strict_types=1);

namespace App\Yoowii\Sourcing\Application;

use App\Entity\Product\Product;
use App\Yoowii\Pricing\Application\Message\CalculateLabelExpressBasicQuote;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Repository\SupplierRouteRepository;
use Doctrine\DBAL\LockMode;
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
        $this->assertState($mapping, $now);
        if (null !== $mapping->publishedAt()) {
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
        return $this->entityManager->wrapInTransaction(function () use ($mapping): bool {
            $this->entityManager->lock($mapping->supplierProduct(), LockMode::PESSIMISTIC_WRITE);
            $this->entityManager->refresh($mapping, LockMode::PESSIMISTIC_WRITE);
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $this->assertState($mapping, $now, true);
            if (null !== $mapping->publishedAt()) {
                return false;
            }
            $mapping->markPublished($now);

            return true;
        });
    }

    private function assertState(SupplierProductMappingVersion $mapping, \DateTimeImmutable $now, bool $refresh = false): void
    {
        $product = $this->entityManager->getRepository(Product::class)->findOneBy(['code' => $mapping->yoowiiProductCode()]);
        /** @var list<SupplierProductMappingVersion> $mappings */
        $mappings = $this->entityManager->getRepository(SupplierProductMappingVersion::class)->findBy([
            'supplierProduct' => $mapping->supplierProduct(),
            'yoowiiProductCode' => $mapping->yoowiiProductCode(),
            'active' => true,
        ]);
        $routes = $this->routes->findCandidates($mapping->yoowiiProductCode(), $now);
        if ($refresh) {
            $this->entityManager->refresh($mapping->supplierProduct());
            $this->entityManager->refresh($mapping->supplierProduct()->supplier());
            if ($product instanceof Product) {
                $this->entityManager->refresh($product);
            }
            foreach ($mappings as $candidate) {
                $this->entityManager->refresh($candidate);
            }
            foreach ($routes as $route) {
                $this->entityManager->refresh($route);
            }
        }
        $this->policy->assertPublishable($mapping, $product instanceof Product ? $product : null, $routes, $mappings, $now);
    }
}
