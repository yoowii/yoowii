<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Media;

use Nyholm\Psr7\Response;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/** PSR-18 transport suitable for every request made by the Embed crawler. */
final readonly class SafeEmbedHttpClient implements ClientInterface
{
    public function __construct(private SafeRemoteFetcher $fetcher)
    {
    }

    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        if ('GET' !== $request->getMethod()) {
            throw new RemoteFetchException('Unsupported remote request method.');
        }

        try {
            $result = $this->fetcher->fetch((string) $request->getUri(), $request->getHeaderLine('Accept') ?: '*/*');
        } catch (\Throwable) {
            throw new RemoteFetchException('Remote request failed.');
        }

        return new Response($result['status'], $result['headers'], $result['body']);
    }
}
