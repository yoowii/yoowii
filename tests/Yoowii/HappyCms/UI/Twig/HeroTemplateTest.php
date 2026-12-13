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
        self::assertStringContainsString('items-start text-left', $html);
        self::assertStringContainsString('<picture class="absolute inset-0">', $html);
        self::assertStringContainsString('justify-start', $html);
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

    public function testCtaCountsAndAlignment(): void
    {
        foreach (['left' => 'items-start text-left', 'center' => 'items-center text-center', 'right' => 'items-end text-right'] as $alignment => $classes) {
            foreach ([0, 1, 2] as $count) {
                $html = $this->twig()->render('happy_cms/hero.html.twig', ['settings' => [
                    'alignment' => $alignment,
                    'cta_one_label' => 'Premier', 'cta_one_url' => $count >= 1 ? '/one' : '',
                    'cta_two_label' => 'Second', 'cta_two_url' => $count >= 2 ? '/two' : 'javascript:alert(1)',
                ]]);
                self::assertStringContainsString($classes, $html);
                self::assertSame($count, substr_count($html, '<a href='));
                self::assertSame($count > 0, str_contains($html, 'sm:flex-row'));
            }
        }
        $html = $this->twig()->render('happy_cms/hero.html.twig', ['settings' => [
            'cta_one_label' => '   ', 'cta_one_url' => '/one', 'cta_two_label' => 'Second', 'cta_two_url' => '',
        ]]);
        self::assertStringNotContainsString('<a href=', $html);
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

    public function testSliderRendersSlidesSafelyInOrderWithoutExtraHeadings(): void
    {
        $html = $this->twig()->render('happy_cms/hero_slider.html.twig', ['settings' => [
            'autoplay' => true,
            'slides' => [
                ['desktop_image' => 1, 'mobile_image' => 2, 'title' => '<Premier>', 'cta_one_label' => 'OK', 'cta_one_url' => '/ok', 'cta_two_label' => 'Non', 'cta_two_url' => 'javascript:alert(1)'],
                ['desktop_image' => 3, 'title' => 'Second', 'cta_one_label' => 'Un', 'cta_one_url' => '/un', 'cta_two_label' => 'Deux', 'cta_two_url' => '/deux'],
                ['title' => 'Troisième'],
            ],
        ]]);
        self::assertSame(3, substr_count($html, 'class="splide__slide"'));
        self::assertSame(3, substr_count($html, '<h2 '));
        self::assertStringNotContainsString('<h1 ', $html);
        self::assertStringContainsString('&lt;Premier&gt;', $html);
        self::assertStringContainsString('srcset="/media/2"', $html);
        self::assertStringContainsString('loading="lazy"', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertSame(3, substr_count($html, '<a href='));
        self::assertLessThan(strpos($html, 'Second'), strpos($html, '&lt;Premier&gt;'));
        self::assertStringContainsString('Mettre en pause', $html);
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
