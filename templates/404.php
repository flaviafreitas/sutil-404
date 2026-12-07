<?php

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

status_header( 404 );
nocache_headers();

get_header();

Sutil404\ErrorPageRenderer::render( Sutil404\Options::get() );

get_footer();