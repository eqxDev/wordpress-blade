<?php

declare(strict_types=1);

namespace EqxDev\Blade\Tests;

use EqxDev\Blade\Blade;
use EqxDev\Blade\WordPressDirectives;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class WordPressDirectivesTest extends TestCase
{
    private Blade $blade;

    private string $cachePath;

    protected function setUp(): void
    {
        $this->cachePath = __DIR__.'/cache';

        if (! is_dir($this->cachePath)) {
            mkdir($this->cachePath, 0755, true);
        }

        $this->blade = new Blade(__DIR__.'/views', $this->cachePath);
        WordPressDirectives::register($this->blade->getCompiler());
    }

    protected function tearDown(): void
    {
        $files = glob($this->cachePath.'/*');

        if ($files !== false) {
            array_map('unlink', $files);
        }
    }

    // --- Output directives ---

    #[Test]
    public function it_compiles_wphead(): void
    {
        $this->assertSame('<?php wp_head(); ?>', $this->compile('@wphead'));
    }

    #[Test]
    public function it_compiles_wpfooter(): void
    {
        $this->assertSame('<?php wp_footer(); ?>', $this->compile('@wpfooter'));
    }

    #[Test]
    public function it_compiles_wpbodyclass_without_args(): void
    {
        $this->assertSame('<?php body_class(); ?>', $this->compile('@wpbodyclass'));
    }

    #[Test]
    public function it_compiles_wpbodyclass_with_extra_classes(): void
    {
        $this->assertSame("<?php body_class('custom-class'); ?>", $this->compile("@wpbodyclass('custom-class')"));
    }

    #[Test]
    public function it_compiles_wptitle(): void
    {
        $this->assertSame('<?php the_title(); ?>', $this->compile('@wptitle'));
    }

    #[Test]
    public function it_compiles_thecontent(): void
    {
        $this->assertSame('<?php the_content(); ?>', $this->compile('@thecontent'));
    }

    #[Test]
    public function it_compiles_theexcerpt(): void
    {
        $this->assertSame('<?php the_excerpt(); ?>', $this->compile('@theexcerpt'));
    }

    // --- Loop directives ---

    #[Test]
    public function it_compiles_wploop(): void
    {
        $this->assertSame(
            '<?php if (have_posts()) : while (have_posts()) : the_post(); ?>',
            $this->compile('@wploop'),
        );
    }

    #[Test]
    public function it_compiles_endwploop(): void
    {
        $this->assertSame('<?php endwhile; endif; ?>', $this->compile('@endwploop'));
    }

    #[Test]
    public function it_compiles_wpquery_with_array_args(): void
    {
        $result = $this->compile("@wpquery(['post_type' => 'page', 'posts_per_page' => 5])");

        $this->assertStringContainsString('new \\WP_Query(', $result);
        $this->assertStringContainsString("'post_type' => 'page'", $result);
        $this->assertStringContainsString('$__blade_wp_query->have_posts()', $result);
        $this->assertStringContainsString('$__blade_wp_query->the_post()', $result);
    }

    #[Test]
    public function it_compiles_endwpquery_with_reset(): void
    {
        $this->assertSame('<?php endwhile; endif; wp_reset_postdata(); ?>', $this->compile('@endwpquery'));
    }

    #[Test]
    public function it_compiles_wpempty(): void
    {
        $this->assertSame('<?php endwhile; else : ?>', $this->compile('@wpempty'));
    }

    // --- Auth directives ---

    #[Test]
    public function it_compiles_wpauth(): void
    {
        $this->assertSame('<?php if (is_user_logged_in()) : ?>', $this->compile('@wpauth'));
    }

    #[Test]
    public function it_compiles_endwpauth(): void
    {
        $this->assertSame('<?php endif; ?>', $this->compile('@endwpauth'));
    }

    #[Test]
    public function it_compiles_wpguest(): void
    {
        $this->assertSame('<?php if (! is_user_logged_in()) : ?>', $this->compile('@wpguest'));
    }

    #[Test]
    public function it_compiles_endwpguest(): void
    {
        $this->assertSame('<?php endif; ?>', $this->compile('@endwpguest'));
    }

    #[Test]
    public function it_compiles_wprole_with_capability(): void
    {
        $this->assertSame("<?php if (current_user_can('manage_options')) : ?>", $this->compile("@wprole('manage_options')"));
    }

    #[Test]
    public function it_compiles_endwprole(): void
    {
        $this->assertSame('<?php endif; ?>', $this->compile('@endwprole'));
    }

    // --- Hook directives ---

    #[Test]
    public function it_compiles_wpaction(): void
    {
        $this->assertSame("<?php do_action('wp_head'); ?>", $this->compile("@wpaction('wp_head')"));
    }

    #[Test]
    public function it_compiles_wpaction_with_multiple_args(): void
    {
        $result = $this->compile("@wpaction('my_hook', \$arg1, \$arg2)");

        $this->assertStringContainsString('do_action(', $result);
    }

    #[Test]
    public function it_compiles_wpfilter(): void
    {
        $result = $this->compile("@wpfilter('the_title', \$title)");

        $this->assertStringContainsString('echo apply_filters(', $result);
    }

    // --- Widget directives ---

    #[Test]
    public function it_compiles_wpsidebar(): void
    {
        $this->assertSame("<?php dynamic_sidebar('sidebar-1'); ?>", $this->compile("@wpsidebar('sidebar-1')"));
    }

    // --- Shortcode directive ---

    #[Test]
    public function it_compiles_wpshortcode(): void
    {
        $result = $this->compile("@wpshortcode('[contact-form-7 id=\"1\"]')");

        $this->assertStringContainsString('echo do_shortcode(', $result);
    }

    // --- Registration test ---

    #[Test]
    public function it_registers_all_directives(): void
    {
        $directives = $this->blade->getCompiler()->getCustomDirectives();

        $expected = [
            'wphead', 'wpfooter', 'wpbodyclass', 'wptitle',
            'thecontent', 'theexcerpt',
            'wploop', 'endwploop', 'wpquery', 'endwpquery', 'wpempty',
            'wpauth', 'endwpauth', 'wpguest', 'endwpguest',
            'wprole', 'endwprole',
            'wpaction', 'wpfilter',
            'wpsidebar',
            'wpshortcode',
        ];

        foreach ($expected as $name) {
            $this->assertArrayHasKey($name, $directives, "Directive @{$name} should be registered");
        }
    }

    private function compile(string $template): string
    {
        return trim($this->blade->getCompiler()->compileString($template));
    }
}
