<?php
/**
 * Document shell for block themes and themes without a complete classic layout.
 *
 * @var array  $options Sanitized 404 options.
 * @var string $header Rendered header template part, or an empty string.
 * @var string $footer Rendered footer template part, or an empty string.
 */

defined( 'ABSPATH' ) || exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class( 's404-body' ); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
    <?php echo $header; // Rendered WordPress blocks. ?>
    <?php Sutil404\ErrorPageRenderer::render( $options ); ?>
    <?php echo $footer; // Rendered WordPress blocks. ?>
</div>
<?php wp_footer(); ?>
</body>
</html>
