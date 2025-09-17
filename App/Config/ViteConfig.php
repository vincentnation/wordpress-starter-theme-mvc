<?php

namespace App\Config;

class ViteConfig
{
    const DIST_DIR    = 'assets/dist';
    const VITE_SERVER = 'http://localhost:5173';
    const JS_ENTRY    = 'assets/src/js/main.js';
    const CSS_ENTRY   = 'assets/src/scss/main.scss';

    public static function distUri(): string
    {
        return get_stylesheet_directory_uri() . '/' . self::DIST_DIR;
    }

    public static function distPath(): string
    {
        return get_stylesheet_directory() . '/' . self::DIST_DIR;
    }

    public static function isBuild(): bool
    {
        return file_exists(self::distPath() . '/.vite/manifest.json');
    }

    public static function enqueue()
    {
        if (is_admin()) {
            return;
        }

        $js_entry = self::JS_ENTRY; // ex: 'assets/src/js/main.js'

        if (!self::isBuild()) {
            // En dev : injecter le Vite Dev Server directement
            wp_enqueue_script('main', self::VITE_SERVER . '/' . $js_entry, [], null, true);
            wp_localize_script('main', 'siteVars', [
                'ajaxurl' => admin_url('admin-ajax.php'),
            ]);
            return;
        }

        // En prod
        $manifestPath = self::distPath() . '/.vite/manifest.json';
        if (!file_exists($manifestPath)) return;

        $manifest = json_decode(file_get_contents($manifestPath), true);
        if (!isset($manifest[$js_entry])) return;

        $entry = $manifest[$js_entry];

        // enqueue JS
        wp_enqueue_script(
            'main',
            self::distUri() . '/' . $entry['file'],
            [],
            null,
            true
        );

        // enqueue linked CSS if present
        if (!empty($entry['css'])) {
            foreach ($entry['css'] as $css_file) {
                wp_enqueue_style(
                    'main-css',
                    self::distUri() . '/' . $css_file,
                    [],
                    null
                );
            }
        }

        wp_localize_script('main', 'siteVars', []);
    }


    public static function injectClient()
    {
        if (! self::isBuild()) {
            echo '<script type="module" crossorigin src="' . self::VITE_SERVER . '/@vite/client"></script>';
        }
    }

    public static function modifyScriptTags($tag, $handle, $src)
    {
        if ('main' === $handle && ! self::isBuild()) {
            return '<script type="module" src="' . esc_url($src) . '" crossorigin></script>';
        }
        return $tag;
    }

    public static function clean()
    {
        wp_dequeue_style('wp-block-library');
        wp_dequeue_style('wp-block-library-theme');
        wp_dequeue_style('wc-block-style');
        wp_dequeue_style('global-styles');
        wp_dequeue_style('classic-theme-styles');
    }

    public static function init()
    {
        add_action('wp_enqueue_scripts', [self::class, 'enqueue'], 100);
        add_action('wp_head', [self::class, 'injectClient'], 0);
        add_filter('script_loader_tag', [self::class, 'modifyScriptTags'], 10, 3);
        // add_filter('style_loader_tag', [self::class, 'modifyScriptTags'], 10, 3);
        add_action('wp_enqueue_scripts', [self::class, 'clean'], 100);
    }
}
