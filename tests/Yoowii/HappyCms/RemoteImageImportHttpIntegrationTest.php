<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Entity\User\AdminUser;
use App\Kernel;
use App\Yoowii\HappyCms\Infrastructure\Media\HttpRemoteImageDownloader;
use App\Yoowii\HappyCms\Infrastructure\Media\SafeRemoteFetcher;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class RemoteImageImportHttpIntegrationTest extends TestCase
{
    public function testAuthenticatedImportAndDenials(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires isolated MySQL and media storage.');
        }
        $kernel = new Kernel('happy_integration', false);
        $kernel->boot();
        $container = $kernel->getContainer();
        $registry = $container->get('doctrine');
        self::assertInstanceOf(ManagerRegistry::class, $registry);
        $manager = $registry->getManager();
        self::assertInstanceOf(EntityManagerInterface::class, $manager);
        $db = $manager->getConnection();
        $database = $db->fetchOne('SELECT DATABASE()');
        self::assertIsString($database);
        self::assertStringEndsWith('_test', $database);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', true);
        self::assertIsString($png);
        $html = '<html><head><link rel="alternate" type="application/json+oembed" href="https://93.184.216.34/oembed"></head></html>';
        $json = '{"version":"1.0","type":"video","title":"Example video","html":"<iframe src=\"https://93.184.216.34/player\"></iframe>","width":640,"height":360}';
        $privateHtml = '<html><head><link rel="alternate" type="application/json+oembed" href="http://127.0.0.1/private"></head></html>';
        $mock = new MockHttpClient([new MockResponse($png), new MockResponse($html), new MockResponse($privateHtml)]);
        $discovery = new MockHttpClient([
            new MockResponse($html, ['response_headers' => ['Content-Type: text/html']]),
            new MockResponse($json, ['response_headers' => ['Content-Type: application/json']]),
            new MockResponse($privateHtml, ['response_headers' => ['Content-Type: text/html']]),
        ]);
        $container->set(SafeRemoteFetcher::class, new SafeRemoteFetcher($discovery));
        $container->set(HttpRemoteImageDownloader::class, new HttpRemoteImageDownloader($mock));
        $router = $container->get('router');
        self::assertInstanceOf(UrlGeneratorInterface::class, $router);
        $url = $router->generate('media.uploadLink');
        $index = $router->generate('media.index');
        $storedPath = null;
        $db->beginTransaction();

        try {
            foreach (['url-cms' => true, 'url-admin' => false] as $name => $cms) {
                $user = new AdminUser();
                $user->setUsername($name);
                $user->setUsernameCanonical($name);
                $user->setEmail($name . '@example.test');
                $user->setEmailCanonical($name . '@example.test');
                $user->setPassword(password_hash('password-for-fixture', \PASSWORD_ARGON2I));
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
            $this->login($client, 'url-cms');
            $crawler = $client->request('GET', $index);
            self::assertSame(200, $client->getResponse()->getStatusCode());
            $token = $crawler->filter('meta[name="csrf-token"]')->attr('content');
            self::assertIsString($token);
            $base = ['url' => 'https://93.184.216.34/image.png', 'folder' => null, 'random_names' => true];
            $initial = $db->fetchAllAssociative('SELECT * FROM sylius_happy_cms__media');
            foreach ([null, 'invalid'] as $bad) {
                $payload = $base;
                if (null !== $bad) {
                    $payload['_csrf_token'] = $bad;
                }
                $this->post($client, $url, $payload);
                self::assertStringContainsString('false', (string) $client->getResponse()->getContent());
                self::assertSame($initial, $db->fetchAllAssociative('SELECT * FROM sylius_happy_cms__media'));
                self::assertSame(0, $mock->getRequestsCount());
            }
            foreach (['http://127.0.0.1/', 'http://169.254.169.254/latest/meta-data/', 'file:///etc/passwd'] as $unsafeUrl) {
                $this->post($client, $url, ['url' => $unsafeUrl, 'folder' => null, 'random_names' => true, '_csrf_token' => $token]);
                self::assertStringContainsString('false', (string) $client->getResponse()->getContent());
                self::assertSame($initial, $db->fetchAllAssociative('SELECT * FROM sylius_happy_cms__media'));
                self::assertSame(0, $mock->getRequestsCount());
            }
            $client->request('GET', $url);
            self::assertSame(405, $client->getResponse()->getStatusCode());
            self::assertSame($initial, $db->fetchAllAssociative('SELECT * FROM sylius_happy_cms__media'));
            $other = new KernelBrowser($kernel);
            $other->disableReboot();
            $this->login($other, 'url-admin');
            $this->post($other, $url, $base + ['_csrf_token' => $token]);
            self::assertSame(403, $other->getResponse()->getStatusCode());
            self::assertSame($initial, $db->fetchAllAssociative('SELECT * FROM sylius_happy_cms__media'));
            $anonymous = new KernelBrowser($kernel);
            $anonymous->disableReboot();
            $this->post($anonymous, $url, $base + ['_csrf_token' => $token]);
            self::assertContains($anonymous->getResponse()->getStatusCode(), [302, 401, 403]);
            self::assertSame($initial, $db->fetchAllAssociative('SELECT * FROM sylius_happy_cms__media'));
            $this->post($client, $url, $base + ['_csrf_token' => $token]);
            self::assertSame(200, $client->getResponse()->getStatusCode());
            self::assertStringContainsString('"success":true', (string) $client->getResponse()->getContent());
            $rows = $db->fetchAllAssociative('SELECT * FROM sylius_happy_cms__media');
            self::assertCount(count($initial) + 1, $rows);
            $row = end($rows);
            self::assertIsArray($row);
            self::assertSame('image/png', $row['mime']);
            self::assertIsString($row['slug']);
            $directory = getenv('YOOWII_HAPPY_CMS_MEDIA_DIR');
            self::assertIsString($directory);
            $storedPath = $directory . '/' . $row['slug'];
            self::assertFileExists($storedPath);
            self::assertSame($png, file_get_contents($storedPath));
            self::assertSame(1, $mock->getRequestsCount());
            $this->post($client, $url, ['url' => 'https://93.184.216.34/watch', 'folder' => null, 'random_names' => false, '_csrf_token' => $token]);
            self::assertStringContainsString('"success":true', (string) $client->getResponse()->getContent());
            $rows = $db->fetchAllAssociative('SELECT * FROM sylius_happy_cms__media');
            self::assertCount(count($initial) + 2, $rows);
            $row = end($rows);
            self::assertIsArray($row);
            self::assertSame('application/json+oembed', $row['mime']);
            self::assertIsString($row['metas']);
            $metas = json_decode($row['metas'], true, 512, \JSON_THROW_ON_ERROR);
            self::assertIsArray($metas);
            self::assertIsArray($metas['code']);
            self::assertIsString($metas['code']['html']);
            self::assertSame('video', $metas['type']);
            self::assertStringContainsString('<iframe', $metas['code']['html']);
            self::assertSame(2, $discovery->getRequestsCount());
            $client->request('GET', $router->generate('media.get_file_info', ['item' => $row['id']]));
            self::assertSame(200, $client->getResponse()->getStatusCode());
            $preview = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
            self::assertIsArray($preview);
            self::assertIsArray($preview['metas']);
            self::assertIsArray($preview['metas']['code']);
            self::assertIsString($preview['metas']['code']['html']);
            self::assertSame('application/json+oembed', $preview['type']);
            self::assertStringContainsString('sandbox=', $preview['metas']['code']['html']);
            $this->post($client, $url, ['url' => 'https://93.184.216.34/unsafe', 'folder' => null, 'random_names' => false, '_csrf_token' => $token]);
            self::assertStringContainsString('"success":false', (string) $client->getResponse()->getContent());
            self::assertSame($rows, $db->fetchAllAssociative('SELECT * FROM sylius_happy_cms__media'));
            self::assertSame(3, $discovery->getRequestsCount());
        } finally {
            if (is_string($storedPath) && is_file($storedPath)) {
                unlink($storedPath);
            }
            $db->rollBack();
            $kernel->shutdown();
        }
    }

    /** @param array<string, mixed> $data */
    private function post(KernelBrowser $client, string $url, array $data): void
    {
        $client->request('POST', $url, [], [], ['CONTENT_TYPE' => 'application/json'], json_encode($data, \JSON_THROW_ON_ERROR));
    }

    private function login(KernelBrowser $client, string $name): void
    {
        $form = $client->request('GET', '/admin/login')->filter('form')->form();
        $form['_username'] = $name;
        $form['_password'] = 'password-for-fixture';
        $client->submit($form);
        self::assertSame(302, $client->getResponse()->getStatusCode());
    }
}
