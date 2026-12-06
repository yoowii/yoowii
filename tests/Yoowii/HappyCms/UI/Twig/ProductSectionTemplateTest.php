<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms\UI\Twig;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class ProductSectionTemplateTest extends TestCase
{
    #[DataProvider('priceTemplates')]
    public function testSectionPriceModesDoNotExposeTechnicalPrice(string $directory): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 5) . '/' . $directory), ['autoescape' => 'html']);
        $twig->addFunction(new TwigFunction('sylius_test_html_attribute', static fn (string $name): string => 'data-test-' . $name));
        $twig->addFilter(new TwigFilter('trans', static fn (string $value): string => $value));
        $request = new Request();
        $context = [
            'variant' => ['product' => ['fulfillmentType' => ['value' => 'print']]],
            'app' => ['request' => $request], 'has_discount' => false, 'price' => '1,00 €', 'original_price' => '1,00 €',
        ];
        $request->attributes->set('_yoowii_product_section_price', 'configuration');
        $configuration = $twig->render('price.html.twig', $context);
        self::assertStringContainsString('Prix sur configuration', $configuration);
        self::assertStringNotContainsString('1,00 €', $configuration);
        $request->attributes->set('_yoowii_product_section_price', 'hidden');
        self::assertStringNotContainsString('1,00 €', $twig->render('price.html.twig', $context));
        $request->attributes->remove('_yoowii_product_section_price');
        self::assertStringContainsString('1,00 €', $twig->render('price.html.twig', $context));
    }

    /** @return iterable<array{string}> */
    public static function priceTemplates(): iterable
    {
        yield ['templates/shop/shared/product/card/prices'];
        yield ['themes/YoowiiTheme/templates/shop/shared/product/card/prices'];
    }

    public function testSectionEscapesTextAndRendersCardsInSelectedLayout(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 5) . '/templates/happy_cms'), ['autoescape' => 'html']);
        $twig->addFunction(new TwigFunction('yoowii_section_products', static fn (array $settings): array => ['first', 'second']));
        $twig->addFunction(new TwigFunction('yoowii_section_safe_link', static fn (string $link): string => str_starts_with($link, '/') ? $link : ''));
        $twig->addFunction(new TwigFunction('yoowii_section_card', static fn (string $product, bool $show): string => '<article>' . $product . '</article>', ['is_safe' => ['html']]));
        $html = $twig->render('product_section.html.twig', ['settings' => ['title' => '<script>', 'layout' => 'carousel', 'link_text' => 'Voir', 'link_url' => '/produits']]);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
        self::assertSame(2, substr_count($html, '<article>'));
        self::assertStringContainsString('data-product-section-next', $html);
        self::assertStringContainsString('data-product-section-pagination', $html);
        self::assertStringContainsString('data-autoplay="false"', $html);
        self::assertStringContainsString('data-loop="true"', $html);
        self::assertStringContainsString('href="/produits"', $html);
        $grid = $twig->render('product_section.html.twig', ['settings' => ['layout' => 'grid']]);
        self::assertStringContainsString('yoowii-product-section__grid', $grid);
        self::assertStringNotContainsString('data-product-carousel', $grid);
        $custom = $twig->render('product_section.html.twig', ['settings' => ['layout' => 'carousel', 'isAutoPlay' => true, 'isLoop' => false, 'showArrows' => false, 'showPagination' => false, 'autoPlayDelay' => 7000, 'slidesPerViewDesktop' => 3]]);
        self::assertStringContainsString('data-autoplay="true"', $custom);
        self::assertStringContainsString('data-loop="false"', $custom);
        self::assertStringContainsString('data-delay="7000"', $custom);
        self::assertStringContainsString('--slides-desktop:3', $custom);
        self::assertStringNotContainsString('data-product-section-next', $custom);
        self::assertStringNotContainsString('data-product-section-pagination', $custom);
    }
}
