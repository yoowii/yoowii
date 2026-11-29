<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Yoowii\HappyCms\UI\Http\PublicationGuardSubscriber;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class PublicationGuardSubscriberTest extends TestCase
{
    public function testPublicationIsDeniedBeforeTheControllerRuns(): void
    {
        $request = Request::create('/admin/builder?publish=1&locales[]=fr_FR');
        $request->attributes->set('_route', 'sylius_happy_cms_admin_page_builder');
        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);

        $this->expectException(AccessDeniedHttpException::class);
        (new PublicationGuardSubscriber())->guardPublication($event);
    }

    public function testPostPublicationIsAlsoDenied(): void
    {
        $request = Request::create('/admin/builder?publish=1', 'POST');
        $request->attributes->set('_route', 'sylius_happy_cms_admin_page_builder');
        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);

        $this->expectException(AccessDeniedHttpException::class);
        (new PublicationGuardSubscriber())->guardPublication($event);
    }

    public function testBuilderAndUnrelatedRoutesRemainAvailable(): void
    {
        $guard = new PublicationGuardSubscriber();
        foreach ([['sylius_happy_cms_admin_page_builder', '/admin/builder'], ['other_route', '/?publish=1']] as [$route, $url]) {
            $request = Request::create($url);
            $request->attributes->set('_route', $route);
            $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
            $guard->guardPublication($event);
            self::assertFalse($event->hasResponse());
        }
    }
}
