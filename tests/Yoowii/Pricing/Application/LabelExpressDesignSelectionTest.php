<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressDesignSelection;
use PHPUnit\Framework\TestCase;

final class LabelExpressDesignSelectionTest extends TestCase
{
    public function testCompleteDistributionIsPreserved(): void
    {
        $items = [['name' => 'Recto', 'quantity' => 200], ['name' => 'Verso', 'quantity' => 300]];
        $selection = LabelExpressDesignSelection::fromItems(500, $items);
        self::assertTrue($selection->complete());
        self::assertSame($items, $selection->items());
        self::assertSame([200, 300], $selection->distribution()->quantities());
    }

    public function testIncompleteDistributionIsOnlyAPreview(): void
    {
        $selection = LabelExpressDesignSelection::fromItems(500, [['name' => '', 'quantity' => null], ['name' => '', 'quantity' => null]]);
        self::assertFalse($selection->complete());
        self::assertSame([499, 1], $selection->distribution()->quantities());
    }

    public function testOverAllocationIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        LabelExpressDesignSelection::fromItems(500, [['name' => 'A', 'quantity' => 300], ['name' => 'B', 'quantity' => 201]]);
    }

    public function testNamesCannotContainControlCharacters(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        LabelExpressDesignSelection::fromItems(500, [['name' => "A\nB", 'quantity' => 500]]);
    }
}
