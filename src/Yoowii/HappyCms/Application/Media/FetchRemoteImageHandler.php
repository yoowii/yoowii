<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Application\Media;

use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class FetchRemoteImageHandler
{
    public function __construct(private RemoteImageDownloader $downloader)
    {
    }

    public function __invoke(FetchRemoteImage $message): string
    {
        return $this->downloader->download($message->url);
    }
}
