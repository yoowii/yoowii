<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressWebApiRules;
use App\Yoowii\Pricing\Application\LabelExpressWebApiSheetSize;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDesignDistribution;
use App\Yoowii\Pricing\Domain\LabelExpress\LabelDimensions;
use PHPUnit\Framework\TestCase;

final class LabelExpressWebApiRulesTest extends TestCase
{
    public function testTheDocumentedBoundariesAreAccepted(): void
    {
        (new LabelExpressWebApiRules())->validate(new LabelDimensions(320, 1000), new LabelDesignDistribution(500, [500]), 'CL_PPKS');
        $this->addToAssertionCount(1);
    }

    public function testWebApiRejectsThePublicFormMinimumBelowFiveHundred(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressWebApiRules())->validate(new LabelDimensions(30, 30), new LabelDesignDistribution(1, [1]), 'CL_PPKS');
    }

    public function testWebApiRejectsDimensionAboveOneThousand(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressWebApiRules())->validate(new LabelDimensions(20, 1001), new LabelDesignDistribution(500, [500]), 'CL_PPKS');
    }

    public function testWebApiRejectsMoreThanThirtyDesigns(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressWebApiRules())->validate(new LabelDimensions(30, 30), new LabelDesignDistribution(620, array_fill(0, 31, 20)), 'CL_PPKS');
    }

    public function testWebApiRejectsMaterialsNotInTheDocumentedVersion(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressWebApiRules())->validate(new LabelDimensions(30, 30), new LabelDesignDistribution(500, [500]), 'WS_HOLO');
    }

    public function testPublicSheetCodesMapToTheDocumentedWebApiCodes(): void
    {
        $mapper = new LabelExpressWebApiSheetSize();

        self::assertSame([0, 1, 2, 3, 4, 5, 6, 7], array_map($mapper->fromPublicCode(...), ['1', '2', '3', '4', '5', '6', '7', '8']));
    }

    public function testUnknownPublicSheetCodesAreRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressWebApiSheetSize())->fromPublicCode('0');
    }
}
