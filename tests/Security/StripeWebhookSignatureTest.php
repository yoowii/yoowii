<?php

declare(strict_types=1);

namespace App\Tests\Security;

use FluxSE\SyliusStripePlugin\Provider\RefundEventTokenHashResolverInterface;
use FluxSE\SyliusStripePlugin\Provider\StripeNotifyPaymentProvider;
use FluxSE\SyliusStripePlugin\Stripe\Resolver\EventResolver;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Payment\Model\GatewayConfigInterface;
use Sylius\Component\Payment\Model\PaymentMethodInterface;
use Sylius\Component\Payment\Repository\PaymentRequestRepositoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class StripeWebhookSignatureTest extends TestCase
{
    public function testInvalidSignatureIsRejectedWithoutExposingConfiguredSecrets(): void
    {
        $secret = 'whsec_synthetic_test_secret_only';
        $gateway = $this->createMock(GatewayConfigInterface::class);
        $gateway->method('getConfig')->willReturn(['webhook_secret_keys' => [$secret]]);
        $method = $this->createMock(PaymentMethodInterface::class);
        $method->method('getGatewayConfig')->willReturn($gateway);
        $repository = $this->createMock(PaymentRequestRepositoryInterface::class);
        $repository->expects(self::never())->method('findOneBy');
        $provider = new StripeNotifyPaymentProvider([], $repository, new EventResolver(), $this->createMock(RefundEventTokenHashResolverInterface::class));
        $request = Request::create('/', 'POST', server: ['HTTP_STRIPE_SIGNATURE' => 't=' . time() . ',v1=invalid'], content: '{}');

        try {
            $provider->getPayment($request, $method);
            self::fail('An invalid signature must be rejected.');
        } catch (BadRequestHttpException $exception) {
            self::assertSame(400, $exception->getStatusCode());
            for ($error = $exception; null !== $error; $error = $error->getPrevious()) {
                self::assertStringNotContainsString($secret, $error->getMessage());
            }
        }
    }

    public function testValidSyntheticSignatureIsAccepted(): void
    {
        $secret = 'whsec_synthetic_test_secret_only';
        $body = '{"id":"evt_synthetic","object":"event","type":"test.event"}';
        $timestamp = time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $body, $secret);
        $gateway = $this->createMock(GatewayConfigInterface::class);
        $gateway->method('getConfig')->willReturn(['webhook_secret_keys' => [$secret]]);
        $method = $this->createMock(PaymentMethodInterface::class);
        $method->method('getGatewayConfig')->willReturn($gateway);
        $request = Request::create('/', 'POST', server: ['HTTP_STRIPE_SIGNATURE' => sprintf('t=%d,v1=%s', $timestamp, $signature)], content: $body);

        self::assertSame('evt_synthetic', (new EventResolver())->resolve($request, $method)->id);
    }
}
