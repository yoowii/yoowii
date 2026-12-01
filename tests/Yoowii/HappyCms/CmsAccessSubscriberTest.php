<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Yoowii\HappyCms\UI\Http\CmsAccessSubscriber;
use App\Yoowii\HappyCms\UI\Http\CroppedImageValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class CmsAccessSubscriberTest extends TestCase
{
    #[DataProvider('protectedRoutes')]
    public function testRequiresBothRoles(string $route, ?string $component): void
    {
        $authorization = $this->createStub(AuthorizationCheckerInterface::class);
        $authorization->method('isGranted')->willReturnCallback(static fn (string $role): bool => 'ROLE_ADMINISTRATION_ACCESS' === $role);
        $request = Request::create('/');
        $request->attributes->add(['_route' => $route, '_live_component' => $component]);
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);

        $this->expectException(AccessDeniedHttpException::class);
        (new CmsAccessSubscriber($authorization, new CroppedImageValidator()))->checkAccess($event);
    }

    /** @return iterable<array{string, ?string}> */
    public static function protectedRoutes(): iterable
    {
        yield ['sylius_happy_cms_admin_page_update', null];
        yield ['sylius_happy_cms_admin_page_builder', null];
        yield ['media.delete_file', null];
        yield ['media.uploadCropped', null];
        yield ['sylius_admin_ajax_resources', null];
        yield ['sylius_easy_crud_admin_position_sort_tree', null];
        yield ['sylius_admin_live_component', 'happycms-builder-block-editor'];
    }

    public function testAuthorizedAdministratorCanReachCmsController(): void
    {
        $authorization = $this->createStub(AuthorizationCheckerInterface::class);
        $authorization->method('isGranted')->willReturn(true);
        $request = Request::create('/');
        $request->attributes->set('_route', 'sylius_happy_cms_admin_page_update');
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        (new CmsAccessSubscriber($authorization, new CroppedImageValidator()))->checkAccess($event);
        self::assertFalse($event->hasResponse());
    }
    #[DataProvider('builderActions')]
    public function testAuthorizedAdministratorCanUseBuilderActions(string $action): void
    {
        $authorization = $this->createStub(AuthorizationCheckerInterface::class);
        $authorization->method('isGranted')->willReturn(true);
        $request = Request::create('/');
        $request->attributes->add(['_route' => 'sylius_admin_live_component', '_live_component' => 'happycms-builder-block-editor', '_live_action' => $action]);
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        (new CmsAccessSubscriber($authorization, new CroppedImageValidator()))->checkAccess($event);
        self::assertFalse($event->hasResponse());
    }

    /** @return iterable<array{string}> */
    public static function builderActions(): iterable
    {
        foreach (['_batch', 'addBlock', 'deleteBlock', 'generateAIContent', 'unknown'] as $action) {
            yield [$action];
        }
    }

    #[DataProvider('readOnlyBuilderActions')]
    public function testAuthorizedAdministratorCanUseReadOnlyBuilderAction(string $action): void
    {
        $authorization = $this->createStub(AuthorizationCheckerInterface::class);
        $authorization->method('isGranted')->willReturn(true);
        $request = Request::create('/');
        $request->attributes->add(['_route' => 'sylius_admin_live_component', '_live_component' => 'happycms-builder-block-editor', '_live_action' => $action]);
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        (new CmsAccessSubscriber($authorization, new CroppedImageValidator()))->checkAccess($event);
        self::assertFalse($event->hasResponse());
    }

    /** @return iterable<array{string}> */
    public static function readOnlyBuilderActions(): iterable
    {
        foreach (['get', 'changeBlock', 'cancel', 'toggleBlockBrowser', 'openBlockBrowser', 'closeBlockBrowser', 'openAIGenerator', 'closeAIGenerator'] as $action) {
            yield [$action];
        }
    }

    public function testAuthorizedAdministratorCanReachCroppedImageController(): void
    {
        $authorization = $this->createStub(AuthorizationCheckerInterface::class);
        $authorization->method('isGranted')->willReturn(true);
        $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=';
        $request = Request::create('/', 'POST', content: json_encode(['data' => 'data:image/png;base64,' . $png], JSON_THROW_ON_ERROR));
        $request->attributes->set('_route', 'media.uploadCropped');
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        (new CmsAccessSubscriber($authorization, new CroppedImageValidator()))->checkAccess($event);
        self::assertFalse($event->hasResponse());
    }

    public function testUrlImportFailsClosedWhenSecureListenerIsMissing(): void
    {
        $authorization = $this->createStub(AuthorizationCheckerInterface::class);
        $authorization->method('isGranted')->willReturn(true);
        $request = Request::create('/');
        $request->attributes->set('_route', 'media.uploadLink');
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        $this->expectException(AccessDeniedHttpException::class);
        (new CmsAccessSubscriber($authorization, new CroppedImageValidator()))->checkAccess($event);
    }

    public function testPreviewRequiresCmsRole(): void
    {
        $authorization = $this->createStub(AuthorizationCheckerInterface::class);
        $authorization->method('isGranted')->willReturn(false);
        $request = Request::create('/fr_FR/page?happy_cms_preview=1');
        $request->attributes->set('_route', 'some_page');
        $event = new RequestEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST);
        $this->expectException(AccessDeniedHttpException::class);
        (new CmsAccessSubscriber($authorization, new CroppedImageValidator()))->checkAccess($event);
    }

}
