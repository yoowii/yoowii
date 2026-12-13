<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Application\Media;

final readonly class FetchRemoteImage
{
    public function __construct(public string $url)
    {
    }
}
