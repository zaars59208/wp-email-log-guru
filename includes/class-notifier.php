<?php
defined( 'ABSPATH' ) || exit;

/**
 * Admin failure alerts, daily digest emails, and webhooks.
 */
class WELG_Notifier {

    // ── Failure notification ───────────────────────────────────────────────────
    public static function on_failure( int $log_id, string $error_msg ): void {
        $threshold  = absint( WELG_Core::setting( 'notify_failure_threshold', 3 ) );
        $window     = absint( WELG_Core::setting( 'notify_failure_window', 60 ) );
        $cache_key  = 'welg_fail_count_' . date( 'YmdH' );

        $count = (int) get_transient( $cache_key );
        $count++;
        set_transient( $cache_key, $count, $window * MINUTE_IN_SECONDS );

        if ( $count >= $threshold ) {
            $sent_key = 'welg_fail_notified_' . date( 'YmdH' );
            if ( get_transient( $sent_key ) ) {
                return;
            }
            set_transient( $sent_key, 1, $window * MINUTE_IN_SECONDS );
            self::send_failure_email( $log_id, $error_msg, $count );
        }
    }

    private static function send_failure_email( int $log_id, string $error_msg, int $count ): void {
        $to      = WELG_Core::setting( 'notify_email', get_option( 'admin_email' ) );
        $log     = WELG_Logger::get_by_id( $log_id );
        $subject = sprintf( __( '[%s] Email Sending Failure Alert', 'welg' ), get_bloginfo( 'name' ) );

        ob_start(); ?>
        <div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;">
            <h2 style="color:#dc3545;">⚠️ Email Failure Alert</h2>
            <p>WordPress failed to send <strong><?php echo (int) $count; ?></strong> email(s) in the last hour on <strong><?php echo esc_html( get_bloginfo( 'name' ) ); ?></strong>.</p>
            <table style="width:100%;border-collapse:collapse;">
                <tr><td style="padding:8px;border:1px solid #ddd;font-weight:bold;">Last Failed Log ID</td><td style="padding:8px;border:1px solid #ddd;"><?php echo (int) $log_id; ?></td></tr>
                <tr><td style="padding:8px;border:1px solid #ddd;font-weight:bold;">Subject</td><td style="padding:8px;border:1px solid #ddd;"><?php echo esc_html( $log ? $log->subject : '—' ); ?></td></tr>
                <tr><td style="padding:8px;border:1px solid #ddd;font-weight:bold;">Recipient</td><td style="padding:8px;border:1px solid #ddd;"><?php echo esc_html( $log ? $log->to_email : '—' ); ?></td></tr>
                <tr><td style="padding:8px;border:1px solid #ddd;font-weight:bold;">Error</td><td style="padding:8px;border:1px solid #ddd;color:#dc3545;"><?php echo esc_html( $error_msg ); ?></td></tr>
                <tr><td style="padding:8px;border:1px solid #ddd;font-weight:bold;">Time</td><td style="padding:8px;border:1px solid #ddd;"><?php echo current_time( 'mysql' ); ?></td></tr>
            </table>
            <p style="margin-top:20px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=welg-logs&status=failed' ) ); ?>" style="background:#dc3545;color:#fff;padding:10px 20px;text-decoration:none;border-radius:4px;">View Failed Emails</a>
            </p>
        </div>
        <?php
        $body = ob_get_clean();
        wp_mail( $to, $subject, $body, [ 'Content-Type: text/html; charset=UTF-8' ] );
    }

