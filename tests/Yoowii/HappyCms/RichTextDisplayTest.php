<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Kernel;
use App\Yoowii\HappyCms\UI\Security\BlockRenderSanitizer;
use App\Yoowii\HappyCms\UI\Twig\RichTextSanitizerExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class RichTextDisplayTest extends TestCase
{
    #[DataProvider('templates')]
    public function testRemovesExecutableMarkupButKeepsRichText(string $template): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3) . '/templates/bundles/SyliusHappyCMSPlugin/field/tinymce'));
        $twig->addExtension(new RichTextSanitizerExtension(new BlockRenderSanitizer()));
        $output = $twig->render($template, ['data' => '<p class="lead">Bonjour <strong>Yoowii</strong> <a href="javascript:alert(1)" onclick="alert(1)">lien</a><img src="javascript:alert(1)" onerror="alert(1)"><script>alert(1)</script></p>']);
        self::assertStringContainsString('<p class="lead">', $output);
        self::assertStringContainsString('<strong>Yoowii</strong>', $output);
        self::assertStringNotContainsString('javascript:', $output);
        self::assertStringNotContainsString('onclick', $output);
        self::assertStringNotContainsString('onerror', $output);
        self::assertStringNotContainsString('<script', $output);
    }

    /** @return iterable<array{string}> */
    public static function templates(): iterable
    {
        yield ['show.html.twig'];
        yield ['grid.html.twig'];
    }

    public function testCmsResolvesBothOverrides(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires the isolated CMS environment.');
        }
        $kernel = new Kernel('happy_integration', false);
        $kernel->boot();
        try {
            $twig = $kernel->getContainer()->get('twig');
            self::assertInstanceOf(Environment::class, $twig);
            foreach (['show', 'grid'] as $name) {
                $output = $twig->render('@SyliusHappyCMSPlugin/field/tinymce/' . $name . '.html.twig', ['data' => '<p>Bonjour</p><script>alert(1)</script>']);
                self::assertStringContainsString('<p>Bonjour</p>', $output);
                self::assertStringNotContainsString('<script', $output);
            }
        } finally {
            $kernel->shutdown();
        }
    }
}
