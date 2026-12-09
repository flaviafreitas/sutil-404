<?php

declare(strict_types=1);

namespace Sutil404;

defined( 'ABSPATH' ) || exit;

final class ErrorPageRenderer
{
    public static function register(): void
    {
        add_filter( 'template_include', array( self::class, 'template' ) );
    }

    public static function template( string $template ): string
    {
        if ( ! is_404() || ! Options::get()['enabled'] ) {
            return $template;
        }

        add_action( 'wp_enqueue_scripts', array( self::class, 'enqueueStyle' ) );
        add_action( 'wp_enqueue_scripts', array( self::class, 'enqueueScript' ) );
        add_filter( 'pre_get_document_title', array( self::class, 'documentTitle' ), 99 );
        add_filter( 'wp_title', array( self::class, 'documentTitle' ), 99 );
        add_filter( 'wpseo_title', array( self::class, 'documentTitle' ), 99 );
        return dirname( __DIR__ ) . '/templates/404.php';
    }

    public static function renderPage(): void
    {
        status_header( 404 );
        nocache_headers();

        $options = Options::get();

        if ( ! wp_is_block_theme() && locate_template( 'header.php' ) && locate_template( 'footer.php' ) ) {
            add_filter( 'body_class', static function ( array $classes ): array {
                $classes[] = 's404-body';
                return $classes;
            } );

            get_header();
            self::render( $options );
            get_footer();
            return;
        }

        $header = self::themePart( 'header' );
        $footer = self::themePart( 'footer' );

        require dirname( __DIR__ ) . '/templates/document.php';
    }

    private static function themePart( string $area ): string
    {
        if ( ! wp_is_block_theme() || ! get_block_template( get_stylesheet() . '//' . $area, 'wp_template_part' ) ) {
            return '';
        }

        $attributes = wp_json_encode( array( 'slug' => $area, 'tagName' => $area ) );
        return do_blocks( '<!-- wp:template-part ' . $attributes . ' /-->' );
    }

    public static function documentTitle(): string
    {
        return esc_html( Options::get()['title'] . ' | ' . get_bloginfo( 'name', 'display' ) );
    }

    public static function enqueueStyle(): void
    {
        wp_enqueue_style( 'sutil-404', plugins_url( 'assets/page.css', SUTIL_404_FILE ), array(), SUTIL_404_VERSION );
    }

    public static function enqueueScript(): void
    {
        wp_enqueue_script( 'sutil-404-page', plugins_url( 'assets/page.js', SUTIL_404_FILE ), array(), SUTIL_404_VERSION, true );
    }

    public static function logoUrl( int $id ): string
    {
        return self::imageUrl( $id );
    }

    public static function imageUrl( int $id ): string
    {
        return $id > 0 ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
    }

    public static function render( array $options, bool $preview = false ): void
    {
        $element = $preview ? 'div' : 'main';
        $heading = $preview ? 'h3' : 'h1';
        $logo    = self::logoUrl( $options['logo_id'] );
        $image   = self::imageUrl( $options['background_id'] );
        ?>
        <<?php echo $element; // Fixed tag. ?> class="s404-page s404-page--<?php echo esc_attr( $options['layout'] ); ?>" style="<?php echo esc_attr( Styles::variables( $options ) ); ?>">
            <?php if ( $preview || $image ) : ?>
                <img class="s404-background-image" <?php if ( $image ) : ?>src="<?php echo esc_url( $image ); ?>"<?php else : ?>hidden<?php endif; ?> alt="">
            <?php endif; ?>
            <div class="s404-content">
                <p class="s404-code"><span class="s404-code-number" data-s404-animation="<?php echo esc_attr( $options['animation'] ); ?>">404</span></p>
                <div class="s404-panel">
                    <?php if ( $preview || $logo ) : ?>
                        <img class="s404-logo" <?php if ( $logo ) : ?>src="<?php echo esc_url( $logo ); ?>"<?php else : ?>hidden<?php endif; ?> alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>">
                    <?php endif; ?>
                    <<?php echo $heading; // Fixed tag. ?> class="s404-title" data-s404-text="title"><?php echo esc_html( $options['title'] ); ?></<?php echo $heading; ?>>
                    <p class="s404-message" data-s404-text="message"><?php echo esc_html( $options['message'] ); ?></p>
                    <?php if ( $preview ) : ?>
                        <span class="s404-button" data-s404-text="button" <?php echo $options['home_button'] ? '' : 'hidden'; ?>><?php echo esc_html( $options['button'] ); ?></span>
                    <?php elseif ( $options['home_button'] ) : ?>
                        <a class="s404-button" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html( $options['button'] ); ?></a>
                    <?php endif; ?>
                    <?php if ( $preview || '' !== $options['footer'] ) : ?>
                        <p class="s404-footer" data-s404-text="footer" <?php echo '' === $options['footer'] ? 'hidden' : ''; ?>><?php echo esc_html( $options['footer'] ); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </<?php echo $element; ?>>
        <?php
    }
}
