<?php

declare(strict_types=1);

namespace App\Tests\Yoowii\HappyCms;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

final class BundleAssetsCheckTest extends TestCase
{
    public function testRejectsMissingOrUnsafeAssets(): void
    {
        $root = sys_get_temp_dir() . '/happy-assets-' . bin2hex(random_bytes(8));
        $fs = new Filesystem();
        try {
            foreach (['syliushappycmsplugin', 'syliuseasycrudplugin', 'tinymce/ext/tinymce'] as $directory) {
                $fs->mkdir($root . '/bundles/' . $directory);
            }
            $fs->dumpFile($root . '/bundles/tinymce/ext/tinymce/tinymce.min.js', 'x');
            $manifest = [];
            foreach (['page-builder.css', 'page-builder.js', 'page-builder-preview.js', 'media-form.css', 'media-form.js', 'dist/placeholder-image.webp'] as $name) {
                $manifest[$name] = '/bundles/syliushappycmsplugin/' . $name;
                $fs->dumpFile($root . $manifest[$name], 'x');
            }
            $fs->dumpFile($root . '/bundles/syliushappycmsplugin/manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
            $fs->dumpFile($root . '/bundles/syliuseasycrudplugin/manifest.json', '{"app.js":"/bundles/syliuseasycrudplugin/app.js"}');
            $fs->dumpFile($root . '/bundles/syliuseasycrudplugin/app.js', 'x');

            self::assertTrue($this->check($root)->isSuccessful());
            $fs->remove($root . '/bundles/syliushappycmsplugin/page-builder.js');
            self::assertFalse($this->check($root)->isSuccessful());
            $manifest['page-builder.js'] = '/bundles/syliushappycmsplugin/../outside.js';
            $fs->dumpFile($root . '/bundles/syliushappycmsplugin/manifest.json', json_encode($manifest, JSON_THROW_ON_ERROR));
            self::assertFalse($this->check($root)->isSuccessful());
        } finally {
            $fs->remove($root);
        }
    }

    private function check(string $root): Process
    {
        $process = new Process([PHP_BINARY, 'scripts/ci/assert-happy-bundle-assets.php', $root], dirname(__DIR__, 3));
        $process->run();

        return $process;
    }
}
