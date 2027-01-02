<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\UI\Http\Storefront;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Source;
use Twig\TwigFunction;

final class LabelExpressConfiguratorTemplateTest extends TestCase
{
    public function testTheFallbackAndThemeTemplatesCompile(): void
    {
        $loader = new ArrayLoader();
        $twig = new Environment($loader);
        foreach (['path', 'form_start', 'form_errors', 'form_row', 'form_end', 'form_widget', 'asset'] as $name) {
            $twig->addFunction(new TwigFunction($name, static fn (): string => ''));
        }
        $root = dirname(__DIR__, 6);
        foreach (['templates/shop/product/show/labelexpress_basic_configurator.html.twig', 'themes/YoowiiTheme/templates/shop/product/show/labelexpress_basic_configurator.html.twig'] as $path) {
            $contents = file_get_contents($root . '/' . $path);
            self::assertIsString($contents);
            $loader->setTemplate($path, $contents);
            self::assertNotEmpty($twig->compileSource(new Source($contents, $path)));
        }
    }

    public function testTheReusedSupplierMarkupDoesNotSubmitToMagento(): void
    {
        $root = dirname(__DIR__, 6);
        $fallback = file_get_contents($root . '/templates/shop/product/show/_labelexpress_supplier_form.html.twig');
        $theme = file_get_contents($root . '/themes/YoowiiTheme/templates/shop/product/show/_labelexpress_supplier_form.html.twig');
        self::assertIsString($fallback);
        self::assertSame($fallback, $theme);
        self::assertStringContainsString('id="product-calculator"', $fallback);
        self::assertStringNotContainsString('checkout/cart/add', $fallback);
        self::assertStringNotContainsString('name="form_key"', $fallback);
        self::assertStringContainsString('&nbsp;Or', $fallback);
        self::assertStringContainsString('&nbsp;Argent', $fallback);
        self::assertStringNotContainsString('&nbsp;Gold', $fallback);
        self::assertStringNotContainsString('&nbsp;Silver', $fallback);
    }

}
