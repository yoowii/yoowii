<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\UI\Http\Storefront;

use App\Entity\Order\Order;
use App\Entity\Order\OrderItem;
use App\Entity\Order\OrderItemUnit;
use App\Entity\Product\Product;
use App\Entity\Product\ProductVariant;
use App\Yoowii\Commerce\Domain\FulfillmentType;
use App\Yoowii\Pricing\Application\Quote\PrintQuoteStore;
use App\Yoowii\Pricing\Application\Quote\StoredPrintQuote;
use App\Yoowii\Pricing\Domain\PricingSnapshot;
use App\Yoowii\Pricing\UI\Http\Storefront\Controller\AddPrintQuoteToCartController;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Factory\CartItemFactoryInterface;
use Sylius\Component\Core\Model\Channel;
use Sylius\Component\Core\Repository\ProductVariantRepositoryInterface;
use Sylius\Component\Order\Context\CartContextInterface;
use Sylius\Component\Order\Factory\OrderItemUnitFactory;
use Sylius\Component\Order\Modifier\OrderItemQuantityModifier;
use Sylius\Component\Order\Modifier\OrderModifier;
use Sylius\Component\Order\Processor\OrderProcessorInterface;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class AddPrintQuoteToCartTest extends TestCase
{
    public function testSimulatedQuoteIsAddedWithItsServerPriceAndConsumed(): void
    {
        $snapshot = new PricingSnapshot('test', '1', ['product_code' => 'PRINT_TEST'], ['total' => 12345], 12345, 'EUR', new \DateTimeImmutable());
        $quote = new StoredPrintQuote('TEST_VARIANT', 'PRINT_TEST', $snapshot, new \DateTimeImmutable('+1 hour'));
        $store = $this->createMock(PrintQuoteStore::class);
        $store->method('find')->willReturn($quote);
        $store->expects(self::once())->method('consume')->willReturn($quote);
        $channel = new Channel();
        $product = new Product();
        $product->setFulfillmentType(FulfillmentType::Print);
        $product->addChannel($channel);
        $variant = new ProductVariant();
        $variant->setProduct($product);
        $variants = $this->createMock(ProductVariantRepositoryInterface::class);
        $variants->method('findOneBy')->willReturn($variant);
        $channels = $this->createMock(ChannelContextInterface::class);
        $channels->method('getChannel')->willReturn($channel);
        $cart = new Order();
        $context = $this->createMock(CartContextInterface::class);
        $context->method('getCart')->willReturn($cart);
        $item = new OrderItem();
        $factory = $this->createMock(CartItemFactoryInterface::class);
        $factory->method('createNew')->willReturn($item);
        $quantity = new OrderItemQuantityModifier(new OrderItemUnitFactory(OrderItemUnit::class));
        $processor = $this->createMock(OrderProcessorInterface::class);
        $processor->expects(self::once())->method('process')->with($cart);
        $modifier = new OrderModifier($processor, $quantity);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $csrf = $this->createMock(CsrfTokenManagerInterface::class);
        $csrf->method('isTokenValid')->willReturn(true);
        $request = Request::create('/', 'POST');
        $request->setSession(new Session(new MockArraySessionStorage()));
        $stack = new RequestStack();
        $stack->push($request);
        $router = $this->createMock(UrlGeneratorInterface::class);
        $router->method('generate')->willReturn('/cart');
        $container = new Container();
        $container->set('request_stack', $stack);
        $container->set('router', $router);
        $controller = new AddPrintQuoteToCartController();
        $controller->setContainer($container);

        $response = $controller(str_repeat('a', 43), $request, $store, $variants, $context, $factory, $quantity, $modifier, $entityManager, $csrf, $channels);

        self::assertSame(302, $response->getStatusCode());
        self::assertCount(1, $cart->getItems());
        self::assertSame(1, $item->getQuantity());
        self::assertSame(12345, $item->getUnitPrice());
        self::assertSame(12345, $item->getTotal());
        self::assertSame($snapshot->toArray(), $item->getPricingSnapshot()?->toArray());
        self::assertTrue($item->isImmutable());
    }
}
