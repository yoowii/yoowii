<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Sourcing\Application;

use App\Yoowii\Pricing\Application\Configurator\MatrixPrintConfiguratorDriver;
use App\Yoowii\Pricing\Application\Configurator\PrintConfiguratorDriverRegistry;
use App\Yoowii\Pricing\Application\Configurator\RealisaprintClassicConfiguratorDriver;
use App\Yoowii\Pricing\Application\Configurator\RealisaprintPrescriptConfiguratorDriver;
use App\Yoowii\Pricing\Application\Message\CalculateLabelExpressBasicQuote;
use App\Yoowii\Pricing\Application\StorefrontPrintSourcingResolver;
use App\Yoowii\Sourcing\Application\LabelExpressPublicationPolicy;
use App\Yoowii\Sourcing\Application\LabelExpressPublicationService;
use App\Yoowii\Sourcing\Domain\FixedSupplierRouter;
use App\Yoowii\Sourcing\Domain\Model\PrintSupplier;
use App\Yoowii\Sourcing\Domain\Model\SupplierProduct;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Model\SupplierRoute;
use App\Yoowii\Sourcing\Domain\SupplierIntegrationMode;
use App\Yoowii\Sourcing\Infrastructure\Doctrine\Repository\DoctrineSupplierRouteRepository;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;

