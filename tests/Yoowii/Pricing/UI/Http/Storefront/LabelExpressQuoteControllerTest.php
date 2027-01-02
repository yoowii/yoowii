<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\UI\Http\Storefront;

use App\Entity\Order\Order;
use App\Entity\Order\OrderItem;
use App\Entity\Order\OrderItemUnit;
use App\Entity\Product\Product;
use App\Entity\Product\ProductVariant;
use App\Yoowii\Commerce\Domain\FulfillmentType;
use App\Yoowii\Pricing\Application\Configurator\MatrixPrintConfiguratorDriver;
use App\Yoowii\Pricing\Application\Configurator\PrintConfiguratorDriverRegistry;
use App\Yoowii\Pricing\Application\Configurator\RealisaprintClassicConfiguratorDriver;
use App\Yoowii\Pricing\Application\Configurator\RealisaprintPrescriptConfiguratorDriver;
use App\Yoowii\Pricing\Application\LabelExpressBasicPricingSnapshotCreator;
use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteRequestBuilder;
use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteService;
use App\Yoowii\Pricing\Application\LabelExpressConfigurationValidator;
use App\Yoowii\Pricing\Application\LabelExpressFinishingValidator;
use App\Yoowii\Pricing\Application\LabelExpressExtendedQuoteRequestBuilder;
use App\Yoowii\Pricing\Application\LabelExpressLabelOptions;
use App\Yoowii\Pricing\Application\LabelExpressQuoteContext;
use App\Yoowii\Pricing\Application\LabelExpressRetailPriceCalculator;
use App\Yoowii\Pricing\Application\LabelExpressRollValidator;
use App\Yoowii\Pricing\Application\LabelExpressSupplierPriceGateway;
use App\Yoowii\Pricing\Application\LabelExpressWebApiRules;
use App\Yoowii\Pricing\Application\LabelExpressWebApiSheetSize;
use App\Yoowii\Pricing\Application\Message\CalculateLabelExpressBasicQuote;
use App\Yoowii\Pricing\Application\MessageHandler\CalculateLabelExpressBasicQuoteHandler;
use App\Yoowii\Pricing\Application\RetailPrintPricingPolicyProvider;
use App\Yoowii\Pricing\Application\StorefrontPrintSourcingResolver;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelExpressSupplierPrice;
use App\Yoowii\Pricing\Infrastructure\Http\SessionPrintQuoteStore;
use App\Yoowii\Pricing\UI\Http\Storefront\Controller\AddPrintQuoteToCartController;
use App\Yoowii\Pricing\UI\Http\Storefront\Controller\LabelExpressQuoteController;
use App\Yoowii\Pricing\UI\Http\Storefront\Form\LabelExpressBasicConfiguratorType;
use App\Yoowii\Sourcing\Domain\FixedSupplierRouter;
use App\Yoowii\Sourcing\Domain\Model\PrintSupplier;
use App\Yoowii\Sourcing\Domain\Model\SupplierProduct;
use App\Yoowii\Sourcing\Domain\Model\SupplierProductMappingVersion;
use App\Yoowii\Sourcing\Domain\Model\SupplierRoute;
use App\Yoowii\Sourcing\Domain\Repository\SupplierRouteRepository;
use App\Yoowii\Sourcing\Domain\SupplierIntegrationMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Core\Factory\CartItemFactoryInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Sylius\Component\Core\Repository\ProductVariantRepositoryInterface;
use Sylius\Component\Currency\Context\CurrencyContextInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Factory\OrderItemUnitFactory;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifier;
use Sylius\Component\Order\Modifier\OrderModifier;
use Sylius\Component\Order\Processor\OrderProcessorInterface;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Form\Extension\Csrf\CsrfExtension;
use Symfony\Component\Form\Extension\HttpFoundation\HttpFoundationExtension;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManager;
use Symfony\Component\Security\Csrf\TokenStorage\SessionTokenStorage;
use Symfony\Component\Validator\Validation;
use Twig\Environment;

