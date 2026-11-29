<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Commerce\UI\Http\Storefront;

use Sylius\TwigHooks\Hook\Renderer\HookRenderer;
use Sylius\TwigHooks\Hookable\Checker\HookableConditionCheckerInterface;
use Sylius\TwigHooks\Hookable\Merger\HookableMerger;
use Sylius\TwigHooks\Hookable\Metadata\HookableMetadataFactoryInterface;
use Sylius\TwigHooks\Hookable\Renderer\HookableRendererInterface;
use Sylius\TwigHooks\Provider\ConfigurationProviderInterface;
use Sylius\TwigHooks\Provider\ContextProviderInterface;
use Sylius\TwigHooks\Registry\HookablesRegistry;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class AdyenExpressRenderingTest extends KernelTestCase
{
    public function testDisabledAdyenHooksProduceNoRenderedMarkup(): void
    {
        self::bootKernel();
        $registry = self::getContainer()->get('sylius_twig_hooks.registry.hookables');
        self::assertInstanceOf(HookablesRegistry::class, $registry);
        $cartHook = 'sylius_shop.cart.index.content.form.sections.general#right';
        $productHook = 'sylius_shop.product.show.content.info.summary.add_to_cart';
        $adyenHooks = array_values(array_filter(
            [...$registry->getFor($cartHook), ...$registry->getFor($productHook)],
            static fn ($hookable): bool => ($cartHook === $hookable->hookName && 'adyen_express_checkout' === $hookable->name) ||
                ($productHook === $hookable->hookName && 'express_checkout' === $hookable->name),
        ));
        self::assertCount(2, $adyenHooks);

        $renderer = $this->createMock(HookableRendererInterface::class);
        $renderer->expects(self::never())->method('render');
        $hookRenderer = new HookRenderer(
            new HookablesRegistry($adyenHooks, new HookableMerger()),
            $renderer,
            $this->createMock(ContextProviderInterface::class),
            $this->createMock(ConfigurationProviderInterface::class),
            $this->createMock(HookableMetadataFactoryInterface::class),
            $this->createMock(HookableConditionCheckerInterface::class),
        );

        self::assertSame('', $hookRenderer->render([$cartHook]));
        self::assertSame('', $hookRenderer->render([$productHook]));
    }
}
