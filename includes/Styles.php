<?php

declare(strict_types=1);

namespace Sutil404;

defined( 'ABSPATH' ) || exit;

final class Styles
{
    public static function color( $value, string $fallback ): string
    {
        $color = is_string( $value ) ? strtolower( trim( $value ) ) : '';
        if ( ! preg_match( '/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/D', $color ) ) {
            return $fallback;
        }
        if ( strlen( $color ) <= 5 ) {
            $color = '#' . preg_replace( '/(.)/', '$1$1', substr( $color, 1 ) );
        }
        return strlen( $color ) === 9 && substr( $color, 7 ) === 'ff' ? substr( $color, 0, 7 ) : $color;
    }

    public static function composite( string $color, string $background = '#ffffff' ): string
    {
        if ( strlen( $color ) === 7 ) {
            return $color;
        }

        $alpha = hexdec( substr( $color, 7 ) ) / 255;
        $channels = array();
        foreach ( array( 1, 3, 5 ) as $offset ) {
            $front = hexdec( substr( $color, $offset, 2 ) );
            $back  = hexdec( substr( $background, $offset, 2 ) );
            $channels[] = (int) round( $front * $alpha + $back * ( 1 - $alpha ) );
        }
        return sprintf( '#%02x%02x%02x', ...$channels );
    }

    public static function foreground( string $color, string $background = '#ffffff' ): string
    {
        $channels = array_map(
            static function ( string $channel ): float
            {
                $value = hexdec( $channel ) / 255;
                return $value <= 0.04045 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
            },
            str_split( substr( self::composite( $color, $background ), 1 ), 2 )
        );
        $luminance = 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];

        return $luminance >= sqrt( 0.0525 ) - 0.05 ? '#000000' : '#ffffff';
    }

    public static function variables( array $options ): string
    {
        $surface = self::surface( $options );
        $page_color = self::composite( $options['background'] );
        $panel_color = self::composite( $surface, $page_color );
        $defaults = array(
            '--s404-background'     => $options['background'],
            '--s404-background-end' => $options['background_end'] ?: $options['background'],
            '--s404-surface'        => $surface,
            '--s404-foreground'     => self::foreground( $panel_color ),
            '--s404-accent'         => $options['accent'],
            '--s404-button-text'    => self::foreground( $options['accent'], $panel_color ),
            '--s404-overlay'        => (string) ( $options['overlay'] / 100 ),
            '--s404-radius'         => $options['radius'] . 'px',
            '--s404-logo-height'    => $options['logo_height'] . 'px',
        );
        $filtered = apply_filters( 'sutil_404_css_vars', $defaults, $options );
        $styles = array();

        foreach ( $defaults as $property => $default ) {
            $value = is_array( $filtered ) ? ( $filtered[ $property ] ?? $default ) : $default;
            if ( strpos( $default, '#' ) === 0 ) {
                $value = self::color( $value, $default );
            } elseif ( ! is_scalar( $value ) || ! preg_match( '/^(?:\d*\.)?\d+(?:px)?$/D', (string) $value ) ) {
                $value = $default;
            }
            $styles[] = $property . ':' . $value;
        }

        return implode( ';', $styles );
    }

    public static function surface( array $options ): string
    {
        if ( 'minimal' === $options['layout'] && '' === $options['background_end'] && ! $options['background_id'] ) {
            return '#00000000';
        }
        return $options['card_background'];
    }
}
