<?php

declare(strict_types=1);

namespace App\Yoowii\Sourcing\Application;

use App\Entity\Channel\Channel;
use App\Entity\Product\Product;
use App\Entity\Product\ProductTranslation;
use App\Entity\Product\ProductVariant;
use App\Yoowii\Commerce\Domain\FulfillmentType;
use App\Yoowii\Sourcing\Domain\Model\PrintSupplier;
use App\Yoowii\Sourcing\Domain\Model\SupplierProduct;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Model\SupplierRoute;
use App\Yoowii\Sourcing\Domain\SupplierCapability;
use App\Yoowii\Sourcing\Domain\SupplierIntegrationMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\KernelInterface;

/** Local-only test data; never updates an existing product or publishes a mapping. */
final readonly class LabelExpressLocalDraftCreator
{
    private const PRODUCT = 'PRINT_LABELS';

    private const VARIANT = 'PRINT_LABELS_DEFAULT';

    private const SUPPLIER_PRODUCT = 'YOOWII_LABELS_BASIC';

    public function __construct(private EntityManagerInterface $entityManager, private KernelInterface $kernel)
    {
    }

    /** @return array{channel: string, supplier: string, reference: string} */
    public function inspect(string $channelCode): array
    {
        $this->assertLocalEnvironment();
        if (1 !== preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/D', $channelCode)) {
            throw new \InvalidArgumentException('Le code du canal est invalide.');
        }
        $channel = $this->entityManager->getRepository(Channel::class)->findOneBy(['code' => $channelCode]);
        if (!$channel instanceof Channel || !$channel->isEnabled() || 'EUR' !== $channel->getBaseCurrency()?->getCode()) {
            throw new \DomainException('Choisissez un canal actif dont la devise de base est EUR.');
        }
        if (null !== $this->entityManager->getRepository(Product::class)->findOneBy(['code' => self::PRODUCT]) || null !== $this->entityManager->getRepository(ProductVariant::class)->findOneBy(['code' => self::VARIANT])) {
            throw new \DomainException('Le produit ou la variante de test existe déjà : aucune donnée ne sera modifiée.');
        }
        foreach (['etiquettes-personnalisees-test-local' => 'fr_FR', 'custom-labels-local-test' => 'en_US'] as $slug => $locale) {
            if (null !== $this->entityManager->getRepository(ProductTranslation::class)->findOneBy(['slug' => $slug, 'locale' => $locale])) {
                throw new \DomainException('Une URL de test existe déjà : aucune donnée ne sera modifiée.');
            }
        }
        if ([] !== $this->entityManager->getRepository(SupplierRoute::class)->findBy(['yoowiiProductCode' => self::PRODUCT]) || [] !== $this->entityManager->getRepository(SupplierProductMappingVersion::class)->findBy(['yoowiiProductCode' => self::PRODUCT])) {
            throw new \DomainException('Une route ou un mapping utilise déjà le code de test : aucune donnée ne sera modifiée.');
        }
        $supplier = $this->entityManager->getRepository(PrintSupplier::class)->findOneBy(['code' => 'labelexpress']);
        if (null !== $supplier && (!$supplier instanceof PrintSupplier || !$supplier->isActive() || !in_array($supplier->integrationMode(), [SupplierIntegrationMode::Api, SupplierIntegrationMode::Hybrid], true))) {
            throw new \DomainException('Le fournisseur Label Express existant doit être actif en mode API.');
        }
        $reference = $supplier instanceof PrintSupplier ? $this->entityManager->getRepository(SupplierProduct::class)->findOneBy(['supplier' => $supplier, 'code' => self::SUPPLIER_PRODUCT]) : null;
        if (null !== $reference && (!$reference instanceof SupplierProduct || !$reference->isActive())) {
            throw new \DomainException('La référence fournisseur existante est inactive.');
        }

        return ['channel' => $channelCode, 'supplier' => null === $supplier ? 'create' : 'reuse', 'reference' => null === $reference ? 'create' : 'reuse'];
    }

    public function create(string $channelCode): void
    {
        $this->entityManager->wrapInTransaction(function () use ($channelCode): void {
            $this->inspect($channelCode);
            $channel = $this->entityManager->getRepository(Channel::class)->findOneBy(['code' => $channelCode]);
            if (!$channel instanceof Channel) {
                throw new \DomainException('Le canal est indisponible.');
            }
            $supplier = $this->entityManager->getRepository(PrintSupplier::class)->findOneBy(['code' => 'labelexpress']);
            $reference = null;
            if (!$supplier instanceof PrintSupplier) {
                $supplier = new PrintSupplier('labelexpress', 'Label Express', SupplierIntegrationMode::Api, [SupplierCapability::RealtimeQuote]);
                $this->entityManager->persist($supplier);
            } else {
                $reference = $this->entityManager->getRepository(SupplierProduct::class)->findOneBy(['supplier' => $supplier, 'code' => self::SUPPLIER_PRODUCT]);
            }
            if (!$reference instanceof SupplierProduct) {
                // This is a Yoowii reference; it is not a supplier catalogue identifier.
                $reference = new SupplierProduct($supplier, self::SUPPLIER_PRODUCT, 'Étiquettes en bobine — test local');
                $this->entityManager->persist($reference);
            }

            $product = new Product();
            $product->setCode(self::PRODUCT);
            $product->setFallbackLocale('fr_FR');
            $product->setCurrentLocale('fr_FR');
            $product->setFulfillmentType(FulfillmentType::Print);
            $product->setPrintDefinitionCode(self::PRODUCT);
            $product->setEnabled(false);
            $product->addChannel($channel);
            foreach ([['fr_FR', 'Étiquettes personnalisées — test local', 'etiquettes-personnalisees-test-local'], ['en_US', 'Custom labels — local test', 'custom-labels-local-test']] as [$locale, $name, $slug]) {
                $translation = new ProductTranslation();
                $translation->setLocale($locale);
                $translation->setName($name);
                $translation->setSlug($slug);
                $product->addTranslation($translation);
            }
            $variant = new ProductVariant();
            $variant->setCode(self::VARIANT);
            $variant->setEnabled(false);
            $variant->setTracked(false);
            $product->addVariant($variant);

            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $route = new SupplierRoute(self::PRODUCT, $reference, 10, $now);
            $mapping = new SupplierProductMappingVersion($reference, self::PRODUCT, 'local-basic-v1', ['yoowii' => ['configurator_driver' => 'labelexpress_labels']], $now);
            $this->entityManager->persist($product);
            $this->entityManager->persist($route);
            $this->entityManager->persist($mapping);
        });
    }

    private function assertLocalEnvironment(): void
    {
        if ('dev' !== $this->kernel->getEnvironment()) {
            throw new \DomainException('Cette commande exige APP_ENV=dev et une base dont le nom contient dev ou test.');
        }
        $database = $this->entityManager->getConnection()->fetchOne('SELECT DATABASE()');
        if (!is_string($database) || 1 !== preg_match('/(?:^|[_-])(?:dev|test)(?:[_-]|$)/iD', $database)) {
            throw new \DomainException('Cette commande exige APP_ENV=dev et une base dont le nom contient dev ou test.');
        }
    }
}
