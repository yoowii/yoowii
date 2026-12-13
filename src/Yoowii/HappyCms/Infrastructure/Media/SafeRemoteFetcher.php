<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Media;

use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Bounded HTTP retrieval for untrusted media URLs, including redirect destinations. */
final readonly class SafeRemoteFetcher
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    private NoPrivateNetworkHttpClient $client;

    public function __construct(HttpClientInterface $client)
    {
        $this->client = new NoPrivateNetworkHttpClient($client);
    }

    /** @return array{body: string, headers: array<string, list<string>>, status: int} */
    public function fetch(string $url, string $accept = '*/*'): array
    {
        $parts = parse_url($url);
        if (strlen($url) > 8192 || false === filter_var($url, \FILTER_VALIDATE_URL) || !is_array($parts) ||
            !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host']) ||
            isset($parts['user']) || isset($parts['pass']) || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            throw new \InvalidArgumentException('Invalid remote URL.');
        }

        try {
            $response = $this->client->request('GET', $url, [
                'proxy' => '',
                'max_redirects' => 3,
                'timeout' => 5,
                'max_duration' => 15,
                'buffer' => false,
                'headers' => ['Accept' => $accept],
                'on_progress' => static function (int $downloaded, int $size): void {
                    if ($downloaded > self::MAX_BYTES || $size > self::MAX_BYTES) {
                        throw new \RuntimeException('Remote response is too large.');
                    }
                },
            ]);
            $status = $response->getStatusCode();
            $headers = $response->getHeaders(false);
            $body = '';
            foreach ($this->client->stream($response, 5) as $chunk) {
                if ($chunk->isTimeout()) {
                    throw new \RuntimeException('Remote request timed out.');
                }
                $body .= $chunk->getContent();
                if (strlen($body) > self::MAX_BYTES) {
                    throw new \RuntimeException('Remote response is too large.');
                }
            }

            return ['body' => $body, 'headers' => $headers, 'status' => $status];
        } catch (\Throwable) {
            // HTTP client exceptions may contain private URL query parameters.
            throw new \RuntimeException('Remote request failed.');
        }
    }
}
