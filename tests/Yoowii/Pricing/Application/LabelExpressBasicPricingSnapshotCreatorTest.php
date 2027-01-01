<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressBasicPricingSnapshotCreator;
use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteRequestBuilder;
use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteService;
use App\Yoowii\Pricing\Application\LabelExpressConfigurationValidator;
use App\Yoowii\Pricing\Application\LabelExpressFinishingValidator;
use App\Yoowii\Pricing\Application\LabelExpressLabelOptions;
use App\Yoowii\Pricing\Application\LabelExpressRetailPriceCalculator;
use App\Yoowii\Pricing\Application\LabelExpressRollValidator;
use App\Yoowii\Pricing\Application\LabelExpressSupplierPriceGateway;
use App\Yoowii\Pricing\Application\LabelExpressWebApiRules;
use App\Yoowii\Pricing\Application\Message\CalculateLabelExpressBasicQuote;
use App\Yoowii\Pricing\Application\MessageHandler\CalculateLabelExpressBasicQuoteHandler;
use App\Yoowii\Pricing\Application\Quote\Exception\PrintQuoteUnavailable;
use App\Yoowii\Pricing\Application\RetailPrintPricingPolicyProvider;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelExpressSupplierPrice;
use App\Yoowii\Pricing\Domain\PricingSnapshot;
use App\Yoowii\Pricing\Infrastructure\Http\SessionPrintQuoteStore;
use App\Yoowii\Sourcing\Domain\Model\PrintSupplier;
use App\Yoowii\Sourcing\Domain\Model\SupplierProduct;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Model\SupplierRoute;
use App\Yoowii\Sourcing\Domain\SupplierIntegrationMode;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;

final class LabelExpressBasicPricingSnapshotCreatorTest extends TestCase
{
    public function testSupplierQuoteIsPricedAndStoredWithItsImmutableSourcing(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->expects(self::once())->method('quote')->with(self::anything(), [12000], 'server-token', 'EUR')->willReturn([
            new LabelExpressSupplierPrice(12000, 15209, 'EUR'),
        ]);
        [$mapping, $route, $at] = $this->sourcing();
        $snapshot = $this->creator($gateway)->create('LABELS', 'PRINT_LABELS', $mapping, $route, $this->message(), $at);
        $data = $snapshot->toArray();

        self::assertSame(20533, $snapshot->unitPrice());
        self::assertSame(['total' => 20533], $data['price_breakdown']);
        self::assertSame('retail-v1@v1', $data['pricing_version']);
        $trace = $data['quote_trace'] ?? null;
        self::assertIsArray($trace);
        self::assertSame('labelexpress_api', $trace['source']);
        $sourcing = $data['configuration']['sourcing'] ?? null;
        self::assertIsArray($sourcing);
        self::assertSame('labelexpress', $sourcing['supplier_code']);
        self::assertSame('LABEL-1', $sourcing['supplier_product_code']);
        self::assertSame(2, $sourcing['route_priority']);
        self::assertSame(12000, $sourcing['provider_quantity']);
        $parameters = $sourcing['provider_parameters'] ?? null;
        self::assertIsArray($parameters);
        self::assertSame(76, $parameters['thimble_radius']);
        self::assertStringNotContainsString('server-token', json_encode($data, \JSON_THROW_ON_ERROR));

        $request = Request::create('/');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack = new RequestStack();
        $stack->push($request);
        $store = new SessionPrintQuoteStore($stack, 900);
        $token = $store->issue('LABELS_VARIANT', 'PRINT_LABELS', $snapshot, $at);
        $route->changePriority(9);
        self::assertSame($data, $store->find($token, $at)->pricingSnapshot()->toArray());
        self::assertSame($data, PricingSnapshot::fromArray($data)->toArray());
        self::assertSame(20533, $store->consume($token, $at)->pricingSnapshot()->unitPrice());
        $this->expectException(PrintQuoteUnavailable::class);
        $store->find($token, $at);
    }

    public function testUnpublishedMappingCannotCallSupplier(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->expects(self::never())->method('quote');
        [$mapping, $route, $at] = $this->sourcing(false);
        $this->expectException(\DomainException::class);

        $this->creator($gateway)->create('LABELS', 'PRINT_LABELS', $mapping, $route, $this->message(), $at);
    }

    public function testMismatchedRouteCannotCallSupplier(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->expects(self::never())->method('quote');
        [$mapping, $route, $at] = $this->sourcing();
        $this->expectException(\DomainException::class);

        $this->creator($gateway)->create('OTHER', 'PRINT_LABELS', $mapping, $route, $this->message(), $at);
    }

    public function testSupplierFailureDoesNotProduceASnapshot(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->method('quote')->willThrowException(new \RuntimeException('Supplier unavailable'));
        [$mapping, $route, $at] = $this->sourcing();
        $this->expectException(HandlerFailedException::class);

        $this->creator($gateway)->create('LABELS', 'PRINT_LABELS', $mapping, $route, $this->message(), $at);
    }

    private function creator(LabelExpressSupplierPriceGateway $gateway): LabelExpressBasicPricingSnapshotCreator
    {
        $builder = new LabelExpressBasicQuoteRequestBuilder(new LabelExpressConfigurationValidator(new LabelExpressLabelOptions()), new LabelExpressFinishingValidator(), new LabelExpressRollValidator(), new LabelExpressWebApiRules());
        $policy = new RetailPrintPricingPolicyProvider('retail-v1', 3500, 1200, 0);
        $handler = new CalculateLabelExpressBasicQuoteHandler(new LabelExpressBasicQuoteService($builder, $gateway, new LabelExpressRetailPriceCalculator()), $policy, 'server-token');
        $bus = new MessageBus([new HandleMessageMiddleware(new HandlersLocator([CalculateLabelExpressBasicQuote::class => [$handler]]))]);

        return new LabelExpressBasicPricingSnapshotCreator($bus, $builder, $policy);
    }

    /** @return array{SupplierProductMappingVersion, SupplierRoute, \DateTimeImmutable} */
    private function sourcing(bool $published = true): array
    {
        $at = new \DateTimeImmutable('2026-12-30T12:00:00+00:00');
        $product = new SupplierProduct(new PrintSupplier('labelexpress', 'Label Express', SupplierIntegrationMode::Api), 'LABEL-1', 'Étiquettes');
        $route = new SupplierRoute('LABELS', $product, 2, $at->modify('-1 day'));
        $mapping = new SupplierProductMappingVersion($product, 'LABELS', 'v1', ['yoowii' => ['configurator_driver' => 'labelexpress_labels']], $at->modify('-1 day'));
        if ($published) {
            $mapping->markPublished($at);
        }

        return [$mapping, $route, $at];
    }

    private function message(): CalculateLabelExpressBasicQuote
    {
        return new CalculateLabelExpressBasicQuote(30, 30, 12000, 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED');
    }
}
