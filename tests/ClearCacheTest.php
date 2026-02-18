<?php

declare(strict_types=1);

namespace EqxDev\Blade\Tests;

use EqxDev\Blade\Blade;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ClearCacheTest extends TestCase
{
    private string $viewsPath;

    private string $cachePath;

    protected function setUp(): void
    {
        $this->viewsPath = __DIR__.'/views';
        $this->cachePath = __DIR__.'/cache';

        if (! is_dir($this->cachePath)) {
            mkdir($this->cachePath, 0755, true);
        }
    }

    protected function tearDown(): void
    {
        $files = glob($this->cachePath.'/*');

        if ($files !== false) {
            array_map('unlink', $files);
        }
    }

    #[Test]
    public function it_clears_compiled_view_cache(): void
    {
        $blade = new Blade($this->viewsPath, $this->cachePath);

        $blade->view()->make('hello')->render();

        $files = glob($this->cachePath.'/*.php');
        $this->assertNotEmpty($files);

        $blade->clearCache();

        $files = glob($this->cachePath.'/*.php');
        $this->assertEmpty($files);
    }

    #[Test]
    public function it_handles_empty_cache_directory(): void
    {
        $blade = new Blade($this->viewsPath, $this->cachePath);

        $blade->clearCache();

        $files = glob($this->cachePath.'/*.php');
        $this->assertEmpty($files);
    }

    #[Test]
    public function it_renders_correctly_after_cache_clear(): void
    {
        $blade = new Blade($this->viewsPath, $this->cachePath);

        $output1 = $blade->view()->make('hello')->render();

        $blade->clearCache();

        $output2 = $blade->view()->make('hello')->render();

        $this->assertSame($output1, $output2);
    }
}
