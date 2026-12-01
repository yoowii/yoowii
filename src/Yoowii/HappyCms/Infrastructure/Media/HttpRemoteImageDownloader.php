<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Media;

use App\Yoowii\HappyCms\Application\Media\RemoteImageDownloader;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** A bounded download, protected against private DNS answers, redirects and connected peers. */
final readonly class HttpRemoteImageDownloader implements RemoteImageDownloader
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    private NoPrivateNetworkHttpClient $client;

    public function __construct(HttpClientInterface $client)
    {
        $this->client = new NoPrivateNetworkHttpClient($client);
    }

    public function download(string $url): string
    {
        $parts = parse_url($url);
        if (strlen($url) > 8192 || false === filter_var($url, \FILTER_VALIDATE_URL) || !is_array($parts) ||
            !in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true) || empty($parts['host']) ||
            isset($parts['user']) || isset($parts['pass']) || preg_match('/[\x00-\x20\x7f\\\\]/', $url)) {
            throw new \InvalidArgumentException('Invalid remote image URL.');
        }

        $path = tempnam(sys_get_temp_dir(), 'yoowii-cms-');
        if (false === $path) {
            throw new \RuntimeException('Unable to prepare image download.');
        }
        $file = fopen($path, 'wb');
        if (false === $file) {
            @unlink($path);

            throw new \RuntimeException('Unable to prepare image download.');
        }
        $complete = false;

        try {
            $response = $this->client->request('GET', $url, [
                // Proxies resolve DNS themselves, bypassing the client-side destination checks.
                'proxy' => '',
                'max_redirects' => 3,
                'timeout' => 5,
                'max_duration' => 15,
                'buffer' => false,
                'headers' => ['Accept' => 'image/jpeg, image/png, image/webp'],
                'on_progress' => static function (int $downloaded, int $size): void {
                    if ($downloaded > self::MAX_BYTES || $size > self::MAX_BYTES) {
                        throw new \RuntimeException('Remote image is too large.');
                    }
                },
            ]);
            if (200 !== $response->getStatusCode()) {
                throw new \RuntimeException('Remote image is unavailable.');
            }
            $bytes = 0;
            foreach ($this->client->stream($response, 5) as $chunk) {
                if ($chunk->isTimeout()) {
                    throw new \RuntimeException('Remote image download timed out.');
                }
                $content = $chunk->getContent();
                $bytes += strlen($content);
                if ($bytes > self::MAX_BYTES || ('' !== $content && strlen($content) !== fwrite($file, $content))) {
                    throw new \RuntimeException('Remote image cannot be stored.');
                }
            }
            fflush($file);
            $info = @getimagesize($path);
            $mime = (new \finfo(\FILEINFO_MIME_TYPE))->file($path);
            if (0 === $bytes || !is_array($info) || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || $info['mime'] !== $mime) {
                throw new \RuntimeException('Unsupported remote image.');
            }
            $complete = true;

            return $path;
        } catch (\Throwable) {
            // Client errors can contain private URL query parameters.
            throw new \RuntimeException('Remote image download failed.');
        } finally {
            fclose($file);
            if (!$complete) {
                @unlink($path);
            }
        }
    }
}
