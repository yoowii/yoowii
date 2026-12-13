<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\Infrastructure\Media;

use Adeliom\SyliusHappyCMSPlugin\Entity\Media\MediaInterface;
use Adeliom\SyliusHappyCMSPlugin\Event\Media\MediaBeforeSetMetas;
use Adeliom\SyliusHappyCMSPlugin\Services\Media\MediaManager;
use App\Yoowii\HappyCms\UI\Twig\OembedSanitizerExtension;
use Symfony\Component\HttpFoundation\File\File;

/** Handles only already-discovered oEmbed imports; other paths remain native. */
final class SafeMediaManager extends MediaManager
{
    private PendingOembed $pendingOembed;

    private OembedSanitizerExtension $sanitizer;

    public function setPendingOembed(PendingOembed $pendingOembed): void
    {
        $this->pendingOembed = $pendingOembed;
    }

    public function setOembedSanitizer(OembedSanitizerExtension $sanitizer): void
    {
        $this->sanitizer = $sanitizer;
    }

    public function createMedia(string|File $source, ?string $path = null, ?string $name = null): MediaInterface
    {
        if (!is_string($source) || !str_starts_with($source, 'yoowii-oembed:')) {
            return parent::createMedia($source, $path, $name);
        }
        $item = $this->pendingOembed->take($source);
        if (null === $item) {
            throw new \RuntimeException('Invalid remote media.');
        }
        $class = $this->getHelper()->getMediaClassName();
        /** @var MediaInterface $entity */
        $entity = new $class();
        $entity->setName($name ? $this->helper->cleanName($name) : $item['name']);
        $folder = $this->folderByPath($path);
        if (false === $folder && is_string($path)) {
            $folder = $this->createFolder(basename($path), dirname($path));
        }
        $entity->setFolder($folder ?: null);
        $entity->setMime('application/json+oembed');
        $event = $this->eventDispatcher->dispatch(new MediaBeforeSetMetas($entity, $item['source'], $item['metas']), MediaBeforeSetMetas::NAME);
        $metas = $event->getMetas();
        if (isset($metas['code']) && is_array($metas['code']) && isset($metas['code']['html']) && is_string($metas['code']['html'])) {
            $metas['code']['html'] = $this->sanitizer->sanitize($metas['code']['html']);
        }
        $entity->setMetas($metas);
        $this->save($entity);

        return $entity;
    }
}
