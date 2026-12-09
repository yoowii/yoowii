<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms\Application\Homepage;

use Adeliom\SyliusHappyCMSPlugin\Entity\ContentBlock\ContentBlockInterface;
use Adeliom\SyliusHappyCMSPlugin\Factory\Block\BlockCollection;
use Adeliom\SyliusHappyCMSPlugin\Factory\Block\BlockTypeInterface;
use App\Entity\Channel\Channel;
use App\Kernel;
use App\Yoowii\HappyCms\Application\Homepage\CmsHomepageContentProvider;
use App\Yoowii\HappyCms\Application\Homepage\HomepageCompositionSelector;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Channel\Context\ChannelContextInterface;
use Sylius\Component\Locale\Context\LocaleContextInterface;

final class HomepageDoctrineIntegrationTest extends TestCase
{
    public function testDatabaseDesignationAndChannelFiltering(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires a dedicated CMS test database.');
        }
        $kernel = new Kernel('happy_integration', true);
        $kernel->boot();
        $registry = $kernel->getContainer()->get('doctrine');
        self::assertInstanceOf(ManagerRegistry::class, $registry);
        $manager = $registry->getManager();
        self::assertInstanceOf(EntityManagerInterface::class, $manager);
        $db = $manager->getConnection();
        $name = $db->fetchOne('SELECT DATABASE()');
        if (!is_string($name) || !str_ends_with($name, '_test')) {
            self::fail('An isolated database ending in _test is required.');
        }
        $db->beginTransaction();

        try {
            $db->executeStatement("INSERT INTO sylius_locale (id, code, created_at) VALUES (92001, 'fr_FR_test', NOW())");
            $db->executeStatement("INSERT INTO sylius_currency (id, code, created_at) VALUES (92001, 'ZZZ', NOW())");
            $db->executeStatement("INSERT INTO sylius_channel (id, default_locale_id, base_currency_id, code, name, enabled, created_at, tax_calculation_strategy, skipping_shipping_step_allowed, skipping_payment_step_allowed, account_verification_required) VALUES (92001, 92001, 92001, 'HOME_TEST', 'Home test', 1, NOW(), 'order_items_based', 0, 0, 0), (92002, 92001, 92001, 'OTHER_TEST', 'Other test', 1, NOW(), 'order_items_based', 0, 0, 0)");
            $db->executeStatement("INSERT INTO sylius_happy_cms__page (id, channel_id, lft, lvl, rgt, root, createdAt, updatedAt, publishState, yoowii_homepage_composition) VALUES (92001, 92001, 1, 0, 2, 92001, NOW(), NOW(), 'published', 1), (92002, 92002, 1, 0, 2, 92002, NOW(), NOW(), 'published', 1)");
            $db->executeStatement("INSERT INTO sylius_happy_cms__page_content_block (id, page_id, type, published_data, draft_data, locale, position, preview_position, deleted, createdAt, updatedAt, publishState, preview_publish_state) VALUES (92001, 92001, 'fixture', '{\"title\":\"published\"}', '{\"title\":\"draft\"}', 'fr_FR', 0, 0, 0, NOW(), NOW(), 'published', 'published')");
            $channel = $manager->find(Channel::class, 92001);
            self::assertInstanceOf(Channel::class, $channel);
            $context = $this->createStub(ChannelContextInterface::class);
            $context->method('getChannel')->willReturn($channel);
            $locale = $this->createStub(LocaleContextInterface::class);
            $locale->method('getLocaleCode')->willReturn('fr_FR');
            $collection = $this->createStub(BlockCollection::class);
            $collection->method('getBlocks')->willReturn(['fixture' => $this->createStub(BlockTypeInterface::class)]);
            $provider = new CmsHomepageContentProvider(true, $manager, $context, $locale, new HomepageCompositionSelector($collection));
            $blocks = $provider->blocks();
            self::assertCount(1, $blocks);
            self::assertInstanceOf(ContentBlockInterface::class, $blocks[0]);
            self::assertSame(['title' => 'published'], $blocks[0]->getPublishedData());
            $db->executeStatement("INSERT INTO sylius_happy_cms__page (id, channel_id, lft, lvl, rgt, root, createdAt, updatedAt, publishState, yoowii_homepage_composition) VALUES (92003, 92001, 1, 0, 2, 92003, NOW(), NOW(), 'unpublished', 1)");
            self::assertSame([], $provider->blocks());
            self::assertTrue($manager->find(Page::class, 92001)?->isYoowiiHomepageComposition());
        } finally {
            $db->rollBack();
            $kernel->shutdown();
        }
    }
}
