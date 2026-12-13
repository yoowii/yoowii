<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Media;

use App\Yoowii\HappyCms\Application\Media\FetchRemoteOembed;
use Embed\Embed;
use Embed\Http\Crawler;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
final readonly class FetchRemoteOembedHandler
{
    public function __construct(private SafeEmbedHttpClient $client)
    {
    }

    /** @return array{source: string, name: string, metas: array<string, mixed>} */
    public function __invoke(FetchRemoteOembed $message): array
    {
        try {
            $info = (new Embed(new Crawler($this->client)))->get($message->url);
            $oembed = $info->getOEmbed();
            if ([] === $oembed->all()) {
                throw new \RuntimeException('No oEmbed provider found.');
            }
            $code = $info->code;
            $name = $oembed->get('title');
            if (!is_string($name)) {
                $name = '';
            }

            return [
                'source' => $message->url,
                'name' => $name,
                'metas' => [
                    'provider' => ['name' => $info->providerName, 'url' => (string) $info->providerUrl],
                    'author' => ['name' => $info->authorName, 'url' => (string) $info->authorUrl],
                    'title' => (string) $info->title,
                    'url' => (string) $info->url,
                    'image' => (string) $info->image,
                    'icon' => (string) ($info->icon ?: $info->favicon),
                    'type' => $oembed->get('type'),
                    'code' => ['html' => $code?->html, 'width' => $code?->width, 'height' => $code?->height, 'ratio' => $code?->ratio],
                ],
            ];
        } catch (\Throwable) {
            throw new \RuntimeException('Remote oEmbed discovery failed.');
        }
    }
}
