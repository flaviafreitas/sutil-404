<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}


use Sutil404\ErrorPageRenderer;
use Sutil404\Options;
use Sutil404\Styles;

require __DIR__ . '/bootstrap.php';

function expect_same( $expected, $actual, string $description ): void
{
    if ( $expected !== $actual ) {
        throw new RuntimeException( $description . ' — expected: ' . var_export( $expected, true ) . '; got: ' . var_export( $actual, true ) );
    }
    echo "OK $description\n";
}

$GLOBALS['test_options'][ SUTIL_404_OPTION ] = array(
    'enabled' => false,
    'title'   => 'My 404 page',
    'accent'  => '#ABC',
);
$saved = Options::get();
expect_same( false, $saved['enabled'], 'Preserves the disabled setting from an older install' );
expect_same( 'My 404 page', $saved['title'], 'Preserves a saved heading' );
expect_same( '#aabbcc', $saved['accent'], 'Expands a saved shorthand hex color' );
expect_same( true, $saved['home_button'], 'Fills a new option with its default' );
expect_same( 'minimal', $saved['layout'], 'Uses the Minimal layout for existing settings' );
expect_same( 'none', $saved['animation'], 'Keeps the number static for existing settings' );
expect_same( 'rise', Options::sanitize( array( 'animation' => 'rise' ) )['animation'], 'Accepts a supported animation' );
expect_same( 'none', Options::sanitize( array( 'animation' => 'spin' ) )['animation'], 'Rejects unsupported animations' );

$options = Options::sanitize(
    array(
        'title' => '<b> New page </b>',
        'message' => '',
        'home_button' => '0',
        'background_end' => '#ABCDEF',
        'background' => 'red; color: blue',
        'radius' => '9',
        'overlay' => '99',
        'logo_height' => '2',
        'logo_id' => array( 1 ),
    )
);
expect_same( 'New page', $options['title'], 'Sanitizes headings' );
expect_same( Options::defaults()['message'], $options['message'], 'Falls back to the default message when the field is empty' );
expect_same( false, $options['home_button'], 'Accepts an unchecked checkbox' );
expect_same( '#abcdef', $options['background_end'], 'Normalizes the gradient end color' );
expect_same( '#aabbcc88', Styles::color( '#ABC8', '' ), 'Expands shorthand color with opacity' );
expect_same( '#abcdef', Styles::color( '#ABCDEFFF', '' ), 'Stores fully opaque colors in the legacy format' );
expect_same(
    '#ff000080',
    Options::sanitize( array( 'background_end' => array( 'enabled' => '1', 'color' => '#ff0000', 'opacity' => '50' ) ) )['background_end'],
    'Saves the enabled gradient and its opacity'
);
expect_same(
    '',
    Options::sanitize( array( 'background_end' => array( 'color' => '#ff0000', 'opacity' => '50' ) ) )['background_end'],
    'Clears the gradient when the toggle is unchecked'
);
expect_same(
    '#12345601',
    Options::sanitize( array( 'background' => array( 'color' => '#123456', 'opacity' => '0.4' ) ) )['background'],
    'Round-trips low opacity values at the picker precision'
);
expect_same(
    Options::defaults()['accent'],
    Options::sanitize( array( 'accent' => array( 'color' => '#000000', 'opacity' => '105' ) ) )['accent'],
    'Rejects an opacity outside the picker range'
);
expect_same( Options::defaults()['background'], $options['background'], 'Rejects an invalid background color' );
expect_same( 9, $options['radius'], 'Accepts a custom corner radius' );
expect_same( 0, Options::sanitize( array( 'radius' => '0' ) )['radius'], 'Accepts square corners' );
expect_same( 90, $options['overlay'], 'Caps the image overlay at 90 percent' );
expect_same( 24, $options['logo_height'], 'Enforces the minimum logo height' );
expect_same( 0, $options['logo_id'], 'Rejects an array as an image ID' );

expect_same( '#000000', Styles::foreground( '#777777' ), 'Uses black for the lighter gray' );
expect_same( '#ffffff', Styles::foreground( '#757575' ), 'Uses white for the darker gray' );
expect_same( $options['card_background'], Styles::surface( $options ), 'Places text on a solid panel over a gradient' );
expect_same( '#00000000', Styles::surface( Options::defaults() ), 'Lets the page background show through in a solid Minimal layout' );
expect_same( '#7f7f7f', Styles::composite( '#00000080' ), 'Composites a translucent background on the white canvas' );
expect_same( '#000000', Styles::foreground( '#00000040' ), 'Uses dark text for translucent black on white' );
expect_same( '#ffffff', Styles::foreground( '#00000040', '#111111' ), 'Uses light text for translucent black on a dark panel' );

$GLOBALS['test_is_404'] = true;
expect_same( 'theme.php', ErrorPageRenderer::template( 'theme.php' ), 'Uses the theme 404 when customization is disabled' );
$GLOBALS['test_options'][ SUTIL_404_OPTION ]['enabled'] = true;
$GLOBALS['test_is_404'] = false;
expect_same( 'theme.php', ErrorPageRenderer::template( 'theme.php' ), 'Uses the theme template for existing pages' );
$GLOBALS['test_is_404'] = true;
expect_same( dirname( __DIR__ ) . '/templates/404.php', ErrorPageRenderer::template( 'theme.php' ), 'Loads the custom template for a 404 request' );

add_filter( 'sutil_404_options', static function ( array $options ): array {
    $options['layout'] = 'split';
    $options['accent'] = 'invalid';
    return $options;
} );
expect_same( 'split', Options::get()['layout'], 'Accepts a valid filtered option' );
expect_same( '#aabbcc', Options::get()['accent'], 'Falls back to a saved value for an invalid filtered color' );

add_filter( 'sutil_404_css_vars', static function ( array $variables ): array {
    $variables['--s404-radius'] = '12px';
    $variables['--s404-background'] = '#000;display:none';
    return $variables;
} );
$styles = Styles::variables( Options::get() );
expect_same( true, strpos( $styles, '--s404-radius:12px' ) !== false, 'Accepts a valid CSS property override' );
expect_same( false, strpos( $styles, 'display:none' ) !== false, 'Rejects an invalid CSS property override' );

expect_same( '', ErrorPageRenderer::logoUrl( 0 ), 'Does not fall back to the site logo when no plugin logo is selected' );
expect_same( 'https://example.test/logo-12.png', ErrorPageRenderer::logoUrl( 12 ), 'Uses the explicitly selected plugin logo' );
expect_same( '', ErrorPageRenderer::logoUrl( 99 ), 'Does not replace a missing attachment with the site logo' );
