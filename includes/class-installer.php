<?php
defined( 'ABSPATH' ) || exit;

class WELG_Installer {

    const DB_VERSION = '1.0';

    // ── Activation ─────────────────────────────────────────────────────────────
    public static function activate(): void {
        self::create_tables();
        self::seed_defaults();
        self::schedule_crons();
        update_option( 'welg_db_version', self::DB_VERSION );
        flush_rewrite_rules();
    }

    // ── Deactivation ───────────────────────────────────────────────────────────
    public static function deactivate(): void {
        foreach ( [ 'welg_purge_logs', 'welg_daily_digest' ] as $hook ) {
            $ts = wp_next_scheduled( $hook );
            if ( $ts ) {
                wp_unschedule_event( $ts, $hook );
            }
        }
        flush_rewrite_rules();
    }

    // ── Tables ─────────────────────────────────────────────────────────────────
    public static function create_tables(): void {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // Main email log table
        $sql_logs = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}welg_logs (
            id                BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            timestamp         DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            log_date          DATE                GENERATED ALWAYS AS (DATE(timestamp)) STORED,
            to_email          TEXT                NOT NULL,
            to_name           VARCHAR(255)        NOT NULL DEFAULT '',
            from_email        VARCHAR(254)        NOT NULL DEFAULT '',
            from_name         VARCHAR(255)        NOT NULL DEFAULT '',
            cc                TEXT                NOT NULL DEFAULT '',
            bcc               TEXT                NOT NULL DEFAULT '',
            reply_to          VARCHAR(254)        NOT NULL DEFAULT '',
            subject           VARCHAR(998)        NOT NULL DEFAULT '',
            message_html      LONGTEXT            NOT NULL DEFAULT '',
            message_text      LONGTEXT            NOT NULL DEFAULT '',
            headers_raw       TEXT                NOT NULL DEFAULT '',
            attachments       TEXT                NOT NULL DEFAULT '',
            status            VARCHAR(20)         NOT NULL DEFAULT 'sent',
            error_message     TEXT                NOT NULL DEFAULT '',
            source_plugin     VARCHAR(255)        NOT NULL DEFAULT '',
            source_hook       VARCHAR(255)        NOT NULL DEFAULT '',
            trigger_url       VARCHAR(2048)       NOT NULL DEFAULT '',
            user_id           BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            ip_address        VARCHAR(45)         NOT NULL DEFAULT '',
            mailer            VARCHAR(50)         NOT NULL DEFAULT 'default',
            message_id        VARCHAR(255)        NOT NULL DEFAULT '',
            open_count        INT UNSIGNED        NOT NULL DEFAULT 0,
            click_count       INT UNSIGNED        NOT NULL DEFAULT 0,
            last_opened_at    DATETIME            DEFAULT NULL,
            is_tracked        TINYINT(1)          NOT NULL DEFAULT 0,
            resend_count      TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
            last_resent_at    DATETIME            DEFAULT NULL,
            content_type      VARCHAR(50)         NOT NULL DEFAULT 'text/plain',
            bulk_id           VARCHAR(64)         NOT NULL DEFAULT '',
            PRIMARY KEY  (id),
            KEY idx_timestamp  (timestamp),
            KEY idx_log_date   (log_date),
            KEY idx_status     (status),
            KEY idx_from_email (from_email(191)),
            KEY idx_user_id    (user_id),
            KEY idx_bulk_id    (bulk_id)
        ) $charset;";
        dbDelta( $sql_logs );

        // Tracking events (opens + clicks)
        $sql_tracking = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}welg_tracking_events (
            id            BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            log_id        BIGINT(20) UNSIGNED NOT NULL,
            event_type    VARCHAR(20)         NOT NULL DEFAULT 'open',
            event_url     VARCHAR(2048)       NOT NULL DEFAULT '',
            ip_address    VARCHAR(45)         NOT NULL DEFAULT '',
            user_agent    VARCHAR(500)        NOT NULL DEFAULT '',
            timestamp     DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_log_id    (log_id),
            KEY idx_event     (event_type),
            KEY idx_timestamp (timestamp)
        ) $charset;";
        dbDelta( $sql_tracking );
    }

    // ── Defaults ───────────────────────────────────────────────────────────────
    private static function seed_defaults(): void {
        if ( ! get_option( 'welg_settings' ) ) {
            update_option( 'welg_settings', self::default_settings(), false );
        }
        if ( ! get_option( 'welg_stats' ) ) {
            update_option( 'welg_stats', [
                'total_sent'   => 0,
                'total_failed' => 0,
                'total_resent' => 0,
                'total_opens'  => 0,
                'total_clicks' => 0,
            ], false );
        }
    }

    // ── Crons ──────────────────────────────────────────────────────────────────
    private static function schedule_crons(): void {
        if ( ! wp_next_scheduled( 'welg_purge_logs' ) ) {
            wp_schedule_event( time(), 'daily', 'welg_purge_logs' );
        }
        if ( ! wp_next_scheduled( 'welg_daily_digest' ) ) {
            wp_schedule_event( strtotime( 'tomorrow 08:00:00' ), 'daily', 'welg_daily_digest' );
        }
    }

    // ── Upgrade ────────────────────────────────────────────────────────────────
    public static function maybe_upgrade(): void {
        $installed = get_option( 'welg_db_version', '0' );
        if ( version_compare( $installed, self::DB_VERSION, '<' ) ) {
            self::create_tables();
            update_option( 'welg_db_version', self::DB_VERSION );
        }
    }

    // ── Default Settings ───────────────────────────────────────────────────────
    public static function default_settings(): array {
        return [
            // Core
            'enabled'                     => true,
            'log_html_body'               => true,
            'log_plain_text'              => true,
            'log_headers'                 => true,
            'log_attachments'             => true,
            'log_user_id'                 => true,
            'log_ip_address'              => true,
            'log_source_plugin'           => true,
            'log_trigger_url'             => true,

            // Retention
            'log_retention_days'          => 90,
            'max_log_entries'             => 10000,
            'auto_purge'                  => true,

            // Exclusions
            'exclude_emails'              => [],
            'exclude_subjects'            => [],
            'exclude_plugins'             => [],
            'exclude_status'              => [],  // e.g. skip logging 'sent' and only log 'failed'

            // Tracking
            'enable_open_tracking'        => true,
            'enable_click_tracking'       => true,
            'track_only_html'             => true,

            // Resend
            'resend_enabled'              => true,
            'resend_log_entry'            => true,

            // Notifications
            'notify_on_failure'           => true,
            'notify_email'                => get_option( 'admin_email', '' ),
            'notify_failure_threshold'    => 3,
            'notify_failure_window'       => 60,  // minutes
            'send_daily_digest'           => false,
            'digest_email'                => get_option( 'admin_email', '' ),
            'webhook_on_failure'          => false,
            'webhook_url'                 => '',
            'webhook_secret'              => '',

            // Display
            'items_per_page'              => 25,
            'date_format'                 => 'Y-m-d H:i:s',

            // Access Control
            'allowed_roles'               => [ 'administrator' ],

            // DB Size Notification
            'db_size_notify'              => false,
            'db_size_notify_email'        => '',
            'db_size_notify_threshold'    => 100,

            // Email Forwarding
            'forward_enabled'             => false,
            'forward_to'                  => '',
            'forward_cc'                  => '',
            'forward_bcc'                 => '',

            // Cleanup
            'delete_data_on_uninstall'    => false,
        ];
    }
}
