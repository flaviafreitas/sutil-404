<?php

declare(strict_types=1);

namespace Sutil404;

defined( 'ABSPATH' ) || exit;

final class AdminPage
{
    private const SLUG = 'sutil-404';
    private const GROUP = 'sutil_404';
    private const RESET = 'sutil_404_reset';

    public static function register(): void
    {
        add_action( 'admin_init', array( self::class, 'registerSettings' ) );
        add_action( 'admin_menu', array( self::class, 'addPage' ) );
        add_action( 'admin_enqueue_scripts', array( self::class, 'enqueueAssets' ) );
        add_action( 'admin_post_' . self::RESET, array( self::class, 'reset' ) );
        add_filter( 'plugin_action_links_' . plugin_basename( SUTIL_404_FILE ), array( self::class, 'actionLinks' ) );
    }

    public static function registerSettings(): void
    {
        register_setting( self::GROUP, SUTIL_404_OPTION, array( 'type' => 'array', 'sanitize_callback' => array( Options::class, 'sanitize' ) ) );
    }

    public static function addPage(): void
    {
        add_options_page( 'Sutil 404', 'Sutil 404', 'manage_options', self::SLUG, array( self::class, 'render' ) );
    }

    private static function url(): string
    {
        return admin_url( 'options-general.php?page=' . self::SLUG );
    }

