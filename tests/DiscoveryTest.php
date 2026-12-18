<?php

namespace KFoobar\LaravelMeta\Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\PackageManifest;
use KFoobar\LaravelMeta\Facades\Meta;
use KFoobar\LaravelMeta\MetaServiceProvider;
use PHPUnit\Framework\TestCase;

class DiscoveryTest extends TestCase
{
    public function test_laravel_discovers_the_provider_and_alias_from_composer_metadata(): void
    {
        $files = new Filesystem();
        $directory = sys_get_temp_dir().'/laravel-meta-'.bin2hex(random_bytes(8));
        $files->makeDirectory($directory.'/vendor/composer', 0755, true);

        try {
            $package = json_decode($files->get(__DIR__.'/../composer.json'), true, 512, JSON_THROW_ON_ERROR);
            $files->put($directory.'/vendor/composer/installed.json', json_encode(['packages' => [$package]], JSON_THROW_ON_ERROR));
            $manifest = new PackageManifest($files, $directory, $directory.'/packages.php');
            $manifest->build();

            $this->assertSame([MetaServiceProvider::class], $manifest->providers());
            $this->assertSame(['Meta' => Meta::class], $manifest->aliases());
        } finally {
            $files->deleteDirectory($directory);
        }
    }
}
