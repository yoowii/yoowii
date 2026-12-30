<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Domain\LabelExpress;

use App\Yoowii\Pricing\Domain\LabelExpress\LabelDesignDistribution;
use PHPUnit\Framework\TestCase;

final class LabelDesignDistributionTest extends TestCase
{
    public function testTheWholeQuantityIsAllocatedInOrder(): void
    {
        $distribution = new LabelDesignDistribution(501, [250, 251]);

        self::assertSame(501, $distribution->total());
        self::assertSame([250, 251], $distribution->quantities());
    }

    public function testAnUnallocatedQuantityIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new LabelDesignDistribution(500, [200, 200]);
    }

    public function testAnOverallocatedQuantityIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new LabelDesignDistribution(500, [300, 201]);
    }

    public function testANegativeQuantityIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new LabelDesignDistribution(500, [-1, 501]);
    }

    public function testTheNumberOfDesignsIsLimitedToFifty(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new LabelDesignDistribution(51, array_fill(0, 51, 1));
    }

    public function testAZeroTotalIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new LabelDesignDistribution(0, [0]);
    }
}
