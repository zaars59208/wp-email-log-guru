<?php
defined( 'ABSPATH' ) || exit;

/**
 * Database operations for email logs.
 */
class WELG_Logger {

    // ── Insert ─────────────────────────────────────────────────────────────────
    public static function insert( array $data ): int {
        global $wpdb;

        $wpdb->insert(
            $wpdb->prefix . 'welg_logs',
            self::prepare_row( $data ),
            self::row_formats()
        );
        return (int) $wpdb->insert_id;
    }

    // ── Update ─────────────────────────────────────────────────────────────────
    public static function update( int $id, array $data ): void {
        global $wpdb;
        if ( $id <= 0 ) {
            return;
        }
        $wpdb->update(
            $wpdb->prefix . 'welg_logs',
            self::prepare_row( $data ),
            [ 'id' => $id ],
            null,
            [ '%d' ]
        );
    }

    // ── Get by ID ──────────────────────────────────────────────────────────────
    public static function get_by_id( int $id ): ?object {
        global $wpdb;
        return $wpdb->get_row( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}welg_logs WHERE id = %d",
            $id
        ) ) ?: null;
    }

    // ── Query logs ─────────────────────────────────────────────────────────────
    public static function get_logs( array $args = [] ): array {
        global $wpdb;

        $defaults = [
            'limit'    => 25,
            'offset'   => 0,
            'status'   => '',
            'search'   => '',
            'from'     => '',
            'to_date'  => '',
            'plugin'   => '',
            'orderby'  => 'timestamp',
            'order'    => 'DESC',
        ];
        $args = wp_parse_args( $args, $defaults );

        $where  = [ '1=1' ];
        $params = [];

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }
        if ( ! empty( $args['plugin'] ) ) {
            $where[]  = 'source_plugin = %s';
            $params[] = $args['plugin'];
        }
        if ( ! empty( $args['from'] ) ) {
            $where[]  = 'DATE(timestamp) >= %s';
            $params[] = $args['from'];
        }
        if ( ! empty( $args['to_date'] ) ) {
            $where[]  = 'DATE(timestamp) <= %s';
            $params[] = $args['to_date'];
        }
        if ( ! empty( $args['search'] ) ) {
            $like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[]  = '(to_email LIKE %s OR subject LIKE %s OR from_email LIKE %s OR message_html LIKE %s OR message_text LIKE %s)';
            $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
        }

        $allowed_order = [ 'timestamp', 'subject', 'status', 'from_email', 'open_count', 'click_count', 'to_email' ];
        $orderby       = in_array( $args['orderby'], $allowed_order, true ) ? $args['orderby'] : 'timestamp';
        $order         = strtoupper( $args['order'] ) === 'ASC' ? 'ASC' : 'DESC';

        $where_sql = implode( ' AND ', $where );
        $sql       = "SELECT * FROM {$wpdb->prefix}welg_logs WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
        $params[]  = (int) $args['limit'];
        $params[]  = (int) $args['offset'];

        return (array) $wpdb->get_results( $wpdb->prepare( $sql, ...$params ) );
    }

    // ── Count ──────────────────────────────────────────────────────────────────
    public static function count( array $args = [] ): int {
        global $wpdb;

        $where  = [ '1=1' ];
        $params = [];

        if ( ! empty( $args['status'] ) ) {
            $where[]  = 'status = %s';
            $params[] = $args['status'];
        }
        if ( ! empty( $args['from'] ) ) {
            $where[]  = 'DATE(timestamp) >= %s';
            $params[] = $args['from'];
        }
        if ( ! empty( $args['to_date'] ) ) {
            $where[]  = 'DATE(timestamp) <= %s';
            $params[] = $args['to_date'];
        }
        if ( ! empty( $args['search'] ) ) {
            $like     = '%' . $wpdb->esc_like( $args['search'] ) . '%';
            $where[]  = '(to_email LIKE %s OR subject LIKE %s OR from_email LIKE %s)';
            $params[] = $like; $params[] = $like; $params[] = $like;
        }

        $where_sql = implode( ' AND ', $where );
        $sql       = "SELECT COUNT(*) FROM {$wpdb->prefix}welg_logs WHERE {$where_sql}";

        return $params
            ? (int) $wpdb->get_var( $wpdb->prepare( $sql, ...$params ) )
            : (int) $wpdb->get_var( $sql );
    }

    // ── Delete ─────────────────────────────────────────────────────────────────
    public static function delete( int $id ): bool {
        global $wpdb;
        $wpdb->delete( $wpdb->prefix . 'welg_tracking_events', [ 'log_id' => $id ], [ '%d' ] );
        return (bool) $wpdb->delete( $wpdb->prefix . 'welg_logs', [ 'id' => $id ], [ '%d' ] );
    }

    public static function delete_bulk( array $ids ): int {
        if ( empty( $ids ) ) {
            return 0;
        }
        global $wpdb;
        $ids_clean  = implode( ',', array_map( 'absint', $ids ) );
        $wpdb->query( "DELETE FROM {$wpdb->prefix}welg_tracking_events WHERE log_id IN ($ids_clean)" );
        return (int) $wpdb->query( "DELETE FROM {$wpdb->prefix}welg_logs WHERE id IN ($ids_clean)" );
    }

    // ── Purge ──────────────────────────────────────────────────────────────────
    public static function purge_all(): void {
        global $wpdb;
        $wpdb->query( "TRUNCATE {$wpdb->prefix}welg_logs" );
        $wpdb->query( "TRUNCATE {$wpdb->prefix}welg_tracking_events" );
    }

    public static function purge_older_than( int $days ): void {
        global $wpdb;
        $wpdb->query( $wpdb->prepare(
            "DELETE t, l FROM {$wpdb->prefix}welg_logs l
             LEFT JOIN {$wpdb->prefix}welg_tracking_events t ON t.log_id = l.id
             WHERE l.timestamp < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ) );
    }

    public static function trim_to_max( int $max ): void {
        global $wpdb;
        $total = self::count();
        if ( $total <= $max ) {
            return;
        }
        $excess = $total - $max;
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM {$wpdb->prefix}welg_logs ORDER BY timestamp ASC LIMIT %d",
            $excess
        ) );
    }

    // ── Open / Click increment ─────────────────────────────────────────────────
    public static function increment_open( int $id ): void {
        global $wpdb;
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$wpdb->prefix}welg_logs SET open_count = open_count + 1, last_opened_at = NOW() WHERE id = %d",
            $id
        ) );
    }

    public static function increment_click( int $id ): void {
        global $wpdb;
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$wpdb->prefix}welg_logs SET click_count = click_count + 1 WHERE id = %d",
            $id
        ) );
    }

    // ── Log tracking event ─────────────────────────────────────────────────────
    public static function log_tracking_event( int $log_id, string $type, string $url = '' ): void {
        global $wpdb;
        $wpdb->insert(
            $wpdb->prefix . 'welg_tracking_events',
            [
                'log_id'     => $log_id,
                'event_type' => $type,
                'event_url'  => sanitize_url( $url ),
                'ip_address' => sanitize_text_field( $_SERVER['REMOTE_ADDR'] ?? '' ),
                'user_agent' => sanitize_text_field( substr( $_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500 ) ),
                'timestamp'  => current_time( 'mysql' ),
            ],
            [ '%d', '%s', '%s', '%s', '%s', '%s' ]
        );
    }

    // ── Tracking events for a log ──────────────────────────────────────────────
    public static function get_tracking_events( int $log_id ): array {
        global $wpdb;
        return (array) $wpdb->get_results( $wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}welg_tracking_events WHERE log_id = %d ORDER BY timestamp ASC",
            $log_id
        ) );
    }

    // ── Helpers ────────────────────────────────────────────────────────────────
    private static function prepare_row( array $data ): array {
        $allowed = [
            'to_email', 'to_name', 'from_email', 'from_name', 'cc', 'bcc', 'reply_to',
            'subject', 'message_html', 'message_text', 'headers_raw', 'attachments',
            'status', 'error_message', 'source_plugin', 'source_hook', 'trigger_url',
            'user_id', 'ip_address', 'mailer', 'message_id', 'open_count', 'click_count',
            'is_tracked', 'resend_count', 'content_type', 'bulk_id',
        ];
        $row = [];
        foreach ( $allowed as $col ) {
            if ( array_key_exists( $col, $data ) ) {
                $row[$col] = $data[$col];
            }
        }
        return $row;
    }

    private static function row_formats(): array {
        return [
            '%s','%s','%s','%s','%s','%s','%s','%s','%s','%s',
            '%s','%s','%s','%s','%s','%s','%d','%s','%s','%s',
            '%d','%d','%d','%d','%s','%s',
        ];
    }
}
