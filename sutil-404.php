<?php
/**
 * Plugin Name: Sutil 404
 * Plugin URI: https://github.com/flaviafreitas/sutil-404
 * Description: Customize the WordPress 404 page with responsive layouts and a live preview.
 * Version: 0.1.0
 * Requires at least: 6.7
 * Requires PHP: 7.4
 * Author: flaviafreitas
 * License: GPL-2.0-or-later
 * Text Domain: sutil-404
 * Domain Path: /languages
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

define( 'SUTIL_404_FILE', __FILE__ );
define( 'SUTIL_404_VERSION', '0.1.0' );
define( 'SUTIL_404_OPTION', 'sutil_404_settings' );

require_once __DIR__ . '/includes/Styles.php';
require_once __DIR__ . '/includes/Options.php';
require_once __DIR__ . '/includes/ErrorPageRenderer.php';

register_activation_hook( __FILE__, array( Sutil404\Options::class, 'initialize' ) );
add_action( 'init', static function (): void {
    load_plugin_textdomain( 'sutil-404', false, dirname( plugin_basename( SUTIL_404_FILE ) ) . '/languages' );
} );
add_action( 'wp_initialize_site', array( Sutil404\Options::class, 'initializeSite' ), 100 );
Sutil404\ErrorPageRenderer::register();

if ( is_admin() ) {
    require_once __DIR__ . '/includes/AdminPage.php';
    Sutil404\AdminPage::register();
}
