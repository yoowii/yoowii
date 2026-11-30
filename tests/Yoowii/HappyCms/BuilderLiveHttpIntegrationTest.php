<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Entity\Channel\Channel;
use App\Entity\Currency\Currency;
use App\Entity\Locale\Locale;
use App\Entity\User\AdminUser;
use App\Kernel;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\Page;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;

final class BuilderLiveHttpIntegrationTest extends TestCase
{
    public function testAuthenticatedBuilderMutationsAndAccess(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires an isolated CMS test database and compiled assets.');
        }
        $kernel = new Kernel('happy_integration', false);
        $kernel->boot();
        /** @var ManagerRegistry $registry */
        $registry = $kernel->getContainer()->get('doctrine');
        /** @var EntityManagerInterface $manager */
        $manager = $registry->getManager();
        $db = $manager->getConnection();
        $database = $db->fetchOne('SELECT DATABASE()');
        self::assertIsString($database);
        self::assertStringEndsWith('_test', $database);
        $db->beginTransaction();
        try {
            $locale = new Locale();
            $locale->setCode('fr_FR');
            $english = new Locale();
            $english->setCode('en_US');
            $currency = new Currency();
            $currency->setCode('EUR');
            $channel = new Channel();
            $channel->setCode('CMS_HTTP_TEST');
            $channel->setName('CMS test');
            $channel->setEnabled(true);
            $channel->setTaxCalculationStrategy('order_items_based');
            $channel->setBaseCurrency($currency);
            $channel->setDefaultLocale($locale);
            $channel->addLocale($locale);
            $channel->addLocale($english);
            $page = new Page();
            $manager->persist($locale);
            $manager->persist($english);
            $manager->persist($currency);
            $manager->persist($channel);
            $manager->persist($page);
            foreach (['cms-test' => true, 'admin-test' => false] as $username => $cms) {
                $user = new AdminUser();
                $user->setUsername($username);
                $user->setUsernameCanonical($username);
                $user->setEmail($username . '@example.test');
                $user->setEmailCanonical($username . '@example.test');
                $user->setPassword(password_hash('password-for-fixture', PASSWORD_ARGON2I));
                $user->setEnabled(true);
                $user->setLocaleCode('fr_FR');
                if ($cms) {
                    $user->addRole('ROLE_HAPPY_CMS_CONTENT_BUILDER');
                }
                $manager->persist($user);
            }
            $manager->flush();
            $id = $page->getId();
            $client = new KernelBrowser($kernel);
            $client->disableReboot();
            $this->login($client, 'cms-test');
            $crawler = $client->request('GET', '/admin/happy-cms-builder/sylius_happy_cms.page/' . $id . '?locale=fr_FR');
            self::assertSame(200, $client->getResponse()->getStatusCode());
            $node = $crawler->filter('[data-live-props-value]');
            $url = $node->attr('data-live-url-value');
            self::assertIsString($url);
            $props = $this->props($crawler);
            $type = 'Adeliom\\SyliusHappyCMSPlugin\\Block\\WysiwygBlockType';
            $unsafePayload = ['data' => json_encode(['props' => $props, 'args' => ['blockType' => $type]], JSON_THROW_ON_ERROR)];
            $client->request('POST', $url . '/addBlock', $unsafePayload, [], ['HTTP_ACCEPT' => 'application/vnd.live-component+html']);
            self::assertGreaterThanOrEqual(400, $client->getResponse()->getStatusCode());
            self::assertSame(0, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__page_content_block WHERE page_id = ?', [$id])));
            $client->request('GET', $url . '/addBlock', [], [], ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
            self::assertGreaterThanOrEqual(400, $client->getResponse()->getStatusCode());
            self::assertSame(0, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__page_content_block WHERE page_id = ?', [$id])));
            $props = $this->live($client, $url, 'addBlock', ['props' => $props, 'args' => ['blockType' => $type]]);
            $firstId = $props['blockId'];
            $props = $this->live($client, $url, 'addBlock', ['props' => $props, 'args' => ['blockType' => $type]]);
            $secondId = $props['blockId'];
            self::assertIsInt($firstId);
            self::assertIsInt($secondId);
            $rows = $db->fetchAllAssociative('SELECT id, draft_data, published_data, publishState FROM sylius_happy_cms__page_content_block WHERE page_id = ? ORDER BY id', [$id]);
            self::assertCount(2, $rows);
            foreach ($rows as $row) {
                self::assertSame('[]', $row['draft_data']);
                self::assertNull($row['published_data']);
                self::assertNull($row['publishState']);
            }
            $props = $this->live($client, $url, 'moveBlock', ['props' => $props, 'args' => ['position' => 0]]);
            self::assertSame(0, $this->integer($db->fetchOne('SELECT preview_position FROM sylius_happy_cms__page_content_block WHERE id = ?', [$secondId])));
            $edit = $client->request('GET', '/admin/happy-cms-builder/sylius_happy_cms.page/' . $id . '/block/' . $secondId . '/edit?locale=fr_FR');
            self::assertSame(200, $client->getResponse()->getStatusCode());
            $form = $edit->filter('form')->form();
            $form['wysiwyg_block[content]'] = '<p>Draft content</p>';
            $client->submit($form);
            self::assertSame(200, $client->getResponse()->getStatusCode());
            $row = $db->fetchAssociative('SELECT draft_data, published_data, publishState FROM sylius_happy_cms__page_content_block WHERE id = ?', [$secondId]);
            self::assertIsArray($row);
            self::assertIsString($row['draft_data']);
            self::assertStringContainsString('Draft content', $row['draft_data']);
            self::assertNull($row['published_data']);
            self::assertNull($row['publishState']);
            $publishUrl = '/admin/happy-cms-builder/sylius_happy_cms.page/' . $id;
            $client->request('GET', $publishUrl . '?publish=1&locales%5B%5D=fr_FR');
            self::assertSame(403, $client->getResponse()->getStatusCode());
            self::assertSame($row, $db->fetchAssociative('SELECT draft_data, published_data, publishState FROM sylius_happy_cms__page_content_block WHERE id = ?', [$secondId]));
            $client->request('POST', $publishUrl, ['publish' => '1', 'locales' => ['fr_FR']]);
            self::assertSame(403, $client->getResponse()->getStatusCode());
            self::assertSame($row, $db->fetchAssociative('SELECT draft_data, published_data, publishState FROM sylius_happy_cms__page_content_block WHERE id = ?', [$secondId]));
            $props = $this->live($client, $url, 'deleteBlock', ['props' => $props]);
            self::assertSame(1, $this->integer($db->fetchOne('SELECT deleted FROM sylius_happy_cms__page_content_block WHERE id = ?', [$secondId])));
            $props = $this->live($client, $url, 'changeBlock', ['props' => $props, 'args' => ['blockId' => $secondId]]);
            $props = $this->live($client, $url, 'restoreBlock', ['props' => $props]);
            self::assertSame(0, $this->integer($db->fetchOne('SELECT deleted FROM sylius_happy_cms__page_content_block WHERE id = ?', [$secondId])));
            $props = $this->live($client, $url, '_batch', ['props' => $props, 'actions' => [
                ['name' => 'addBlock', 'args' => ['blockType' => $type]],
                ['name' => 'addBlock', 'args' => ['blockType' => $type]],
            ]]);
            self::assertSame(4, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__page_content_block WHERE page_id = ?', [$id])));
            self::assertSame(0, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__page_content_block WHERE page_id = ? AND (published_data IS NOT NULL OR publishState IS NOT NULL)', [$id])));
            $props = $this->live($client, $url, 'copyBlocksFromLocale', ['props' => $props, 'updated' => ['locale' => 'en_US'], 'args' => ['sourceLocale' => 'fr_FR']]);
            self::assertSame(4, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__page_content_block WHERE page_id = ? AND locale = ?', [$id, 'en_US'])));
            self::assertSame(0, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__page_content_block WHERE page_id = ? AND (published_data IS NOT NULL OR publishState IS NOT NULL)', [$id])));
            $other = new KernelBrowser($kernel);
            $other->disableReboot();
            $this->login($other, 'admin-test');
            $other->submit($form);
            self::assertSame(403, $other->getResponse()->getStatusCode());
            self::assertSame($row, $db->fetchAssociative('SELECT draft_data, published_data, publishState FROM sylius_happy_cms__page_content_block WHERE id = ?', [$secondId]));
            $payload = ['data' => json_encode(['props' => $props, 'args' => ['blockType' => $type]], JSON_THROW_ON_ERROR)];
            $headers = ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest'];
            $before = $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__page_content_block WHERE page_id = ?', [$id]));
            $other->request('POST', $url . '/addBlock', $payload, [], $headers);
            self::assertSame(403, $other->getResponse()->getStatusCode());
            self::assertSame($before, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__page_content_block WHERE page_id = ?', [$id])));
            $batchPayload = ['data' => json_encode(['props' => $props, 'actions' => [['name' => 'addBlock', 'args' => ['blockType' => $type]]]], JSON_THROW_ON_ERROR)];
            $other->request('POST', $url . '/_batch', $batchPayload, [], $headers);
            self::assertSame(403, $other->getResponse()->getStatusCode());
            self::assertSame($before, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__page_content_block WHERE page_id = ?', [$id])));
            $anonymous = new KernelBrowser($kernel);
            $anonymous->disableReboot();
            $anonymous->request('POST', $url . '/addBlock', $payload, [], $headers);
            self::assertContains($anonymous->getResponse()->getStatusCode(), [204, 302, 401, 403]);
            self::assertSame($before, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__page_content_block WHERE page_id = ?', [$id])));
        } finally {
            if ($db->isTransactionActive()) {
                $db->rollBack();
            }
            $kernel->shutdown();
        }
    }

    private function integer(mixed $value): int
    {
        self::assertTrue(is_int($value) || (is_string($value) && is_numeric($value)));

        return (int) $value;
    }

    private function login(KernelBrowser $client, string $username): void
    {
        $crawler = $client->request('GET', '/admin/login');
        $form = $crawler->filter('form')->form();
        $form['_username'] = $username;
        $form['_password'] = 'password-for-fixture';
        $client->submit($form);
        self::assertSame(302, $client->getResponse()->getStatusCode());
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function live(KernelBrowser $client, string $url, string $action, array $data): array
    {
        $crawler = $client->request('POST', $url . '/' . $action, ['data' => json_encode($data, JSON_THROW_ON_ERROR)], [], ['HTTP_ACCEPT' => 'application/vnd.live-component+html', 'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);
        self::assertSame(200, $client->getResponse()->getStatusCode());

        return $this->props($crawler);
    }

    /** @return array<string, mixed> */
    private function props(Crawler $crawler): array
    {
        $json = $crawler->filter('[data-live-props-value]')->attr('data-live-props-value');
        self::assertIsString($json);
        $props = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($props);

        return $props;
    }
}
