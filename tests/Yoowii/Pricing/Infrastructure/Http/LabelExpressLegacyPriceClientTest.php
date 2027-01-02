<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Infrastructure\Http;

use App\Yoowii\Pricing\Infrastructure\Http\LabelExpressLegacyPriceClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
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
        $headers = implode("\n", $options['headers']);
        self::assertMatchesRegularExpression('/content-type:\s*multipart\/form-data;\s*boundary=/i', $headers);
        self::assertStringContainsString("name=\"width\"\r\n\r\n60\r\n", $options['body']);
        self::assertStringContainsString("name=\"height\"\r\n\r\n40\r\n", $options['body']);
        self::assertStringContainsString("name=\"material_type\"\r\n\r\nCL_PPBKS\r\n", $options['body']);
        self::assertSame(2, substr_count($options['body'], 'name="cost[]"'));
        self::assertStringContainsString("name=\"cost[]\"\r\n\r\n1500\r\n", $options['body']);
        self::assertStringContainsString("name=\"cost[]\"\r\n\r\n3000\r\n", $options['body']);
        self::assertSame(0, $options['max_redirects']);
    }

    public function testOptionalSheetCountsArePreservedWithoutExposingOtherFields(): void
    {
        $response = new MockResponse('[{"quantity":500,"price":{"amount":10,"currency":"EUR"},"sheet_label_count":15,"sheet_count":"34"}]');
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient($response));

        $prices = $client->quote([], [500], 'test-token', 'EUR');

        self::assertSame(15, $prices[0]->labelsPerSheet());
        self::assertSame(34, $prices[0]->sheetCount());
    }

    public function testMissingOrInvalidSheetCountsRemainUnavailable(): void
    {
        $response = new MockResponse('[{"quantity":500,"price":{"amount":10},"sheet_label_count":"oops","sheet_count":34}]');
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient($response));

        $prices = $client->quote([], [500], 'test-token', 'EUR');

        self::assertNull($prices[0]->labelsPerSheet());
        self::assertNull($prices[0]->sheetCount());
    }

    public function testSheetCountsComeFromPublicCalculatorWithoutSendingTheToken(): void
    {
        $legacy = new MockResponse('[{"quantity":500,"price":{"amount":44.75,"currency":"EUR"}},{"quantity":1000,"price":{"amount":50,"currency":"EUR"}}]');
        $public = new MockResponse('{"success":true,"price_netto":"9999,00","sheet_label_count":15,"sheet_count":34}');
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient([$legacy, $this->sessionResponse(), $public]));

        $prices = $client->quote([
            'sheet_size' => 0, 'width' => 20, 'height' => 20, 'material_type' => 'CL_PPKS',
            'shape' => 'CL_KOLO_OWAL', 'file_quantity' => 'one', 'theme_count' => 1,
        ], [500, 1000], 'test-token', 'EUR');

        self::assertSame(4475, $prices[0]->amount());
        self::assertSame(15, $prices[0]->labelsPerSheet());
        self::assertSame(34, $prices[0]->sheetCount());
        self::assertNull($prices[1]->sheetCount());
        self::assertSame('https://labelexpress.eu/fr/product/calculate-price/', $public->getRequestUrl());
        $options = $public->getRequestOptions();
        self::assertStringNotContainsString('test-token', implode("\n", $options['headers']));
        self::assertStringNotContainsString('test-token', $options['body']);
        self::assertStringContainsString("name=\"product_id\"\r\n\r\n84\r\n", $options['body']);
        self::assertStringContainsString("name=\"calculator_type\"\r\n\r\narkusze\r\n", $options['body']);
        self::assertStringContainsString("name=\"sheet_size\"\r\n\r\n1\r\n", $options['body']);
        self::assertStringContainsString("name=\"cost\"\r\n\r\n500\r\n", $options['body']);
    }

    public function testFreeShapeUsesDifferentCodesForWebApiAndPublicCalculator(): void
    {
        $legacy = new MockResponse('[{"quantity":500,"price":{"amount":44.75}}]');
        $public = new MockResponse('{"success":true,"sheet_label_count":15,"sheet_count":34}');
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient([$legacy, $this->sessionResponse(), $public]));

        $prices = $client->quote(['sheet_size' => 0, 'width' => 20, 'height' => 20, 'shape' => 'CL_ANY'], [500], 'test-token', 'EUR');

        self::assertSame(15, $prices[0]->labelsPerSheet());
        self::assertStringContainsString("name=\"shape\"\r\n\r\nCL_ANY\r\n", $legacy->getRequestOptions()['body']);
        self::assertStringContainsString("name=\"shape\"\r\n\r\nCL_DOWOLNY\r\n", $public->getRequestOptions()['body']);
    }

    public function testPublicCalculatorFailureDoesNotReplaceOrExposeSupplierPrice(): void
    {
        $legacy = new MockResponse('[{"quantity":500,"price":{"amount":44.75,"currency":"EUR"}}]');
        $public = new MockResponse('unavailable', ['http_code' => 403]);
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient([$legacy, $this->sessionResponse(), $public]));

        $prices = $client->quote(['sheet_size' => 0, 'width' => 20, 'height' => 20], [500], 'test-token', 'EUR');

        self::assertSame(4475, $prices[0]->amount());
        self::assertNull($prices[0]->sheetCount());
    }

    public function testInconsistentPublicSheetCountsAreDiscarded(): void
    {
        $legacy = new MockResponse('[{"quantity":500,"price":{"amount":44.75,"currency":"EUR"}}]');
        $public = new MockResponse('{"success":true,"sheet_label_count":40,"sheet_count":34}');
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient([$legacy, $this->sessionResponse(), $public]));

        $prices = $client->quote(['sheet_size' => 0, 'width' => 20, 'height' => 20], [500], 'test-token', 'EUR');

        self::assertNull($prices[0]->labelsPerSheet());
        self::assertNull($prices[0]->sheetCount());
    }

    public function testSessionIsCachedAndRenewedOnceAfterCsrfMismatch(): void
    {
        $legacy = static fn (): MockResponse => new MockResponse('[{"quantity":500,"price":{"amount":44.75}}]');
        $firstSession = $this->sessionResponse('firstsession', 'aaaaaaaaaaaaaaaa');
        $secondSession = $this->sessionResponse('secondsession', 'bbbbbbbbbbbbbbbb');
        $firstPublic = new MockResponse('{"success":true,"sheet_label_count":15,"sheet_count":34}');
        $expired = new MockResponse('{"success":false,"code":"csrf_mismatch","reload":true}', ['http_code' => 403]);
        $renewed = new MockResponse('{"success":true,"sheet_label_count":15,"sheet_count":34}');
        $http = new MockHttpClient([$legacy(), $firstSession, $firstPublic, $legacy(), $expired, $secondSession, $renewed]);
        $client = new LabelExpressLegacyPriceClient($http, new ArrayAdapter());

        $first = $client->quote(['sheet_size' => 0, 'width' => 20, 'height' => 20], [500], 'test-token', 'EUR');
        $second = $client->quote(['sheet_size' => 0, 'width' => 20, 'height' => 20], [500], 'test-token', 'EUR');

        self::assertSame(15, $first[0]->labelsPerSheet());
        self::assertSame(34, $second[0]->sheetCount());
        self::assertStringContainsString('cms_sid=firstsession', implode("\\n", $expired->getRequestOptions()['headers']));
        $headers = implode("\\n", $renewed->getRequestOptions()['headers']);
        self::assertStringContainsString('cms_sid=secondsession', $headers);
        self::assertStringContainsString('bbbbbbbbbbbbbbbb', $headers);
        self::assertStringNotContainsString('test-token', $headers);
    }

    public function testSecondCsrfFailureStopsWithoutAffectingThePrice(): void
    {
        $legacy = new MockResponse('[{"quantity":500,"price":{"amount":44.75}}]');
        $failure = static fn (): MockResponse => new MockResponse('{"success":false,"code":"csrf_mismatch"}', ['http_code' => 403]);
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient([
            $legacy, $this->sessionResponse(), $failure(), $this->sessionResponse('other', 'bbbbbbbbbbbbbbbb'), $failure(),
        ]), new ArrayAdapter());

        $prices = $client->quote(['sheet_size' => 0, 'width' => 20, 'height' => 20], [500], 'test-token', 'EUR');

        self::assertSame(4475, $prices[0]->amount());
        self::assertNull($prices[0]->sheetCount());
    }

    public function testShippingDateUsesTheValidatedConfigurationAndPublicSession(): void
    {
        $shipping = new MockResponse('{"success":true,"ship_date":"08.01.2027","ship_date_std":"08.01.2027","ship_date_exp":"08.01.2027"}');
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient([$this->sessionResponse(), $shipping]), new ArrayAdapter());

        $date = $client->shippingDate([
            'material_type' => 'CL_PPTKS', 'treatment' => 'lack', 'treatment_special_varnish' => 'none',
            'treatment_special_foil' => 'foil-3d', 'perforation' => 'no',
        ], 500);

        self::assertSame('2027-01-08', $date);
        self::assertSame('https://labelexpress.eu/fr/shipping-time/calculate', $shipping->getRequestUrl());
        $options = $shipping->getRequestOptions();
        parse_str($options['body'], $fields);
        self::assertSame(['material_type' => 'CL_PPTKS', 'treatment' => '0', 'treatment_3d' => '1', 'perforation' => '0', 'cost' => '500', 'product_id' => '84'], $fields);
        self::assertStringContainsString('cms_sid=testsession', implode("\n", $options['headers']));
    }

    public function testShippingRenewsTheSessionOnceAfterCsrfFailure(): void
    {
        $expired = new MockResponse('{"success":false,"code":"csrf_mismatch"}', ['http_code' => 403]);
        $success = new MockResponse('{"success":true,"ship_date":"08.01.2027"}');
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient([
            $this->sessionResponse(), $expired, $this->sessionResponse('second', 'bbbbbbbbbbbbbbbb'), $success,
        ]), new ArrayAdapter());

        self::assertSame('2027-01-08', $client->shippingDate(['material_type' => 'CL_PPKS'], 500));
        self::assertStringContainsString('cms_sid=second', implode("\n", $success->getRequestOptions()['headers']));
    }

    public function testInvalidShippingDateRemainsUnavailable(): void
    {
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient([
            $this->sessionResponse(), new MockResponse('{"success":true,"ship_date":"31.02.2027"}'),
        ]));

        self::assertNull($client->shippingDate(['material_type' => 'CL_PPKS'], 500));
    }

    private function sessionResponse(string $cookie = 'testsession', string $csrf = 'aaaaaaaaaaaaaaaa'): MockResponse
    {
        return new MockResponse('<html><head><meta name="csrf-token" content="' . $csrf . '"></head></html>', [
            'response_headers' => ['Set-Cookie: cms_sid=' . $cookie . '; Path=/; HttpOnly'],
        ]);
    }

    public function testUnrequestedQuantitiesAreRejected(): void
    {
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient(new MockResponse('[{"quantity":500,"price":{"amount":10}}]')));
        $this->expectException(\RuntimeException::class);
        $client->quote([], [1500], 'test-token', 'EUR');
    }

    public function testSupplierMultiQuantityResponseWithResolutionAndWeightIsAccepted(): void
    {
        $response = new MockResponse('[{"quantity":500,"resolution_value":"standard","price":{"amount":129.4,"currency":"EUR"},"weight":2.04},{"quantity":1000,"resolution_value":"standard","price":{"amount":141.37,"currency":"EUR"},"weight":2.08},{"quantity":4000,"resolution_value":"standard","price":{"amount":217.95,"currency":"EUR"},"weight":2.32}]');
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient($response));

        $prices = $client->quote([], [500, 1000, 4000], 'test-token', 'EUR');

        self::assertSame([500, 1000, 4000], array_map(static fn ($price) => $price->quantity(), $prices));
        self::assertSame([12940, 14137, 21795], array_map(static fn ($price) => $price->amount(), $prices));
    }

    public function testWebApiRejectsZeroQuantity(): void
    {
        $client = new LabelExpressLegacyPriceClient(new MockHttpClient());
        $this->expectException(\InvalidArgumentException::class);
        $client->quote([], [0], 'test-token', 'EUR');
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
