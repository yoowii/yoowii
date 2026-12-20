<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

final class ProductionIsolationTest extends TestCase
{
    public function testProductionDoesNotRegisterCmsRoutesOrMigrations(): void
    {
        $routes = $this->console('prod', 'debug:router');
        self::assertStringContainsString('sylius_shop_homepage', $routes);
        self::assertDoesNotMatchRegularExpression('/sylius_happy_cms|happy-cms|happy_cms|\/admin\/builder/i', $routes);

        $migrations = $this->console('prod', 'debug:config', 'doctrine_migrations');
        self::assertStringContainsString('DoctrineMigrations', $migrations);
        self::assertStringNotContainsString('HappyCmsPocMigrations', $migrations);
        self::assertStringNotContainsString('HappyCmsPreprodMigrations', $migrations);
        self::assertStringNotContainsString('HappyCmsProductionMigrations', $migrations);
        self::assertStringNotContainsString('poc/happy-cms/migrations', $migrations);

        $components = $this->console('prod', 'debug:twig-component');
        self::assertDoesNotMatchRegularExpression('/happycms|happy_cms|happy-cms/i', $components);
    }

    public function testIsolatedIntegrationDoesNotRequireTheRemoteIconService(): void
    {
        $config = $this->console('happy_integration', 'debug:config', 'ux_icons');
        self::assertMatchesRegularExpression('/iconify:\s*enabled: false/', $config);
        self::assertStringContainsString('ignore_not_found: true', $config);
    }

    public function testPreprodRegistersCmsWithoutPocMigrations(): void
    {
        $routes = $this->console('preprod', 'debug:router');
        self::assertStringContainsString('sylius_shop_homepage', $routes);
        self::assertStringContainsString('sylius_happy_cms_admin_page_builder', $routes);
        $migrations = $this->console('preprod', 'debug:config', 'doctrine_migrations');
        self::assertStringContainsString('HappyCmsPreprodMigrations', $migrations);
        self::assertStringNotContainsString('HappyCmsPocMigrations', $migrations);
    }

    public function testProtectedProductionRegistersOnlyProductionCmsMigrations(): void
    {
        $routes = $this->console('prod_cms', 'debug:router');
        self::assertStringContainsString('sylius_happy_cms_admin_page_builder', $routes);
        $migrations = $this->console('prod_cms', 'debug:config', 'doctrine_migrations');
        self::assertStringContainsString('HappyCmsProductionMigrations', $migrations);
        self::assertStringNotContainsString('HappyCmsPreprodMigrations', $migrations);
        self::assertStringNotContainsString('HappyCmsPocMigrations', $migrations);
    }

    private function console(string $environment, string ...$arguments): string
    {
        $process = new Process([PHP_BINARY, 'bin/console', ...$arguments, '--env=' . $environment, '--no-debug', '--no-ansi'], dirname(__DIR__, 3), [
            'APP_ENV' => $environment,
            'APP_DEBUG' => '0',
            'YOOWII_REDIS_DSN' => 'redis://127.0.0.1:6379',
            'YOOWII_HAPPY_CMS_MEDIA_DIR' => sys_get_temp_dir() . '/yoowii-happy-test-media',
        ]);
        $process->setTimeout(120);
        $process->run();
        self::assertTrue($process->isSuccessful(), $process->getErrorOutput());

        return $process->getOutput();
    }
}
