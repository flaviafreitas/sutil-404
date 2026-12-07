<?php

declare(strict_types=1);

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! is_multisite() ) {
    delete_option( 'sutil_404_settings' );
    return;
}

$offset = 0;
do {
    $site_ids = get_sites(
        array(
            'fields' => 'ids',
            'number' => 100,
            'offset' => $offset,
        )
    );
    foreach ( $site_ids as $site_id ) {
        delete_blog_option( (int) $site_id, 'sutil_404_settings' );
    }
    $offset += count( $site_ids );
} while ( count( $site_ids ) === 100 );
