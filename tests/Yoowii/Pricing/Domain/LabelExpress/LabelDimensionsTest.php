<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Domain\LabelExpress;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelDimensions;
use PHPUnit\Framework\TestCase;

final class LabelDimensionsTest extends TestCase
{
    public function testTheMinimumAndTheLongestSideAreAccepted(): void
    {
        $dimensions = new LabelDimensions(20, 500);

        self::assertSame(20, $dimensions->width());
        self::assertSame(500, $dimensions->height());
    }

    public function testTheShortestSideCanBe320Millimetres(): void
    {
        $dimensions = new LabelDimensions(500, 320);

        self::assertSame(320, $dimensions->height());
    }

    public function testItRejectsAWidthBelowTheMinimum(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new LabelDimensions(19, 30);
    }

    public function testItRejectsAHeightBelowTheMinimum(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new LabelDimensions(30, 19);
    }

    public function testItRejectsBothSidesAbove320Millimetres(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new LabelDimensions(321, 322);
    }
}
