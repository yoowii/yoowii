<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Yoowii\HappyCms\Infrastructure\Media\SafeEmbedHttpClient;
use App\Yoowii\HappyCms\Infrastructure\Media\SafeRemoteFetcher;
use Nyholm\Psr7\Request;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class SafeEmbedHttpClientTest extends TestCase
{
    public function testFetchesBoundedDiscoveryResponse(): void
    {
        $http = new MockHttpClient(new MockResponse('{"type":"video"}', ['response_headers' => ['Content-Type: application/json']]));
        $client = new SafeEmbedHttpClient(new SafeRemoteFetcher($http));
        $response = $client->sendRequest(new Request('GET', 'https://93.184.216.34/oembed'));
        self::assertSame('{"type":"video"}', (string) $response->getBody());
        self::assertSame('application/json', $response->getHeaderLine('Content-Type'));
    }

    public function testRejectsPrivateRedirectAndConnectedPeer(): void
    {
        foreach ([
            new MockResponse('', ['http_code' => 302, 'response_headers' => ['Location: http://127.0.0.1/']]),
            new MockResponse('secret', ['primary_ip' => '127.0.0.1']),
        ] as $response) {
            $http = new MockHttpClient($response);
            $client = new SafeEmbedHttpClient(new SafeRemoteFetcher($http));
            try {
                $client->sendRequest(new Request('GET', 'https://93.184.216.34/oembed'));
                self::fail('Unsafe response accepted.');
            } catch (\RuntimeException) {
                self::assertSame(1, $http->getRequestsCount());
            }
        }
    }
}
