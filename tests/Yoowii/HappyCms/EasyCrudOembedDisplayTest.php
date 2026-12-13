<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Kernel;
use App\Yoowii\HappyCms\UI\Twig\OembedSanitizerExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;

final class EasyCrudOembedDisplayTest extends TestCase
{
    public function testSanitizesProviderHtmlAndStyleDimensions(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3) . '/templates/bundles/SyliusEasyCrudPlugin/field/oembed'));
        $twig->addExtension(new OembedSanitizerExtension());
        $twig->addFilter(new TwigFilter('oembed_html', static fn (string $url): string => '<iframe src="https://player.example.test/video" onload="alert(1)"></iframe><script>alert(1)</script>'));
        $twig->addFilter(new TwigFilter('oembed_size', static fn (string $url): array => ['ratio' => '56.25; background:url(javascript:alert(1))', 'width' => '640; color:red']));
        $output = $twig->render('display.html.twig', ['url' => 'https://player.example.test/video']);
        self::assertStringContainsString('sandbox="allow-scripts allow-presentation"', $output);
        self::assertStringContainsString('padding-bottom: 56.25%', $output);
        self::assertStringContainsString('min-width: 640.00px', $output);
        self::assertStringNotContainsString('onload', $output);
        self::assertStringNotContainsString('javascript:', $output);
        self::assertStringNotContainsString('<script', $output);
    }

    public function testCmsResolvesOverride(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires the isolated CMS environment.');
        }
        $kernel = new Kernel('happy_integration', false);
        $kernel->boot();
        try {
            $twig = $kernel->getContainer()->get('twig');
            self::assertInstanceOf(Environment::class, $twig);
            $source = $twig->getLoader()->getSourceContext('@SyliusEasyCrudPlugin/field/oembed/display.html.twig');
            self::assertStringContainsString('yoowii_safe_oembed', $source->getCode());
            self::assertStringContainsString('templates/bundles/SyliusEasyCrudPlugin/', $source->getPath());
        } finally {
            $kernel->shutdown();
        }
    }
}
