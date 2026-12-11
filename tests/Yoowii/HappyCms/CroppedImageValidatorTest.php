<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use App\Yoowii\HappyCms\UI\Http\CroppedImageValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

final class CroppedImageValidatorTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=';

    public function testAcceptsValidPng(): void
    {
        $request = Request::create('/', 'POST', content: json_encode(['data' => 'data:image/png;base64,' . self::PNG], JSON_THROW_ON_ERROR));
        (new CroppedImageValidator())->validate($request);
        self::expectNotToPerformAssertions();
    }

    #[DataProvider('invalidImages')]
    public function testRejectsInvalidImages(string $data): void
    {
        $request = Request::create('/', 'POST', content: json_encode(['data' => $data], JSON_THROW_ON_ERROR));
        $this->expectException(BadRequestHttpException::class);
        (new CroppedImageValidator())->validate($request);
    }

    /** @return iterable<array{string}> */
    public static function invalidImages(): iterable
    {
        yield ['data:image/svg+xml;base64,' . base64_encode('<svg onload="alert(1)"/>')];
        yield ['data:image/jpeg;base64,' . self::PNG];
        yield ['data:image/png;base64,' . base64_encode('<script>alert(1)</script>')];
        yield ['data:image/png;base64,' . base64_encode(str_repeat('x', 5 * 1024 * 1024 + 1))];
        yield ['http://127.0.0.1/image.png'];
    }
}
