<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Yoowii\HappyCms\UI\Http\PublicationGuardSubscriber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class PublicationGuardSubscriberTest extends TestCase
{
    /** @param array<string, mixed> $parameters */
    #[DataProvider('publicationRequests')]
    public function testPublicationIsDeniedBeforeTheControllerRuns(string $url, string $method, array $parameters): void
    {
        $request = Request::create($url, $method, $parameters);
        $request->attributes->set('_route', 'sylius_happy_cms_admin_page_builder');
        $event = new RequestEvent($this->createMock(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);

        $this->expectException(AccessDeniedHttpException::class);
        (new PublicationGuardSubscriber())->guardPublication($event);
    }

    /** @return iterable<string, array{string, string, array<string, mixed>}> */
    public static function publicationRequests(): iterable
    {
        yield 'GET publish 1' => ['/admin/builder?publish=1&locales[]=fr_FR', 'GET', []];
        yield 'POST query publish 1' => ['/admin/builder?publish=1', 'POST', []];
        yield 'POST form publish 1' => ['/admin/builder', 'POST', ['publish' => '1']];
        yield 'GET publish 0 fails closed' => ['/admin/builder?publish=0', 'GET', []];
        yield 'GET array-valued publish fails closed' => ['/admin/builder?publish[]=1', 'GET', []];
        yield 'POST array-valued publish fails closed' => ['/admin/builder', 'POST', ['publish' => ['1']]];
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
