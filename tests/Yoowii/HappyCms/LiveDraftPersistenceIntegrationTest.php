<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Kernel;
use App\Yoowii\HappyCms\Application\Publication\PublishDrafts;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\PageContentBlock;
use App\Yoowii\HappyCms\UI\Block\ProductSectionBlock;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

final class LiveDraftPersistenceIntegrationTest extends TestCase
{
    public function testLiveInsertDoesNotPersistPublishedContent(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires an isolated CMS test database.');
        }
        $kernel = new Kernel('happy_integration', false);
        $kernel->boot();
        $container = $kernel->getContainer();
        /** @var ManagerRegistry $registry */
        $registry = $container->get('doctrine');
        /** @var EntityManagerInterface $manager */
        $manager = $registry->getManager();
        $connection = $manager->getConnection();
        $name = $connection->fetchOne('SELECT DATABASE()');
        if (!is_string($name) || !str_ends_with($name, '_test')) {
            $kernel->shutdown();
            self::fail('CMS integration tests require a database ending in _test.');
        }
        /** @var RequestStack $requests */
        $requests = $container->get('request_stack');
        $request = Request::create('/', 'POST');
        $request->attributes->add(['_route' => 'sylius_admin_live_component', '_live_component' => 'happycms-builder-block-editor']);
        $requests->push($request);
        $connection->beginTransaction();

        try {
            $block = new PageContentBlock();
            $block->setType('test');
            $block->setLocale('fr_FR');
            $block->setDraftData(['content' => 'draft']);
            $block->setPublishedData(['content' => 'copied']);
            $block->setPublishState('published');
            $manager->persist($block);
            $manager->flush();
            $row = $connection->fetchAssociative('SELECT draft_data, published_data, publishState FROM sylius_happy_cms__page_content_block WHERE id = ?', [$block->getId()]);
            self::assertIsArray($row);
            self::assertIsString($row['draft_data']);
            self::assertSame(['content' => 'draft'], json_decode($row['draft_data'], true, 512, \JSON_THROW_ON_ERROR));
            self::assertNull($row['published_data']);
            self::assertNull($row['publishState']);
        } finally {
            $connection->rollBack();
            $requests->pop();
            $kernel->shutdown();
        }
    }

    public function testLiveUpdateCannotOverwriteExistingPublishedContent(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires an isolated CMS test database.');
        }
        $kernel = new Kernel('happy_integration', false);
        $kernel->boot();
        $container = $kernel->getContainer();
        /** @var ManagerRegistry $registry */
        $registry = $container->get('doctrine');
        /** @var EntityManagerInterface $manager */
        $manager = $registry->getManager();
        $connection = $manager->getConnection();
        $name = $connection->fetchOne('SELECT DATABASE()');
        if (!is_string($name) || !str_ends_with($name, '_test')) {
            $kernel->shutdown();
            self::fail('CMS integration tests require a database ending in _test.');
        }
        /** @var RequestStack $requests */
        $requests = $container->get('request_stack');
        $connection->beginTransaction();

        try {
            $block = new PageContentBlock();
            $block->setType('test');
            $block->setLocale('fr_FR');
            $block->setPublishedData(['content' => 'published']);
            $manager->persist($block);
            $manager->flush();
            $id = $block->getId();
            $request = Request::create('/', 'POST');
            $request->attributes->add(['_route' => 'sylius_admin_live_component', '_live_component' => 'happycms-builder-block-editor']);
            $requests->push($request);
            $block->setPublishedData(['content' => 'tampered']);

            try {
                $manager->flush();
                self::fail('Live changed published content.');
            } catch (AccessDeniedHttpException) {
                $published = $connection->fetchOne('SELECT published_data FROM sylius_happy_cms__page_content_block WHERE id = ?', [$id]);
                self::assertIsString($published);
                self::assertSame(['content' => 'published'], json_decode($published, true, 512, \JSON_THROW_ON_ERROR));
            }
        } finally {
            $connection->rollBack();
            $requests->pop();
            $kernel->shutdown();
        }
    }

    public function testDraftPublisherPersistsOnlySelectedLocales(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires an isolated CMS test database.');
        }
        $kernel = new Kernel('happy_integration', false);
        $kernel->boot();
        $container = $kernel->getContainer();
        /** @var ManagerRegistry $registry */
        $registry = $container->get('doctrine');
        /** @var EntityManagerInterface $manager */
        $manager = $registry->getManager();
        $connection = $manager->getConnection();
        $name = $connection->fetchOne('SELECT DATABASE()');
        if (!is_string($name) || !str_ends_with($name, '_test')) {
            $kernel->shutdown();
            self::fail('CMS integration tests require a database ending in _test.');
        }
        /** @var EventDispatcherInterface $events */
        $events = $container->get('event_dispatcher');
        $connection->beginTransaction();

        try {
            $page = new Page();
            $block = new PageContentBlock();
            $block->setType(ProductSectionBlock::class);
            $block->setLocale('fr_FR');
            $block->setDraftData(['content' => 'new']);
            $block->setPublishedData(['content' => 'old']);
            $block->setPreviewPublishState('published');
            $page->addContentBlock($block);
            $manager->persist($page);
            $manager->flush();
            (new PublishDrafts($manager, $events))->publish($page, ['fr_FR']);
            $row = $connection->fetchAssociative('SELECT draft_data, published_data, publishState FROM sylius_happy_cms__page_content_block WHERE id = ?', [$block->getId()]);
            self::assertIsArray($row);
            self::assertIsString($row['published_data']);
            self::assertSame(['content' => 'new'], json_decode($row['published_data'], true, 512, \JSON_THROW_ON_ERROR));
            self::assertSame('published', $row['publishState']);
            $block->setDraftData(['content' => 'next draft']);
            $manager->flush();
            $published = $connection->fetchOne('SELECT published_data FROM sylius_happy_cms__page_content_block WHERE id = ?', [$block->getId()]);
            self::assertIsString($published);
            self::assertSame(['content' => 'new'], json_decode($published, true, 512, \JSON_THROW_ON_ERROR));
            $block->setDraftData(['source' => 'best_sellers', 'period' => '30', 'limit' => 4]);
            $manager->flush();
            (new PublishDrafts($manager, $events))->publish($page, ['fr_FR']);
            $published = $connection->fetchOne('SELECT published_data FROM sylius_happy_cms__page_content_block WHERE id = ?', [$block->getId()]);
            self::assertIsString($published);
            self::assertEquals(['source' => 'best_sellers', 'period' => '30', 'limit' => 4], json_decode($published, true, 512, \JSON_THROW_ON_ERROR));
            $block->setDraftData(['source' => 'promotions', 'limit' => 8]);
            $manager->flush();
            (new PublishDrafts($manager, $events))->publish($page, ['fr_FR']);
            $published = $connection->fetchOne('SELECT published_data FROM sylius_happy_cms__page_content_block WHERE id = ?', [$block->getId()]);
            self::assertIsString($published);
            self::assertEquals(['source' => 'promotions', 'limit' => 8], json_decode($published, true, 512, \JSON_THROW_ON_ERROR));
        } finally {
            $connection->rollBack();
            $kernel->shutdown();
        }
    }
}
