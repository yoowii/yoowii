<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use Adeliom\SyliusHappyCMSPlugin\Event\PageBuilder\ContentPublishedEvent;
use App\Yoowii\HappyCms\Application\Publication\PublishDrafts;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\PageContentBlock;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class PublishDraftsTest extends TestCase
{
    public function testCopiesSelectedDraftsAndRemovesDeletedBlocksOnlyForSelectedLocales(): void
    {
        $page = new Page();
        $changed = $this->block('fr_FR', ['content' => 'new'], ['content' => 'old']);
        $changed->setPreviewPosition(2);
        $changed->setPreviewPublishState('published');
        $deleted = $this->block('fr_FR', ['content' => 'delete'], ['content' => 'old']);
        $deleted->delete();
        $other = $this->block('en_US', ['content' => 'draft'], ['content' => 'published']);
        $page->addContentBlock($changed);
        $page->addContentBlock($deleted);
        $page->addContentBlock($other);
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects(self::once())->method('remove')->with($deleted);
        $manager->expects(self::once())->method('flush');
        $events = $this->createMock(EventDispatcherInterface::class);
        $events->expects(self::once())->method('dispatch')->with(self::callback(static fn (object $event): bool => $event instanceof ContentPublishedEvent && $event->getEntity() === $page && ['fr_FR'] === $event->getLocales()));

        (new PublishDrafts($manager, $events))->publish($page, ['fr_FR']);

        self::assertSame(['content' => 'new'], $changed->getPublishedData());
        self::assertSame(2, $changed->getPosition());
        self::assertSame('published', $changed->getPublishState());
        self::assertFalse($page->hasContentBlock($deleted));
        self::assertSame(['content' => 'published'], $other->getPublishedData());
    }

    public function testRestoredBlocksArePublishedAndRepeatedPublicationIsStable(): void
    {
        $page = new Page();
        $restored = $this->block('fr_FR', ['content' => 'draft'], ['content' => 'old']);
        $restored->delete();
        $restored->restore();
        $restored->setPreviewPublishState('published');
        $date = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $restored->setPreviewPublishDate($date);
        $emptyDraft = $this->block('fr_FR', null, ['content' => 'keep']);
        $page->addContentBlock($restored);
        $page->addContentBlock($emptyDraft);
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects(self::never())->method('remove');
        $manager->expects(self::exactly(2))->method('flush');
        $events = $this->createStub(EventDispatcherInterface::class);
        $publisher = new PublishDrafts($manager, $events);

        $publisher->publish($page, ['fr_FR']);
        $publisher->publish($page, ['fr_FR']);

        self::assertSame(['content' => 'draft'], $restored->getPublishedData());
        self::assertSame($date, $restored->getPublishDate());
        self::assertSame(['content' => 'keep'], $emptyDraft->getPublishedData());
    }

    /**
     * @param array<string, mixed>|null $draft
     * @param array<string, mixed>|null $published
     */
    private function block(string $locale, ?array $draft, ?array $published): PageContentBlock
    {
        $block = new PageContentBlock();
        $block->setLocale($locale);
        $block->setDraftData($draft);
        $block->setPublishedData($published);

        return $block;
    }
}
