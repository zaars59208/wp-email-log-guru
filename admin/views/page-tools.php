<?php
defined( 'ABSPATH' ) || exit;

$stats    = WELG_Analyzer::get_summary_stats();
$db_sizes = WELG_Analyzer::get_db_sizes();
global $wpdb;
$log_count   = WELG_Logger::count();
$event_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}welg_tracking_events" );
?>
<div class="wrap welg-wrap">
    <h1 class="welg-page-title">
        <span class="dashicons dashicons-admin-tools"></span>
        <?php esc_html_e( 'Tools & Utilities', 'welg' ); ?>
    </h1>

    <div class="welg-grid-2">

        <!-- Test email -->
        <div class="welg-card">
            <h2><?php esc_html_e( 'Send Test Email', 'welg' ); ?></h2>
            <p class="description"><?php esc_html_e( 'Send a test HTML email to verify your WordPress mail is working correctly. The email will also be logged.', 'welg' ); ?></p>
            <table class="form-table">
                <tr>
                    <th><label for="welg-test-to"><?php esc_html_e( 'Send To', 'welg' ); ?></label></th>
                    <td><input type="email" id="welg-test-to" value="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" class="regular-text" /></td>
                </tr>
                <tr>
                    <th><label for="welg-test-subject"><?php esc_html_e( 'Subject', 'welg' ); ?></label></th>
                    <td><input type="text" id="welg-test-subject" value="<?php echo esc_attr__( 'Email Log Guru — Test Email', 'welg' ); ?>" class="regular-text" /></td>
                </tr>
            </table>
            <button id="welg-send-test" class="button button-primary">
                <span class="dashicons dashicons-email-alt" style="vertical-align:middle;"></span>
                <?php esc_html_e( 'Send Test Email', 'welg' ); ?>
            </button>
            <div id="welg-test-result" class="welg-tool-result" style="display:none;margin-top:12px;"></div>
        </div>

        <!-- DB Stats -->
        <div class="welg-card">
            <h2><?php esc_html_e( 'Database Status', 'welg' ); ?></h2>
            <table class="welg-info-table">
                <tr><td><?php esc_html_e( 'Total Log Entries', 'welg' ); ?></td><td><strong><?php echo number_format_i18n( $log_count ); ?></strong></td></tr>
                <tr><td><?php esc_html_e( 'Tracking Events', 'welg' ); ?></td><td><strong><?php echo number_format_i18n( $event_count ); ?></strong></td></tr>
                <tr><td><?php esc_html_e( 'Log Table Size', 'welg' ); ?></td><td><strong><?php echo esc_html( ( $db_sizes[ $wpdb->prefix . 'welg_logs' ] ?? 0 ) . ' MB' ); ?></strong></td></tr>
                <tr><td><?php esc_html_e( 'Events Table Size', 'welg' ); ?></td><td><strong><?php echo esc_html( ( $db_sizes[ $wpdb->prefix . 'welg_tracking_events' ] ?? 0 ) . ' MB' ); ?></strong></td></tr>
                <tr><td><?php esc_html_e( 'DB Version', 'welg' ); ?></td><td><code><?php echo esc_html( get_option( 'welg_db_version', '—' ) ); ?></code></td></tr>
                <tr><td><?php esc_html_e( 'Plugin Version', 'welg' ); ?></td><td><code><?php echo esc_html( WELG_VERSION ); ?></code></td></tr>
            </table>
        </div>

        <!-- Export all -->
        <div class="welg-card">
            <h2><?php esc_html_e( 'Export All Logs', 'welg' ); ?></h2>
            <p class="description"><?php esc_html_e( 'Download all logged emails in your preferred format.', 'welg' ); ?></p>
            <div style="display:flex;gap:10px;margin-top:12px;">
                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=welg_export_csv' ), 'welg_export_csv' ) ); ?>" class="button button-primary">
                    &#8659; <?php esc_html_e( 'Export CSV', 'welg' ); ?>
                </a>
                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=welg_export_json' ), 'welg_export_json' ) ); ?>" class="button">
                    &#8659; <?php esc_html_e( 'Export JSON', 'welg' ); ?>
                </a>
            </div>
        </div>

        <!-- Danger zone -->
        <div class="welg-card welg-card-danger">
            <h2><?php esc_html_e( 'Danger Zone', 'welg' ); ?></h2>
            <p class="description" style="color:#d63638;"><?php esc_html_e( 'These actions are irreversible. Use with caution.', 'welg' ); ?></p>
            <div style="display:flex;flex-direction:column;gap:10px;margin-top:12px;">
                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=welg_purge_logs' ), 'welg_purge_logs' ) ); ?>"
                   class="button button-link-delete welg-confirm-purge" style="align-self:start;">
                    <?php esc_html_e( 'Purge ALL Email Logs', 'welg' ); ?>
                </a>
                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=welg_purge_failed' ), 'welg_purge_failed' ) ); ?>"
                   class="button button-link-delete welg-confirm-purge-failed" style="align-self:start;">
                    <?php esc_html_e( 'Delete All Failed Emails', 'welg' ); ?>
                </a>
            </div>
        </div>

    </div>

    <!-- System Info -->
    <div class="welg-card">
        <h2><?php esc_html_e( 'System Information', 'welg' ); ?></h2>
        <table class="welg-info-table widefat">
            <?php
            $sysinfo = [
                'WordPress Version'    => get_bloginfo( 'version' ),
                'PHP Version'          => PHP_VERSION,
                'MySQL Version'        => $wpdb->db_version(),
                'WP Mail From'         => get_option( 'admin_email' ),
                'WP-Cron Enabled'      => defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON ? 'No' : 'Yes',
                'Next Purge Cron'      => wp_next_scheduled( 'welg_purge_logs' ) ? date_i18n( 'Y-m-d H:i', wp_next_scheduled( 'welg_purge_logs' ) ) : '—',
                'Next Digest Cron'     => wp_next_scheduled( 'welg_daily_digest' ) ? date_i18n( 'Y-m-d H:i', wp_next_scheduled( 'welg_daily_digest' ) ) : '—',
                'PHP mail() Available' => function_exists( 'mail' ) ? 'Yes' : 'No',
                'checkdnsrr Available' => function_exists( 'checkdnsrr' ) ? 'Yes' : 'No',
            ];
            foreach ( $sysinfo as $key => $val ) :
            ?>
                <tr>
                    <td style="width:220px;font-weight:600;"><?php echo esc_html( $key ); ?></td>
                    <td><code><?php echo esc_html( $val ); ?></code></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>
