<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Application\Homepage;

use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;
use App\Yoowii\Storefront\Application\Homepage\HomepageContentProvider;
use Doctrine\ORM\EntityManagerInterface;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Core\Model\ChannelInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;

final readonly class CmsHomepageContentProvider implements HomepageContentProvider
{
    public function __construct(
        private bool $enabled,
        private EntityManagerInterface $manager,
        private ChannelContextInterface $channelContext,
        private LocaleContextInterface $localeContext,
        private HomepageCompositionSelector $selector,
    ) {
    }

    public function blocks(): array
    {
        if (!$this->enabled) {
            return [];
        }
        $channel = $this->channelContext->getChannel();
        if (!$channel instanceof ChannelInterface) {
            return [];
        }
        /** @var list<Page> $pages */
        $pages = $this->manager->getRepository(Page::class)->findBy(['yoowiiHomepageComposition' => true, 'channel' => $channel]);

        return $this->selector->select(true, $pages, $channel, $this->localeContext->getLocaleCode());
    }
}
