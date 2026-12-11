<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Http;

use Adeliom\SyliusHappyCMSPlugin\Event\Media\MediaBeforeFileCreated;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Check the final file, including uploads assembled from chunks, before storage. */
final class UploadedImageSubscriber implements EventSubscriberInterface
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    public static function getSubscribedEvents(): array
    {
        return [MediaBeforeFileCreated::NAME => 'validate'];
    }

    public function validate(MediaBeforeFileCreated $event): void
    {
        $file = $event->getData();
        if (!$file instanceof File) {
            // The cropped data URI is checked by CroppedImageValidator.
            return;
        }

        if ($file instanceof UploadedFile && !$file->isValid()) {
            throw new \InvalidArgumentException('Unsupported or invalid image file.');
        }

        $path = $file->getPathname();
        if ('' === $path || !is_file($path) || !is_readable($path)) {
            throw new \InvalidArgumentException('Unsupported or invalid image file.');
        }

        $size = $file->getSize();
        if (false === $size || $size < 1 || $size > self::MAX_BYTES) {
            throw new \InvalidArgumentException('Unsupported or invalid image file.');
        }
        $mime = (new \finfo(\FILEINFO_MIME_TYPE))->file($path);
        $image = @getimagesize($path);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) ||
            !is_array($image) || $image['mime'] !== $mime) {
            throw new \InvalidArgumentException('Unsupported or invalid image file.');
        }
    }
}
