<?php

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

status_header( 404 );
nocache_headers();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php if ( ! current_theme_supports( 'title-tag' ) ) : ?>
        <title><?php echo wp_get_document_title(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress returns an escaped document title. ?></title>
    <?php endif; ?>
    <?php wp_head(); ?>
</head>
<body <?php body_class( 's404-body' ); ?>>
    <?php wp_body_open(); ?>
    <?php Sutil404\ErrorPageRenderer::render( Sutil404\Options::get() ); ?>
    <?php wp_footer(); ?>
</body>
</html>
