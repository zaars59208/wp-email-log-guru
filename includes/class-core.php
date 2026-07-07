<?php
defined( 'ABSPATH' ) || exit;

/**
 * Core: hooks into wp_mail to intercept every email, logs it,
 * injects tracking, and fires notifications.
 */
class WELG_Core {

    private static ?self $instance  = null;
    private array $settings         = [];
    private ?array $pending_log     = null;  // data captured before send
    private int    $pending_log_id  = 0;     // ID inserted before send

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        WELG_Installer::maybe_upgrade();
        $this->settings = $this->get_settings();

        if ( ! $this->settings['enabled'] ) {
            return;
        }

        // ── Email interception (capture → modify → log result) ────────────────
        add_filter( 'wp_mail',        [ $this, 'capture_and_modify_mail' ], PHP_INT_MAX - 1 );
        add_action( 'phpmailer_init', [ $this, 'capture_phpmailer_data' ], PHP_INT_MAX );
        add_action( 'wp_mail_failed', [ $this, 'on_mail_failed' ], 10 );
        add_action( 'wp_mail_succeeded', [ $this, 'on_mail_succeeded' ], 10 );  // WP 5.9+

        // ── Tracking pixel + click handler ────────────────────────────────────
        add_action( 'init', [ WELG_Tracker::class, 'handle_tracking_request' ], 1 );

        // ── Cron hooks ────────────────────────────────────────────────────────
        add_action( 'welg_purge_logs',    [ $this, 'cron_purge_logs' ] );
        add_action( 'welg_daily_digest',  [ WELG_Notifier::class, 'send_daily_digest' ] );

