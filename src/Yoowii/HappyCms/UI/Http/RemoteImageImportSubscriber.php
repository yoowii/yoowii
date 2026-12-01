<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Http;

use Adeliom\SyliusHappyCMSPlugin\Event\Media\MediaBeforeFileCreated;
use App\Yoowii\HappyCms\Application\Media\FetchRemoteImage;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;
use Symfony\Contracts\Service\ResetInterface;

/** Replaces the URL only after the vendor has checked the native CSRF token. */
final class RemoteImageImportSubscriber implements EventSubscriberInterface, ResetInterface
{
    /** @var list<string> */
    private array $temporaryFiles = [];

    public function __construct(private readonly RequestStack $requests, private readonly MessageBusInterface $bus)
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
        $result = $this->bus->dispatch(new FetchRemoteImage($url))->last(HandledStamp::class)?->getResult();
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
