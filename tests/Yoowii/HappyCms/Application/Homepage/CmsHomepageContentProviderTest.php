<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms\Application\Homepage;

use Adeliom\SyliusHappyCMSPlugin\Factory\Block\BlockCollection;
use App\Yoowii\HappyCms\Application\Homepage\CmsHomepageContentProvider;
use App\Yoowii\HappyCms\Application\Homepage\HomepageCompositionSelector;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;

final class CmsHomepageContentProviderTest extends TestCase
{
    public function testDisabledFlagNeverReadsCmsOrChannel(): void
    {
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects(self::never())->method('getRepository');
        $channel = $this->createMock(ChannelContextInterface::class);
        $channel->expects(self::never())->method('getChannel');
        $provider = new CmsHomepageContentProvider(false, $manager, $channel, $this->createMock(LocaleContextInterface::class), new HomepageCompositionSelector(new BlockCollection([])));
        self::assertSame([], $provider->blocks());
    }

    public function testFindsOnlyDesignatedPagesForCurrentChannel(): void
    {
        $channel = $this->createMock(ChannelInterface::class);
        $channel->method('getCode')->willReturn('WEB');
        $context = $this->createMock(ChannelContextInterface::class);
        $context->method('getChannel')->willReturn($channel);
        $locale = $this->createMock(LocaleContextInterface::class);
        $locale->method('getLocaleCode')->willReturn('fr_FR');
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects(self::once())->method('findBy')->with(['yoowiiHomepageComposition' => true, 'channel' => $channel])->willReturn([]);
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects(self::once())->method('getRepository')->with(Page::class)->willReturn($repository);
        $provider = new CmsHomepageContentProvider(true, $manager, $context, $locale, new HomepageCompositionSelector(new BlockCollection([])));
        self::assertSame([], $provider->blocks());
    }
}
