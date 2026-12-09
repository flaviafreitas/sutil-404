<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}


define( 'ABSPATH', __DIR__ );
define( 'SUTIL_404_OPTION', 'sutil_404_settings' );
define( 'SUTIL_404_FILE', dirname( __DIR__ ) . '/sutil-404.php' );

function __( $text, $domain )
{
    return $text;
}

function sanitize_text_field( $text )
{
    return trim( preg_replace( '/\s+/', ' ', strip_tags( $text ) ) );
}

function sanitize_hex_color( $color )
{
    return preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD', $color ) ? $color : null;
}

function apply_filters( $hook, $value, ...$args )
{
    foreach ( $GLOBALS['test_hooks'][ $hook ] ?? array() as $callback ) {
        $value = $callback( $value, ...$args );
    }
    return $value;
}

function add_action( $hook, $callback )
{
    $GLOBALS['test_hooks'][ $hook ][] = $callback;
}

function add_filter( $hook, $callback )
{
    add_action( $hook, $callback );
}

function get_option( $option, $default )
{
    return $GLOBALS['test_options'][ $option ] ?? $default;
}

function is_404()
{
    return $GLOBALS['test_is_404'];
}

require dirname( __DIR__ ) . '/includes/Styles.php';
require dirname( __DIR__ ) . '/includes/Options.php';
require dirname( __DIR__ ) . '/includes/ErrorPageRenderer.php';

function get_theme_mod( $name, $default = false )
{
    return 'custom_logo' === $name ? 42 : $default;
}

function wp_get_attachment_image_url( $id, $size )
{
    return in_array( $id, array( 12, 42 ), true ) ? 'https://example.test/logo-' . $id . '.png' : false;
}
