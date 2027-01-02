<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Sourcing\Application;

use App\Entity\Channel\Channel;
use App\Entity\Currency\Currency;
use App\Entity\Product\Product;
use App\Yoowii\Sourcing\Application\LabelExpressLocalDraftCreator;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\KernelInterface;

final class LabelExpressLocalDraftCreatorTest extends TestCase
{
    public function testNonDevEnvironmentIsRejectedBeforeConnectingToTheDatabase(): void
    {
        $kernel = $this->createMock(KernelInterface::class);
        $kernel->method('getEnvironment')->willReturn('prod');
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::never())->method('getConnection');
        $em->expects(self::never())->method('persist');
        $this->expectException(\DomainException::class);

        (new LabelExpressLocalDraftCreator($em, $kernel))->inspect('WEB_EUR');
    }

    public function testNonDevelopmentDatabaseIsRejected(): void
    {
        $kernel = $this->createMock(KernelInterface::class);
        $kernel->method('getEnvironment')->willReturn('dev');
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchOne')->willReturn('yoowii_production');
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getConnection')->willReturn($connection);
        $em->expects(self::never())->method('getRepository');
        $this->expectException(\DomainException::class);

        (new LabelExpressLocalDraftCreator($em, $kernel))->inspect('WEB_EUR');
    }

    public function testPreviewIsReadOnlyAndExistingProductIsNotOverwritten(): void
    {
        $kernel = $this->createMock(KernelInterface::class);
        $kernel->method('getEnvironment')->willReturn('dev');
        $connection = $this->createMock(Connection::class);
        $connection->method('fetchOne')->willReturn('sylius_dev');
        $currency = new Currency();
        $currency->setCode('EUR');
        $channel = new Channel();
        $channel->setCode('WEB_EUR');
        $channel->setEnabled(true);
        $channel->setBaseCurrency($currency);
        $channelRepository = $this->createMock(EntityRepository::class);
        $channelRepository->method('findOneBy')->willReturn($channel);
        $productRepository = $this->createMock(EntityRepository::class);
        $existing = null;
        $productRepository->method('findOneBy')->willReturnCallback(static function () use (&$existing): ?Product {
            return $existing;
        });
        $emptyRepository = $this->createMock(EntityRepository::class);
        $emptyRepository->method('findOneBy')->willReturn(null);
        $emptyRepository->method('findBy')->willReturn([]);
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getConnection')->willReturn($connection);
        $em->method('getRepository')->willReturnCallback(static function (string $class) use ($channelRepository, $productRepository, $emptyRepository): EntityRepository {
            return match ($class) {
                Channel::class => $channelRepository,
                Product::class => $productRepository,
                default => $emptyRepository,
            };
        });
        $em->expects(self::never())->method('persist');
        $em->expects(self::never())->method('flush');
        $creator = new LabelExpressLocalDraftCreator($em, $kernel);

        self::assertSame(['channel' => 'WEB_EUR', 'supplier' => 'create', 'reference' => 'create'], $creator->inspect('WEB_EUR'));
        $existing = new Product();
        $this->expectException(\DomainException::class);
        $creator->inspect('WEB_EUR');
    }
}
