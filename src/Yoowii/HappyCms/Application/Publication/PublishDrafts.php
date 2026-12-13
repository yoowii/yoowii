<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Application\Publication;

use Adeliom\SyliusHappyCMSPlugin\Entity\ContentBlock\ContentEditableInterface;
use Adeliom\SyliusHappyCMSPlugin\Event\PageBuilder\ContentPublishedEvent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/** Applies the Happy CMS builder's publication semantics to selected locales. */
final readonly class PublishDrafts
{
    public function __construct(private EntityManagerInterface $entityManager, private EventDispatcherInterface $events)
    {
    }

    /** @param list<string> $locales */
    public function publish(ContentEditableInterface $entity, array $locales): void
    {
        $deleted = [];
        foreach ($entity->getContentBlocks() as $block) {
            if (!in_array($block->getLocale(), $locales, true)) {
                continue;
            }
            if ($block->isDeleted()) {
                $deleted[] = $block;

                continue;
            }
            $draft = $block->getDraftData();
            if (null === $draft) {
                continue;
            }
            $block->setPublishedData($draft);
            $block->setPosition($block->getPreviewPosition());
            $block->setPublishState($block->getPreviewPublishState());
            $block->setPublishDate($block->getPreviewPublishDate());
            $block->setUnpublishDate($block->getPreviewUnpublishDate());
        }
        foreach ($deleted as $block) {
            $entity->removeContentBlock($block);
            $this->entityManager->remove($block);
        }
        $this->entityManager->flush();
        $this->events->dispatch(new ContentPublishedEvent($entity, $locales));
    }
}
