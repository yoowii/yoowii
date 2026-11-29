<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Http;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Fail closed on the upstream builder publication trigger until a POST/CSRF
 * and authorization-aware publication workflow is implemented (#61).
 *
 * This guard is deliberately limited to the known builder route: it is not
 * evidence that other CMS write paths or Live actions are safe.
 */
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
        if ('sylius_happy_cms_admin_page_builder' !== $request->attributes->get('_route')) {
            return;
        }

        // Do not call InputBag::get(): array-valued user input can throw before
        // this guard reaches its intended AccessDenied response.
        $query = $request->query->all();
        $form = $request->request->all();
        if (array_key_exists('publish', $query) || array_key_exists('publish', $form)) {
            throw new AccessDeniedHttpException('CMS publication remains disabled pending security review.');
        }
    }
}
