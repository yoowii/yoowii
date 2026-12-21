<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Entity\Channel\Channel;
use App\Entity\Currency\Currency;
use App\Entity\Locale\Locale;
use App\Entity\User\AdminUser;
use App\Kernel;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\BrowserKit\CookieJar;

final class BuilderLiveHttpIntegrationTest extends TestCase
{
    public function testAuthenticatedBuilderMutationsAndAccess(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires an isolated CMS test database and compiled assets.');
        }
        $kernel = new Kernel($this->cmsEnvironment(), false);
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
            $manager->persist($locale);
            $manager->persist($english);
            $manager->persist($currency);
            $manager->persist($channel);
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
            $client = new KernelBrowser($kernel);
            $client->disableReboot();
            $this->login($client, 'cms-test');
            $create = $client->request('GET', '/admin/pages/new');
            self::assertSame(200, $client->getResponse()->getStatusCode());
            $createForm = $create->filter('form[name="page_admin"]')->form();
            $createForm['page_admin[channel]'] = (string) $channel->getId();
            $createForm['page_admin[translations][fr_FR][name]'] = 'CMS test';
            $createForm['page_admin[translations][fr_FR][slug]'] = 'cms-test-page';
            $createForm['page_admin[publishState]'] = 'unpublished';
            $client->submit($createForm);
            self::assertSame(302, $client->getResponse()->getStatusCode());
            $id = $this->integer($db->fetchOne('SELECT id FROM sylius_happy_cms__page ORDER BY id DESC LIMIT 1'));
            $crawler = $client->request('GET', '/admin/happy-cms-builder/sylius_happy_cms.page/' . $id . '?locale=fr_FR');
            self::assertSame(200, $client->getResponse()->getStatusCode());
            $previewUrl = $crawler->filter('[data-builder-configuration]')->attr('data-iframe-url');
            self::assertIsString($previewUrl);
            self::assertNotSame('', $previewUrl);
            $publication = $crawler->filter('#yoowii-cms-publication');
            self::assertCount(1, $publication);
            $postUrl = $publication->attr('data-publish-url');
            $unpublishUrl = $publication->attr('data-unpublish-url');
            $publishToken = $publication->attr('data-publish-token');
            $unpublishToken = $publication->attr('data-unpublish-token');
            $allowedLocales = $publication->attr('data-allowed-locales');
            self::assertIsString($allowedLocales);
            self::assertSame(['fr_FR', 'en_US'], json_decode($allowedLocales, true, 512, JSON_THROW_ON_ERROR));
            self::assertIsString($postUrl);
            self::assertIsString($unpublishUrl);
            self::assertIsString($publishToken);
            self::assertIsString($unpublishToken);
            self::assertStringContainsString('happy-cms/publication.js', (string) $client->getResponse()->getContent());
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
            $mediaToken = $edit->filter('meta[name="yoowii-media-csrf-token"]')->attr('content');
            self::assertIsString($mediaToken);
            self::assertNotSame('', $mediaToken);
            $form = $edit->filter('form')->form();
            $form['wysiwyg_block[content]'] = '<p>Draft content</p>';
            $client->submit($form);
            self::assertSame(200, $client->getResponse()->getStatusCode());
            $row = $this->publicationRow($db, $secondId);
            self::assertIsString($row['draft_data']);
            self::assertStringContainsString('Draft content', $row['draft_data']);
            self::assertNull($row['published_data']);
            self::assertNull($row['publishState']);
            $preview = $this->freshRequest($previewUrl, $client->getCookieJar());
            self::assertSame(200, $preview['status']);
            self::assertStringContainsString('Draft content', $preview['body']);
            $historicalState = $this->pageState($db, $id);
            $publishUrl = '/admin/happy-cms-builder/sylius_happy_cms.page/' . $id;
            $client->request('GET', $publishUrl . '?publish=1&locales%5B%5D=fr_FR');
            self::assertSame(403, $client->getResponse()->getStatusCode());
            self::assertSame($row, $this->publicationRow($db, $secondId));
            self::assertSame($historicalState, $this->pageState($db, $id));
            $client->request('POST', $publishUrl, ['publish' => '1', 'locales' => ['fr_FR']]);
            self::assertSame(403, $client->getResponse()->getStatusCode());
            self::assertSame($row, $this->publicationRow($db, $secondId));
            self::assertSame($historicalState, $this->pageState($db, $id));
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
            self::assertSame($row, $this->publicationRow($db, $secondId));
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
            $beforePublication = $this->publicationRow($db, $secondId);
            $beforeState = $this->pageState($db, $id);
            $valid = ['_token' => $publishToken, 'channel' => 'CMS_HTTP_TEST', 'locales' => ['fr_FR']];
            foreach ([
                [['channel' => 'CMS_HTTP_TEST', 'locales' => ['fr_FR']], 403],
                [['_token' => '', 'channel' => 'CMS_HTTP_TEST', 'locales' => ['fr_FR']], 403],
                [['_token' => 'bad', 'channel' => 'CMS_HTTP_TEST', 'locales' => ['fr_FR']], 403],
                [['_token' => $publishToken, 'channel' => 'bad', 'locales' => ['fr_FR']], 400],
                [['_token' => $publishToken, 'channel' => 'CMS_HTTP_TEST', 'locales' => ['de_DE']], 400],
            ] as [$invalid, $status]) {
                $client->request('POST', $postUrl, $invalid);
                self::assertSame($status, $client->getResponse()->getStatusCode());
                self::assertSame($beforePublication, $this->publicationRow($db, $secondId));
                self::assertSame($beforeState, $this->pageState($db, $id));
            }
            $client->request('GET', $postUrl);
            self::assertSame(405, $client->getResponse()->getStatusCode());
            self::assertSame($beforePublication, $this->publicationRow($db, $secondId));
            self::assertSame($beforeState, $this->pageState($db, $id));
            $client->request('POST', str_replace('sylius_happy_cms.page', 'sylius_happy_cms.shared_block', $postUrl), $valid);
            self::assertSame(404, $client->getResponse()->getStatusCode());
            self::assertSame($beforePublication, $this->publicationRow($db, $secondId));
            self::assertSame($beforeState, $this->pageState($db, $id));
            $client->request('POST', str_replace('/' . $id . '/publish', '/999999999/publish', $postUrl), $valid);
            self::assertSame(404, $client->getResponse()->getStatusCode());
            self::assertSame($beforePublication, $this->publicationRow($db, $secondId));
            self::assertSame($beforeState, $this->pageState($db, $id));
            $other->request('POST', $postUrl, $valid);
            self::assertSame(403, $other->getResponse()->getStatusCode());
            self::assertSame($beforePublication, $this->publicationRow($db, $secondId));
            self::assertSame($beforeState, $this->pageState($db, $id));
            $anonymous->request('POST', $postUrl, $valid);
            self::assertContains($anonymous->getResponse()->getStatusCode(), [302, 401, 403]);
            self::assertSame($beforePublication, $this->publicationRow($db, $secondId));
            self::assertSame($beforeState, $this->pageState($db, $id));
            $client->request('POST', $postUrl, $valid);
            self::assertSame(302, $client->getResponse()->getStatusCode());
            $client->followRedirect();
            self::assertSame(200, $client->getResponse()->getStatusCode());
            self::assertStringContainsString('Contenu publié.', (string) $client->getResponse()->getContent());
            $published = $this->publicationRow($db, $secondId);
            self::assertSame($published['draft_data'], $published['published_data']);
            self::assertSame('published', $published['publishState']);
            self::assertSame('published', $db->fetchOne('SELECT publishState FROM sylius_happy_cms__page WHERE id = ?', [$id]));
            $publicUrl = strtok($previewUrl, '?');
            self::assertIsString($publicUrl);
            self::assertStringContainsString('cms-test-page', $publicUrl);
            $public = $this->freshRequest($publicUrl);
            self::assertSame(200, $public['status']);
            self::assertStringContainsString('Draft content', $public['body']);
            $edit = $client->request('GET', '/admin/happy-cms-builder/sylius_happy_cms.page/' . $id . '/block/' . $secondId . '/edit?locale=fr_FR');
            $form = $edit->filter('form')->form();
            $form['wysiwyg_block[content]'] = '<p>Updated draft</p>';
            $client->submit($form);
            self::assertSame(200, $client->getResponse()->getStatusCode());
            self::assertSame($published['published_data'], $db->fetchOne('SELECT published_data FROM sylius_happy_cms__page_content_block WHERE id = ?', [$secondId]));
            $public = $this->freshRequest($publicUrl);
            self::assertSame(200, $public['status']);
            self::assertStringContainsString('Draft content', $public['body']);
            self::assertStringNotContainsString('Updated draft', $public['body']);
            $client->request('POST', $postUrl, $valid);
            self::assertSame(302, $client->getResponse()->getStatusCode());
            $republished = $db->fetchOne('SELECT published_data FROM sylius_happy_cms__page_content_block WHERE id = ?', [$secondId]);
            self::assertIsString($republished);
            self::assertStringContainsString('Updated draft', $republished);
            $public = $this->freshRequest($publicUrl);
            self::assertSame(200, $public['status']);
            self::assertStringContainsString('Updated draft', $public['body']);
            $client->request('POST', $postUrl, $valid);
            self::assertSame(302, $client->getResponse()->getStatusCode());
            self::assertSame($republished, $db->fetchOne('SELECT published_data FROM sylius_happy_cms__page_content_block WHERE id = ?', [$secondId]));
            $beforeUnpublish = $this->pageState($db, $id);
            $client->request('POST', $unpublishUrl, ['_token' => $publishToken, 'channel' => 'CMS_HTTP_TEST', 'locales' => ['fr_FR']]);
            self::assertSame(403, $client->getResponse()->getStatusCode());
            self::assertSame($beforeUnpublish, $this->pageState($db, $id));
            self::assertSame('published', $db->fetchOne('SELECT publishState FROM sylius_happy_cms__page WHERE id = ?', [$id]));
            $client->request('POST', $unpublishUrl, ['_token' => $unpublishToken, 'channel' => 'CMS_HTTP_TEST', 'locales' => ['fr_FR']]);
            self::assertSame(302, $client->getResponse()->getStatusCode());
            $client->followRedirect();
            self::assertSame(200, $client->getResponse()->getStatusCode());
            self::assertStringContainsString('Page dépubliée.', (string) $client->getResponse()->getContent());
            self::assertSame('unpublished', $db->fetchOne('SELECT publishState FROM sylius_happy_cms__page WHERE id = ?', [$id]));
            self::assertSame($republished, $db->fetchOne('SELECT published_data FROM sylius_happy_cms__page_content_block WHERE id = ?', [$secondId]));
            $public = $this->freshRequest($publicUrl);
            self::assertContains($public['status'], [403, 404]);
            self::assertStringNotContainsString('Updated draft', $public['body']);
        } finally {
            if ($db->isTransactionActive()) {
                $db->rollBack();
            }
            $kernel->shutdown();
        }
    }

    private function cmsEnvironment(): string
    {
        $environment = getenv('YOOWII_CMS_TEST_ENV') ?: 'happy_integration';
        if (!in_array($environment, ['happy_integration', 'prod_cms'], true)) {
            throw new \LogicException('CMS test environment is not permitted.');
        }

        return $environment;
    }

    /** @return array{status: int, body: string} */
    private function freshRequest(string $url, ?CookieJar $cookies = null): array
    {
        $kernel = new Kernel($this->cmsEnvironment(), false);
        $kernel->boot();
        /** @var ManagerRegistry $registry */
        $registry = $kernel->getContainer()->get('doctrine');
        /** @var Connection $connection */
        $connection = $registry->getConnection();
        // A separate HTTP kernel must see the fixture transaction in this disposable database.
        $connection->executeStatement('SET SESSION TRANSACTION ISOLATION LEVEL READ UNCOMMITTED');
        $client = new KernelBrowser($kernel, [], null, $cookies);
        $client->disableReboot();
        try {
            $client->request('GET', $url);
            return ['status' => $client->getResponse()->getStatusCode(), 'body' => (string) $client->getResponse()->getContent()];
        } finally {
            $kernel->shutdown();
        }
    }

    /**
     * @phpstan-impure
     * @return array<string, mixed>
     */
    private function pageState(Connection $db, int $id): array
    {
        return [
            'page' => $db->fetchAssociative('SELECT publishState, channel_id FROM sylius_happy_cms__page WHERE id = ?', [$id]),
            'blocks' => $db->fetchAllAssociative('SELECT id, locale, draft_data, published_data, publishState, position, preview_position, deleted FROM sylius_happy_cms__page_content_block WHERE page_id = ? ORDER BY id', [$id]),
        ];
    }

    /**
     * @phpstan-impure
     * @return array<string, mixed>
     */
    private function publicationRow(Connection $db, int $id): array
    {
        $row = $db->fetchAssociative('SELECT draft_data, published_data, publishState FROM sylius_happy_cms__page_content_block WHERE id = ?', [$id]);
        self::assertIsArray($row);

        return $row;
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