    // ── Daily Digest ───────────────────────────────────────────────────────────
    public static function send_daily_digest(): void {
        if ( ! WELG_Core::setting( 'send_daily_digest', false ) ) {
            return;
        }
        $to      = WELG_Core::setting( 'digest_email', get_option( 'admin_email' ) );
        $stats   = WELG_Analyzer::get_summary_stats();
        $subject = sprintf( __( '[%s] Daily Email Log Digest', 'welg' ), get_bloginfo( 'name' ) );

        ob_start(); ?>
        <div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;">
            <h2 style="color:#0073aa;">📊 Daily Email Log Digest</h2>
            <p><?php echo esc_html( get_bloginfo( 'name' ) ); ?> — <?php echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( 'yesterday' ) ) ); ?></p>
            <table style="width:100%;border-collapse:collapse;">
                <tr style="background:#f8f9fa;"><th style="padding:10px;text-align:left;border:1px solid #ddd;">Metric</th><th style="padding:10px;text-align:right;border:1px solid #ddd;">Count</th></tr>
                <tr><td style="padding:8px;border:1px solid #ddd;">Emails Sent (today)</td><td style="padding:8px;border:1px solid #ddd;text-align:right;"><?php echo number_format_i18n( $stats['today_sent'] ?? 0 ); ?></td></tr>
                <tr><td style="padding:8px;border:1px solid #ddd;">Emails Failed (today)</td><td style="padding:8px;border:1px solid #ddd;text-align:right;color:#dc3545;"><?php echo number_format_i18n( $stats['today_failed'] ?? 0 ); ?></td></tr>
                <tr><td style="padding:8px;border:1px solid #ddd;">Total Opens (today)</td><td style="padding:8px;border:1px solid #ddd;text-align:right;"><?php echo number_format_i18n( $stats['today_opens'] ?? 0 ); ?></td></tr>
                <tr><td style="padding:8px;border:1px solid #ddd;">Total Clicks (today)</td><td style="padding:8px;border:1px solid #ddd;text-align:right;"><?php echo number_format_i18n( $stats['today_clicks'] ?? 0 ); ?></td></tr>
                <tr style="background:#f8f9fa;font-weight:bold;"><td style="padding:8px;border:1px solid #ddd;">All-Time Total Sent</td><td style="padding:8px;border:1px solid #ddd;text-align:right;"><?php echo number_format_i18n( $stats['total_sent'] ?? 0 ); ?></td></tr>
            </table>
            <p style="margin-top:20px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=welg-dashboard' ) ); ?>" style="background:#0073aa;color:#fff;padding:10px 20px;text-decoration:none;border-radius:4px;">View Full Dashboard</a>
            </p>
        </div>
        <?php
        $body = ob_get_clean();
        wp_mail( $to, $subject, $body, [ 'Content-Type: text/html; charset=UTF-8' ] );
    }

    // ── DB Size Notification ───────────────────────────────────────────────────
    public static function maybe_send_db_size_notification(): void {
        $threshold = absint( WELG_Core::setting( 'db_size_notify_threshold', 100 ) );

        global $wpdb;
        $count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}welg_logs" );

        if ( $count < $threshold ) {
            return;
        }

        // Send at most once until the user purges logs (transient cleared on purge).
        if ( get_transient( 'welg_db_size_notified' ) ) {
            return;
        }
        set_transient( 'welg_db_size_notified', 1, DAY_IN_SECONDS * 30 );

        $to      = WELG_Core::setting( 'db_size_notify_email', '' ) ?: get_option( 'admin_email' );
        $subject = sprintf( __( '[%s] Email Log Size Alert', 'welg' ), get_bloginfo( 'name' ) );

        ob_start(); ?>
        <div style="font-family:Arial,sans-serif;max-width:600px;margin:0 auto;">
            <h2 style="color:#0073aa;">&#128203; Email Log Size Alert</h2>
            <p>The email log on <strong><?php echo esc_html( get_bloginfo( 'name' ) ); ?></strong> has reached
            <strong><?php echo number_format_i18n( $count ); ?></strong> entries, exceeding your configured
            threshold of <strong><?php echo number_format_i18n( $threshold ); ?></strong>.</p>
            <p>Consider reviewing your log retention settings to keep the database size manageable.
            This alert will not repeat until you purge logs.</p>
            <p style="margin-top:20px;">
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=welg-settings&tab=retention' ) ); ?>"
                   style="background:#0073aa;color:#fff;padding:10px 20px;text-decoration:none;border-radius:4px;">Manage Retention Settings</a>
                &nbsp;
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=welg-tools' ) ); ?>"
                   style="background:#6c757d;color:#fff;padding:10px 20px;text-decoration:none;border-radius:4px;">Purge Logs</a>
            </p>
        </div>
        <?php
        $body = ob_get_clean();
        wp_mail( $to, $subject, $body, [ 'Content-Type: text/html; charset=UTF-8' ] );
    }

    // ── Webhook ────────────────────────────────────────────────────────────────
    public static function fire_webhook( int $log_id, string $error_msg ): void {
        $url    = WELG_Core::setting( 'webhook_url', '' );
        $secret = WELG_Core::setting( 'webhook_secret', '' );
        if ( empty( $url ) ) {
            return;
        }

        $log     = WELG_Logger::get_by_id( $log_id );
        $payload = [
            'event'     => 'email_failed',
            'timestamp' => current_time( 'mysql' ),
            'site_url'  => get_site_url(),
            'log_id'    => $log_id,
            'to'        => $log ? $log->to_email : '',
            'subject'   => $log ? $log->subject : '',
            'error'     => $error_msg,
        ];

        $body    = wp_json_encode( $payload );
        $headers = [ 'Content-Type' => 'application/json' ];

        if ( $secret ) {
            $sig              = hash_hmac( 'sha256', $body, $secret );
            $headers['X-WELG-Signature'] = "sha256={$sig}";
        }

        wp_remote_post( $url, [
            'headers' => $headers,
            'body'    => $body,
            'timeout' => 10,
        ] );
    }
}
