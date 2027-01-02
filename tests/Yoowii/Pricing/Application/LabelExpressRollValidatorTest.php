<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application;

use App\Yoowii\Pricing\Application\LabelExpressRollValidator;
use PHPUnit\Framework\TestCase;

final class LabelExpressRollValidatorTest extends TestCase
{
    public function testStandardAutomaticRollSettingsAreAccepted(): void
    {
        (new LabelExpressRollValidator())->validate('auto', 'thimble', 0, 76, 8);
        $this->addToAssertionCount(1);
    }

    public function testAutomaticRollRequiresAValidDiameter(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressRollValidator())->validate('auto', 'thimble', 1, 42, 0);
    }

    public function testAutomaticRollRejectsAnInvalidOrientation(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressRollValidator())->validate('auto', 'thimble', 1, 76, 9);
    }

    public function testManualApplicationRejectsHiddenRollSettings(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new LabelExpressRollValidator())->validate('manual', 'thimble', 1, 76, 0);
    }

    public function testSheetModeHasNoRollSettings(): void
    {
        (new LabelExpressRollValidator())->validate(null, null, null, null, null);
        $this->addToAssertionCount(1);
    }
}
