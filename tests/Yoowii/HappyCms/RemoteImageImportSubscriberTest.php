<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use Adeliom\SyliusHappyCMSPlugin\Event\Media\MediaBeforeFileCreated;
use App\Yoowii\HappyCms\Application\Media\FetchRemoteImage;
use App\Yoowii\HappyCms\Infrastructure\Media\PendingOembed;
use App\Yoowii\HappyCms\UI\Http\RemoteImageImportSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

final class RemoteImageImportSubscriberTest extends TestCase
{
    public function testReplacesUrlBeforeUploadValidationAndRemovesTemporaryFile(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'cms-test-');
        self::assertIsString($path);
        $stack = new RequestStack();
        $request = Request::create('/');
        $request->attributes->set('_route', 'media.uploadLink');
        $stack->push($request);
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::once())->method('dispatch')->willReturnCallback(static function (object $message) use ($path): Envelope {
            self::assertInstanceOf(FetchRemoteImage::class, $message);
            self::assertSame('https://93.184.216.34/a.png', $message->url);

            return (new Envelope($message))->with(new HandledStamp($path, 'test'));
        });
        $subscriber = new RemoteImageImportSubscriber($stack, $bus, new PendingOembed());
        $event = new MediaBeforeFileCreated('https://93.184.216.34/a.png');
        $subscriber->fetch($event);
        self::assertInstanceOf(File::class, $event->getData());
        self::assertFileExists($path);
        $subscriber->reset();
        self::assertFileDoesNotExist($path);
    }

    public function testOtherMediaEventsAreNotChanged(): void
    {
        $stack = new RequestStack();
        $request = Request::create('/');
        $request->attributes->set('_route', 'media.uploadCropped');
        $stack->push($request);
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->expects(self::never())->method('dispatch');
        $event = new MediaBeforeFileCreated('data:image/png;base64,abc');
        (new RemoteImageImportSubscriber($stack, $bus, new PendingOembed()))->fetch($event);
        self::assertSame('data:image/png;base64,abc', $event->getData());
    }
}
