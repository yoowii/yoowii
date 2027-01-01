<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\Pricing\Application\Configurator;

use App\Yoowii\Pricing\Application\Configurator\LabelExpressLabelsConfiguratorDriver;
use App\Yoowii\Pricing\Application\Configurator\MatrixPrintConfiguratorDriver;
use App\Yoowii\Pricing\Application\Configurator\PrintConfiguratorDriverRegistry;
use App\Yoowii\Pricing\Application\Configurator\RealisaprintClassicConfiguratorDriver;
use App\Yoowii\Pricing\Application\Configurator\RealisaprintPrescriptConfiguratorDriver;
use PHPUnit\Framework\TestCase;

final class LabelExpressLabelsConfiguratorDriverTest extends TestCase
{
    public function testTheDriverHasAnIsolatedPresentationContract(): void
    {
        $driver = new LabelExpressLabelsConfiguratorDriver();

        self::assertSame('labelexpress_labels', $driver->code());
        self::assertSame('labelexpress-labels', $driver->presentationMode());
        self::assertFalse($driver->usesMatrixCombinations());
        self::assertFalse($driver->usesSupplierDocument());
        self::assertFalse($driver->usesSupplierRefresh());
    }

    public function testTheDriverIsResolvedIndependently(): void
    {
        $registry = new PrintConfiguratorDriverRegistry(
            new MatrixPrintConfiguratorDriver(),
            new RealisaprintClassicConfiguratorDriver(),
            new RealisaprintPrescriptConfiguratorDriver(),
        );

        self::assertSame('labelexpress-labels', $registry->get('labelexpress_labels')->presentationMode());
    }
}

