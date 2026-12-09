<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms\Application\Homepage;

use Adeliom\SyliusEasyCrudPlugin\Services\AssetRenderer;
use Adeliom\SyliusHappyCMSPlugin\Factory\Block\BlockCollection;
use Adeliom\SyliusHappyCMSPlugin\Factory\Block\BlockTypeInterface;
use Adeliom\SyliusHappyCMSPlugin\Factory\ContentBlock\Helper;
use App\Yoowii\HappyCms\Application\Homepage\HomepageCompositionSelector;
use App\Yoowii\HappyCms\Application\Publication\PublishDrafts;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\PageContentBlock;
use App\Yoowii\HappyCms\UI\Http\HomepageAssetDeduplicator;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\ChannelInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class HomepageRenderingTest extends TestCase
{
    public function testPublishedOrderDraftRepublicationAndAssets(): void
    {
        $blockType = $this->createMock(BlockTypeInterface::class);
        $blockType->method('getFrontEndTemplatePath')->willReturn('block.html.twig');
        $blockType->method('configureAssets')->willReturn(['js' => ['/carousel.js'], 'css' => ['/carousel.css']]);
        $collection = new BlockCollection([$blockType]);
        $requests = new RequestStack();
        $request = Request::create('/fr_FR/');
        $request->attributes->set('_route', 'sylius_shop_homepage');
        $requests->push($request);
        $events = new EventDispatcher();
        $events->addListener('happy_cms_block.render_block', (new HomepageAssetDeduplicator($requests))->deduplicate(...));
        $twig = new Environment(new ChainLoader([
            new ArrayLoader(['block.html.twig' => '<section data-carousel>{{ settings.title }}</section>']),
            new FilesystemLoader(dirname(__DIR__, 5) . '/templates'),
        ]));
        $assetRenderer = $this->createMock(AssetRenderer::class);
        $assetRenderer->method('renderAssets')->willReturnCallback(static function (array $assets): string {
            return implode('|', $assets['css'] ?? []) . '|' . implode('|', $assets['js'] ?? []);
        });
        $helper = new Helper($twig, $events, $collection, $assetRenderer);
        $twig->addFunction(new TwigFunction('happy_cms_content_block_render', $helper->renderContentBlock(...), ['is_safe' => ['html']]));
        $twig->addFunction(new TwigFunction('happy_cms_content_block_assets', static fn (): string => $helper->includeAssets($twig, []), ['is_safe' => ['html']]));
        $twig->addFunction(new TwigFunction('happy_cms_shared_block_assets', static fn (): string => '', ['is_safe' => ['html']]));
        $channel = $this->createMock(ChannelInterface::class);
        $channel->method('getCode')->willReturn('WEB');
        $page = new Page();
        $page->setChannel($channel);
        $page->setPublishState('published');
        foreach (['First', 'Second'] as $index => $title) {
            $block = new PageContentBlock();
            (new \ReflectionProperty($block, 'id'))->setValue($block, $index + 1);
            $block->setType($blockType::class);
            $block->setLocale('fr_FR');
            $block->setPosition($index);
            $block->setPreviewPosition(1 - $index);
            $block->setPublishState('published');
            $block->setPreviewPublishState('published');
            $block->setPublishedData(['title' => $title]);
            $block->setDraftData(['title' => 'Draft ' . $title]);
            $page->addContentBlock($block);
        }
        $selector = new HomepageCompositionSelector($collection);
        $blocks = $selector->select(true, [$page], $channel, 'fr_FR');
        $html = $twig->render('happy_cms/homepage_composition.html.twig', ['blocks' => $blocks]);
        self::assertSame(2, substr_count($html, 'data-carousel'));
        self::assertLessThan(strpos($html, 'Second'), strpos($html, 'First'));
        self::assertStringNotContainsString('Draft', $html);
        self::assertSame(1, substr_count($html, '/carousel.js'));
        self::assertSame(1, substr_count($html, '/carousel.css'));

        $publisher = new PublishDrafts($this->createMock(EntityManagerInterface::class), $this->createStub(EventDispatcherInterface::class));
        $publisher->publish($page, ['fr_FR']);
        $blocks = $selector->select(true, [$page], $channel, 'fr_FR');
        self::assertSame(['Draft Second', 'Draft First'], array_map(static fn ($block) => ($block->getPublishedData() ?? [])['title'] ?? null, $blocks));
        $page->setPublishState('unpublished');
        self::assertSame([], $selector->select(true, [$page], $channel, 'fr_FR'));
    }
}
