<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Sourcing\Application;

use App\Entity\Product\Product;
use App\Entity\Product\ProductVariant;
use App\Yoowii\Commerce\Domain\FulfillmentType;
use App\Yoowii\Sourcing\Application\LabelExpressPublicationPolicy;
use App\Yoowii\Sourcing\Domain\FixedSupplierRouter;
use App\Yoowii\Sourcing\Domain\Model\PrintSupplier;
use App\Yoowii\Sourcing\Domain\Model\SupplierProduct;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Model\SupplierRoute;
use App\Yoowii\Sourcing\Domain\SupplierIntegrationMode;
use PHPUnit\Framework\TestCase;

final class LabelExpressPublicationPolicyTest extends TestCase
{
    public function testValidDraftWithEligibleRouteCanBePublished(): void
    {
        [$mapping, $product, $route, $now] = $this->fixtures();
        (new LabelExpressPublicationPolicy(new FixedSupplierRouter()))->assertPublishable($mapping, $product, [$route], [$mapping], $now);

        self::assertNull($mapping->publishedAt());
    }

    public function testOverlappingPublishedVersionIsRejectedWithoutDeactivatingIt(): void
    {
        [$mapping, $product, $route, $now] = $this->fixtures();
        $previous = new SupplierProductMappingVersion($mapping->supplierProduct(), 'PRINT_LABELS', 'v0', ['yoowii' => ['configurator_driver' => 'labelexpress_labels']], $now->modify('-2 days'));
        $previous->markPublished($now->modify('-1 day'));

        try {
            (new LabelExpressPublicationPolicy(new FixedSupplierRouter()))->assertPublishable($mapping, $product, [$route], [$previous, $mapping], $now);
            self::fail('An overlapping mapping must be rejected.');
        } catch (\DomainException $exception) {
            self::assertStringContainsString('autre version publiée', $exception->getMessage());
            self::assertTrue($previous->isActive());
            self::assertNull($mapping->publishedAt());
        }
    }

    public function testMissingRouteIsRejected(): void
    {
        [$mapping, $product, , $now] = $this->fixtures();
        $this->expectException(\DomainException::class);

        (new LabelExpressPublicationPolicy(new FixedSupplierRouter()))->assertPublishable($mapping, $product, [], [$mapping], $now);
    }

    public function testUnsupportedMappingMetadataIsRejected(): void
    {
        [$original, $product, $route, $now] = $this->fixtures();
        $mapping = new SupplierProductMappingVersion($original->supplierProduct(), 'PRINT_LABELS', 'v2', ['yoowii' => ['configurator_driver' => 'labelexpress_labels'], 'labelexpress' => ['unsupported' => true]], $now->modify('-1 day'));
        $this->expectException(\DomainException::class);

        (new LabelExpressPublicationPolicy(new FixedSupplierRouter()))->assertPublishable($mapping, $product, [$route], [$mapping], $now);
    }

    public function testInactiveProductCannotBePublished(): void
    {
        [$mapping, $product, $route, $now] = $this->fixtures();
        $product->setEnabled(false);
        $this->expectException(\DomainException::class);

        (new LabelExpressPublicationPolicy(new FixedSupplierRouter()))->assertPublishable($mapping, $product, [$route], [$mapping], $now);
    }

    /** @return array{SupplierProductMappingVersion, Product, SupplierRoute, \DateTimeImmutable} */
    private function fixtures(): array
    {
        $now = new \DateTimeImmutable('2027-01-01T12:00:00+00:00');
        $supplierProduct = new SupplierProduct(new PrintSupplier('labelexpress', 'Label Express', SupplierIntegrationMode::Api), 'LABEL-1', 'Étiquettes');
        $mapping = new SupplierProductMappingVersion($supplierProduct, 'PRINT_LABELS', 'v1', ['yoowii' => ['configurator_driver' => 'labelexpress_labels']], $now->modify('-1 day'));
        $route = new SupplierRoute('PRINT_LABELS', $supplierProduct, 1, $now->modify('-1 day'));
        $product = new Product();
        $product->setCode('PRINT_LABELS');
        $product->setFulfillmentType(FulfillmentType::Print);
        $product->setPrintDefinitionCode('PRINT_LABELS');
        $variant = new ProductVariant();
        $variant->setCode('LABELS_VARIANT');
        $product->addVariant($variant);

        return [$mapping, $product, $route, $now];
    }
}
