<?php

declare(strict_types=1);

namespace App\Yoowii\HappyCms\UI\Http;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/** Defense in depth for identified CMS endpoints; not a complete CMS security audit. */
final readonly class CmsAccessSubscriber implements EventSubscriberInterface
{
    public function __construct(private AuthorizationCheckerInterface $authorizationChecker, private CroppedImageValidator $croppedImageValidator)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::REQUEST => ['checkAccess', 0]];
    }

    public function checkAccess(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $route = $request->attributes->get('_route');
        if (!is_string($route)) {
            return;
        }

        $component = $request->attributes->get('_live_component');
        $cmsLiveRoute = in_array($route, ['sylius_admin_live_component', 'sylius_shop_live_component', 'sylius_shop_account_live_component'], true) &&
            is_string($component) && str_contains(strtolower($component), 'happycms');
        $cmsRoute = $request->query->has('happy_cms_preview') ||
            str_starts_with($route, 'sylius_happy_cms_admin_') ||
            in_array($route, ['sylius_admin_ajax_resources', 'sylius_easy_crud.get_oembed', 'sylius_easy_crud_admin_position_sort', 'sylius_easy_crud_admin_position_sort_tree'], true) ||
            (str_starts_with($route, 'media.') && 'media.file_download' !== $route) ||
            $cmsLiveRoute;

        if ($cmsRoute && (!$this->authorizationChecker->isGranted('ROLE_ADMINISTRATION_ACCESS') ||
            !$this->authorizationChecker->isGranted('ROLE_HAPPY_CMS_CONTENT_BUILDER'))) {
            throw new AccessDeniedHttpException('CMS access requires an authorized administrator.');
        }

        if ('media.uploadCropped' === $route) {
            $this->croppedImageValidator->validate($request);
        }

        // Only audited, read-only builder actions are allowed; batch requests
        // and every action that can change persisted data remain fail-closed.
        $readOnlyBuilderAction = 'sylius_admin_live_component' === $route &&
            'happycms-builder-block-editor' === $component &&
            in_array($request->attributes->get('_live_action', 'get'), [
                'get', 'changeBlock', 'cancel', 'toggleBlockBrowser',
                'openBlockBrowser', 'closeBlockBrowser', 'openAIGenerator', 'closeAIGenerator',
            ], true);
        if ('media.uploadLink' === $route ||
            ($cmsLiveRoute && !$readOnlyBuilderAction)) {
            throw new AccessDeniedHttpException('This CMS action is disabled pending security review.');
        }
    }
}
