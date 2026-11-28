<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Http;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/** Blocks the upstream builder's CSRF-unprotected publication action. */
final class PublicationGuardSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        // Run after routing and before the controller is invoked.
        return [KernelEvents::REQUEST => ['guardPublication', 0]];
    }

    public function guardPublication(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if ('sylius_happy_cms_admin_page_builder' === $request->attributes->get('_route') &&
            '1' === $request->query->get('publish')) {
            throw new AccessDeniedHttpException('CMS publication is disabled in this proof of concept.');
        }
    }
}
