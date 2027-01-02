<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteRequestBuilder;
use App\Yoowii\Pricing\Application\LabelExpressBasicQuoteService;
use App\Yoowii\Pricing\Application\LabelExpressConfigurationValidator;
use App\Yoowii\Pricing\Application\LabelExpressFinishingValidator;
use App\Yoowii\Pricing\Application\LabelExpressLabelOptions;
use App\Yoowii\Pricing\Application\LabelExpressRetailPriceCalculator;
use App\Yoowii\Pricing\Application\LabelExpressRollValidator;
use App\Yoowii\Pricing\Application\LabelExpressSupplierPriceGateway;
use App\Yoowii\Pricing\Application\LabelExpressWebApiRules;
use App\Yoowii\Pricing\Application\Message\CalculateLabelExpressBasicQuote;
use App\Yoowii\Pricing\Application\MessageHandler\CalculateLabelExpressBasicQuoteHandler;
use App\Yoowii\Pricing\Application\RetailPrintPricingPolicyProvider;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelExpressSupplierPrice;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;
use Symfony\Component\Messenger\Stamp\HandledStamp;

final class CalculateLabelExpressBasicQuoteHandlerTest extends TestCase
{
    public function testHandlerUsesServerCredentialsAndPolicy(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->expects(self::once())->method('quote')->with(self::anything(), [12000], 'server-token', 'EUR')->willReturn([
            new LabelExpressSupplierPrice(12000, 15209, 'EUR'),
        ]);

        $result = ($this->handler($gateway, 'server-token'))($this->message());

        self::assertSame(['currency' => 'EUR', 'selected_quantity' => 12000, 'offers' => [['quantity' => 12000, 'total' => 20533, 'from' => 15209]]], $result);
    }

    public function testMissingCredentialsFailWithoutCallingSupplier(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->expects(self::never())->method('quote');
        $this->expectException(\RuntimeException::class);

        ($this->handler($gateway, ''))($this->message());
    }

    public function testSynchronousMessengerReturnsTheRetailQuote(): void
    {
        $gateway = $this->createMock(LabelExpressSupplierPriceGateway::class);
        $gateway->method('quote')->willReturn([new LabelExpressSupplierPrice(12000, 15209, 'EUR')]);
        $handler = $this->handler($gateway, 'server-token');
        $bus = new MessageBus([new HandleMessageMiddleware(new HandlersLocator([
            CalculateLabelExpressBasicQuote::class => [$handler],
        ]))]);

        $stamp = $bus->dispatch($this->message())->last(HandledStamp::class);
        self::assertInstanceOf(HandledStamp::class, $stamp);
        self::assertSame(['currency' => 'EUR', 'selected_quantity' => 12000, 'offers' => [['quantity' => 12000, 'total' => 20533, 'from' => 15209]]], $stamp->getResult());
    }

    private function handler(LabelExpressSupplierPriceGateway $gateway, string $token): CalculateLabelExpressBasicQuoteHandler
    {
        $builder = new LabelExpressBasicQuoteRequestBuilder(new LabelExpressConfigurationValidator(new LabelExpressLabelOptions()), new LabelExpressFinishingValidator(), new LabelExpressRollValidator(), new LabelExpressWebApiRules());

        return new CalculateLabelExpressBasicQuoteHandler(new LabelExpressBasicQuoteService($builder, $gateway, new LabelExpressRetailPriceCalculator()), new RetailPrintPricingPolicyProvider('test', 3500, 1200, 0), $token);
    }

    private function message(): CalculateLabelExpressBasicQuote
    {
        return new CalculateLabelExpressBasicQuote(30, 30, 12000, 'CL_PPKS', 'printcmyk', 'CL_KWADRAT_PROSTOKAT', 'CORNER_ROUNDED');
    }
}
