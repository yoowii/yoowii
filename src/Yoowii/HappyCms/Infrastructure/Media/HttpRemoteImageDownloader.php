<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Media;

use App\Yoowii\HappyCms\Application\Media\RemoteImageDownloader;
use App\Yoowii\HappyCms\Application\Media\UnsupportedRemoteImage;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class HttpRemoteImageDownloader implements RemoteImageDownloader
{
    private SafeRemoteFetcher $fetcher;

    public function __construct(HttpClientInterface $client)
    {
        $this->fetcher = new SafeRemoteFetcher($client);
    }

    public function download(string $url): string
    {
        $result = $this->fetcher->fetch($url, 'text/html, application/xhtml+xml, image/jpeg, image/png, image/webp, */*;q=0.8');
        if (200 !== $result['status']) {
            throw new \RuntimeException('Remote image download failed.');
        }
        $path = tempnam(sys_get_temp_dir(), 'yoowii-cms-');
        if (false === $path) {
            throw new \RuntimeException('Unable to prepare image download.');
        }
        $complete = false;

        try {
            if (strlen($result['body']) !== file_put_contents($path, $result['body'])) {
                throw new \RuntimeException('Unable to store image.');
            }
            $info = @getimagesize($path);
            $mime = (new \finfo(\FILEINFO_MIME_TYPE))->file($path);
            if ('' === $result['body'] || !is_array($info) || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || $info['mime'] !== $mime) {
                throw new UnsupportedRemoteImage('Unsupported remote image.');
            }
            $complete = true;

            return $path;
        } finally {
            if (!$complete) {
                @unlink($path);
            }
        }
    }
}
