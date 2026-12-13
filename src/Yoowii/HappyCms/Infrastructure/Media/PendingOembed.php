<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Media;

use Symfony\Contracts\Service\ResetInterface;

final class PendingOembed implements ResetInterface
{
    /** @var array<string, array{source: string, name: string, metas: array<string, mixed>}> */
    private array $items = [];

    /** @param array{source: string, name: string, metas: array<string, mixed>} $item */
    public function put(array $item): string
    {
        $key = 'yoowii-oembed:' . bin2hex(random_bytes(24));
        $this->items[$key] = $item;

        return $key;
    }

    /** @return array{source: string, name: string, metas: array<string, mixed>}|null */
    public function take(string $key): ?array
    {
        $item = $this->items[$key] ?? null;
        unset($this->items[$key]);

        return $item;
    }

    public function reset(): void
    {
        $this->items = [];
    }
}
