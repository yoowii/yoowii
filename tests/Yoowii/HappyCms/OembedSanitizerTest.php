<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Kernel;
use App\Yoowii\HappyCms\UI\Twig\OembedSanitizerExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class OembedSanitizerTest extends TestCase
{
    public function testIframeAndSafeMarkupSurviveWithoutExecutableAttributes(): void
    {
        $extension = new OembedSanitizerExtension();
        $output = $extension->sanitize('<p>Video</p><script>alert(1)</script><iframe src="https://www.youtube.com/embed/example" srcdoc="<script>alert(1)</script>" onload="alert(1)" sandbox="allow-same-origin allow-scripts" width="640" height="360" allowfullscreen></iframe><iframe src="javascript:alert(1)"></iframe>');
        self::assertStringContainsString('Video', $output);
        self::assertStringContainsString('src="https://www.youtube.com/embed/example"', $output);
        self::assertStringContainsString('sandbox="allow-scripts allow-presentation"', $output);
        self::assertStringNotContainsString('allow-same-origin', $output);
        self::assertStringNotContainsString('srcdoc', $output);
        self::assertStringNotContainsString('onload', $output);
        self::assertStringNotContainsString('<script', $output);
        self::assertStringNotContainsString('javascript:', $output);
    }

    public function testOverrideProtectsContainerAttributesAndRatio(): void
    {
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3) . '/templates/bundles/SyliusHappyCMSPlugin/media/render'));
        $twig->addExtension(new OembedSanitizerExtension());
        $output = $twig->render('oembed.html.twig', ['options' => [
            'html' => '<iframe src="https://player.example.test/video" onload="alert(1)"></iframe>',
            'attributes' => ['class' => 'video', 'onclick' => 'alert(1)', 'title' => 'Video'],
            'ratio' => '56.25; background:url(javascript:alert(1))',
        ]]);
        self::assertStringContainsString('class="video"', $output);
        self::assertStringContainsString('padding-top: 56.25%', $output);
        self::assertStringContainsString('sandbox="allow-scripts allow-presentation"', $output);
        self::assertStringNotContainsString('onclick', $output);
        self::assertStringNotContainsString('onload', $output);
        self::assertStringNotContainsString('javascript:', $output);
    }
    public function testCmsUsesTheTwigOverride(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires the isolated CMS environment.');
        }
        $kernel = new Kernel('happy_integration', false);
        $kernel->boot();
        try {
            /** @var Environment $twig */
            $twig = $kernel->getContainer()->get('twig');
            $output = $twig->render('@SyliusHappyCMSPlugin/media/render/oembed.html.twig', ['options' => [
                'html' => '<iframe src="https://player.example.test/video" onload="alert(1)"></iframe>',
            ]]);
            self::assertStringContainsString('sandbox="allow-scripts allow-presentation"', $output);
            self::assertStringNotContainsString('onload', $output);
        } finally {
            $kernel->shutdown();
        }
    }

}
