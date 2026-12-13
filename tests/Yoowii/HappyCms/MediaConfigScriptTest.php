<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Kernel;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class MediaConfigScriptTest extends TestCase
{
    public function testJsonCannotBreakOutOfScriptAndRetainsConfiguration(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3) . '/templates/bundles/SyliusHappyCMSPlugin/media/easy_media'));
        $twig->addFunction(new TwigFunction('happy_cms_media_csrf_token', static fn (): string => 'token'));
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => '/admin/' . $route));
        $payload = '</script><script>alert("XSS")</script>&';
        $output = $twig->render('config.html.twig', [
            'app' => ['request' => ['locale' => $payload]],
            'sylius_happy_cms' => ['media' => [
                'extended_mimes' => [],
                'enable_generating_alts' => false,
                'easy_media_manager' => ['theme' => null, 'features' => []],
            ]],
        ]);
        self::assertSame(1, substr_count($output, '</script>'));
        self::assertStringNotContainsString('<script>alert', $output);
        self::assertSame(1, preg_match('~<script[^>]*>(.*?)</script>~s', $output, $matches));
        if (!isset($matches[1])) {
            self::fail('JSON script body not found.');
        }
        $config = json_decode($matches[1], true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($config);
        self::assertSame($payload, $config['locale']);
        self::assertSame('token', $config['csrfToken']);
        self::assertSame('/admin/media.uploadLink', $config['routes']['uploadLink']);
        self::assertTrue($config['features']['enableUpload']);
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
            $source = $twig->getLoader()->getSourceContext('@SyliusHappyCMSPlugin/media/easy_media/config.html.twig');
            self::assertStringContainsString('JSON_HEX_TAG', $source->getCode());
            self::assertStringContainsString('templates/bundles/SyliusHappyCMSPlugin/', $source->getPath());
        } finally {
            $kernel->shutdown();
        }
    }

}
