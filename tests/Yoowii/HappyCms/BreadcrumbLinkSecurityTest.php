<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Kernel;
use App\Yoowii\HappyCms\UI\Security\BlockRenderSanitizer;
use App\Yoowii\HappyCms\UI\Twig\RichTextSanitizerExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;

final class BreadcrumbLinkSecurityTest extends TestCase
{
    public function testRendersSafeLinksButNotExecutableSchemes(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3) . '/templates/bundles/SyliusHappyCMSPlugin/front/seo'));
        $twig->addExtension(new RichTextSanitizerExtension(new BlockRenderSanitizer()));
        $twig->addFilter(new TwigFilter('trans', static fn (string $value): string => $value));
        $output = $twig->render('block-breadcrumb.html.twig', [
            'data' => [
                ['linkName' => 'Home', 'target' => '/catalogue'],
                ['linkName' => 'Bad', 'target' => 'javascript:alert(1)'],
                ['linkName' => 'Encoded', 'target' => '&#106;avascript:alert(1)'],
                ['linkName' => 'External', 'target' => 'https://example.test/'],
                ['linkName' => 'Current', 'target' => null],
            ],
            'happy_cms_seo' => ['breadcrumb' => [
                'separator' => '/', 'class' => 'breadcrumb', 'item_class' => 'item',
                'current_class' => 'active', 'link_class' => 'link',
            ]],
        ]);
        self::assertStringContainsString('href="/catalogue"', $output);
        self::assertStringContainsString('href="https://example.test/"', $output);
        self::assertStringContainsString('>Bad</span>', $output);
        self::assertStringNotContainsString('javascript:', $output);
        self::assertSame(2, substr_count($output, '<a '));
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
            $source = $twig->getLoader()->getSourceContext('@SyliusHappyCMSPlugin/front/seo/block-breadcrumb.html.twig');
            self::assertStringContainsString('yoowii_safe_link', $source->getCode());
            self::assertStringContainsString('templates/bundles/SyliusHappyCMSPlugin/', $source->getPath());
        } finally {
            $kernel->shutdown();
        }
    }

}
