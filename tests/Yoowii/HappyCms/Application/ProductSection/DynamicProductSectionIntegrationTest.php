<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms\Application\ProductSection;

use App\Entity\Channel\Channel;
use App\Entity\Product\Product;
use App\Entity\Product\ProductVariant;
use App\Kernel;
use App\Yoowii\HappyCms\Application\ProductSection\DynamicProductSection;
use App\Yoowii\HappyCms\Application\ProductSection\ProductSectionResolver;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Product\Resolver\DefaultProductVariantResolver;
use Sylius\Component\Product\Repository\ProductVariantRepositoryInterface;
use Sylius\Component\Core\Repository\ProductRepositoryInterface;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class DynamicProductSectionIntegrationTest extends TestCase
{
    public function testSourcesAgainstIsolatedMysql(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires an isolated MySQL database ending in _test.');
        }
        $kernel = new Kernel('happy_integration', false);
        $kernel->boot();
        $registry = $kernel->getContainer()->get('doctrine');
        self::assertInstanceOf(ManagerRegistry::class, $registry);
        $em = $registry->getManager();
        self::assertInstanceOf(EntityManagerInterface::class, $em);
        $db = $em->getConnection();
        $name = $db->fetchOne('SELECT DATABASE()');
        if (!is_string($name) || !str_ends_with($name, '_test')) {
            self::fail('An isolated database ending in _test is required.');
        }
        $db->beginTransaction();

        try {
            $db->executeStatement("INSERT INTO sylius_locale (id, code, created_at) VALUES (91001, 'fr_FR_test', NOW())");
            $db->executeStatement("INSERT INTO sylius_currency (id, code, created_at) VALUES (91001, 'ZZZ', NOW())");
            $db->executeStatement("INSERT INTO sylius_channel (id, default_locale_id, base_currency_id, code, name, enabled, created_at, tax_calculation_strategy, skipping_shipping_step_allowed, skipping_payment_step_allowed, account_verification_required) VALUES (91001, 91001, 91001, 'CMS_TEST_A', 'A', 1, NOW(), 'order_items_based', 0, 0, 0), (91002, 91001, 91001, 'CMS_TEST_B', 'B', 1, NOW(), 'order_items_based', 0, 0, 0)");
            foreach ([1 => 'A', 2 => 'B', 3 => 'C', 4 => 'D', 5 => 'E'] as $i => $code) {
                $id = 91000 + $i;
                $enabled = 4 === $i ? 0 : 1;
                $locale = 5 === $i ? 'en_US' : 'fr_FR';
                $db->executeStatement("INSERT INTO sylius_product (id, code, created_at, enabled, variant_selection_method) VALUES (?, ?, DATE_SUB(NOW(), INTERVAL ? DAY), ?, 'choice')", [$id, 'CMS_' . $code, $i, $enabled]);
                $db->executeStatement('INSERT INTO sylius_product_channels (product_id, channel_id) VALUES (?, 91001)', [$id]);
                $db->executeStatement('INSERT INTO sylius_product_translation (translatable_id, name, slug, locale) VALUES (?, ?, ?, ?)', [$id, $code, 'cms-' . strtolower($code), $locale]);
                $db->executeStatement('INSERT INTO sylius_product_variant (id, product_id, code, created_at, position, enabled, on_hold, on_hand, tracked, shipping_required) VALUES (?, ?, ?, NOW(), 0, 1, 0, 10, 0, 0)', [$id, $id, 'CMS_V_' . $code]);
                $db->executeStatement("INSERT INTO sylius_channel_pricing (id, product_variant_id, channel_code, price, original_price) VALUES (?, ?, 'CMS_TEST_A', 80, 100)", [$id, $id]);
            }
            // A second variant of A must contribute to the same product.
            $db->executeStatement("INSERT INTO sylius_product_variant (id, product_id, code, created_at, position, enabled, on_hold, on_hand, tracked, shipping_required) VALUES (91006, 91001, 'CMS_V_A2', NOW(), 1, 1, 0, 10, 0, 0)");
            $db->executeStatement("INSERT INTO sylius_channel_pricing (id, product_variant_id, channel_code, price) VALUES (91006, 91006, 'CMS_TEST_A', 100)");
            foreach ([[1, 'new', 'paid', 2, 1, 10, 91001], [2, 'new', 'paid', 1, 2, 1, 91001], [3, 'new', 'paid', 3, 6, 2, 91001], [4, 'cancelled', 'paid', 50, 2, 0, 91001], [5, 'new', 'awaiting_payment', 50, 2, 0, 91001], [6, 'new', 'partially_refunded', 50, 2, 0, 91001], [7, 'new', 'paid', 50, 2, 0, 91002], [8, 'new', 'paid', 50, 2, 0, 91001], [9, 'cart', 'paid', 50, 2, 0, 91001]] as [$id, $state, $payment, $qty, $variant, $age, $channelId]) {
                $db->executeStatement("INSERT INTO sylius_order (id, channel_id, state, checkout_completed_at, items_total, adjustments_total, total, created_at, currency_code, locale_code, checkout_state, payment_state, shipping_state, abandoned_email) VALUES (?, ?, ?, DATE_SUB(NOW(), INTERVAL ? DAY), 0, 0, 0, NOW(), 'ZZZ', 'fr_FR', ?, ?, 'ready', 0)", [91000 + $id, $channelId, $state, $age, 8 === $id ? 'addressed' : 'completed', $payment]);
                $db->executeStatement('INSERT INTO sylius_order_item (order_id, variant_id, quantity, unit_price, units_total, adjustments_total, total, is_immutable) VALUES (?, ?, ?, 0, 0, 0, 0, 0)', [91000 + $id, 91000 + $variant, $qty]);
            }
            $db->executeStatement("INSERT INTO sylius_catalog_promotion (id, code, name, start_date, end_date, enabled, state) VALUES (91001, 'CMS_PROMO', 'CMS', DATE_SUB(NOW(), INTERVAL 1 DAY), DATE_ADD(NOW(), INTERVAL 1 DAY), 1, 'active')");
            $db->executeStatement('INSERT INTO sylius_catalog_promotion_channels (catalog_promotion_id, channel_id) VALUES (91001, 91001)');
            $db->executeStatement('INSERT INTO sylius_channel_pricing_catalog_promotions (channel_pricing_id, catalog_promotion_id) VALUES (91001, 91001)');
            $channel = $em->find(Channel::class, 91001);
            self::assertInstanceOf(Channel::class, $channel);
            $variantRepository = $em->getRepository(ProductVariant::class);
            $productRepository = $em->getRepository(Product::class);
            self::assertInstanceOf(ProductVariantRepositoryInterface::class, $variantRepository);
            self::assertInstanceOf(ProductRepositoryInterface::class, $productRepository);
            $variants = new DefaultProductVariantResolver($variantRepository);
            $resolver = new ProductSectionResolver($productRepository, $variants);
            $cache = new ArrayAdapter();
            $dynamic = new DynamicProductSection($em, $resolver, $cache);
            $codes = static fn (array $products): array => array_map(static fn ($product) => $product->getCode(), $products);
            self::assertSame(['CMS_A', 'CMS_B', 'CMS_C'], $codes($resolver->latest($em, $channel, 'fr_FR', 10)));
            self::assertSame(['CMS_A', 'CMS_B'], $codes($resolver->latest($em, $channel, 'fr_FR', 2, 7)));
            self::assertSame([], $resolver->latest($em, $channel, 'de_DE', 10));
            self::assertSame(['CMS_A', 'CMS_B'], $codes($dynamic->products('best_sellers', $channel, 'fr_FR', 10, null)));
            self::assertSame(['CMS_A', 'CMS_B'], $codes($dynamic->products('best_sellers', $channel, 'fr_FR', 10, 7)));
            self::assertSame(['CMS_B', 'CMS_A'], $codes($dynamic->products('recently_ordered', $channel, 'fr_FR', 10, null)));
            self::assertSame(['CMS_A'], $codes($dynamic->products('promotions', $channel, 'fr_FR', 10, null)));
            self::assertSame([], $dynamic->products('best_sellers', $channel, 'de_DE', 10, null));
            self::assertSame(['CMS_A'], $codes($dynamic->products('best_sellers', $channel, 'fr_FR', 1, null)));
            $db->executeStatement('UPDATE sylius_order_item SET quantity = 0 WHERE order_id IN (91001, 91003)');
            self::assertSame(['CMS_A', 'CMS_B'], $codes($dynamic->products('best_sellers', $channel, 'fr_FR', 10, null)));
            $uncached = new DynamicProductSection($em, $resolver, new ArrayAdapter());
            self::assertSame(['CMS_B', 'CMS_A'], $codes($uncached->products('best_sellers', $channel, 'fr_FR', 10, null)));
            $otherChannel = $em->find(Channel::class, 91002);
            self::assertInstanceOf(Channel::class, $otherChannel);
            self::assertSame([], $dynamic->products('best_sellers', $otherChannel, 'fr_FR', 10, null));
            $db->executeStatement('UPDATE sylius_product SET created_at = (SELECT created_at FROM (SELECT created_at FROM sylius_product WHERE id = 91001) AS first_product) WHERE id = 91002');
            $db->executeStatement('UPDATE sylius_product_variant SET enabled = 0 WHERE id = 91003');
            $em->clear();
            $channel = $em->find(Channel::class, 91001);
            self::assertInstanceOf(Channel::class, $channel);
            self::assertSame(['CMS_B', 'CMS_A'], $codes($resolver->latest($em, $channel, 'fr_FR', 10)));
            $db->executeStatement('UPDATE sylius_catalog_promotion SET end_date = DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE id = 91001');
            $em->clear();
            $channel = $em->find(Channel::class, 91001);
            self::assertInstanceOf(Channel::class, $channel);
            self::assertSame([], $dynamic->products('promotions', $channel, 'fr_FR', 10, null));
        } finally {
            $db->rollBack();
            $kernel->shutdown();
        }
    }
}
