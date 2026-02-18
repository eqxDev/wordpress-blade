<?php

declare(strict_types=1);

namespace EqxDev\Blade;

use Illuminate\View\Compilers\BladeCompiler;

/**
 * Registers WordPress-specific Blade directives.
 *
 * This class is completely opt-in and has no WordPress runtime dependency.
 * All directives compile to PHP strings referencing WordPress functions,
 * which are only resolved when the compiled templates are executed.
 */
final class WordPressDirectives
{
    /**
     * Register all WordPress directives on the given compiler.
     */
    public static function register(BladeCompiler $compiler): void
    {
        self::registerOutputDirectives($compiler);
        self::registerLoopDirectives($compiler);
        self::registerAuthDirectives($compiler);
        self::registerHookDirectives($compiler);
        self::registerWidgetDirectives($compiler);
        self::registerShortcodeDirective($compiler);
    }

    /**
     * Directives for WordPress functions that echo output directly.
     */
    private static function registerOutputDirectives(BladeCompiler $compiler): void
    {
        $compiler->directive('wphead', fn (string $expression): string => '<?php wp_head(); ?>');

        $compiler->directive('wpfooter', fn (string $expression): string => '<?php wp_footer(); ?>');

        $compiler->directive('wpbodyclass', fn (string $expression): string => $expression !== ''
            ? "<?php body_class({$expression}); ?>"
            : '<?php body_class(); ?>');

        $compiler->directive('wptitle', fn (string $expression): string => '<?php the_title(); ?>');

        $compiler->directive('thecontent', fn (string $expression): string => '<?php the_content(); ?>');

        $compiler->directive('theexcerpt', fn (string $expression): string => '<?php the_excerpt(); ?>');
    }

    /**
     * Directives for WordPress Loop constructs.
     */
    private static function registerLoopDirectives(BladeCompiler $compiler): void
    {
        $compiler->directive('wploop', fn (string $expression): string => '<?php if (have_posts()) : while (have_posts()) : the_post(); ?>');

        $compiler->directive('endwploop', fn (string $expression): string => '<?php endwhile; endif; ?>');

        $compiler->directive('wpquery', fn (string $expression): string => "<?php \$__blade_wp_query = new \\WP_Query({$expression}); "
            .'if ($__blade_wp_query->have_posts()) : '
            .'while ($__blade_wp_query->have_posts()) : '
            .'$__blade_wp_query->the_post(); ?>');

        $compiler->directive('endwpquery', fn (string $expression): string => '<?php endwhile; endif; wp_reset_postdata(); ?>');

        $compiler->directive('wpempty', fn (string $expression): string => '<?php endwhile; else : ?>');
    }

    /**
     * Directives for WordPress authentication and capabilities.
     */
    private static function registerAuthDirectives(BladeCompiler $compiler): void
    {
        $compiler->directive('wpauth', fn (string $expression): string => '<?php if (is_user_logged_in()) : ?>');

        $compiler->directive('endwpauth', fn (string $expression): string => '<?php endif; ?>');

        $compiler->directive('wpguest', fn (string $expression): string => '<?php if (! is_user_logged_in()) : ?>');

        $compiler->directive('endwpguest', fn (string $expression): string => '<?php endif; ?>');

        $compiler->directive('wprole', fn (string $expression): string => "<?php if (current_user_can({$expression})) : ?>");

        $compiler->directive('endwprole', fn (string $expression): string => '<?php endif; ?>');
    }

    /**
     * Directives for WordPress action and filter hooks.
     */
    private static function registerHookDirectives(BladeCompiler $compiler): void
    {
        $compiler->directive('wpaction', fn (string $expression): string => "<?php do_action({$expression}); ?>");

        $compiler->directive('wpfilter', fn (string $expression): string => "<?php echo apply_filters({$expression}); ?>");
    }

    /**
     * Directives for WordPress widget/sidebar areas.
     */
    private static function registerWidgetDirectives(BladeCompiler $compiler): void
    {
        $compiler->directive('wpsidebar', fn (string $expression): string => "<?php dynamic_sidebar({$expression}); ?>");
    }

    /**
     * Directive for WordPress shortcodes.
     */
    private static function registerShortcodeDirective(BladeCompiler $compiler): void
    {
        $compiler->directive('wpshortcode', fn (string $expression): string => "<?php echo do_shortcode({$expression}); ?>");
    }
}
