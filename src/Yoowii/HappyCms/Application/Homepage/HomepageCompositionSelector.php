<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Application\Homepage;

use Adeliom\SyliusHappyCMSPlugin\Entity\ContentBlock\ContentBlockInterface;
use Adeliom\SyliusHappyCMSPlugin\Factory\Block\BlockCollection;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;
use Sylius\Component\Core\Model\ChannelInterface;

/** Selects only published, renderable blocks from a single designated page. */
final readonly class HomepageCompositionSelector
{
    public function __construct(private BlockCollection $blockCollection)
    {
    }

    /**
     * The caller supplies all pages designated as the homepage for the channel.
     * Multiple designated pages are ambiguous even when only one is published.
     *
     * @param iterable<Page> $pages
     *
     * @return list<ContentBlockInterface>
     */
    public function select(bool $enabled, iterable $pages, ChannelInterface $channel, string $locale): array
    {
        if (!$enabled || null === $channel->getCode() || '' === $locale) {
            return [];
        }

        $candidates = [];
        foreach ($pages as $page) {
            if ($page->getChannel()?->getCode() === $channel->getCode()) {
                $candidates[] = $page;
            }
        }
        if (1 !== count($candidates) || !$candidates[0]->isOnline()) {
            return [];
        }

        $types = $this->blockCollection->getBlocks();
        $blocks = [];
        foreach ($candidates[0]->getPublishedContentBlocks($locale) as $block) {
            $type = $block->getType();
            if (null !== $block->getId() && null !== $block->getPublishedData() && null !== $type && isset($types[$type])) {
                $blocks[] = $block;
            }
        }

        return $blocks;
    }
}
