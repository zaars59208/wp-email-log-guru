<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;

$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}welg_logs" );
$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}welg_tracking_events" );

$options = [
    'welg_settings', 'welg_db_version', 'welg_stats',
    'welg_daily_digest_last', 'welg_failure_notified',
];
foreach ( $options as $o ) {
    delete_option( $o );
}

foreach ( [ 'welg_purge_logs', 'welg_daily_digest' ] as $event ) {
    $ts = wp_next_scheduled( $event );
    if ( $ts ) {
        wp_unschedule_event( $ts, $event );
    }
}
