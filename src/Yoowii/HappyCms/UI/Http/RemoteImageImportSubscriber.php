<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Http;

use Adeliom\SyliusHappyCMSPlugin\Event\Media\MediaBeforeFileCreated;
use App\Yoowii\HappyCms\Application\Media\FetchRemoteImage;
use App\Yoowii\HappyCms\Application\Media\FetchRemoteOembed;
use App\Yoowii\HappyCms\Application\Media\UnsupportedRemoteImage;
use App\Yoowii\HappyCms\Infrastructure\Media\PendingOembed;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Contracts\Service\ResetInterface;

/** Replaces the URL only after the vendor has checked the native CSRF token. */
final class RemoteImageImportSubscriber implements EventSubscriberInterface, ResetInterface
{
    /** @var list<string> */
    private array $temporaryFiles = [];

    public function __construct(private readonly RequestStack $requests, private readonly MessageBusInterface $bus, private readonly PendingOembed $pendingOembed)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['markProtectedRoute', 1], MediaBeforeFileCreated::NAME => ['fetch', 100], KernelEvents::RESPONSE => ['finish', -1024]];
    }

    public function markProtectedRoute(RequestEvent $event): void
    {
        if ('media.uploadLink' === $event->getRequest()->attributes->get('_route')) {
            $event->getRequest()->attributes->set('_yoowii_remote_image_protected', true);
        }
    }

    public function fetch(MediaBeforeFileCreated $event): void
    {
        if ('media.uploadLink' !== $this->requests->getCurrentRequest()?->attributes->get('_route')) {
            return;
        }
        $url = $event->getData();
        if (!is_string($url)) {
            throw new \InvalidArgumentException('Invalid remote image URL.');
        }

        try {
            $result = $this->bus->dispatch(new FetchRemoteImage($url))->last(HandledStamp::class)?->getResult();
        } catch (HandlerFailedException $exception) {
            if ([] === $exception->getWrappedExceptions(UnsupportedRemoteImage::class)) {
                throw $exception;
            }
            $item = $this->bus->dispatch(new FetchRemoteOembed($url))->last(HandledStamp::class)?->getResult();
            if (!is_array($item) || !isset($item['source'], $item['name'], $item['metas']) || !is_string($item['source']) || !is_string($item['name']) || !is_array($item['metas'])) {
                throw new \RuntimeException('Remote oEmbed discovery failed.');
            }
            $metas = [];
            foreach ($item['metas'] as $key => $value) {
                if (!is_string($key)) {
                    throw new \RuntimeException('Remote oEmbed discovery failed.');
                }
                $metas[$key] = $value;
            }
            $event->setData($this->pendingOembed->put(['source' => $item['source'], 'name' => $item['name'], 'metas' => $metas]));

            return;
        }
        if (!is_string($result)) {
            throw new \RuntimeException('Remote image download failed.');
        }
        $this->temporaryFiles[] = $result;
        $event->setData(new File($result));
    }

    public function finish(ResponseEvent $event): void
    {
        if ($event->isMainRequest()) {
            $this->reset();
        }
    }

    public function reset(): void
    {
        foreach ($this->temporaryFiles as $path) {
            @unlink($path);
        }
        $this->temporaryFiles = [];
    }
}
