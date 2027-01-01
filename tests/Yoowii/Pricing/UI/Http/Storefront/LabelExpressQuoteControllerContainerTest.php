<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\UI\Http\Storefront;

use App\Yoowii\Pricing\Application\LabelExpressBasicPricingSnapshotCreator;
use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteService;
use App\Yoowii\Pricing\Application\LabelExpressExtendedQuoteRequestBuilder;
use App\Yoowii\Pricing\UI\Http\Storefront\Controller\LabelExpressQuoteController;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Sylius\Component\Currency\Context\CurrencyContextInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ArgumentResolverInterface;

final class LabelExpressQuoteControllerContainerTest extends KernelTestCase
{
    public function testSymfonyResolvesTheQuoteActionArguments(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $controller = $container->get(LabelExpressQuoteController::class);
        $resolver = $container->get('argument_resolver');
        self::assertInstanceOf(LabelExpressQuoteController::class, $controller);
        self::assertInstanceOf(ArgumentResolverInterface::class, $resolver);
        $request = Request::create('/fr_FR/products/PRINT_LABELS/labelexpress/quote', 'POST');
        $request->attributes->set('_controller', LabelExpressQuoteController::class . '::__invoke');
        $request->attributes->set('productCode', 'PRINT_LABELS');

        $arguments = $resolver->getArguments($request, [$controller, '__invoke']);

        self::assertSame('PRINT_LABELS', $arguments[0]);
        self::assertSame($request, $arguments[1]);
        self::assertInstanceOf(ProductRepositoryInterface::class, $arguments[2]);
        self::assertInstanceOf(ChannelContextInterface::class, $arguments[3]);
        self::assertInstanceOf(CurrencyContextInterface::class, $arguments[4]);
    }

    public function testExtendedBuilderIsInjectedIntoPricingAndSnapshotServices(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        foreach ([LabelExpressBasicQuoteService::class, LabelExpressBasicPricingSnapshotCreator::class] as $class) {
            $service = $container->get($class);
            self::assertInstanceOf($class, $service);
            $builder = (new \ReflectionProperty($class, 'extendedBuilder'))->getValue($service);
            self::assertInstanceOf(LabelExpressExtendedQuoteRequestBuilder::class, $builder);
        }
    }

}
