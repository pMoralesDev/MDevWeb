<?php
/**
 * Funciones del tema MDev Theme.
 */

if (!function_exists('mdev_theme_setup')) {
    /**
     * Configuración básica del tema.
     */
    function mdev_theme_setup(): void
    {
        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        register_nav_menus(
            array(
                'primary' => __('Menú principal', 'mdev-theme'),
            )
        );
    }
}
add_action('after_setup_theme', 'mdev_theme_setup');

/**
 * Carga de scripts y estilos.
 */
function mdev_theme_enqueue_assets(): void
{
    wp_enqueue_style(
        'mdev-theme-style',
        get_stylesheet_uri(),
        array(),
        wp_get_theme()->get('Version')
    );
}
add_action('wp_enqueue_scripts', 'mdev_theme_enqueue_assets');
