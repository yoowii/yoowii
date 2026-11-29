<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Commerce\UI\Http\Storefront;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

final class AdyenExpressHooksTest extends TestCase
{
    public function testAdyenHooksAreDisabledWhileOtherPaymentHooksRemainEnabled(): void
    {
        $process = new Process([PHP_BINARY, '-d', 'date.timezone=UTC', 'bin/console', 'debug:config', 'sylius_twig_hooks', '--format=json', '--env=test'], dirname(__DIR__, 6));
        $process->mustRun();
        $config = json_decode($process->getOutput(), true, 512, \JSON_THROW_ON_ERROR);
        $cart = ['sylius_twig_hooks', 'hooks', 'sylius_shop.cart.index.content.form.sections.general#right'];
        $product = ['sylius_twig_hooks', 'hooks', 'sylius_shop.product.show.content.info.summary.add_to_cart'];

        self::assertFalse($this->valueAt($config, [...$cart, 'adyen_express_checkout', 'enabled']));
        self::assertFalse($this->valueAt($config, [...$cart, 'express_checkout', 'enabled']));
        self::assertFalse($this->valueAt($config, [...$product, 'express_checkout', 'enabled']));
        self::assertTrue($this->valueAt($config, [...$cart, 'stripe_express_checkout', 'enabled']));
        self::assertTrue($this->valueAt($config, [...$cart, 'paypal_checkout', 'enabled']));
    }

    /** @param list<string> $path */
    private function valueAt(mixed $value, array $path): mixed
    {
        foreach ($path as $key) {
            if (!is_array($value) || !array_key_exists($key, $value)) {
                self::fail('Missing hook configuration key: ' . $key);
            }
            $value = $value[$key];
        }

        return $value;
    }
}
