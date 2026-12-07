<?php

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

status_header( 404 );
nocache_headers();

add_filter( 'body_class', static function ( array $classes ): array {
    $classes[] = 's404-body';

    return $classes;
} );

get_header();

Sutil404\ErrorPageRenderer::render( Sutil404\Options::get() );

get_footer();