final class LabelExpressPublicationMysqlIntegrationTest extends KernelTestCase
{
    public function testConcurrentPublicationRefreshesTheCompetingMappingAndRemainsIdempotent(): void
    {
        self::bootKernel();
        $em = static::getContainer()->get('doctrine.orm.entity_manager');
        self::assertInstanceOf(EntityManagerInterface::class, $em);
        $db = $em->getConnection();
        self::assertSame('test', static::getContainer()->getParameter('kernel.environment'));
        $databaseName = $db->fetchOne('SELECT DATABASE()');
        self::assertIsString($databaseName);
        self::assertMatchesRegularExpression('/(?:^test_|_test$|_test_)/D', $databaseName);
        $otherDb = DriverManager::getConnection($db->getParams());
        $other = new EntityManager($otherDb, $em->getConfiguration());
        $suffix = strtoupper(bin2hex(random_bytes(6)));
        $code = 'PRINT_LABELS_' . $suffix;
        $productId = null;
        $supplierProductId = null;
        $supplierId = null;
        $createdSupplier = false;

        try {
            $supplier = $em->getRepository(PrintSupplier::class)->findOneBy(['code' => 'labelexpress']);
            if (!$supplier instanceof PrintSupplier) {
                $supplier = new PrintSupplier('labelexpress', 'Label Express', SupplierIntegrationMode::Api);
                $em->persist($supplier);
                $em->flush();
                $createdSupplier = true;
            }
            if (!$supplier->isActive() || !in_array($supplier->integrationMode(), [SupplierIntegrationMode::Api, SupplierIntegrationMode::Hybrid], true)) {
                self::markTestSkipped('The existing test supplier must be active in API mode.');
            }
            $supplierId = $supplier->id();
            $db->executeStatement("INSERT INTO sylius_product (code, created_at, enabled, variant_selection_method, fulfillment_type, print_definition_code) VALUES (?, NOW(), 1, 'choice', 'print', 'PRINT_LABELS')", [$code]);
            $productId = $db->lastInsertId();
            $db->executeStatement('INSERT INTO sylius_product_variant (product_id, code, created_at, position, enabled, on_hold, on_hand, tracked, shipping_required) VALUES (?, ?, NOW(), 0, 1, 0, 0, 0, 0)', [$productId, 'VAR_' . $suffix]);
            $provider = new SupplierProduct($supplier, 'LABEL_' . $suffix, 'Étiquettes test');
            $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
            $route = new SupplierRoute($code, $provider, 10, $now->modify('-1 day'));
            $config = ['yoowii' => ['configurator_driver' => 'labelexpress_labels']];
            $first = new SupplierProductMappingVersion($provider, $code, 'v1', $config, $now->modify('-1 day'));
            $second = new SupplierProductMappingVersion($provider, $code, 'v2', $config, $now->modify('-1 day'));
            foreach ([$provider, $route, $first, $second] as $entity) {
                $em->persist($entity);
            }
            $em->flush();
            $supplierProductId = $provider->id();
            self::assertIsInt($supplierProductId);
            self::assertIsInt($first->id());
            self::assertIsInt($second->id());
            $secondOther = $other->find(SupplierProductMappingVersion::class, $second->id());
            self::assertInstanceOf(SupplierProductMappingVersion::class, $secondOther);

            $calls = 0;
            $busB = new MessageBus([new HandleMessageMiddleware(new HandlersLocator([
                CalculateLabelExpressBasicQuote::class => [static function () use (&$calls): array {
                    ++$calls;

                    return ['currency' => 'EUR', 'selected_quantity' => 12000, 'offers' => [['quantity' => 12000, 'total' => 20533]]];
                }],
            ]))]);
            $policy = new LabelExpressPublicationPolicy(new FixedSupplierRouter());
            $publisherB = new LabelExpressPublicationService($other, new DoctrineSupplierRouteRepository($other), $policy, $busB);
            $nestedError = null;
            $firstPublication = null;
            $secondPublication = null;
            $busA = new MessageBus([new HandleMessageMiddleware(new HandlersLocator([
                CalculateLabelExpressBasicQuote::class => [static function () use (&$calls, &$nestedError, &$firstPublication, &$secondPublication, $publisherB, $secondOther, $other, $code, $now): array {
                    ++$calls;
                    try {
                        $mappingId = $secondOther->id();
                        $firstPublication = $publisherB->publish($secondOther, $now);
                        $other->clear();
                        $reloaded = $other->find(SupplierProductMappingVersion::class, $mappingId);
                        self::assertInstanceOf(SupplierProductMappingVersion::class, $reloaded);
                        $secondPublication = $publisherB->publish($reloaded, $now);
                        $registry = new PrintConfiguratorDriverRegistry(new MatrixPrintConfiguratorDriver(), new RealisaprintClassicConfiguratorDriver(), new RealisaprintPrescriptConfiguratorDriver());
                        $resolver = new StorefrontPrintSourcingResolver(new DoctrineSupplierRouteRepository($other), new FixedSupplierRouter(), $other, $registry);
                        self::assertSame('labelexpress_labels', $resolver->resolve($code, $now)->configuratorDriver());
                    } catch (\Throwable $exception) {
                        $nestedError = $exception;
                    }

                    return ['currency' => 'EUR', 'selected_quantity' => 12000, 'offers' => [['quantity' => 12000, 'total' => 20533]]];
                }],
            ]))]);
            $publisherA = new LabelExpressPublicationService($em, new DoctrineSupplierRouteRepository($em), $policy, $busA);

            $outerError = null;
            try {
                $publisherA->publish($first, $now);
            } catch (\Throwable $exception) {
                $outerError = $exception;
            }
            if ($nestedError instanceof \Throwable) {
                throw $nestedError;
            }
            self::assertTrue($firstPublication);
            self::assertFalse($secondPublication);
            self::assertInstanceOf(\DomainException::class, $outerError);
            self::assertStringContainsString('autre version publiée', $outerError->getMessage());
            self::assertSame(2, $calls);
            self::assertEquals(1, $otherDb->fetchOne('SELECT COUNT(*) FROM yoowii_supplier_product_mapping_version WHERE supplier_product_id = ? AND published_at IS NOT NULL AND active = 1', [$supplierProductId]));
            self::assertNull($otherDb->fetchOne('SELECT published_at FROM yoowii_supplier_product_mapping_version WHERE id = ?', [$first->id()]));
            self::assertNotNull($otherDb->fetchOne('SELECT published_at FROM yoowii_supplier_product_mapping_version WHERE id = ?', [$second->id()]));
        } finally {
            $other->close();
            if (null !== $supplierProductId) {
                $db->executeStatement('DELETE FROM yoowii_supplier_product_mapping_version WHERE supplier_product_id = ?', [$supplierProductId]);
                $db->executeStatement('DELETE FROM yoowii_supplier_route WHERE supplier_product_id = ?', [$supplierProductId]);
                $db->executeStatement('DELETE FROM yoowii_supplier_product WHERE id = ?', [$supplierProductId]);
            }
            if (null !== $productId) {
                $db->executeStatement('DELETE FROM sylius_product_variant WHERE product_id = ?', [$productId]);
                $db->executeStatement('DELETE FROM sylius_product WHERE id = ?', [$productId]);
            }
            if ($createdSupplier && null !== $supplierId) {
                $db->executeStatement('DELETE FROM yoowii_print_supplier WHERE id = ?', [$supplierId]);
            }
            $otherDb->close();
        }
    }
}
