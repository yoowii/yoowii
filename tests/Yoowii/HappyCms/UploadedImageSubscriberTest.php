<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use Adeliom\SyliusHappyCMSPlugin\Event\Media\MediaBeforeFileCreated;
use App\Yoowii\HappyCms\UI\Http\UploadedImageSubscriber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class UploadedImageSubscriberTest extends TestCase
{
    public function testValidImageIsAcceptedRegardlessOfTemporaryFilename(): void
    {
        $this->withFile(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='), static function (File $file): void {
            $event = new MediaBeforeFileCreated($file, null, null);
            (new UploadedImageSubscriber())->validate($event);
            self::assertSame($file, $event->getData());
        });
    }

    #[DataProvider('invalidFiles')]
    public function testRejectsInvalidAssembledFile(string $content): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->withFile($content, static function (File $file): void {
            (new UploadedImageSubscriber())->validate(new MediaBeforeFileCreated($file, null, null));
        });
    }

    public function testRejectsFailedPhpUploadBeforeInspectingTheFile(): void
    {
        $file = new UploadedFile('', 'fixture.png', null, \UPLOAD_ERR_INI_SIZE, true);

        $this->expectException(\InvalidArgumentException::class);
        (new UploadedImageSubscriber())->validate(new MediaBeforeFileCreated($file, null, null));
    }

    /** @return iterable<array{string}> */
    public static function invalidFiles(): iterable
    {
        yield ['<svg onload="alert(1)"></svg>'];
        yield [str_repeat('x', 5 * 1024 * 1024 + 1)];
    }

    /** @param callable(File): void $callback */
    private function withFile(string $content, callable $callback): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cms-test-');
        self::assertNotFalse($path);
        try {
            file_put_contents($path, $content);
            $callback(new File($path));
        } finally {
            unlink($path);
        }
    }
}
