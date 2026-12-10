<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms\UI\Twig;

use App\Yoowii\HappyCms\UI\Security\BlockRenderSanitizer;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class HeroTemplateTest extends TestCase
{
    public function testCmsHeroUsesResponsiveMediaAndEscapesContent(): void
    {
        $twig = $this->twig();
        $html = $twig->render('happy_cms/hero.html.twig', ['settings' => [
            'desktop_image' => 1, 'mobile_image' => 2, 'title' => '<script>', 'subtitle' => 'Sous-titre',
            'description' => 'Description', 'cta_one_label' => 'Boutique', 'cta_one_url' => '/boutique',
            'cta_two_label' => 'Dangereux', 'cta_two_url' => 'javascript:alert(1)',
            'alignment' => 'left', 'height' => '60', 'overlay' => '20',
        ]]);
        self::assertStringContainsString('src="/media/1"', $html);
        self::assertStringContainsString('media="(max-width: 767px)" srcset="/media/2"', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringContainsString('href="/boutique"', $html);
        self::assertStringContainsString('min-height: 60vh', $html);
        self::assertStringContainsString('text-align: left', $html);
        self::assertStringContainsString('rgba(0, 0, 0, 0.2)', $html);
        self::assertStringNotContainsString('homepage-banner-logo', $html);
    }

    public function testUnsafeLinksAndUnsupportedChoicesAreRejected(): void
    {
        $sanitizer = new BlockRenderSanitizer();
        foreach (['//example.com', 'javascript:alert(1)', 'https://', 'https://example.com/\nattack', 'relative'] as $url) {
            self::assertSame('', $sanitizer->safeHeroLink($url));
        }
        foreach (['/catalogue', '#contact', 'https://example.com/path', 'mailto:a@example.com', 'tel:+33123456789'] as $url) {
            self::assertSame($url, $sanitizer->safeHeroLink($url));
        }
        $html = $this->twig()->render('happy_cms/hero.html.twig', ['settings' => [
            'mobile_image' => 2, 'height' => '1; color:red', 'overlay' => 'evil', 'alignment' => 'evil',
        ]]);
        self::assertStringContainsString('src="/media/2"', $html);
        self::assertStringContainsString('min-height: 85vh', $html);
        self::assertStringNotContainsString('evil', $html);
        self::assertStringNotContainsString('color:red', $html);
    }

    public function testFallbackStillRendersOriginalAssetsAndLinksWithoutCms(): void
    {
        $html = $this->twig()->render('shop/homepage/hero.html.twig');
        self::assertStringContainsString('homepage-banner.webp', $html);
        self::assertStringContainsString('homepage-banner-logo.webp', $html);
        self::assertStringContainsString('href="#"', $html);
        self::assertStringContainsString('href="/contact"', $html);
        self::assertStringContainsString('href="#main-content"', $html);
    }

    private function twig(): Environment
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 5) . '/templates'), ['autoescape' => 'html', 'strict_variables' => true]);
        $twig->addFunction(new TwigFunction('file_is_type', static fn (int $id, string $type): bool => true));
        $twig->addFunction(new TwigFunction('happy_cms_media_path', static fn (int $id): string => '/media/' . $id));
        $twig->addFunction(new TwigFunction('yoowii_hero_safe_link', (new BlockRenderSanitizer())->safeHeroLink(...)));
        $twig->addFunction(new TwigFunction('ux_icon', static fn (): string => ''));
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => '/' . $path));
        $twig->addFunction(new TwigFunction('path', static fn (): string => '/contact'));
        $twig->addFilter(new TwigFilter('trans', static fn (string $value): string => $value));

        return $twig;
    }
}