final class LabelExpressQuoteControllerTest extends TestCase
{
    public function testValidFormStoresAnAuthoritativeQuoteAndAddsItToTheCart(): void
    {
        $this->exercise(true);
    }

    public function testTokenFromAnotherRouteNeverCallsTheSupplierOrIssuesAQuote(): void
    {
        $this->exercise(false);
    }

    public function testAjaxQuoteReturnsRetailOffersAndAnAuthoritativeCartQuote(): void
    {
        $this->exercise(true, true);
    }

    public function testAjaxInvalidCsrfNeverCallsTheSupplier(): void
    {
        $this->exercise(false, true);
    }

    public function testExtendedModesPreserveThePricedConfigurationInTheCart(): void
    {
        foreach (['advanced', 'premium', 'sheets'] as $mode) {
            $this->exercise(true, true, [
                'mode' => $mode,
                'application' => 'sheets' === $mode ? null : 'auto',
                'packaging' => 'sheets' === $mode ? null : 'thimble',
                'sheet_size' => 'sheets' === $mode ? '3' : null,
                'treatment' => 'premium' === $mode ? null : 'lack',
                'varnish_type' => null,
                'lamination_type' => null,
                'special_varnish' => 'none',
                'special_foil' => 'none',
                'perforation' => 'sheets' === $mode ? null : 'no',
                'carton_count' => null,
                'roll_count' => 'sheets' === $mode ? null : 0,
                'core_diameter' => 'sheets' === $mode ? null : 76,
                'orientation' => 'sheets' === $mode ? null : 0,
            ]);
        }
    }

    public function testMotifPreviewCannotBeAddedToTheCart(): void
    {
        $this->exercise(true, true, null, [['name' => '', 'quantity' => null], ['name' => '', 'quantity' => null]], true);
    }

    public function testMotifAllocationSurvivesInTheCartSnapshot(): void
    {
        $this->exercise(true, true, null, [['name' => 'A', 'quantity' => 5000], ['name' => 'B', 'quantity' => 7000]]);
    }

