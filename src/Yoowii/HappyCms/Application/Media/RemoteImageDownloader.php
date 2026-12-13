<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Application\Media;

interface RemoteImageDownloader
{
    /** Returns the path of a verified temporary image; the caller owns its deletion. */
    public function download(string $url): string;
}
