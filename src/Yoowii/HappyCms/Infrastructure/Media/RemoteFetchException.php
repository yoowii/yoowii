<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Media;

use Psr\Http\Client\ClientExceptionInterface;

final class RemoteFetchException extends \RuntimeException implements ClientExceptionInterface
{
}
