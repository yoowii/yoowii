<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Http;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/** Validates the data URI before the upstream media manager writes it. */
final class CroppedImageValidator
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function validate(Request $request): void
    {
        $body = $request->getContent();
        if (strlen($body) > (int) ceil(self::MAX_BYTES * 4 / 3) + 4096) {
            throw new BadRequestHttpException('Image is too large.');
        }

        try {
            $payload = json_decode($body, true, 512, \JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new BadRequestHttpException('Invalid image request.', $exception);
        }
        $source = is_array($payload) ? ($payload['data'] ?? null) : null;
        if (!is_string($source) || 1 !== preg_match('#^data:(image/(?:jpeg|png|webp));base64,([a-zA-Z0-9+/]+={0,2})$#D', $source, $matches)) {
            throw new BadRequestHttpException('Unsupported image.');
        }
        $bytes = base64_decode($matches[2], true);
        if (false === $bytes || '' === $bytes || strlen($bytes) > self::MAX_BYTES) {
            throw new BadRequestHttpException('Invalid image data.');
        }
        $info = @getimagesizefromstring($bytes);
        $mime = (new \finfo(\FILEINFO_MIME_TYPE))->buffer($bytes);
        if (!is_array($info) || $mime !== $matches[1] || $info['mime'] !== $mime) {
            throw new BadRequestHttpException('Image content does not match its declared type.');
        }
    }
}
