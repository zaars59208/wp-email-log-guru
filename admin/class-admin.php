<?php
defined( 'ABSPATH' ) || exit;

class WELG_Admin {

    private static ?self $instance = null;

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu',            [ $this, 'register_menus' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_assets' ] );
        add_filter( 'plugin_action_links_' . WELG_BASENAME, [ $this, 'plugin_links' ] );
        add_filter( 'map_meta_cap',          [ $this, 'map_welg_caps' ], 10, 4 );

        // Form POST handlers.
        add_action( 'admin_post_welg_save_settings',  [ $this, 'handle_save_settings' ] );
        add_action( 'admin_post_welg_delete_log',     [ $this, 'handle_delete_log' ] );
        add_action( 'admin_post_welg_purge_logs',     [ $this, 'handle_purge_logs' ] );
        add_action( 'admin_post_welg_export_csv',     [ $this, 'handle_export_csv' ] );
        add_action( 'admin_post_welg_export_json',    [ $this, 'handle_export_json' ] );
        add_action( 'admin_post_welg_export_eml',     [ $this, 'handle_export_eml' ] );
        add_action( 'admin_post_welg_purge_failed',   [ $this, 'handle_purge_failed' ] );
    }

    // ── Capability mapper ──────────────────────────────────────────────────────
    public function map_welg_caps( $caps, $cap, $user_id, $args ): array {
        if ( $cap !== 'welg_view_logs' ) {
            return $caps;
        }
        $user = get_userdata( $user_id );
        if ( ! $user ) {
            return [ 'do_not_allow' ];
        }
        // Administrators always retain access regardless of the setting.
        if ( in_array( 'administrator', (array) $user->roles, true ) ) {
            return [ 'read' ];
        }
        $allowed = (array) WELG_Core::setting( 'allowed_roles', [ 'administrator' ] );
        if ( array_intersect( $allowed, (array) $user->roles ) ) {
            return [ 'read' ];
        }
        return [ 'do_not_allow' ];
    }

    // ── Menus ──────────────────────────────────────────────────────────────────
    public function register_menus(): void {
        add_menu_page(
            __( 'Email Log Guru', 'welg' ),
            __( 'Email Log Guru', 'welg' ),
            'welg_view_logs',
            'welg-dashboard',
            [ $this, 'page_dashboard' ],
            'dashicons-email-alt',
            26
        );
        add_submenu_page( 'welg-dashboard', __( 'Dashboard', 'welg' ),   __( 'Dashboard', 'welg' ),   'welg_view_logs', 'welg-dashboard',  [ $this, 'page_dashboard' ] );
        add_submenu_page( 'welg-dashboard', __( 'Email Logs', 'welg' ),  __( 'Email Logs', 'welg' ),  'welg_view_logs', 'welg-logs',       [ $this, 'page_logs' ] );
        add_submenu_page( 'welg-dashboard', __( 'Analytics', 'welg' ),   __( 'Analytics', 'welg' ),   'welg_view_logs', 'welg-analytics',  [ $this, 'page_analytics' ] );
        add_submenu_page( 'welg-dashboard', __( 'Settings', 'welg' ),    __( 'Settings', 'welg' ),    'manage_options', 'welg-settings',   [ $this, 'page_settings' ] );
        add_submenu_page( 'welg-dashboard', __( 'Tools', 'welg' ),       __( 'Tools', 'welg' ),       'manage_options', 'welg-tools',      [ $this, 'page_tools' ] );
    }

    // ── Enqueue ────────────────────────────────────────────────────────────────
    public function enqueue_assets( string $hook ): void {
        $valid = [
            'toplevel_page_welg-dashboard',
            'email-log-guru_page_welg-logs',
            'email-log-guru_page_welg-analytics',
            'email-log-guru_page_welg-settings',
            'email-log-guru_page_welg-tools',
        ];
        if ( ! in_array( $hook, $valid, true ) ) {
            return;
        }

        wp_enqueue_style( 'welg-admin', WELG_URL . 'admin/css/admin.css', [], WELG_VERSION );
        wp_enqueue_script( 'welg-admin', WELG_URL . 'admin/js/admin.js', [ 'jquery', 'wp-util' ], WELG_VERSION, true );
        wp_localize_script( 'welg-admin', 'welg', [
            'nonce'          => wp_create_nonce( 'welg_admin' ),
            'ajax_url'       => admin_url( 'admin-ajax.php' ),
            'confirm_purge'  => __( 'Permanently delete ALL logs? This cannot be undone.', 'welg' ),
            'confirm_delete' => __( 'Delete this log entry?', 'welg' ),
            'confirm_resend' => __( 'Resend this email?', 'welg' ),
            'sending'        => __( 'Sending…', 'welg' ),
            'sent_ok'        => __( 'Sent successfully!', 'welg' ),
            'error'          => __( 'An error occurred. Please try again.', 'welg' ),
        ] );
        wp_enqueue_script( 'chart-js', 'https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js', [], '4', true );
    }

    // ── Pages ──────────────────────────────────────────────────────────────────
    public function page_dashboard(): void  { require WELG_PATH . 'admin/views/page-dashboard.php'; }
    public function page_logs(): void       { require WELG_PATH . 'admin/views/page-logs.php'; }
    public function page_analytics(): void  { require WELG_PATH . 'admin/views/page-analytics.php'; }
    public function page_settings(): void   { require WELG_PATH . 'admin/views/page-settings.php'; }
    public function page_tools(): void      { require WELG_PATH . 'admin/views/page-tools.php'; }

    // ── Plugin action links ────────────────────────────────────────────────────
    public function plugin_links( array $links ): array {
        array_unshift( $links,
            '<a href="' . esc_url( admin_url( 'admin.php?page=welg-logs' ) ) . '">' . __( 'Logs', 'welg' ) . '</a>',
            '<a href="' . esc_url( admin_url( 'admin.php?page=welg-settings' ) ) . '">' . __( 'Settings', 'welg' ) . '</a>'
        );
        return $links;
    }

    // ── Save Settings ──────────────────────────────────────────────────────────
    public function handle_save_settings(): void {
        $this->nonce( 'welg_save_settings' );
        $this->perm();

        $p = wp_unslash( $_POST );

        $settings = [
            'enabled'                  => ! empty( $p['enabled'] ),
            'log_html_body'            => ! empty( $p['log_html_body'] ),
            'log_plain_text'           => ! empty( $p['log_plain_text'] ),
            'log_headers'              => ! empty( $p['log_headers'] ),
            'log_attachments'          => ! empty( $p['log_attachments'] ),
            'log_user_id'              => ! empty( $p['log_user_id'] ),
            'log_ip_address'           => ! empty( $p['log_ip_address'] ),
            'log_source_plugin'        => ! empty( $p['log_source_plugin'] ),
            'log_trigger_url'          => ! empty( $p['log_trigger_url'] ),
            'log_retention_days'       => max( 0, absint( $p['log_retention_days'] ?? 90 ) ),
            'max_log_entries'          => max( 0, absint( $p['max_log_entries'] ?? 10000 ) ),
            'auto_purge'               => ! empty( $p['auto_purge'] ),
            'exclude_emails'           => array_filter( array_map( 'sanitize_email',       explode( "\n", $p['exclude_emails'] ?? '' ) ) ),
            'exclude_subjects'         => array_filter( array_map( 'sanitize_text_field',  explode( "\n", $p['exclude_subjects'] ?? '' ) ) ),
            'exclude_plugins'          => array_filter( array_map( 'sanitize_text_field',  explode( "\n", $p['exclude_plugins'] ?? '' ) ) ),
            'enable_open_tracking'     => ! empty( $p['enable_open_tracking'] ),
            'enable_click_tracking'    => ! empty( $p['enable_click_tracking'] ),
            'track_only_html'          => ! empty( $p['track_only_html'] ),
            'resend_enabled'           => ! empty( $p['resend_enabled'] ),
            'resend_log_entry'         => ! empty( $p['resend_log_entry'] ),
            'notify_on_failure'        => ! empty( $p['notify_on_failure'] ),
            'notify_email'             => sanitize_email( $p['notify_email'] ?? '' ),
            'notify_failure_threshold' => max( 1, absint( $p['notify_failure_threshold'] ?? 3 ) ),
            'notify_failure_window'    => max( 1, absint( $p['notify_failure_window'] ?? 60 ) ),
            'send_daily_digest'        => ! empty( $p['send_daily_digest'] ),
            'digest_email'             => sanitize_email( $p['digest_email'] ?? '' ),
            'webhook_on_failure'       => ! empty( $p['webhook_on_failure'] ),
            'webhook_url'              => esc_url_raw( $p['webhook_url'] ?? '' ),
            'webhook_secret'           => sanitize_text_field( $p['webhook_secret'] ?? '' ),
            'items_per_page'           => max( 10, min( 200, absint( $p['items_per_page'] ?? 25 ) ) ),
            'delete_data_on_uninstall' => ! empty( $p['delete_data_on_uninstall'] ),

            // Access Control
            'allowed_roles'            => array_values( array_filter( array_map( 'sanitize_key', (array) ( $p['allowed_roles'] ?? [] ) ) ) ),

            // DB Size Notification
            'db_size_notify'           => ! empty( $p['db_size_notify'] ),
            'db_size_notify_email'     => sanitize_email( $p['db_size_notify_email'] ?? '' ),
            'db_size_notify_threshold' => max( 1, absint( $p['db_size_notify_threshold'] ?? 100 ) ),

            // Email Forwarding
            'forward_enabled'          => ! empty( $p['forward_enabled'] ),
            'forward_to'               => sanitize_text_field( $p['forward_to'] ?? '' ),
            'forward_cc'               => sanitize_text_field( $p['forward_cc'] ?? '' ),
            'forward_bcc'              => sanitize_text_field( $p['forward_bcc'] ?? '' ),
        ];

        update_option( 'welg_settings', $settings, false );
        wp_safe_redirect( add_query_arg( [ 'page' => 'welg-settings', 'saved' => 1 ], admin_url( 'admin.php' ) ) );
        exit;
    }

    // ── Log handlers ───────────────────────────────────────────────────────────
    public function handle_delete_log(): void {
        $this->nonce( 'welg_delete_log' ); $this->perm();
        WELG_Logger::delete( absint( $_GET['id'] ?? 0 ) );
        wp_safe_redirect( add_query_arg( [ 'page' => 'welg-logs', 'deleted' => 1 ], admin_url( 'admin.php' ) ) );
        exit;
    }

    public function handle_purge_logs(): void {
        $this->nonce( 'welg_purge_logs' ); $this->perm();
        WELG_Logger::purge_all();
        delete_transient( 'welg_db_size_notified' );
        wp_safe_redirect( add_query_arg( [ 'page' => 'welg-logs', 'purged' => 1 ], admin_url( 'admin.php' ) ) );
        exit;
    }

    public function handle_purge_failed(): void {
        $this->nonce( 'welg_purge_failed' ); $this->perm();
        global $wpdb;
        $wpdb->query( "DELETE FROM {$wpdb->prefix}welg_logs WHERE status='failed'" );
        wp_safe_redirect( add_query_arg( [ 'page' => 'welg-logs', 'purged_failed' => 1 ], admin_url( 'admin.php' ) ) );
        exit;
    }

    public function handle_export_csv(): void {
        $this->nonce( 'welg_export_csv' ); $this->perm();
        WELG_Export::csv( $this->get_filter_args() );
    }

    public function handle_export_json(): void {
        $this->nonce( 'welg_export_json' ); $this->perm();
        WELG_Export::json( $this->get_filter_args() );
    }

    public function handle_export_eml(): void {
        $this->nonce( 'welg_export_eml' ); $this->perm();
        WELG_Export::single_eml( absint( $_GET['id'] ?? 0 ) );
    }

    // ── Helpers ────────────────────────────────────────────────────────────────
    private function nonce( string $action ): void {
        if ( ! isset( $_REQUEST['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_REQUEST['_wpnonce'] ) ), $action ) ) {
            wp_die( 'Security check failed.' );
        }
    }

    private function perm(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( 'Unauthorized.' );
        }
    }

    private function perm_view(): void {
        if ( ! current_user_can( 'welg_view_logs' ) ) {
            wp_die( 'Unauthorized.' );
        }
    }

    private function get_filter_args(): array {
        return [
            'status'  => sanitize_key( $_GET['status'] ?? '' ),
            'search'  => sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) ),
            'from'    => sanitize_text_field( $_GET['date_from'] ?? '' ),
            'to_date' => sanitize_text_field( $_GET['date_to'] ?? '' ),
        ];
    }
}
