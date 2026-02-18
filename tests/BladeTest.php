<?php

declare(strict_types=1);

namespace EqxDev\Blade\Tests;

use EqxDev\Blade\Blade;
use Illuminate\Events\Dispatcher;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Factory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class BladeTest extends TestCase
{
    private Blade $blade;

    private string $viewsPath;

    private string $cachePath;

    protected function setUp(): void
    {
        $this->viewsPath = __DIR__.'/views';
        $this->cachePath = __DIR__.'/cache';

        if (! is_dir($this->cachePath)) {
            mkdir($this->cachePath, 0755, true);
        }

        $this->blade = new Blade($this->viewsPath, $this->cachePath);
    }

    protected function tearDown(): void
    {
        $files = glob($this->cachePath.'/*');

        if ($files !== false) {
            array_map('unlink', $files);
        }
    }

    #[Test]
    public function it_returns_a_factory_instance(): void
    {
        $this->assertInstanceOf(Factory::class, $this->blade->view());
    }

    #[Test]
    public function it_returns_the_blade_compiler(): void
    {
        $this->assertInstanceOf(BladeCompiler::class, $this->blade->getCompiler());
    }

    #[Test]
    public function it_renders_a_simple_view(): void
    {
        $output = $this->blade->view()->make('hello')->render();

        $this->assertSame('Hello, World!', trim($output));
    }

    #[Test]
    public function it_renders_a_view_with_variables(): void
    {
        $output = $this->blade->view()->make('greeting', ['name' => 'Laravel'])->render();

        $this->assertSame('Hello, Laravel!', trim($output));
    }

    #[Test]
    public function it_renders_template_inheritance(): void
    {
        $output = $this->blade->view()->make('child')->render();

        $this->assertStringContainsString('<html>', $output);
        $this->assertStringContainsString('Child Content', $output);
        $this->assertStringContainsString('</html>', $output);
    }

    #[Test]
    public function it_accepts_a_custom_event_dispatcher(): void
    {
        $events = new Dispatcher;
        $blade = new Blade($this->viewsPath, $this->cachePath, $events);

        $this->assertInstanceOf(Factory::class, $blade->view());
    }

    #[Test]
    public function it_accepts_view_paths_as_string(): void
    {
        $blade = new Blade($this->viewsPath, $this->cachePath);
        $output = $blade->view()->make('hello')->render();

        $this->assertSame('Hello, World!', trim($output));
    }

    #[Test]
    public function it_accepts_view_paths_as_array(): void
    {
        $blade = new Blade([$this->viewsPath], $this->cachePath);
        $output = $blade->view()->make('hello')->render();

        $this->assertSame('Hello, World!', trim($output));
    }

    #[Test]
    public function it_supports_custom_blade_directives(): void
    {
        $this->blade->getCompiler()->directive(
            'datetime',
            fn (string $expression): string => "<?php echo with({$expression})->format('Y-m-d'); ?>",
        );

        $directives = $this->blade->getCompiler()->getCustomDirectives();

        $this->assertArrayHasKey('datetime', $directives);
    }

    #[Test]
    public function it_escapes_html_entities_in_output(): void
    {
        $output = $this->blade->view()->make('greeting', ['name' => '<script>alert("xss")</script>'])->render();

        $this->assertStringNotContainsString('<script>', $output);
        $this->assertStringContainsString('&lt;script&gt;', $output);
    }
}
