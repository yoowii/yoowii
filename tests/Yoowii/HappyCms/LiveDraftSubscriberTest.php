<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Yoowii\HappyCms\Infrastructure\Doctrine\LiveDraftSubscriber;
use App\Yoowii\HappyCms\Infrastructure\Entity\Page\PageContentBlock;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\UnitOfWork;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class LiveDraftSubscriberTest extends TestCase
{
    public function testLiveCreatedBlockHasNoPublishedContent(): void
    {
        $block = new PageContentBlock();
        $block->setDraftData(['content' => 'Draft']);
        $block->setPublishedData(['content' => 'Copied or generated']);
        $block->setPublishState('published');
        $metadata = new ClassMetadata(PageContentBlock::class);
        $unitOfWork = $this->createMock(UnitOfWork::class);
        $unitOfWork->method('getScheduledEntityInsertions')->willReturn([$block]);
        $unitOfWork->expects(self::once())->method('recomputeSingleEntityChangeSet')->with($metadata, $block);
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->method('getUnitOfWork')->willReturn($unitOfWork);
        $manager->method('getClassMetadata')->willReturn($metadata);
        $request = Request::create('/', 'POST');
        $request->attributes->add(['_route' => 'sylius_admin_live_component', '_live_component' => 'happycms-builder-block-editor']);
        $stack = new RequestStack();
        $stack->push($request);

        (new LiveDraftSubscriber($stack))->onFlush(new OnFlushEventArgs($manager));

        self::assertNull($block->getPublishedData());
        self::assertNull($block->getPublishState());
        self::assertSame(['content' => 'Draft'], $block->getDraftData());
    }

    public function testLiveCannotModifyPublishedData(): void
    {
        $block = new PageContentBlock();
        $unitOfWork = $this->createMock(UnitOfWork::class);
        $unitOfWork->method('getScheduledEntityUpdates')->willReturn([$block]);
        $unitOfWork->method('getEntityChangeSet')->with($block)->willReturn(['publishedData' => [['before'], ['after']]]);
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->method('getUnitOfWork')->willReturn($unitOfWork);
        $request = Request::create('/', 'POST');
        $request->attributes->add(['_route' => 'sylius_admin_live_component', '_live_component' => 'happycms-builder-block-editor']);
        $stack = new RequestStack();
        $stack->push($request);

        $this->expectException(AccessDeniedHttpException::class);
        (new LiveDraftSubscriber($stack))->onFlush(new OnFlushEventArgs($manager));
    }

    public function testUnrelatedRequestsDoNotChangeBlocks(): void
    {
        $manager = $this->createMock(EntityManagerInterface::class);
        $manager->expects(self::never())->method('getUnitOfWork');
        $stack = new RequestStack();
        $stack->push(Request::create('/'));
        (new LiveDraftSubscriber($stack))->onFlush(new OnFlushEventArgs($manager));
    }
}
