<?php

namespace Tests\Architecture;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Domain and Application must stay framework-free: ports on the inside, adapters on the outside. */
class LayerTest extends TestCase
{
    private const FORBIDDEN = [
        '#^\s*use\s+Illuminate\\\\#m' => 'imports Illuminate',
        '#^\s*use\s+App\\\\Models\\\\#m' => 'imports Eloquent models',
        '#^\s*use\s+App\\\\Scraping\\\\Infrastructure\\\\#m' => 'depends on Infrastructure',
        '#\b(DB|Http|Log|Cache|Storage|Mail|Queue)::#' => 'calls a Laravel facade',
    ];

    public static function pureFiles(): array
    {
        $root = dirname(__DIR__, 2) . '/app/Scraping';
        $files = [];
        foreach (['Domain', 'Application'] as $layer) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("$root/$layer", \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if ($file->getExtension() === 'php') {
                    $files[substr($file->getPathname(), strlen($root) + 1)] = [$file->getPathname()];
                }
            }
        }
        ksort($files);

        return $files;
    }

    #[DataProvider('pureFiles')]
    public function test_inner_layers_are_framework_free(string $path): void
    {
        $source = file_get_contents($path);

        foreach (self::FORBIDDEN as $pattern => $reason) {
            $this->assertSame(0, preg_match($pattern, $source), basename($path) . " $reason");
        }
    }

    public function test_application_never_imports_other_application_internals_from_transport(): void
    {
        foreach (self::pureFiles() as [$path]) {
            $this->assertSame(0, preg_match('#^\s*use\s+App\\\\(Jobs|Console|Http)\\\\#m', file_get_contents($path)), basename($path));
        }
    }
}