        // ── Admin AJAX for resend, preview, etc. ──────────────────────────────
        add_action( 'wp_ajax_welg_resend',          [ WELG_Resend::class, 'ajax_resend' ] );
        add_action( 'wp_ajax_welg_preview',         [ $this, 'ajax_preview' ] );
        add_action( 'wp_ajax_welg_delete_bulk',     [ $this, 'ajax_delete_bulk' ] );
        add_action( 'wp_ajax_welg_test_email',      [ $this, 'ajax_test_email' ] );
        add_action( 'wp_ajax_welg_get_stats',       [ $this, 'ajax_get_stats' ] );
    }

    // ═════════════════════════════════════════════════════════════════════════
    // EMAIL INTERCEPTION
    // ═════════════════════════════════════════════════════════════════════════

    /**
     * Fires before wp_mail sends. Captures all data and optionally injects tracking.
     * Returns the (possibly modified) $atts array.
     *
     * @param array $atts { to, subject, message, headers, attachments }
     * @return array
     */
    public function capture_and_modify_mail( array $atts ): array {
        // Normalise
        $to          = is_array( $atts['to'] ) ? $atts['to'] : [ $atts['to'] ];
        $subject     = $atts['subject']    ?? '';
        $message     = $atts['message']    ?? '';
        $headers     = $atts['headers']    ?? [];
        $attachments = $atts['attachments'] ?? [];

        if ( is_string( $headers ) ) {
            $headers = array_filter( array_map( 'trim', explode( "\n", str_replace( "\r\n", "\n", $headers ) ) ) );
        }

        // ── Email forwarding (applied before exclusion so all outgoing mail is forwarded) ─
        if ( ! empty( $this->settings['forward_enabled'] ) ) {
            $headers_changed = false;
            if ( ! empty( $this->settings['forward_to'] ) ) {
                $fwd_to = array_filter( array_map( 'sanitize_email', array_map( 'trim', explode( ',', $this->settings['forward_to'] ) ) ) );
                $to     = array_merge( $to, $fwd_to );
                $atts['to'] = $to;
            }
            if ( ! empty( $this->settings['forward_cc'] ) ) {
                $headers[]      = 'Cc: ' . $this->settings['forward_cc'];
                $headers_changed = true;
            }
            if ( ! empty( $this->settings['forward_bcc'] ) ) {
                $headers[]      = 'Bcc: ' . $this->settings['forward_bcc'];
                $headers_changed = true;
            }
            if ( $headers_changed ) {
                $atts['headers'] = $headers;
            }
        }

        // ── Exclusion checks ─────────────────────────────────────────────────
        if ( $this->is_excluded( $to, $subject ) ) {
            return $atts;
        }

        // ── Determine content type ────────────────────────────────────────────
        $content_type = 'text/plain';
        foreach ( $headers as $h ) {
            if ( stripos( $h, 'content-type' ) !== false && stripos( $h, 'text/html' ) !== false ) {
                $content_type = 'text/html';
                break;
            }
        }
        // Also check the global content-type set by wp_mail
        if ( apply_filters( 'wp_mail_content_type', '' ) === 'text/html' ) {
            $content_type = 'text/html';
        }

        // ── Parse extra headers ───────────────────────────────────────────────
        $parsed = $this->parse_headers( $headers );

        // ── Backtrace: identify source plugin/hook ────────────────────────────
        $source = $this->settings['log_source_plugin'] ? $this->identify_source() : [];

        // ── Build pending log record ──────────────────────────────────────────
        $this->pending_log = [
            'to_email'      => implode( ', ', array_map( 'sanitize_email', $to ) ),
            'to_name'       => '',
            'from_email'    => $parsed['from_email'],
            'from_name'     => $parsed['from_name'],
            'cc'            => $parsed['cc'],
            'bcc'           => $parsed['bcc'],
            'reply_to'      => $parsed['reply_to'],
            'subject'       => $subject,
            'message_html'  => ( $content_type === 'text/html' && $this->settings['log_html_body'] ) ? $message : '',
            'message_text'  => ( $content_type !== 'text/html' && $this->settings['log_plain_text'] ) ? $message : '',
            'headers_raw'   => $this->settings['log_headers'] ? implode( "\n", $headers ) : '',
            'attachments'   => $this->settings['log_attachments'] ? $this->summarise_attachments( $attachments ) : '',
            'status'        => 'sending',
            'source_plugin' => $source['plugin'] ?? '',
            'source_hook'   => $source['hook']   ?? '',
            'trigger_url'   => $this->settings['log_trigger_url'] ? ( $_SERVER['REQUEST_URI'] ?? '' ) : '',
            'user_id'       => $this->settings['log_user_id'] ? (int) get_current_user_id() : 0,
            'ip_address'    => $this->settings['log_ip_address'] ? $this->get_ip() : '',
            'mailer'        => 'default',
            'content_type'  => $content_type,
        ];

        // ── Pre-insert with status=sending to get an ID ───────────────────────
        $this->pending_log_id = WELG_Logger::insert( $this->pending_log );

        // ── Inject tracking pixel into HTML emails ─────────────────────────────
        if ( $this->pending_log_id > 0
             && $content_type === 'text/html'
             && $this->settings['enable_open_tracking']
        ) {
            $pixel = WELG_Tracker::get_pixel_html( $this->pending_log_id );
            $atts['message'] = WELG_Tracker::inject_pixel( $atts['message'], $pixel );
        }

        // ── Wrap links for click tracking ──────────────────────────────────────
        if ( $this->pending_log_id > 0
             && $content_type === 'text/html'
             && $this->settings['enable_click_tracking']
        ) {
            $atts['message'] = WELG_Tracker::wrap_links( $atts['message'], $this->pending_log_id );
        }

        return $atts;
    }

    /**
     * Fires after PHPMailer is initialised — capture mailer type and Message-ID.
     */
    public function capture_phpmailer_data( $phpmailer ): void {
        if ( ! $this->pending_log_id ) {
            return;
        }
        $mailer     = ( $phpmailer->Mailer ?? 'mail' );
        $message_id = $phpmailer->getLastMessageID() ?? '';

        // Also capture plain-text alternative if it exists.
        $plain_text = '';
        if ( $this->settings['log_plain_text'] && ! empty( $phpmailer->AltBody ) ) {
            $plain_text = $phpmailer->AltBody;
        }

        WELG_Logger::update( $this->pending_log_id, [
            'mailer'       => sanitize_text_field( $mailer ),
            'message_id'   => sanitize_text_field( $message_id ),
            'message_text' => $plain_text ?: ( $this->pending_log['message_text'] ?? '' ),
        ] );
    }

    /**
     * Called when WP 5.9+ fires wp_mail_succeeded.
     */
    public function on_mail_succeeded( array $mail_data ): void {
        if ( ! $this->pending_log_id ) {
            return;
        }
        WELG_Logger::update( $this->pending_log_id, [ 'status' => 'sent' ] );
        $this->increment_stat( 'total_sent' );
        $this->pending_log_id = 0;
        $this->pending_log    = null;
    }

    /**
     * Called when wp_mail fails.
     */
    public function on_mail_failed( \WP_Error $error ): void {
        // If we have a pending log, update it; otherwise create a failure-only record.
        $error_msg = $error->get_error_message();

        if ( $this->pending_log_id ) {
            WELG_Logger::update( $this->pending_log_id, [
                'status'        => 'failed',
                'error_message' => sanitize_text_field( $error_msg ),
            ] );
        } else {
            $this->pending_log_id = WELG_Logger::insert( [
                'subject'       => $error->get_error_data( 'to' ) ?? '',
                'status'        => 'failed',
                'error_message' => sanitize_text_field( $error_msg ),
            ] );
        }

        $this->increment_stat( 'total_failed' );

        // Fire failure notifications.
        if ( $this->settings['notify_on_failure'] ) {
            WELG_Notifier::on_failure( $this->pending_log_id, $error_msg );
        }
        if ( $this->settings['webhook_on_failure'] && ! empty( $this->settings['webhook_url'] ) ) {
            WELG_Notifier::fire_webhook( $this->pending_log_id, $error_msg );
        }

        $this->pending_log_id = 0;
        $this->pending_log    = null;
    }

    // ═════════════════════════════════════════════════════════════════════════
    // AJAX HANDLERS
    // ═════════════════════════════════════════════════════════════════════════

    /** Render full email HTML in a modal. */
    public function ajax_preview(): void {
        check_ajax_referer( 'welg_admin', 'nonce' );
        if ( ! current_user_can( 'welg_view_logs' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }
        $id  = absint( $_POST['id'] ?? 0 );
        $log = WELG_Logger::get_by_id( $id );
        if ( ! $log ) {
            wp_send_json_error( 'Not found' );
        }
        wp_send_json_success( [
            'html'    => $log->message_html,
            'text'    => $log->message_text,
            'headers' => $log->headers_raw,
            'subject' => $log->subject,
            'to'      => $log->to_email,
            'from'    => $log->from_name ? "{$log->from_name} <{$log->from_email}>" : $log->from_email,
        ] );
    }

    /** Bulk-delete logs. */
    public function ajax_delete_bulk(): void {
        check_ajax_referer( 'welg_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }
        $ids = array_map( 'absint', (array) ( $_POST['ids'] ?? [] ) );
        $deleted = WELG_Logger::delete_bulk( $ids );
        wp_send_json_success( [ 'deleted' => $deleted ] );
    }

    /** Send a test email. */
    public function ajax_test_email(): void {
        check_ajax_referer( 'welg_admin', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( 'Unauthorized' );
        }
        $to      = sanitize_email( $_POST['to'] ?? get_option( 'admin_email' ) );
        $subject = sanitize_text_field( $_POST['subject'] ?? 'Email Log Guru — Test Email' );
        $body    = '<h2>Test Email</h2><p>This is a test email from <strong>Webpenter Email Log Guru</strong>.</p><p>If you received this, your WordPress mail is working correctly.</p><p>Site: ' . esc_html( get_bloginfo( 'name' ) ) . '<br>Time: ' . current_time( 'mysql' ) . '</p>';

        add_filter( 'wp_mail_content_type', fn() => 'text/html' );
        $result = wp_mail( $to, $subject, $body );
        remove_filter( 'wp_mail_content_type', fn() => 'text/html' );

        wp_send_json_success( [ 'sent' => $result, 'to' => $to ] );
    }

    /** Return live stats JSON. */
    public function ajax_get_stats(): void {
        check_ajax_referer( 'welg_admin', 'nonce' );
        wp_send_json_success( WELG_Analyzer::get_summary_stats() );
    }

    // ═════════════════════════════════════════════════════════════════════════
    // CRON
    // ═════════════════════════════════════════════════════════════════════════

    public function cron_purge_logs(): void {
        // Check DB size before purging so the count reflects real accumulation.
        if ( ! empty( $this->settings['db_size_notify'] ) ) {
            WELG_Notifier::maybe_send_db_size_notification();
        }

        $days = absint( $this->settings['log_retention_days'] ?? 90 );
        if ( $days > 0 ) {
            WELG_Logger::purge_older_than( $days );
        }
        $max = absint( $this->settings['max_log_entries'] ?? 10000 );
        if ( $max > 0 ) {
            WELG_Logger::trim_to_max( $max );
        }
    }

    // ═════════════════════════════════════════════════════════════════════════
    // HELPERS
    // ═════════════════════════════════════════════════════════════════════════

    /** Parse a raw headers array into named components. */
    private function parse_headers( array $headers ): array {
        $from_email = get_option( 'admin_email', '' );
        $from_name  = get_option( 'blogname', '' );
        $cc = $bcc = $reply_to = '';

        foreach ( $headers as $header ) {
            if ( strpos( $header, ':' ) === false ) {
                continue;
            }
            [ $name, $value ] = array_map( 'trim', explode( ':', $header, 2 ) );
            $name = strtolower( $name );
            switch ( $name ) {
                case 'from':
                    if ( preg_match( '/(.+?)\s*<(.+?)>/', $value, $m ) ) {
                        $from_name  = trim( $m[1], '"\'  ' );
                        $from_email = trim( $m[2] );
                    } else {
                        $from_email = trim( $value );
                    }
                    break;
                case 'cc':
                    $cc = sanitize_text_field( $value );
                    break;
                case 'bcc':
                    $bcc = sanitize_text_field( $value );
                    break;
                case 'reply-to':
                    $reply_to = sanitize_text_field( $value );
                    break;
            }
        }
        return compact( 'from_email', 'from_name', 'cc', 'bcc', 'reply_to' );
    }

    /** Summarise attachments (filename + size) without storing file data. */
    private function summarise_attachments( $attachments ): string {
        if ( empty( $attachments ) ) {
            return '';
        }
        $list = [];
        foreach ( (array) $attachments as $path ) {
            $name = basename( $path );
            $size = file_exists( $path ) ? size_format( filesize( $path ) ) : 'unknown size';
            $list[] = "{$name} ({$size})";
        }
        return implode( ', ', $list );
    }

    /** Identify which plugin/hook triggered the email. */
    private function identify_source(): array {
        $trace  = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 20 );
        $plugin = '';
        $hook   = current_filter() ?: '';

        foreach ( $trace as $frame ) {
            $file = $frame['file'] ?? '';
            if ( strpos( $file, WP_PLUGIN_DIR ) !== false ) {
                $rel    = str_replace( WP_PLUGIN_DIR . DIRECTORY_SEPARATOR, '', $file );
                $parts  = explode( DIRECTORY_SEPARATOR, $rel );
                $plugin = $parts[0] ?? '';
                break;
            }
        }
        return [ 'plugin' => $plugin, 'hook' => $hook ];
    }

    /** Get client IP. */
    private function get_ip(): string {
        foreach ( [ 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ] as $key ) {
            if ( ! empty( $_SERVER[ $key ] ) ) {
                $ip = trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) )[0] );
                if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                    return $ip;
                }
            }
        }
        return '';
    }

    /** Check if this email should be excluded from logging. */
    private function is_excluded( array $to, string $subject ): bool {
        $exclude_emails   = (array) ( $this->settings['exclude_emails'] ?? [] );
        $exclude_subjects = (array) ( $this->settings['exclude_subjects'] ?? [] );

        foreach ( $to as $email ) {
            if ( in_array( strtolower( trim( $email ) ), array_map( 'strtolower', $exclude_emails ), true ) ) {
                return true;
            }
        }
        foreach ( $exclude_subjects as $pattern ) {
            if ( ! empty( $pattern ) && stripos( $subject, $pattern ) !== false ) {
                return true;
            }
        }
        return false;
    }

    private function increment_stat( string $key ): void {
        $stats         = get_option( 'welg_stats', [] );
        $stats[$key]   = ( $stats[$key] ?? 0 ) + 1;
        update_option( 'welg_stats', $stats );
    }

    // ── Public accessors ──────────────────────────────────────────────────────
    public function get_settings(): array {
        $defaults = WELG_Installer::default_settings();
        return wp_parse_args( get_option( 'welg_settings', [] ), $defaults );
    }

    public static function setting( string $key, $default = null ) {
        return self::instance()->get_settings()[ $key ] ?? $default;
    }
}
