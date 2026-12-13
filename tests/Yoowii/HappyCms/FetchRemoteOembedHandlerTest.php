<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Yoowii\HappyCms\Application\Media\FetchRemoteOembed;
use App\Yoowii\HappyCms\Infrastructure\Media\FetchRemoteOembedHandler;
use App\Yoowii\HappyCms\Infrastructure\Media\SafeEmbedHttpClient;
use App\Yoowii\HappyCms\Infrastructure\Media\SafeRemoteFetcher;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class FetchRemoteOembedHandlerTest extends TestCase
{
    public function testDiscoversVideoUsingGuardedSecondaryRequest(): void
    {
        $html = '<html><head><link rel="alternate" type="application/json+oembed" href="https://93.184.216.34/oembed"></head></html>';
        $json = '{"version":"1.0","type":"video","title":"Example video","provider_name":"Example","html":"<iframe src=\"https://93.184.216.34/player\"></iframe>","width":640,"height":360}';
        $http = new MockHttpClient([
            new MockResponse($html, ['response_headers' => ['Content-Type: text/html']]),
            new MockResponse($json, ['response_headers' => ['Content-Type: application/json']]),
        ]);
        $handler = new FetchRemoteOembedHandler(new SafeEmbedHttpClient(new SafeRemoteFetcher($http)));
        $result = $handler(new FetchRemoteOembed('https://93.184.216.34/watch'));
        self::assertSame('Example video', $result['name']);
        self::assertSame('video', $result['metas']['type']);
        self::assertIsArray($result['metas']['code']);
        self::assertIsString($result['metas']['code']['html']);
        self::assertStringContainsString('<iframe', $result['metas']['code']['html']);
        self::assertSame(2, $http->getRequestsCount());
    }

    public function testRejectsPrivateDiscoveryEndpoint(): void
    {
        $html = '<html><head><link rel="alternate" type="application/json+oembed" href="http://127.0.0.1/private"></head></html>';
        $http = new MockHttpClient(new MockResponse($html, ['response_headers' => ['Content-Type: text/html']]));
        $handler = new FetchRemoteOembedHandler(new SafeEmbedHttpClient(new SafeRemoteFetcher($http)));

        try {
            $handler(new FetchRemoteOembed('https://93.184.216.34/watch'));
            self::fail('Private discovery endpoint accepted.');
        } catch (\RuntimeException) {
            self::assertSame(1, $http->getRequestsCount());
        }
    }
}
