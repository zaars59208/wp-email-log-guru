<?php
defined( 'ABSPATH' ) || exit;

$s   = WELG_Core::instance()->get_settings();
$tab = sanitize_key( $_GET['tab'] ?? 'general' );
$tabs = [
    'general'       => __( 'General', 'welg' ),
    'logging'       => __( 'Logging', 'welg' ),
    'tracking'      => __( 'Tracking', 'welg' ),
    'notifications' => __( 'Notifications', 'welg' ),
    'forwarding'    => __( 'Forwarding', 'welg' ),
    'exclusions'    => __( 'Exclusions', 'welg' ),
    'retention'     => __( 'Retention', 'welg' ),
    'advanced'      => __( 'Advanced', 'welg' ),
];
?>
<div class="wrap welg-wrap">
    <h1 class="welg-page-title">
        <span class="dashicons dashicons-admin-settings"></span>
        <?php esc_html_e( 'Email Log Guru — Settings', 'welg' ); ?>
    </h1>

    <?php if ( isset( $_GET['saved'] ) ) : ?>
        <div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'welg' ); ?></p></div>
    <?php endif; ?>

    <nav class="nav-tab-wrapper welg-tabs">
        <?php foreach ( $tabs as $key => $label ) : ?>
            <a href="<?php echo esc_url( add_query_arg( [ 'page' => 'welg-settings', 'tab' => $key ], admin_url( 'admin.php' ) ) ); ?>"
               class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>">
                <?php echo esc_html( $label ); ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="welg-settings-form">
        <?php wp_nonce_field( 'welg_save_settings' ); ?>
        <input type="hidden" name="action" value="welg_save_settings" />

        <?php if ( $tab === 'general' ) : ?>
        <div class="welg-card">
            <h2><?php esc_html_e( 'General', 'welg' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Enable Email Logging', 'welg' ); ?></th>
                    <td>
                        <label class="welg-toggle"><input type="checkbox" name="enabled" value="1" <?php checked( $s['enabled'] ); ?>><span class="welg-slider"></span></label>
                        <p class="description"><?php esc_html_e( 'Master switch for all email logging.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Emails per Page', 'welg' ); ?></th>
                    <td>
                        <input type="number" name="items_per_page" value="<?php echo absint( $s['items_per_page'] ); ?>" min="10" max="200" class="small-text" />
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Allowed Roles', 'welg' ); ?></th>
                    <td>
                        <?php
                        $allowed_roles = (array) ( $s['allowed_roles'] ?? [ 'administrator' ] );
                        foreach ( wp_roles()->get_names() as $role_slug => $role_name ) :
                        ?>
                            <label style="display:block;margin-bottom:5px;">
                                <input type="checkbox"
                                       name="allowed_roles[]"
                                       value="<?php echo esc_attr( $role_slug ); ?>"
                                       <?php checked( in_array( $role_slug, $allowed_roles, true ) ); ?>
                                       <?php disabled( $role_slug, 'administrator' ); ?>>
                                <?php echo esc_html( translate_user_role( $role_name ) ); ?>
                                <?php if ( $role_slug === 'administrator' ) : ?>
                                    <em style="color:#888;"><?php esc_html_e( '(always allowed)', 'welg' ); ?></em>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                        <p class="description"><?php esc_html_e( 'Roles that can view the Email Log Guru dashboard, logs, and analytics. Administrators always have access.', 'welg' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <?php elseif ( $tab === 'logging' ) : ?>
        <div class="welg-card">
            <h2><?php esc_html_e( 'What to Log', 'welg' ); ?></h2>
            <table class="form-table">
                <?php
                $toggles = [
                    'log_html_body'     => [ __( 'Log HTML Body', 'welg' ),         __( 'Store the full HTML message body.', 'welg' ) ],
                    'log_plain_text'    => [ __( 'Log Plain Text', 'welg' ),         __( 'Store plain-text body / AltBody.', 'welg' ) ],
                    'log_headers'       => [ __( 'Log Email Headers', 'welg' ),      __( 'Store raw email headers.', 'welg' ) ],
                    'log_attachments'   => [ __( 'Log Attachments', 'welg' ),        __( 'Record attachment filenames and sizes (files are not stored).', 'welg' ) ],
                    'log_user_id'       => [ __( 'Log Sender User ID', 'welg' ),     __( 'Record the WordPress user ID that triggered the email.', 'welg' ) ],
                    'log_ip_address'    => [ __( 'Log Sender IP', 'welg' ),          __( 'Record the IP address at the time of sending.', 'welg' ) ],
                    'log_source_plugin' => [ __( 'Log Source Plugin', 'welg' ),      __( 'Identify which plugin triggered the email via backtrace.', 'welg' ) ],
                    'log_trigger_url'   => [ __( 'Log Trigger URL', 'welg' ),        __( 'Record the page URL that triggered the email.', 'welg' ) ],
                ];
                foreach ( $toggles as $key => [$label, $desc] ) :
                ?>
                    <tr>
                        <th><?php echo esc_html( $label ); ?></th>
                        <td>
                            <label class="welg-toggle"><input type="checkbox" name="<?php echo esc_attr( $key ); ?>" value="1" <?php checked( $s[ $key ] ?? false ); ?>><span class="welg-slider"></span></label>
                            <p class="description"><?php echo esc_html( $desc ); ?></p>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <?php elseif ( $tab === 'tracking' ) : ?>
        <div class="welg-card">
            <h2><?php esc_html_e( 'Open & Click Tracking', 'welg' ); ?></h2>
            <div class="notice notice-info inline" style="margin:0 0 16px;"><p>
                <?php esc_html_e( 'Tracking works by injecting a 1×1 invisible pixel into HTML emails (opens) and rewriting links (clicks). Recipients may see a redirect URL for clicks.', 'welg' ); ?>
            </p></div>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Enable Open Tracking', 'welg' ); ?></th>
                    <td><label class="welg-toggle"><input type="checkbox" name="enable_open_tracking" value="1" <?php checked( $s['enable_open_tracking'] ); ?>><span class="welg-slider"></span></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Enable Click Tracking', 'welg' ); ?></th>
                    <td><label class="welg-toggle"><input type="checkbox" name="enable_click_tracking" value="1" <?php checked( $s['enable_click_tracking'] ); ?>><span class="welg-slider"></span></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Track HTML Emails Only', 'welg' ); ?></th>
                    <td>
                        <label class="welg-toggle"><input type="checkbox" name="track_only_html" value="1" <?php checked( $s['track_only_html'] ); ?>><span class="welg-slider"></span></label>
                        <p class="description"><?php esc_html_e( 'Recommended — plain-text emails cannot embed pixels.', 'welg' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <?php elseif ( $tab === 'notifications' ) : ?>
        <div class="welg-card">
            <h2><?php esc_html_e( 'Admin Notifications', 'welg' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Notify on Failure', 'welg' ); ?></th>
                    <td><label class="welg-toggle"><input type="checkbox" name="notify_on_failure" value="1" <?php checked( $s['notify_on_failure'] ); ?>><span class="welg-slider"></span></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Notification Email', 'welg' ); ?></th>
                    <td><input type="email" name="notify_email" value="<?php echo esc_attr( $s['notify_email'] ); ?>" class="regular-text" /></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Alert After N Failures', 'welg' ); ?></th>
                    <td>
                        <input type="number" name="notify_failure_threshold" value="<?php echo absint( $s['notify_failure_threshold'] ); ?>" min="1" max="50" class="small-text" />
                        <?php esc_html_e( 'failures within', 'welg' ); ?>
                        <input type="number" name="notify_failure_window" value="<?php echo absint( $s['notify_failure_window'] ); ?>" min="1" max="1440" class="small-text" />
                        <?php esc_html_e( 'minutes', 'welg' ); ?>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Daily Digest Email', 'welg' ); ?></th>
                    <td>
                        <label class="welg-toggle"><input type="checkbox" name="send_daily_digest" value="1" <?php checked( $s['send_daily_digest'] ); ?>><span class="welg-slider"></span></label>
                        <p class="description"><?php esc_html_e( 'Send a daily summary of email activity at 8:00 AM.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Digest Recipient', 'welg' ); ?></th>
                    <td><input type="email" name="digest_email" value="<?php echo esc_attr( $s['digest_email'] ); ?>" class="regular-text" /></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Webhook on Failure', 'welg' ); ?></th>
                    <td>
                        <label class="welg-toggle"><input type="checkbox" name="webhook_on_failure" value="1" <?php checked( $s['webhook_on_failure'] ); ?>><span class="welg-slider"></span></label>
                        <p class="description"><?php esc_html_e( 'POST a JSON payload to a URL when an email fails.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Webhook URL', 'welg' ); ?></th>
                    <td><input type="url" name="webhook_url" value="<?php echo esc_attr( $s['webhook_url'] ); ?>" class="regular-text" placeholder="https://hooks.example.com/email-fail" /></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Webhook Secret', 'welg' ); ?></th>
                    <td>
                        <input type="text" name="webhook_secret" value="<?php echo esc_attr( $s['webhook_secret'] ); ?>" class="regular-text" />
                        <p class="description"><?php esc_html_e( 'Used to sign the payload with HMAC-SHA256 in the X-WELG-Signature header.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Database Size Notification', 'welg' ); ?></th>
                    <td>
                        <label class="welg-toggle"><input type="checkbox" name="db_size_notify" value="1" <?php checked( $s['db_size_notify'] ); ?>><span class="welg-slider"></span></label>
                        <p class="description"><?php esc_html_e( 'Send an email when the total log count exceeds the threshold below.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'DB Alert Email', 'welg' ); ?></th>
                    <td>
                        <input type="email" name="db_size_notify_email" value="<?php echo esc_attr( $s['db_size_notify_email'] ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" />
                        <p class="description"><?php esc_html_e( 'Leave blank to use the site admin email.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Log Count Threshold', 'welg' ); ?></th>
                    <td>
                        <input type="number" name="db_size_notify_threshold" value="<?php echo absint( $s['db_size_notify_threshold'] ); ?>" min="1" class="small-text" />
                        <p class="description"><?php esc_html_e( 'Alert fires (once) when total log entries reach this number. Resets when you purge logs.', 'welg' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <?php elseif ( $tab === 'forwarding' ) : ?>
        <div class="welg-card">
            <h2><?php esc_html_e( 'Email Forwarding', 'welg' ); ?></h2>
            <p class="description"><?php esc_html_e( 'Automatically add extra recipients to every outgoing email sent through WordPress.', 'welg' ); ?></p>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Enable Forwarding', 'welg' ); ?></th>
                    <td>
                        <label class="welg-toggle"><input type="checkbox" name="forward_enabled" value="1" <?php checked( $s['forward_enabled'] ); ?>><span class="welg-slider"></span></label>
                        <p class="description"><?php esc_html_e( 'When enabled, the addresses below are injected into every outgoing email.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Forward To', 'welg' ); ?></th>
                    <td>
                        <input type="text" name="forward_to" value="<?php echo esc_attr( $s['forward_to'] ); ?>" class="large-text" placeholder="email@example.com, email2@example.com" />
                        <p class="description"><?php esc_html_e( 'Comma-separated addresses added as additional To recipients.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Forward CC', 'welg' ); ?></th>
                    <td>
                        <input type="text" name="forward_cc" value="<?php echo esc_attr( $s['forward_cc'] ); ?>" class="large-text" placeholder="cc@example.com" />
                        <p class="description"><?php esc_html_e( 'Comma-separated addresses added as CC recipients (visible to all recipients).', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Forward BCC', 'welg' ); ?></th>
                    <td>
                        <input type="text" name="forward_bcc" value="<?php echo esc_attr( $s['forward_bcc'] ); ?>" class="large-text" placeholder="bcc@example.com" />
                        <p class="description"><?php esc_html_e( 'Comma-separated addresses added as BCC recipients (hidden from other recipients).', 'welg' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <?php elseif ( $tab === 'exclusions' ) : ?>
        <div class="welg-card">
            <h2><?php esc_html_e( 'Exclusion Filters', 'welg' ); ?></h2>
            <p class="description"><?php esc_html_e( 'Emails matching any exclusion rule will not be logged.', 'welg' ); ?></p>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Exclude Email Addresses', 'welg' ); ?></th>
                    <td>
                        <textarea name="exclude_emails" rows="5" class="large-text code"><?php echo esc_textarea( implode( "\n", (array) $s['exclude_emails'] ) ); ?></textarea>
                        <p class="description"><?php esc_html_e( 'One email address per line. Emails sent to these addresses will not be logged.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Exclude by Subject (contains)', 'welg' ); ?></th>
                    <td>
                        <textarea name="exclude_subjects" rows="5" class="large-text code"><?php echo esc_textarea( implode( "\n", (array) $s['exclude_subjects'] ) ); ?></textarea>
                        <p class="description"><?php esc_html_e( 'One keyword per line. Emails whose subject contains any keyword will not be logged.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Exclude by Plugin (slug)', 'welg' ); ?></th>
                    <td>
                        <textarea name="exclude_plugins" rows="4" class="large-text code"><?php echo esc_textarea( implode( "\n", (array) $s['exclude_plugins'] ) ); ?></textarea>
                        <p class="description"><?php esc_html_e( 'One plugin folder name per line. e.g. "woocommerce". Requires source plugin logging enabled.', 'welg' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <?php elseif ( $tab === 'retention' ) : ?>
        <div class="welg-card">
            <h2><?php esc_html_e( 'Log Retention', 'welg' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Auto-Purge Old Logs', 'welg' ); ?></th>
                    <td><label class="welg-toggle"><input type="checkbox" name="auto_purge" value="1" <?php checked( $s['auto_purge'] ); ?>><span class="welg-slider"></span></label></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Keep Logs for (days)', 'welg' ); ?></th>
                    <td>
                        <input type="number" name="log_retention_days" value="<?php echo absint( $s['log_retention_days'] ); ?>" min="0" max="3650" class="small-text" />
                        <p class="description"><?php esc_html_e( 'Set to 0 to keep forever. Purge runs daily via WP-Cron.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Maximum Log Entries', 'welg' ); ?></th>
                    <td>
                        <input type="number" name="max_log_entries" value="<?php echo absint( $s['max_log_entries'] ); ?>" min="0" max="1000000" class="small-text" />
                        <p class="description"><?php esc_html_e( 'When limit is reached, the oldest logs are deleted. Set to 0 for unlimited.', 'welg' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <?php elseif ( $tab === 'advanced' ) : ?>
        <div class="welg-card">
            <h2><?php esc_html_e( 'Advanced', 'welg' ); ?></h2>
            <table class="form-table">
                <tr>
                    <th><?php esc_html_e( 'Enable Resend', 'welg' ); ?></th>
                    <td>
                        <label class="welg-toggle"><input type="checkbox" name="resend_enabled" value="1" <?php checked( $s['resend_enabled'] ); ?>><span class="welg-slider"></span></label>
                        <p class="description"><?php esc_html_e( 'Allow admins to resend any logged email from the logs page.', 'welg' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Log Resent Emails', 'welg' ); ?></th>
                    <td>
                        <label class="welg-toggle"><input type="checkbox" name="resend_log_entry" value="1" <?php checked( $s['resend_log_entry'] ); ?>><span class="welg-slider"></span></label>
                    </td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Delete All Data on Uninstall', 'welg' ); ?></th>
                    <td>
                        <label class="welg-toggle"><input type="checkbox" name="delete_data_on_uninstall" value="1" <?php checked( $s['delete_data_on_uninstall'] ); ?>><span class="welg-slider"></span></label>
                        <p class="description" style="color:#d63638;"><?php esc_html_e( 'WARNING: Enabling this will permanently delete all logs and settings when the plugin is deleted.', 'welg' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>
        <?php endif; ?>

        <?php submit_button( __( 'Save Settings', 'welg' ) ); ?>
    </form>
</div>
