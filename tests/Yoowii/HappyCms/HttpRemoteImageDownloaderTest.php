<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Yoowii\HappyCms\Infrastructure\Media\HttpRemoteImageDownloader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class HttpRemoteImageDownloaderTest extends TestCase
{
    public function testDownloadsImageAndIgnoresClaimedMime(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', true);
        self::assertIsString($png);
        $client = new MockHttpClient(new MockResponse($png, ['response_headers' => ['Content-Type: text/html']]));
        $path = (new HttpRemoteImageDownloader($client))->download('https://93.184.216.34/image');

        try {
            self::assertSame($png, file_get_contents($path));
            self::assertSame(1, $client->getRequestsCount());
        } finally {
            unlink($path);
        }
    }

    #[DataProvider('blockedUrls')]
    public function testRejectsUnsafeUrlsWithoutContactingServer(string $url): void
    {
        $client = new MockHttpClient(new MockResponse('unexpected'));

        try {
            (new HttpRemoteImageDownloader($client))->download($url);
            self::fail('Unsafe URL was accepted.');
        } catch (\InvalidArgumentException|\RuntimeException) {
            self::assertSame(0, $client->getRequestsCount());
        }
    }

    /** @return iterable<array{string}> */
    public static function blockedUrls(): iterable
    {
        yield ['file:///etc/passwd'];
        yield ['http://127.0.0.1/'];
        yield ['http://169.254.169.254/latest/meta-data/'];
        yield ['http://10.1.2.3/'];
        yield ['http://[::1]/'];
        yield ['http://[::ffff:127.0.0.1]/'];
        yield ['http://localhost/'];
        yield ['http://user:secret@93.184.216.34/'];
    }

    public function testRejectsPrivateRedirect(): void
    {
        $client = new MockHttpClient([
            new MockResponse('', ['http_code' => 302, 'response_headers' => ['Location: http://127.0.0.1/private']]),
            new MockResponse('unexpected'),
        ]);

        try {
            (new HttpRemoteImageDownloader($client))->download('https://93.184.216.34/image');
            self::fail('Private redirect was accepted.');
        } catch (\RuntimeException) {
            self::assertSame(1, $client->getRequestsCount());
        }
    }

    public function testFollowsPublicRedirectToVerifiedImage(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', true);
        self::assertIsString($png);
        $client = new MockHttpClient([
            new MockResponse('', ['http_code' => 302, 'response_headers' => ['Location: https://93.184.216.35/image']]),
            new MockResponse($png),
        ]);
        $path = (new HttpRemoteImageDownloader($client))->download('https://93.184.216.34/image');

        try {
            self::assertSame($png, file_get_contents($path));
            self::assertSame(2, $client->getRequestsCount());
        } finally {
            unlink($path);
        }
    }

    public function testRejectsConnectedPrivatePeer(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=', true);
        self::assertIsString($png);
        $client = new MockHttpClient(new MockResponse($png, ['primary_ip' => '127.0.0.1']));
        $this->expectException(\RuntimeException::class);
        (new HttpRemoteImageDownloader($client))->download('https://93.184.216.34/image');
    }

    public function testRejectsSpoofedImageAndOversizedResponse(): void
    {
        foreach (['<script>alert(1)</script>', str_repeat('x', 5 * 1024 * 1024 + 1)] as $body) {
            $client = new MockHttpClient(new MockResponse($body, ['response_headers' => ['Content-Type: image/png']]));

            try {
                (new HttpRemoteImageDownloader($client))->download('https://93.184.216.34/image');
                self::fail('Invalid image was accepted.');
            } catch (\RuntimeException) {
                self::assertSame(1, $client->getRequestsCount());
            }
        }
    }

    public function testDownloadsJpegAndWebp(): void
    {
        if (!function_exists('imagecreatetruecolor') || !function_exists('imagewebp')) {
            self::markTestSkipped('GD with WebP support is required.');
        }
        $image = imagecreatetruecolor(1, 1);
        self::assertNotFalse($image);
        foreach (['jpeg', 'webp'] as $format) {
            ob_start();
            if ('jpeg' === $format) {
                imagejpeg($image);
            } else {
                imagewebp($image);
            }
            $bytes = ob_get_clean();
            self::assertIsString($bytes);
            $client = new MockHttpClient(new MockResponse($bytes));
            $path = (new HttpRemoteImageDownloader($client))->download('https://93.184.216.34/image');

            try {
                self::assertSame($bytes, file_get_contents($path));
            } finally {
                unlink($path);
            }
        }
        imagedestroy($image);
    }
}