    public static function actionLinks( array $links ): array
    {
        array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'sutil-404' ) . '</a>' );
        return $links;
    }

    public static function enqueueAssets( string $hook ): void
    {
        if ( 'settings_page_' . self::SLUG !== $hook ) {
            return;
        }

        wp_enqueue_media();
        ErrorPageRenderer::enqueueStyle();
        wp_enqueue_style( 'sutil-404-admin', plugins_url( 'assets/admin.css', SUTIL_404_FILE ), array( 'sutil-404' ), SUTIL_404_VERSION );
        wp_enqueue_script( 'sutil-404-admin', plugins_url( 'assets/admin.js', SUTIL_404_FILE ), array( 'media-editor', 'wp-i18n' ), SUTIL_404_VERSION, true );
        wp_set_script_translations( 'sutil-404-admin', 'sutil-404', dirname( SUTIL_404_FILE ) . '/languages' );
    }

    public static function reset(): void
    {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'You do not have permission to change these settings.', 'sutil-404' ), '', array( 'response' => 403 ) );
        }
        check_admin_referer( self::RESET );
        update_option( SUTIL_404_OPTION, Options::defaults(), false );
        wp_safe_redirect( add_query_arg( 's404-reset', '1', self::url() ) );
        exit;
    }

    private static function presets(): array
    {
        return array(
            __( 'Morning Mist', 'sutil-404' ) => array( 'centered', '#deebe8', '', '#fbfdfb', '#285a57', 16 ),
            __( 'Forest Night', 'sutil-404' ) => array( 'centered', '#101d17', '#304235', '#1b2b23', '#b9d18c', 8 ),
            __( 'Terracotta', 'sutil-404' )   => array( 'split', '#ecc6ad', '#cf987f', '#fff7ed', '#863e29', 16 ),
            __( 'Warm Paper', 'sutil-404' )   => array( 'minimal', '#f6f2ea', '', '#ffffff', '#214d3b', 8 ),
        );
    }

    public static function render(): void
    {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        $options  = Options::stored();
        $defaults = Options::defaults();
        $layouts  = array(
            'centered' => __( 'Centered', 'sutil-404' ),
            'split'    => __( 'Split', 'sutil-404' ),
            'minimal'  => __( 'Minimal', 'sutil-404' ),
        );
        $animations = array(
            'none'   => __( 'None', 'sutil-404' ),
            'fade'   => __( 'Glow', 'sutil-404' ),
            'rise'   => __( 'Float', 'sutil-404' ),
            'zoom'   => __( 'Pulse', 'sutil-404' ),
            'bounce' => __( 'Bounce', 'sutil-404' ),
        );
        $tabs = array(
            'layout'     => __( 'Layout', 'sutil-404' ),
            'content'    => __( 'Content', 'sutil-404' ),
            'appearance' => __( 'Appearance', 'sutil-404' ),
        );
        ?>
        <div class="wrap s404-settings">
            <form action="options.php" method="post" id="s404-form" data-defaults="<?php echo esc_attr( wp_json_encode( $defaults ) ); ?>" data-site-logo="<?php echo esc_url( ErrorPageRenderer::logoUrl( 0 ) ); ?>">
                <?php settings_fields( self::GROUP ); ?>
                <header class="s404-editor-header">
                    <div class="s404-editor-title">
                        <h1>Sutil 404</h1>
                        <?php self::toggle( 'enabled', __( 'Use the custom 404 page', 'sutil-404' ), $options ); ?>
                    </div>
                    <div class="s404-editor-actions">
                        <span id="s404-save-status" role="status"></span>
                        <a class="button s404-jump-preview" href="#s404-live-preview"><?php esc_html_e( 'Preview', 'sutil-404' ); ?></a>
                        <?php submit_button( __( 'Save changes', 'sutil-404' ), 'primary', 'submit', false ); ?>
                    </div>
                </header>
                <hr class="wp-header-end">
                <?php if ( isset( $_GET['s404-reset'] ) ) : ?>
                    <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Default settings restored.', 'sutil-404' ); ?></p></div>
                <?php endif; ?>
                <div class="s404-admin">
                    <div class="s404-controls">
                        <div class="s404-tabs" role="tablist" aria-label="<?php esc_attr_e( '404 settings', 'sutil-404' ); ?>" hidden>
                            <?php foreach ( $tabs as $key => $label ) : ?>
                                <button type="button" role="tab" id="s404-tab-<?php echo esc_attr( $key ); ?>" aria-controls="s404-section-<?php echo esc_attr( $key ); ?>">
                                    <?php echo esc_html( $label ); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <section class="s404-tab-panel" id="s404-section-layout">
                            <fieldset class="s404-field s404-preset-field">
                                <legend><?php esc_html_e( 'Presets', 'sutil-404' ); ?></legend>
                                <div class="s404-preset-grid">
                                    <?php foreach ( self::presets() as $label => $values ) : ?>
                                        <?php $preset = array_combine( array( 'layout', 'background', 'background_end', 'card_background', 'accent', 'radius' ), $values ) + array( 'background_id' => 0 ); ?>
                                        <button type="button" class="button s404-preset" data-s404-preset="<?php echo esc_attr( wp_json_encode( $preset ) ); ?>" aria-pressed="false">
                                            <span class="s404-preset-swatch" style="<?php echo esc_attr( '--s404-swatch-start:' . $preset['background'] . ';--s404-swatch-end:' . ( $preset['background_end'] ?: $preset['background'] ) . ';--s404-swatch-accent:' . $preset['accent'] ); ?>" aria-hidden="true"></span>
                                            <?php echo esc_html( $label ); ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>
                            <?php self::select( 'layout', __( 'Page layout', 'sutil-404' ), $layouts, $options ); ?>
                            <?php self::select( 'animation', __( '404 animation', 'sutil-404' ), $animations, $options ); ?>
                        </section>
                        <section class="s404-tab-panel" id="s404-section-content">
                            <?php
                            self::input( 'title', __( 'Heading', 'sutil-404' ), $options );
                            self::input( 'message', __( 'Message', 'sutil-404' ), $options, 'textarea' );
                            self::input( 'footer', __( 'Footer note (optional)', 'sutil-404' ), $options, 'textarea' );
                            ?>
                            <fieldset class="s404-field s404-home-controls">
                                <legend><?php esc_html_e( 'Home button', 'sutil-404' ); ?></legend>
                                <?php self::toggle( 'home_button', __( 'Show button', 'sutil-404' ), $options ); ?>
                                <?php self::input( 'button', __( 'Button label', 'sutil-404' ), $options ); ?>
                            </fieldset>
                        </section>
                        <section class="s404-tab-panel s404-appearance" id="s404-section-appearance">
                            <details class="s404-disclosure" open>
                                <summary><?php esc_html_e( 'Background', 'sutil-404' ); ?></summary>
                                <?php
                                self::color( 'background', __( 'Background color', 'sutil-404' ), $options['background'] );
                                self::color( 'background_end', __( 'Gradient end color', 'sutil-404' ), $options['background_end'], true );
                                self::media( 'background_id', __( 'Background image', 'sutil-404' ), $options );
                                self::input( 'overlay', __( 'Image overlay', 'sutil-404' ), $options, 'range', array( 0, 90 ) );
                                ?>
                            </details>
                            <details class="s404-disclosure">
                                <summary><?php esc_html_e( 'Panel and button', 'sutil-404' ); ?></summary>
                                <?php
                                self::color( 'card_background', __( 'Panel color', 'sutil-404' ), $options['card_background'] );
                                self::color( 'accent', __( 'Button and accent color', 'sutil-404' ), $options['accent'] );
                                self::input( 'radius', __( 'Corner radius (px)', 'sutil-404' ), $options, 'number', array( 0 ) );
                                ?>
                            </details>
                            <details class="s404-disclosure">
                                <summary><?php esc_html_e( 'Logo', 'sutil-404' ); ?></summary>
                                <?php
                                self::media( 'logo_id', __( 'Logo image', 'sutil-404' ), $options );
                                self::input( 'logo_height', __( 'Logo height (px)', 'sutil-404' ), $options, 'number', array( 24, 160 ) );
                                ?>
                            </details>
                        </section>
                        <details class="s404-disclosure s404-tools">
                            <summary><?php esc_html_e( 'Settings tools', 'sutil-404' ); ?></summary>
                            <p><?php esc_html_e( 'Transfer settings between sites with JSON. Image files are selected separately.', 'sutil-404' ); ?></p>
                            <div class="s404-inline-actions">
                                <button type="button" class="button" id="s404-export"><?php esc_html_e( 'Export JSON', 'sutil-404' ); ?></button>
                                <button type="button" class="button" id="s404-import"><?php esc_html_e( 'Import JSON', 'sutil-404' ); ?></button>
                                <input type="file" id="s404-import-file" accept=".json,application/json" hidden>
                            </div>
                            <p id="s404-transfer-status" role="status"></p>
                            <button type="submit" class="button" form="s404-reset-form"><?php esc_html_e( 'Restore defaults', 'sutil-404' ); ?></button>
                        </details>
                    </div>
                    <section class="s404-preview-column" id="s404-live-preview" aria-labelledby="s404-preview-title" tabindex="-1">
                        <div class="s404-preview-toolbar">
                            <h2 id="s404-preview-title"><?php esc_html_e( 'Live preview', 'sutil-404' ); ?></h2>
                            <div class="s404-inline-actions">
                                <button type="button" class="button" data-s404-mode="desktop" aria-controls="s404-preview" aria-pressed="true"><?php esc_html_e( 'Desktop', 'sutil-404' ); ?></button>
                                <button type="button" class="button" data-s404-mode="mobile" aria-controls="s404-preview" aria-pressed="false"><?php esc_html_e( 'Mobile', 'sutil-404' ); ?></button>
                            </div>
                        </div>
                        <p id="s404-preview-disabled" <?php echo $options['enabled'] ? 'hidden' : ''; ?>><?php esc_html_e( 'The site is set to use the theme’s 404 page.', 'sutil-404' ); ?></p>
                        <div id="s404-preview"><?php ErrorPageRenderer::render( $options, true ); ?></div>
                    </section>
                </div>
            </form>
            <form id="s404-reset-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" hidden>
                <input type="hidden" name="action" value="<?php echo esc_attr( self::RESET ); ?>">
                <?php wp_nonce_field( self::RESET ); ?>
            </form>
        </div>
        <?php
    }

    private static function toggle( string $key, string $label, array $options ): void
    {
        ?>
        <label class="s404-field s404-toggle">
            <input type="hidden" name="<?php echo esc_attr( SUTIL_404_OPTION . '[' . $key . ']' ); ?>" value="0">
            <input type="checkbox" name="<?php echo esc_attr( SUTIL_404_OPTION . '[' . $key . ']' ); ?>" value="1" data-s404-field="<?php echo esc_attr( $key ); ?>" <?php checked( $options[ $key ] ); ?>>
            <?php echo esc_html( $label ); ?>
        </label>
        <?php
    }

    private static function input( string $key, string $label, array $options, string $type = 'text', array $limits = array() ): void
    {
        ?>
        <label class="s404-field">
            <span><?php echo esc_html( $label ); ?></span>
            <?php if ( 'textarea' === $type ) : ?>
                <textarea rows="2" name="<?php echo esc_attr( SUTIL_404_OPTION . '[' . $key . ']' ); ?>" data-s404-field="<?php echo esc_attr( $key ); ?>"><?php echo esc_textarea( $options[ $key ] ); ?></textarea>
            <?php else : ?>
                <?php if ( 'range' === $type ) : ?><output id="s404-overlay-value" aria-hidden="true"><?php echo esc_html( $options[ $key ] . '%' ); ?></output><?php endif; ?>
                <input type="<?php echo esc_attr( $type ); ?>" name="<?php echo esc_attr( SUTIL_404_OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $options[ $key ] ); ?>" data-s404-field="<?php echo esc_attr( $key ); ?>"
                    <?php if ( isset( $limits[0] ) ) : ?>min="<?php echo esc_attr( $limits[0] ); ?>"<?php endif; ?>
                    <?php if ( isset( $limits[1] ) ) : ?>max="<?php echo esc_attr( $limits[1] ); ?>"<?php endif; ?>>
            <?php endif; ?>
        </label>
        <?php
    }

    private static function color( string $key, string $label, string $value, bool $optional = false ): void
    {
        $name = SUTIL_404_OPTION . '[' . $key . ']';
        $label_id = 's404-color-label-' . $key;
        $opacity = strlen( $value ) === 9 ? round( hexdec( substr( $value, 7 ) ) * 100 / 255, 1 ) : 100;
        ?>
        <fieldset class="s404-field" data-s404-field="<?php echo esc_attr( $key ); ?>">
            <legend id="<?php echo esc_attr( $label_id ); ?>"><?php echo esc_html( $label ); ?></legend>
            <?php if ( $optional ) : ?>
                <label class="s404-toggle s404-gradient-toggle">
                    <input type="checkbox" name="<?php echo esc_attr( $name . '[enabled]' ); ?>" value="1" data-s404-gradient <?php checked( '' !== $value ); ?>>
                    <?php esc_html_e( 'Use gradient', 'sutil-404' ); ?>
                </label>
            <?php endif; ?>
            <div class="s404-color-controls">
                <input type="color" name="<?php echo esc_attr( $name . '[color]' ); ?>" value="<?php echo esc_attr( substr( $value ?: '#ffffff', 0, 7 ) ); ?>" aria-labelledby="<?php echo esc_attr( $label_id ); ?>" data-s404-color>
                <label class="s404-opacity-control">
                    <span><?php esc_html_e( 'Opacity', 'sutil-404' ); ?></span>
                    <output aria-hidden="true"><?php echo esc_html( $opacity . '%' ); ?></output>
                    <input type="range" name="<?php echo esc_attr( $name . '[opacity]' ); ?>" value="<?php echo esc_attr( $opacity ); ?>" min="0" max="100" step="0.1" data-s404-opacity
                        aria-labelledby="<?php echo esc_attr( $label_id . ' ' . $label_id . '-opacity' ); ?>">
                    <span class="screen-reader-text" id="<?php echo esc_attr( $label_id . '-opacity' ); ?>"><?php esc_html_e( 'opacity', 'sutil-404' ); ?></span>
                </label>
            </div>
        </fieldset>
        <?php
    }

    private static function select( string $key, string $label, array $choices, array $options ): void
    {
        ?>
        <label class="s404-field">
            <span><?php echo esc_html( $label ); ?></span>
            <select name="<?php echo esc_attr( SUTIL_404_OPTION . '[' . $key . ']' ); ?>" data-s404-field="<?php echo esc_attr( $key ); ?>">
                <?php foreach ( $choices as $value => $name ) : ?>
                    <option value="<?php echo esc_attr( $value ); ?>" <?php selected( $options[ $key ], $value ); ?>><?php echo esc_html( $name ); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php
    }

    private static function media( string $key, string $label, array $options ): void
    {
        $url = ErrorPageRenderer::imageUrl( $options[ $key ] );
        ?>
        <fieldset class="s404-field" data-s404-media="<?php echo esc_attr( $key ); ?>">
            <legend><?php echo esc_html( $label ); ?></legend>
            <input type="hidden" name="<?php echo esc_attr( SUTIL_404_OPTION . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $options[ $key ] ); ?>" data-s404-field="<?php echo esc_attr( $key ); ?>" data-url="<?php echo esc_url( $url ); ?>">
            <img class="s404-media-thumb" <?php if ( $url ) : ?>src="<?php echo esc_url( $url ); ?>"<?php else : ?>hidden<?php endif; ?> alt="">
            <div class="s404-presets">
                <button type="button" class="button" data-s404-pick><?php esc_html_e( 'Choose image', 'sutil-404' ); ?></button>
                <button type="button" class="button" data-s404-clear <?php echo $options[ $key ] ? '' : 'hidden'; ?>><?php esc_html_e( 'Remove image', 'sutil-404' ); ?></button>
            </div>
        </fieldset>
        <?php
    }
}
