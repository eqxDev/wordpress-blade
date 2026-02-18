<?php

declare(strict_types=1);

namespace EqxDev\Blade;

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Engines\PhpEngine;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;

final class Blade
{
    private readonly Container $container;

    private readonly Factory $factory;

    /**
     * @param  array<string>|string  $viewPaths  Directories containing Blade templates
     * @param  string  $cachePath  Directory for compiled view cache
     * @param  Dispatcher|null  $events  Optional event dispatcher instance
     */
    public function __construct(
        private readonly array|string $viewPaths,
        private readonly string $cachePath,
        ?Dispatcher $events = null,
    ) {
        $this->container = new Container;
        $this->factory = $this->bootstrap($events ?? new Dispatcher);
    }

    /**
     * Get the view factory instance.
     */
    public function view(): Factory
    {
        return $this->factory;
    }

    /**
     * Get the Blade compiler instance.
     */
    public function getCompiler(): BladeCompiler
    {
        return $this->container->get('blade.compiler');
    }

    /**
     * Remove all compiled view files from the cache directory.
     */
    public function clearCache(): void
    {
        $files = glob($this->cachePath.'/*.php');

        if ($files !== false) {
            array_map('unlink', $files);
        }
    }

    /**
     * Bootstrap the view environment by registering all required services.
     */
    private function bootstrap(Dispatcher $events): Factory
    {
        $this->registerFilesystem();
        $this->registerEvents($events);
        $this->registerEngineResolver();
        $this->registerViewFinder();

        return $this->createFactory();
    }

    private function registerFilesystem(): void
    {
        $this->container->singleton('files', fn (): Filesystem => new Filesystem);
    }

    private function registerEvents(Dispatcher $events): void
    {
        $this->container->singleton('events', fn (): Dispatcher => $events);
    }

    private function registerEngineResolver(): void
    {
        $this->container->singleton('view.engine.resolver', function (): EngineResolver {
            $resolver = new EngineResolver;

            $this->registerPhpEngine($resolver);
            $this->registerBladeEngine($resolver);

            return $resolver;
        });
    }

    private function registerPhpEngine(EngineResolver $resolver): void
    {
        $resolver->register('php', fn (): PhpEngine => new PhpEngine($this->container->get('files')));
    }

    private function registerBladeEngine(EngineResolver $resolver): void
    {
        $this->container->singleton(
            'blade.compiler',
            fn (Container $app): BladeCompiler => new BladeCompiler($app->get('files'), $this->cachePath),
        );

        $resolver->register('blade', fn (): CompilerEngine => new CompilerEngine(
            $this->container->get('blade.compiler'),
            $this->container->get('files'),
        ));
    }

    private function registerViewFinder(): void
    {
        $this->container->singleton(
            'view.finder',
            fn (Container $app): FileViewFinder => new FileViewFinder($app->get('files'), (array) $this->viewPaths),
        );
    }

    private function createFactory(): Factory
    {
        $factory = new Factory(
            $this->container->get('view.engine.resolver'),
            $this->container->get('view.finder'),
            $this->container->get('events'),
        );

        $factory->setContainer($this->container);

        return $factory;
    }
}
