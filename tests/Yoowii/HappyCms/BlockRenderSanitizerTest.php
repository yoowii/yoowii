<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use Adeliom\SyliusHappyCMSPlugin\Event\Block\BlockRender;
use Adeliom\SyliusHappyCMSPlugin\Factory\Block\BlockTypeInterface;
use Adeliom\SyliusHappyCMSPlugin\Block\AccordionBlockType;
use Adeliom\SyliusHappyCMSPlugin\Block\CtaBlockType;
use Adeliom\SyliusHappyCMSPlugin\Block\WysiwygBlockType;
use App\Yoowii\HappyCms\UI\Security\BlockRenderSanitizer;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class BlockRenderSanitizerTest extends TestCase
{
    public function testUnsafeHtmlAndUrlsAreRemovedWhileRichContentAndRelativeMediaSurvive(): void
    {
        $event = new BlockRender($this->createStub(WysiwygBlockType::class), [
            'content' => '<p class="lead" onclick="alert(1)">Hello <strong>world</strong><script>alert(1)</script><a href="javascript:alert(1)">bad</a><img src="/media/image.png" onerror="alert(1)"><img src="data:image/svg+xml,x"></p>',
            'cta_one' => ['link' => 'jav&#x61;script:alert(1)', 'label' => 'Link'],
            'cta_two' => ['link' => '/contact', 'label' => 'Contact'],
        ], []);
        (new BlockRenderSanitizer())->sanitize($event);
        $data = $event->getData();
        self::assertIsString($data['content']);
        self::assertStringContainsString('<strong>world</strong>', $data['content']);
        self::assertStringContainsString('class="lead"', $data['content']);
        self::assertStringContainsString('src="/media/image.png"', $data['content']);
        self::assertStringNotContainsString('onclick', $data['content']);
        self::assertStringNotContainsString('onerror', $data['content']);
        self::assertStringNotContainsString('<script', $data['content']);
        self::assertStringNotContainsString('javascript:', $data['content']);
        self::assertStringNotContainsString('data:image/svg', $data['content']);
        self::assertSame(['link' => '', 'label' => 'Link'], $data['cta_one']);
        self::assertSame(['link' => '/contact', 'label' => 'Contact'], $data['cta_two']);
    }
    public function testNativeCtaTemplateReceivesSanitizedHtmlAndLink(): void
    {
        $event = new BlockRender($this->createStub(CtaBlockType::class), [
            'title' => 'A & B',
            'wysiwyg' => '<p>Text <img src="/media/photo.png" onerror="alert(1)"></p>',
            'cta_one' => ['link' => 'javascript:alert(1)', 'label' => 'Bad'],
            'cta_two' => ['link' => 'https://example.test/contact', 'label' => 'Good'],
        ], []);
        (new BlockRenderSanitizer())->sanitize($event);
        $twig = new Environment(new FilesystemLoader(dirname(__DIR__, 3) . '/vendor/agence-adeliom/sylius-happy-cms-plugin/templates/front/blocks'));
        $output = $twig->render('cta_block.html.twig', ['settings' => $event->getData()]);

        self::assertStringContainsString('A &amp; B', $output);
        self::assertStringContainsString('src="/media/photo.png"', $output);
        self::assertStringContainsString('href="https://example.test/contact"', $output);
        self::assertStringNotContainsString('onerror', $output);
        self::assertStringNotContainsString('javascript:', $output);
    }

    public function testAccordionNestedHtmlIsSanitizedWithoutChangingCustomBlocks(): void
    {
        $payload = ['items' => [['content' => '<p>safe<svg onload="alert(1)"></svg></p>']]];
        $event = new BlockRender($this->createStub(AccordionBlockType::class), $payload, []);
        $sanitizer = new BlockRenderSanitizer();
        $sanitizer->sanitize($event);
        $data = $event->getData();
        self::assertIsArray($data['items']);
        self::assertIsArray($data['items'][0]);
        self::assertIsString($data['items'][0]['content']);
        self::assertStringContainsString('safe', $data['items'][0]['content']);
        self::assertStringNotContainsString('onload', $data['items'][0]['content']);
        $custom = new BlockRender($this->createStub(BlockTypeInterface::class), $payload, []);
        $sanitizer->sanitize($custom);
        self::assertSame($payload, $custom->getData());
    }

}
