<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Entity\User\AdminUser;
use App\Kernel;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Filesystem\Filesystem;

final class MediaMutationHttpIntegrationTest extends TestCase
{
    public function testMediaMutationsAndDenials(): void
    {
        if ('1' !== getenv('YOOWII_CMS_INTEGRATION_TESTS')) {
            self::markTestSkipped('Requires an isolated CMS database and media directory.');
        }
        $previousDirectory = getenv('YOOWII_HAPPY_CMS_MEDIA_DIR');
        $directory = sys_get_temp_dir() . '/yoowii-cms-test-' . bin2hex(random_bytes(8));
        mkdir($directory);
        putenv('YOOWII_HAPPY_CMS_MEDIA_DIR=' . $directory);
        $_ENV['YOOWII_HAPPY_CMS_MEDIA_DIR'] = $directory;
        $_SERVER['YOOWII_HAPPY_CMS_MEDIA_DIR'] = $directory;
        $kernel = new Kernel('happy_integration', false);
        $kernel->boot();
        $registry = $kernel->getContainer()->get('doctrine');
        self::assertInstanceOf(ManagerRegistry::class, $registry);
        $manager = $registry->getManager();
        self::assertInstanceOf(EntityManagerInterface::class, $manager);
        $db = $manager->getConnection();
        $database = $db->fetchOne('SELECT DATABASE()');
        self::assertIsString($database);
        self::assertStringEndsWith('_test', $database);
        $db->beginTransaction();
        try {
            foreach (['media-cms' => true, 'media-admin' => false] as $name => $cms) {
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
            $this->login($client, 'media-cms');
            $page = $client->request('GET', '/admin/happy-cms-media/medias/');
            self::assertSame(200, $client->getResponse()->getStatusCode());
            $token = $page->filter('meta[name="yoowii-media-csrf-token"]')->attr('content');
            self::assertIsString($token);
            self::assertNotSame('', $token);
            $folderUrl = '/admin/happy-cms-media/medias/create-new-folder';
            $uploadUrl = '/admin/happy-cms-media/medias/upload';
            $initialFolders = $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__folder'));
            $initialMedia = $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__media'));
            foreach ([null, 'invalid'] as $bad) {
                $this->folder($client, $folderUrl, null, 'Rejected', $bad);
                self::assertStringContainsString('csrf_token_', (string) $client->getResponse()->getContent());
                $this->upload($client, $uploadUrl, 'png', null, $bad);
                self::assertStringContainsString('csrf_token_', (string) $client->getResponse()->getContent());
            }
            self::assertSame($initialFolders, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__folder')));
            self::assertSame($initialMedia, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__media')));
            self::assertSame([], array_values(array_diff(scandir($directory) ?: [], ['.', '..'])));
            $other = new KernelBrowser($kernel);
            $other->disableReboot();
            $this->login($other, 'media-admin');
            $this->folder($other, $folderUrl, null, 'Rejected', $token);
            self::assertSame(403, $other->getResponse()->getStatusCode());
            $this->upload($other, $uploadUrl, 'png', null, $token);
            self::assertSame(403, $other->getResponse()->getStatusCode());
            $anonymous = new KernelBrowser($kernel);
            $anonymous->disableReboot();
            $this->folder($anonymous, $folderUrl, null, 'Rejected', $token);
            self::assertContains($anonymous->getResponse()->getStatusCode(), [302, 401, 403]);
            $this->upload($anonymous, $uploadUrl, 'png', null, $token);
            self::assertContains($anonymous->getResponse()->getStatusCode(), [302, 401, 403]);
            self::assertSame($initialFolders, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__folder')));
            self::assertSame($initialMedia, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__media')));
            $this->folder($client, $folderUrl, null, 'Bannieres Yoowii', $token);
            self::assertSame('', $this->json($client)['message']);
            $root = $this->integer($db->fetchOne('SELECT id FROM sylius_happy_cms__folder WHERE name = ?', ['Bannieres Yoowii']));
            self::assertGreaterThan(0, $root);
            $this->folder($client, $folderUrl, $root, 'Homepage', $token);
            self::assertSame('', $this->json($client)['message']);
            $child = $this->integer($db->fetchOne('SELECT id FROM sylius_happy_cms__folder WHERE name = ? AND parent_id = ?', ['Homepage', $root]));
            self::assertGreaterThan(0, $child);
            $client->request('GET', '/admin/happy-cms-media/medias/get-files', ['folder' => $root]);
            self::assertStringContainsString('Homepage', (string) $client->getResponse()->getContent());
            foreach (['jpeg', 'png', 'webp'] as $type) {
                $this->upload($client, $uploadUrl, $type, $child, $token);
                $response = $this->json($client);
                self::assertIsArray($response[0]);
                self::assertTrue($response[0]['success'], json_encode($response, \JSON_THROW_ON_ERROR));
            }
            self::assertSame(3, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__media WHERE folder_id = ?', [$child])));
            $client->request('GET', '/admin/happy-cms-media/medias/get-files', ['folder' => $child]);
            self::assertStringContainsString('fixture', (string) $client->getResponse()->getContent());
            foreach (['svg', 'fake', 'large'] as $type) {
                $this->upload($client, $uploadUrl, $type, $child, $token);
                self::assertSame(200, $client->getResponse()->getStatusCode(), sprintf('Invalid upload %s', $type));
                $response = $this->json($client);
                self::assertIsArray($response[0]);
                self::assertFalse($response[0]['success']);
                self::assertSame($initialMedia + 3, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__media')), $type);
                $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
                self::assertSame(3, iterator_count($files), $type);
            }
            self::assertSame($initialMedia + 3, $this->integer($db->fetchOne('SELECT COUNT(*) FROM sylius_happy_cms__media')));
            $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));
            self::assertSame(3, iterator_count($files));
        } finally {
            $db->rollBack();
            $kernel->shutdown();
            (new Filesystem())->remove($directory);
            if (false === $previousDirectory) {
                putenv('YOOWII_HAPPY_CMS_MEDIA_DIR');
                unset($_ENV['YOOWII_HAPPY_CMS_MEDIA_DIR'], $_SERVER['YOOWII_HAPPY_CMS_MEDIA_DIR']);
            } else {
                putenv('YOOWII_HAPPY_CMS_MEDIA_DIR=' . $previousDirectory);
                $_ENV['YOOWII_HAPPY_CMS_MEDIA_DIR'] = $previousDirectory;
                $_SERVER['YOOWII_HAPPY_CMS_MEDIA_DIR'] = $previousDirectory;
            }
        }
    }

    private function integer(mixed $value): int
    {
        self::assertTrue(is_int($value) || (is_string($value) && ctype_digit($value)));
        return (int) $value;
    }

    private function login(KernelBrowser $client, string $name): void
    {
        $form = $client->request('GET', '/admin/login')->filter('form')->form();
        $form['_username'] = $name;
        $form['_password'] = 'password-for-fixture';
        $client->submit($form);
        self::assertSame(302, $client->getResponse()->getStatusCode());
    }

    private function folder(KernelBrowser $client, string $url, ?int $parent, string $name, ?string $token): void
    {
        $headers = ['CONTENT_TYPE' => 'application/json'];
        if (null !== $token) {
            $headers['HTTP_X_CSRF_TOKEN'] = $token;
        }
        $client->request('POST', $url, [], [], $headers, json_encode(['folder' => $parent, 'new_folder_name' => $name], \JSON_THROW_ON_ERROR));
    }

    private function upload(KernelBrowser $client, string $url, string $type, ?int $folder, ?string $token): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cms-image-');
        self::assertIsString($path);
        $image = imagecreatetruecolor(2, 2);
        self::assertNotFalse($image);
        match ($type) {
            'jpeg' => imagejpeg($image, $path),
            'png' => imagepng($image, $path),
            'webp' => imagewebp($image, $path),
            'svg' => file_put_contents($path, '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            'large' => imagepng($image, $path),
            default => file_put_contents($path, 'not an image'),
        };
        imagedestroy($image);
        if ('large' === $type) {
            file_put_contents($path, str_repeat('x', 5 * 1024 * 1024), \FILE_APPEND);
        }
        $headers = null === $token ? [] : ['HTTP_X_CSRF_TOKEN' => $token];
        $client->request('POST', $url, ['upload_folder' => $folder], ['file' => new UploadedFile($path, 'fixture.' . (in_array($type, ['fake', 'large'], true) ? 'png' : $type), null, null, true)], $headers);
        @unlink($path);
    }

    /** @return array<mixed> */
    private function json(KernelBrowser $client): array
    {
        self::assertSame(200, $client->getResponse()->getStatusCode());
        $data = json_decode((string) $client->getResponse()->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($data);
        return $data;
    }
}