    /** @param array<string, mixed>|null $extended
     * @param list<array{name: string, quantity: int|null}>|null $designs
     */
    private function exercise(bool $validCsrf, bool $ajax = false, ?array $extended = null, ?array $designs = null, bool $preview = false): void
    {
        $at = new \DateTimeImmutable('-1 day');
        $providerProduct = new SupplierProduct(new PrintSupplier('labelexpress', 'Label Express', SupplierIntegrationMode::Api), 'LABEL-1', 'Étiquettes');
        $route = new SupplierRoute('LABELS', $providerProduct, 1, $at);
        $mapping = new SupplierProductMappingVersion($providerProduct, 'LABELS', 'v1', ['yoowii' => ['configurator_driver' => 'labelexpress_labels']], $at);
        $mapping->markPublished($at);
        (new \ReflectionProperty(SupplierRoute::class, 'id'))->setValue($route, 42);
        (new \ReflectionProperty(SupplierProductMappingVersion::class, 'id'))->setValue($mapping, 15);
        $routes = $this->createMock(SupplierRouteRepository::class);
        $routes->method('findCandidates')->willReturn([$route]);
        $mappingRepository = $this->createMock(EntityRepository::class);
        $mappingRepository->method('findBy')->willReturn([$mapping]);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($mappingRepository);
        $registry = new PrintConfiguratorDriverRegistry(new MatrixPrintConfiguratorDriver(), new RealisaprintClassicConfiguratorDriver(), new RealisaprintPrescriptConfiguratorDriver());
        $resolver = new StorefrontPrintSourcingResolver($routes, new FixedSupplierRouter(), $entityManager, $registry);

        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->method('shippingDate')->willReturn('2027-01-08');
        $supplierPrices = [new LabelExpressSupplierPrice(12000, 15209, 'EUR')];
        if ($ajax) {
            $supplierPrices[] = new LabelExpressSupplierPrice(24000, 22000, 'EUR');
            $supplierPrices[] = new LabelExpressSupplierPrice(60000, 45000, 'EUR');
            $supplierPrices[] = new LabelExpressSupplierPrice(120000, 80000, 'EUR');
        }
        $gateway->expects($validCsrf ? self::once() : self::never())->method('quote')->willReturn($supplierPrices);
        $builder = new LabelExpressBasicQuoteRequestBuilder(new LabelExpressConfigurationValidator(new LabelExpressLabelOptions()), new LabelExpressFinishingValidator(), new LabelExpressRollValidator(), new LabelExpressWebApiRules());
        $policy = new RetailPrintPricingPolicyProvider('retail-v1', 3500, 1200, 0);
        $extendedBuilder = new LabelExpressExtendedQuoteRequestBuilder(new LabelExpressConfigurationValidator(new LabelExpressLabelOptions()), new LabelExpressFinishingValidator(), new LabelExpressRollValidator(), new LabelExpressWebApiRules(), new LabelExpressWebApiSheetSize());
        $handler = new CalculateLabelExpressBasicQuoteHandler(new LabelExpressBasicQuoteService($builder, $gateway, new LabelExpressRetailPriceCalculator(), $extendedBuilder), $policy, 'server-token');
        $bus = new MessageBus([new HandleMessageMiddleware(new HandlersLocator([CalculateLabelExpressBasicQuote::class => [$handler]]))]);
        $creator = new LabelExpressBasicPricingSnapshotCreator($bus, $builder, $policy, $extendedBuilder);
        $currentChannel = new Channel();
        $product = new Product();
        $product->setCurrentLocale('fr_FR');
        $product->setFallbackLocale('fr_FR');
        $product->setSlug('etiquettes');
        $product->setFulfillmentType(FulfillmentType::Print);
        $product->setPrintDefinitionCode('PRINT_LABELS');
        $product->addChannel($currentChannel);
        $variant = new ProductVariant();
        $variant->setCode('LABELS_VARIANT');
        $product->addVariant($variant);
        $products = $this->createMock(ProductRepositoryInterface::class);
        $products->method('findOneByChannelAndCode')->willReturn($product);
        $channel = $this->createMock(ChannelContextInterface::class);
        $channel->method('getChannel')->willReturn($currentChannel);
        $currency = $this->createMock(CurrencyContextInterface::class);
        $currency->method('getCurrencyCode')->willReturn('EUR');

        $request = Request::create('/fr_FR/products/LABELS/labelexpress/quote', 'POST');
        if ($ajax) {
            $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        }
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack = new RequestStack();
        $stack->push($request);
        $store = new SessionPrintQuoteStore($stack, 900);
        $csrf = new CsrfTokenManager(null, new SessionTokenStorage($stack));
        $factory = Forms::createFormFactoryBuilder()
            ->addExtension(new HttpFoundationExtension())
            ->addExtension(new CsrfExtension($csrf))
            ->addExtension(new ValidatorExtension(Validation::createValidator()))
            ->addType(new LabelExpressBasicConfiguratorType(new LabelExpressLabelOptions()))
            ->getFormFactory();
        $csrfId = LabelExpressQuoteContext::csrfId('LABELS', $mapping, $route);
        $form = $factory->create(LabelExpressBasicConfiguratorType::class, null, ['csrf_token_id' => $csrfId]);
        $request->request->set($form->getName(), ['width' => '30', 'height' => '30', 'quantity' => '12000', 'material' => ($extended['mode'] ?? null) === 'premium' ? 'WS_PEARLY' : 'CL_PPKS', 'printing_type' => 'printcmyk', 'shape' => 'CL_KWADRAT_PROSTOKAT', 'corner' => 'CORNER_ROUNDED', 'extended' => null === $extended ? '' : json_encode($extended, \JSON_THROW_ON_ERROR), 'designs' => null === $designs ? '' : json_encode($designs, \JSON_THROW_ON_ERROR), '_token' => $csrf->getToken($validCsrf ? $csrfId : 'labelexpress_quote_LABELS_99_15')->getValue()]);
        $router = $this->createMock(UrlGeneratorInterface::class);
        $quoteToken = null;
        $router->method('generate')->willReturnCallback(static function (string $name, array $parameters = []) use (&$quoteToken): string {
            if (is_string($parameters['print_quote'] ?? null)) {
                $quoteToken = $parameters['print_quote'];
            }

            return '/product';
        });
        $container = new Container();
        $container->set('form.factory', $factory);
        $container->set('router', $router);
        $twig = $this->createMock(Environment::class);
        $twig->method('render')->willReturnCallback(static function (string $template, array $parameters = []) use (&$quoteToken): string {
            $quoteToken = $parameters['quote_token'] ?? null;

            return '<form>Ajouter au panier</form>';
        });
        $container->set('twig', $twig);
        $container->set('request_stack', $stack);
        $controller = new LabelExpressQuoteController();
        $controller->setContainer($container);

        $response = $controller('LABELS', $request, $products, $channel, $currency, $resolver, $creator, $store);

        self::assertSame($ajax ? ($validCsrf ? 200 : 400) : 302, $response->getStatusCode());
        if ($ajax && $validCsrf) {
            $json = json_decode((string) $response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
            self::assertIsArray($json);
            self::assertSame(12000, $json['selected_quantity']);
            self::assertIsArray($json['offers']);
            self::assertCount(4, $json['offers']);
            self::assertIsArray($json['offers'][0]);
            self::assertSame(20533, $json['offers'][0]['total']);
            self::assertSame(15209, $json['offers'][0]['from']);
            self::assertSame('2027-01-08', $json['shipping_date']);
            self::assertIsString($json['quote_html']);
            if ($preview) {
                self::assertFalse($json['ready']);
                self::assertNull($quoteToken);
                self::assertSame([], $request->getSession()->get('yoowii.print_quotes', []));

                return;
            }
            self::assertStringContainsString('Ajouter au panier', $json['quote_html']);
        }
        if (!$validCsrf) {
            self::assertNull($quoteToken);
            self::assertSame([], $request->getSession()->get('yoowii.print_quotes', []));

            return;
        }
        self::assertIsString($quoteToken);
        $snapshot = $store->find($quoteToken, new \DateTimeImmutable('now', new \DateTimeZone('UTC')))->pricingSnapshot();
        self::assertSame(20533, $snapshot->unitPrice());
        if (null !== $designs) {
            self::assertSame($designs, $snapshot->toArray()['configuration']['label_express_designs'] ?? null);
        }
        if (null !== $extended) {
            $snapshotData = $snapshot->toArray();
            self::assertSame($extended, $snapshotData['configuration']['label_express'] ?? null);
        }
        $variants = $this->createMock(ProductVariantRepositoryInterface::class);
        $variants->method('findOneBy')->willReturn($variant);
        $cart = new Order();
        $cartContext = $this->createMock(CartContextInterface::class);
        $cartContext->method('getCart')->willReturn($cart);
        $item = new OrderItem();
        $factory = $this->createMock(CartItemFactoryInterface::class);
        $factory->method('createNew')->willReturn($item);
        $quantity = new OrderItemQuantityModifier(new OrderItemUnitFactory(OrderItemUnit::class));
        $processor = $this->createMock(OrderProcessorInterface::class);
        $modifier = new OrderModifier($processor, $quantity);
        $request->request->set('_token', $csrf->getToken('add_print_quote_' . $quoteToken)->getValue());
        $cartController = new AddPrintQuoteToCartController();
        $cartController->setContainer($container);
        $cartResponse = $cartController($quoteToken, $request, $store, $variants, $cartContext, $factory, $quantity, $modifier, $entityManager, $csrf, $channel);

        self::assertSame(302, $cartResponse->getStatusCode());
        self::assertCount(1, $cart->getItems());
        self::assertSame(1, $item->getQuantity());
        self::assertSame(20533, $item->getUnitPrice());
        self::assertSame($snapshot->toArray(), $item->getPricingSnapshot()?->toArray());
        self::assertTrue($item->isImmutable());
        self::assertSame([], $request->getSession()->get('yoowii.print_quotes', []));
    }
}
