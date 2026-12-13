<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms\Application\Homepage;

use Adeliom\SyliusEasyCrudPlugin\Enum\ThreeStateStatusEnum;
use Adeliom\SyliusHappyCMSPlugin\Entity\ContentBlock\ContentBlockInterface;
use Adeliom\SyliusHappyCMSPlugin\Factory\Block\BlockCollection;
use App\Yoowii\HappyCms\Application\Homepage\HomepageCompositionSelector;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\PageContentBlock;
use Doctrine\Common\Collections\ArrayCollection;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Core\Model\ChannelInterface;

final class HomepageCompositionSelectorTest extends TestCase
{
    public function testLocalePublicationAndDraftChangesUsePublishedValues(): void
    {
        $channel = $this->channel('WEB');
        $page = new Page();
        $page->setChannel($channel);
        $page->setPublishState(ThreeStateStatusEnum::PUBLISHED);
        $published = new PageContentBlock();
        (new \ReflectionProperty($published, 'id'))->setValue($published, 1);
        $published->setType('known');
        $published->setLocale('fr_FR');
        $published->setPublishedData(['title' => 'published']);
        $published->setDraftData(['title' => 'draft']);
        $published->setPublishState(ThreeStateStatusEnum::PUBLISHED);
        $page->addContentBlock($published);
        $collection = $this->createMock(BlockCollection::class);
        $collection->method('getBlocks')->willReturn(['known' => $this->createMock(\Adeliom\SyliusHappyCMSPlugin\Factory\Block\BlockTypeInterface::class)]);
        $selector = new HomepageCompositionSelector($collection);

        self::assertSame([$published], $selector->select(true, [$page], $channel, 'fr_FR'));
        self::assertSame(['title' => 'published'], $published->getPublishedData());
        self::assertSame([], $selector->select(true, [$page], $channel, 'en_US'));
        $published->setPublishState(ThreeStateStatusEnum::UNPUBLISHED);
        self::assertSame([], $selector->select(true, [$page], $channel, 'fr_FR'));
    }

    public function testSelectsPublishedBlocksInTheirPublishedOrder(): void
    {
        $channel = $this->channel('WEB');
        $first = $this->block('known', ['title' => 'published']);
        $second = $this->block('known', ['title' => 'second']);
        $unknown = $this->block('unknown', ['title' => 'ignored']);
        $draftOnly = $this->block('known', null);
        $page = $this->page($channel, true, [$first, $unknown, $draftOnly, $second]);
        $collection = $this->createMock(BlockCollection::class);
        $collection->method('getBlocks')->willReturn(['known' => $this->createMock(\Adeliom\SyliusHappyCMSPlugin\Factory\Block\BlockTypeInterface::class)]);
        $selector = new HomepageCompositionSelector($collection);

        self::assertSame([$first, $second], $selector->select(true, [$page], $channel, 'fr_FR'));
        self::assertSame([], $selector->select(false, [$page], $channel, 'fr_FR'));
        self::assertSame([], $selector->select(true, [], $channel, 'fr_FR'));
        self::assertSame([], $selector->select(true, [$page, $page], $channel, 'fr_FR'));
        self::assertSame([], $selector->select(true, [$this->page($channel, false, [$first])], $channel, 'fr_FR'));
        self::assertSame([], $selector->select(true, [$this->page($this->channel('OTHER'), true, [$first])], $channel, 'fr_FR'));
        self::assertSame([], $selector->select(true, [$page], $channel, ''));
    }

    private function channel(string $code): ChannelInterface
    {
        $channel = $this->createMock(ChannelInterface::class);
        $channel->method('getCode')->willReturn($code);

        return $channel;
    }

    /** @param list<ContentBlockInterface> $blocks */
    private function page(ChannelInterface $channel, bool $online, array $blocks): Page
    {
        $page = $this->createMock(Page::class);
        $page->method('getChannel')->willReturn($channel);
        $page->method('isOnline')->willReturn($online);
        $page->method('getPublishedContentBlocks')->with('fr_FR')->willReturn(new ArrayCollection($blocks));

        return $page;
    }

    /** @param array<string, mixed>|null $data */
    private function block(string $type, ?array $data): ContentBlockInterface
    {
        $block = $this->createMock(ContentBlockInterface::class);
        $block->method('getType')->willReturn($type);
        $block->method('getId')->willReturn(1);
        $block->method('getPublishedData')->willReturn($data);

        return $block;
    }
}
