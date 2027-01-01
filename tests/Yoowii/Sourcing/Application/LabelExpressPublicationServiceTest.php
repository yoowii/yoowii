<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Sourcing\Application;

use App\Entity\Product\Product;
use App\Entity\Product\ProductVariant;
use App\Yoowii\Commerce\Domain\FulfillmentType;
use App\Yoowii\Sourcing\Application\LabelExpressPublicationPolicy;
use App\Yoowii\Sourcing\Application\LabelExpressPublicationService;
use App\Yoowii\Sourcing\Domain\FixedSupplierRouter;
use App\Yoowii\Sourcing\Domain\Model\PrintSupplier;
use App\Yoowii\Sourcing\Domain\Model\SupplierProduct;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Model\SupplierRoute;
use App\Yoowii\Sourcing\Domain\Repository\SupplierRouteRepository;
use App\Yoowii\Sourcing\Domain\SupplierIntegrationMode;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\MessageBusInterface;

final class LabelExpressPublicationServiceTest extends TestCase
{
    public function testSupplierFailureDoesNotPublishOrExposeTheError(): void
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        $supplierProduct = new SupplierProduct(new PrintSupplier('labelexpress', 'Label Express', SupplierIntegrationMode::Api), 'LABEL-1', 'Étiquettes');
        $mapping = new SupplierProductMappingVersion($supplierProduct, 'PRINT_LABELS', 'v1', ['yoowii' => ['configurator_driver' => 'labelexpress_labels']], $now->modify('-1 day'));
        (new \ReflectionProperty(SupplierProduct::class, 'id'))->setValue($supplierProduct, 1);
        (new \ReflectionProperty(SupplierProductMappingVersion::class, 'id'))->setValue($mapping, 1);
        $route = new SupplierRoute('PRINT_LABELS', $supplierProduct, 1, $now->modify('-1 day'));
        $product = new Product();
        $product->setCode('PRINT_LABELS');
        $product->setFulfillmentType(FulfillmentType::Print);
        $product->setPrintDefinitionCode('PRINT_LABELS');
        $variant = new ProductVariant();
        $variant->setCode('LABELS_VARIANT');
        $product->addVariant($variant);

        $productRepository = $this->createMock(EntityRepository::class);
        $productRepository->method('findOneBy')->willReturn($product);
        $mappingRepository = $this->createMock(EntityRepository::class);
        $mappingRepository->method('findBy')->willReturn([$mapping]);
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getRepository')->willReturnCallback(static fn (string $class): EntityRepository => Product::class === $class ? $productRepository : $mappingRepository);
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchAssociative')->willReturn(['active' => 1, 'published_at' => null, 'archived_at' => null]);
        $connection->expects(self::never())->method('transactional');
        $em->method('getConnection')->willReturn($connection);
        $routes = $this->createMock(SupplierRouteRepository::class);
        $routes->method('findCandidates')->willReturn([$route]);
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->method('dispatch')->willThrowException(new \RuntimeException('private supplier response'));
        $service = new LabelExpressPublicationService($em, $routes, new LabelExpressPublicationPolicy(new FixedSupplierRouter()), $bus);

        try {
            $service->publish($mapping, $now);
            self::fail('A failed supplier check must prevent publication.');
        } catch (\DomainException $exception) {
            self::assertStringNotContainsString('private supplier response', $exception->getMessage());
            self::assertNull($mapping->publishedAt());
        }
    }
}
