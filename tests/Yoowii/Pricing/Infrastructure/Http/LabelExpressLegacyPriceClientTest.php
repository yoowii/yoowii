<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Infrastructure\Http;

use App\Yoowii\Pricing\Infrastructure\Http\LabelExpressLegacyPriceClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class LabelExpressLegacyPriceClientTest extends TestCase
{
    public function testTheLegacyRequestAndNormalizedPrices(): void
    {
        $response = new MockResponse('[{"quantity":1500,"price":{"amount":80.75}},{"quantity":3000,"price":{"amount":"111.81","currency":"EUR"}}]');
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient($response));

        $prices = $client->quote(['width' => 60, 'height' => 40, 'material_type' => 'CL_PPBKS'], [1500, 3000], 'test-token', 'EUR');

        self::assertSame(8075, $prices[0]->amount());
        self::assertSame(11181, $prices[1]->amount());
        self::assertSame('EUR', $prices[0]->currency());
        self::assertSame('POST', $response->getRequestMethod());
        self::assertSame('https://labelexpress.eu/en/label/index/webapi', $response->getRequestUrl());
        $options = $response->getRequestOptions();
        self::assertSame('width=60&height=40&material_type=CL_PPBKS&cost%5B%5D=1500&cost%5B%5D=3000', $options['body']);
        self::assertSame(0, $options['max_redirects']);
    }

    public function testUnrequestedQuantitiesAreRejected(): void
    {
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient(new MockResponse('[{"quantity":500,"price":{"amount":10}}]')));
        $this->expectException(\RuntimeException::class);
        $client->quote([], [1500], 'test-token', 'EUR');
    }

    public function testWebApiRejectsQuantitiesBelowItsDocumentedMinimum(): void
    {
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient());
        $this->expectException(\InvalidArgumentException::class);
        $client->quote([], [499], 'test-token', 'EUR');
    }

    public function testMissingQuantitiesAreRejected(): void
    {
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient(new MockResponse('[{"quantity":1500,"price":{"amount":10}}]')));
        $this->expectException(\RuntimeException::class);
        $client->quote([], [1500, 3000], 'test-token', 'EUR');
    }

    public function testCurrencyMismatchIsRejected(): void
    {
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient(new MockResponse('[{"quantity":1500,"price":{"amount":10,"currency":"USD"}}]')));
        $this->expectException(\RuntimeException::class);
        $client->quote([], [1500], 'test-token', 'EUR');
    }

    public function testAnUnrepresentableDecimalIsRejected(): void
    {
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient(new MockResponse('[{"quantity":1500,"price":{"amount":1.005}}]')));
        $this->expectException(\RuntimeException::class);
        $client->quote([], [1500], 'test-token', 'EUR');
    }

    public function testSupplierErrorsDoNotExposeTheResponse(): void
    {
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient(new MockResponse('private response', ['http_code' => 500])));
        try {
            $client->quote([], [1500], 'test-token', 'EUR');
            self::fail('An invalid supplier response must be rejected.');
        } catch (\RuntimeException $exception) {
            self::assertStringNotContainsString('private response', $exception->getMessage());
            self::assertStringNotContainsString('test-token', $exception->getMessage());
        }
    }

    public function testUnsupportedParametersAreRejectedBeforeTheRequest(): void
    {
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient());
        $this->expectException(\InvalidArgumentException::class);
        $client->quote(['price' => 1], [1500], 'test-token', 'EUR');
    }

    public function testThePublicCalculatorResponseIsNotMistakenForTheLegacyApi(): void
    {
        $response = new MockResponse('{"success":true,"price_netto":"80.75","proposals":[{"cost":1500,"price_netto":"80.75"}]}');
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient($response));

        $this->expectException(\RuntimeException::class);
        $client->quote([], [1500], 'test-token', 'EUR');
    }
}
