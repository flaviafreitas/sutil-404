<?php

declare(strict_types=1);

namespace Sutil404;

defined( 'ABSPATH' ) || exit;

final class Options
{
    public const LAYOUTS    = array( 'centered', 'split', 'minimal' );
    public const ANIMATIONS = array( 'none', 'fade', 'rise', 'zoom', 'bounce' );
    public const RADII      = array( 0, 8, 16 );

    public static function defaults(): array
    {
        $defaults = array(
            'enabled'         => true,
            'layout'          => 'minimal',
            'animation'       => 'none',
            'title'           => __( 'Page not found', 'sutil-404' ),
            'message'         => __( 'The page may have moved or been removed.', 'sutil-404' ),
            'button'          => __( 'Back to home', 'sutil-404' ),
            'footer'          => '',
            'home_button'     => true,
            'background'      => '#f6f2ea',
            'background_end'  => '',
            'card_background' => '#ffffff',
            'accent'          => '#214d3b',
            'radius'          => 8,
            'logo_id'         => 0,
            'logo_height'     => 64,
            'background_id'   => 0,
            'overlay'         => 45,
        );
        $filtered = apply_filters( 'sutil_404_defaults', $defaults );

        return self::normalize( is_array( $filtered ) ? $filtered : array(), $defaults );
    }

    public static function initialize( bool $network_wide = false ): void
    {
        if ( ! $network_wide || ! is_multisite() ) {
            add_option( SUTIL_404_OPTION, array(), '', false );
            return;
        }
        $offset = 0;
        do {
            $ids = get_sites( array( 'fields' => 'ids', 'number' => 100, 'offset' => $offset, 'orderby' => 'id' ) );
            foreach ( $ids as $id ) {
                self::initializeSite( (object) array( 'blog_id' => $id ) );
            }
            $offset += count( $ids );
        } while ( count( $ids ) === 100 );
    }

    public static function initializeSite( $site ): void
    {
        switch_to_blog( (int) $site->blog_id );
        add_option( SUTIL_404_OPTION, array(), '', false );
        restore_current_blog();
    }

    public static function get(): array
    {
        $options = self::stored();
        $filtered = apply_filters( 'sutil_404_options', $options );
        return is_array( $filtered ) ? self::normalize( $filtered, $options ) : $options;
    }

    public static function stored(): array
    {
        return self::sanitize( get_option( SUTIL_404_OPTION, array() ) );
    }

    public static function sanitize( $input ): array
    {
        return self::normalize( is_array( $input ) ? $input : array(), self::defaults() );
    }

    private static function normalize( array $values, array $defaults ): array
    {
        $options = $defaults;
        foreach ( array( 'enabled', 'home_button' ) as $key ) {
            if ( array_key_exists( $key, $values ) ) {
                $options[ $key ] = in_array( $values[ $key ], array( true, 1, '1' ), true );
            }
        }
        foreach ( array( 'title', 'message', 'button', 'footer' ) as $key ) {
            if ( isset( $values[ $key ] ) && is_string( $values[ $key ] ) ) {
                $value = sanitize_text_field( $values[ $key ] );
                $options[ $key ] = '' === $value && 'footer' !== $key ? $defaults[ $key ] : $value;
            }
        }
        foreach ( array( 'background', 'background_end', 'card_background', 'accent' ) as $key ) {
            if ( isset( $values[ $key ] ) ) {
                $value = $values[ $key ];
                if ( is_array( $value ) ) {
                    $value = 'background_end' === $key && '1' !== ( $value['enabled'] ?? '' )
                        ? ''
                        : self::colorFromFields( $value );
                }
                $options[ $key ] = '' === $value && 'background_end' === $key ? '' : Styles::color( $value, $defaults[ $key ] );
            }
        }
        if ( in_array( $values['layout'] ?? null, self::LAYOUTS, true ) ) {
            $options['layout'] = $values['layout'];
        }
        if ( in_array( $values['animation'] ?? null, self::ANIMATIONS, true ) ) {
            $options['animation'] = $values['animation'];
        }
        foreach ( array( 'radius', 'logo_id', 'background_id', 'logo_height', 'overlay' ) as $key ) {
            $value = $values[ $key ] ?? null;
            if ( is_int( $value ) || ( is_string( $value ) && ctype_digit( $value ) ) ) {
                $options[ $key ] = max( 0, (int) $value );
            }
        }
        if ( ! in_array( $options['radius'], self::RADII, true ) ) {
            $options['radius'] = $defaults['radius'];
        }
        $options['logo_height'] = min( 160, max( 24, $options['logo_height'] ) );
        $options['overlay']     = min( 90, $options['overlay'] );

        return $options;
    }

    private static function colorFromFields( array $fields ): ?string
    {
        $color = Styles::color( $fields['color'] ?? null, '' );
        $opacity = $fields['opacity'] ?? null;
        if ( strlen( $color ) !== 7 || ! is_numeric( $opacity ) || ! ( $opacity >= 0 && $opacity <= 100 ) ) {
            return null;
        }
        return $color . sprintf( '%02x', (int) round( (float) $opacity * 255 / 100 ) );
    }
}
