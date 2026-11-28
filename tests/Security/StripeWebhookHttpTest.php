<?php

declare(strict_types=1);

namespace App\Tests\Security;

use FluxSE\SyliusStripePlugin\Provider\RefundEventTokenHashResolverInterface;
use FluxSE\SyliusStripePlugin\Provider\StripeNotifyPaymentProvider;
use FluxSE\SyliusStripePlugin\Stripe\Resolver\EventResolver;
use Monolog\Formatter\LineFormatter;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use Sylius\Bundle\PaymentBundle\Action\PaymentMethodNotifyAction;
use Sylius\Bundle\PaymentBundle\Announcer\PaymentRequestAnnouncerInterface;
use Sylius\Bundle\PaymentBundle\Processor\NotifyPayloadProcessorInterface;
use Sylius\Bundle\PaymentBundle\Provider\NotifyResponseProviderInterface;
use Sylius\Component\Payment\Factory\PaymentRequestFactoryInterface;
use Sylius\Component\Payment\Model\GatewayConfigInterface;
use Sylius\Component\Payment\Model\PaymentMethodInterface;
use Sylius\Component\Payment\Repository\PaymentMethodRepositoryInterface;
use Sylius\Component\Payment\Repository\PaymentRequestRepositoryInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class StripeWebhookHttpTest extends WebTestCase
{
    public function testRepeatedInvalidSignaturesReturn400WithoutLoggingSecret(): void
    {
        $client = self::createClient();
        $client->disableReboot();
        $container = self::getContainer();
        $logger = $container->get('monolog.logger.request');
        self::assertInstanceOf(Logger::class, $logger);
        $handler = new TestHandler();
        $logger->pushHandler($handler);
        $secret = 'whsec_synthetic_http_test_only';
        $gateway = $this->createMock(GatewayConfigInterface::class);
        $gateway->method('getConfig')->willReturn(['webhook_secret_keys' => [$secret]]);
        $gateway->method('getFactoryName')->willReturn('stripe_checkout');
        $method = $this->createMock(PaymentMethodInterface::class);
        $method->method('getGatewayConfig')->willReturn($gateway);
        $methods = $this->createMock(PaymentMethodRepositoryInterface::class);
        $methods->method('findOneBy')->willReturn($method);
        $requests = $this->createMock(PaymentRequestRepositoryInterface::class);
        $requests->expects(self::never())->method('add');
        $provider = new StripeNotifyPaymentProvider(['stripe_checkout'], $requests, new EventResolver(), $this->createMock(RefundEventTokenHashResolverInterface::class));
        $action = new PaymentMethodNotifyAction($methods, $provider, $this->createMock(PaymentRequestFactoryInterface::class), $this->createMock(NotifyPayloadProcessorInterface::class), $requests, $this->createMock(PaymentRequestAnnouncerInterface::class), $this->createMock(NotifyResponseProviderInterface::class));
        $container->set('sylius.controller.payment_method_notify', $action);

        try {
            for ($attempt = 0; $attempt < 2; ++$attempt) {
                $client->request('POST', '/payment-methods/synthetic', server: ['HTTP_ACCEPT' => 'application/json', 'HTTP_STRIPE_SIGNATURE' => 't=' . time() . ',v1=invalid'], content: '{}');
                self::assertSame(400, $client->getResponse()->getStatusCode());
                self::assertStringNotContainsString($secret, (string) $client->getResponse()->getContent());
            }

            self::assertNotEmpty($handler->getRecords());
            foreach ($handler->getRecords() as $record) {
                self::assertStringNotContainsString($secret, (new LineFormatter())->format($record));
            }
        } finally {
            $logger->popHandler();
        }
    }
}
