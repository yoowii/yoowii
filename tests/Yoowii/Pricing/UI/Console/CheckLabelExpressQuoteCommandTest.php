<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\UI\Console;

use App\Yoowii\Pricing\UI\Console\CheckLabelExpressQuoteCommand;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

final class CheckLabelExpressQuoteCommandTest extends TestCase
{
    public function testTheCommandDisplaysOnlyTheRetailResult(): void
    {
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->method('dispatch')->willReturnCallback(static fn (object $message): Envelope => (new Envelope($message))->with(new HandledStamp(['currency' => 'EUR', 'offers' => [['quantity' => 12000, 'total' => 20533]]], 'test')));
        $tester = new CommandTester(new CheckLabelExpressQuoteCommand($bus));

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertStringContainsString('205.33 EUR', $tester->getDisplay());
    }

    public function testTheCommandDoesNotExposeProviderExceptions(): void
    {
        $bus = $this->createMock(MessageBusInterface::class);
        $bus->method('dispatch')->willThrowException(new \RuntimeException('private supplier response'));
        $tester = new CommandTester(new CheckLabelExpressQuoteCommand($bus));

        self::assertSame(Command::FAILURE, $tester->execute([]));
        self::assertStringNotContainsString('private supplier response', $tester->getDisplay());
    }
}
