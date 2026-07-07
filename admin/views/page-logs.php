<?php
defined( 'ABSPATH' ) || exit;

$s          = WELG_Core::instance()->get_settings();
$per_page   = absint( $s['items_per_page'] ?? 25 );
$paged      = max( 1, absint( $_GET['paged'] ?? 1 ) );
$offset     = ( $paged - 1 ) * $per_page;
$status     = sanitize_key( $_GET['status'] ?? '' );
$search     = sanitize_text_field( wp_unslash( $_GET['s'] ?? '' ) );
$date_from  = sanitize_text_field( $_GET['date_from'] ?? '' );
$date_to    = sanitize_text_field( $_GET['date_to'] ?? '' );
$plugin_f   = sanitize_text_field( $_GET['plugin'] ?? '' );
$orderby    = sanitize_key( $_GET['orderby'] ?? 'timestamp' );
$order      = strtoupper( sanitize_key( $_GET['order'] ?? 'DESC' ) ) === 'ASC' ? 'ASC' : 'DESC';

$args  = compact( 'status', 'search', 'orderby', 'order', 'per_page', 'plugin' );
$args['limit']   = $per_page;
$args['offset']  = $offset;
$args['from']    = $date_from;
$args['to_date'] = $date_to;
$args['plugin']  = $plugin_f;

$logs  = WELG_Logger::get_logs( $args );
$total = WELG_Logger::count( $args );
$pages = (int) ceil( $total / $per_page );

// Status filter counts
global $wpdb;
$t           = $wpdb->prefix . 'welg_logs';
$count_all   = WELG_Logger::count();
$count_sent  = WELG_Logger::count( [ 'status' => 'sent' ] );
$count_fail  = WELG_Logger::count( [ 'status' => 'failed' ] );
?>
<div class="wrap welg-wrap">
    <h1 class="welg-page-title">
        <span class="dashicons dashicons-email-alt"></span>
        <?php esc_html_e( 'Email Logs', 'welg' ); ?>
        <span class="welg-count-chip"><?php echo number_format_i18n( $total ); ?></span>
    </h1>

    <?php foreach ( [ 'deleted' => __( 'Entry deleted.', 'welg' ), 'purged' => __( 'All logs purged.', 'welg' ), 'purged_failed' => __( 'All failed logs deleted.', 'welg' ) ] as $k => $msg ) :
        if ( isset( $_GET[ $k ] ) ) : ?>
            <div class="notice notice-success is-dismissible"><p><?php echo esc_html( $msg ); ?></p></div>
    <?php endif; endforeach; ?>

    <!-- Status tabs -->
    <div class="welg-status-tabs">
        <?php
        $statuses = [
            ''       => sprintf( __( 'All (%s)', 'welg' ), number_format_i18n( $count_all ) ),
            'sent'   => sprintf( __( 'Sent (%s)', 'welg' ), number_format_i18n( $count_sent ) ),
            'failed' => sprintf( __( 'Failed (%s)', 'welg' ), number_format_i18n( $count_fail ) ),
        ];
        foreach ( $statuses as $val => $label ) :
            $active = ( $status === $val );
        ?>
            <a href="<?php echo esc_url( add_query_arg( array_merge( $_GET, [ 'status' => $val, 'paged' => 1 ] ), admin_url( 'admin.php?page=welg-logs' ) ) ); ?>"
               class="welg-status-tab <?php echo $active ? 'active' : ''; ?>">
                <?php echo esc_html( $label ); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Toolbar -->
    <div class="welg-toolbar">
        <form method="get" class="welg-filter-form" id="welg-filter-form">
            <input type="hidden" name="page" value="welg-logs" />
            <input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>" />
            <input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search to, subject, from…', 'welg' ); ?>" class="welg-search-input" />
            <input type="date" name="date_from" value="<?php echo esc_attr( $date_from ); ?>" title="<?php esc_attr_e( 'Date From', 'welg' ); ?>" />
            <input type="date" name="date_to" value="<?php echo esc_attr( $date_to ); ?>" title="<?php esc_attr_e( 'Date To', 'welg' ); ?>" />
            <?php submit_button( __( 'Filter', 'welg' ), 'secondary', '', false ); ?>
            <?php if ( $search || $date_from || $date_to ) : ?>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=welg-logs' ) ); ?>" class="button"><?php esc_html_e( 'Clear', 'welg' ); ?></a>
            <?php endif; ?>
        </form>

        <div class="welg-toolbar-actions">
            <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'action' => 'welg_export_csv', 'status' => $status, 's' => $search, 'date_from' => $date_from, 'date_to' => $date_to ], admin_url( 'admin-post.php' ) ), 'welg_export_csv' ) ); ?>" class="button">
                &#8659; <?php esc_html_e( 'CSV', 'welg' ); ?>
            </a>
            <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'action' => 'welg_export_json', 'status' => $status ], admin_url( 'admin-post.php' ) ), 'welg_export_json' ) ); ?>" class="button">
                &#8659; <?php esc_html_e( 'JSON', 'welg' ); ?>
            </a>
            <?php if ( $status === 'failed' ) : ?>
                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=welg_purge_failed' ), 'welg_purge_failed' ) ); ?>" class="button button-link-delete welg-confirm-purge-failed">
                    <?php esc_html_e( 'Delete All Failed', 'welg' ); ?>
                </a>
            <?php endif; ?>
            <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=welg_purge_logs' ), 'welg_purge_logs' ) ); ?>" class="button button-link-delete welg-confirm-purge">
                <?php esc_html_e( 'Purge All', 'welg' ); ?>
            </a>
        </div>
    </div>

    <!-- Bulk action bar -->
    <form id="welg-bulk-form">
        <div class="welg-bulk-bar">
            <input type="checkbox" id="welg-check-all" title="<?php esc_attr_e( 'Select all', 'welg' ); ?>" />
            <select id="welg-bulk-action">
                <option value=""><?php esc_html_e( 'Bulk Actions', 'welg' ); ?></option>
                <option value="delete"><?php esc_html_e( 'Delete Selected', 'welg' ); ?></option>
            </select>
            <button type="button" id="welg-bulk-apply" class="button"><?php esc_html_e( 'Apply', 'welg' ); ?></button>
            <span class="welg-bulk-info" id="welg-selected-count"></span>
        </div>

        <?php if ( $logs ) : ?>
            <table class="widefat welg-table welg-logs-table">
                <thead>
                    <tr>
                        <th class="welg-cb-col"><span class="screen-reader-text"><?php esc_html_e( 'Select', 'welg' ); ?></span></th>
                        <th><?php echo esc_html( $orderby === 'timestamp' ? '▼ ' : '' ); ?><a href="<?php echo esc_url( add_query_arg( [ 'orderby' => 'timestamp', 'order' => 'DESC', 'paged' => 1 ], '' ) ); ?>"><?php esc_html_e( 'Date', 'welg' ); ?></a></th>
                        <th><?php esc_html_e( 'To', 'welg' ); ?></th>
                        <th><?php esc_html_e( 'From', 'welg' ); ?></th>
                        <th><?php esc_html_e( 'Subject', 'welg' ); ?></th>
                        <th><?php esc_html_e( 'Status', 'welg' ); ?></th>
                        <th><?php esc_html_e( 'Opens', 'welg' ); ?></th>
                        <th><?php esc_html_e( 'Clicks', 'welg' ); ?></th>
                        <th><?php esc_html_e( 'Plugin', 'welg' ); ?></th>
                        <th><?php esc_html_e( 'Actions', 'welg' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $logs as $log ) : ?>
                        <tr class="welg-row welg-row-<?php echo esc_attr( $log->status ); ?>">
                            <td><input type="checkbox" class="welg-row-cb" value="<?php echo (int) $log->id; ?>" /></td>
                            <td class="welg-date-col" title="<?php echo esc_attr( $log->timestamp ); ?>">
                                <?php echo esc_html( date_i18n( 'M j, Y H:i', strtotime( $log->timestamp ) ) ); ?>
                            </td>
                            <td class="welg-truncate" title="<?php echo esc_attr( $log->to_email ); ?>"><?php echo esc_html( $log->to_email ); ?></td>
                            <td class="welg-truncate" title="<?php echo esc_attr( $log->from_email ); ?>"><?php echo esc_html( $log->from_name ?: $log->from_email ); ?></td>
                            <td class="welg-subject-col">
                                <a href="#" class="welg-open-preview" data-id="<?php echo (int) $log->id; ?>">
                                    <?php echo esc_html( $log->subject ?: __( '(no subject)', 'welg' ) ); ?>
                                </a>
                            </td>
                            <td>
                                <span class="welg-status welg-status-<?php echo esc_attr( $log->status ); ?>">
                                    <?php echo esc_html( ucfirst( $log->status ) ); ?>
                                </span>
                                <?php if ( $log->status === 'failed' && $log->error_message ) : ?>
                                    <span class="welg-error-tip" title="<?php echo esc_attr( $log->error_message ); ?>">&#9432;</span>
                                <?php endif; ?>
                            </td>
                            <td class="welg-number-col">
                                <?php if ( $log->open_count > 0 ) : ?>
                                    <span class="welg-open-chip" title="<?php printf( esc_attr__( 'Last opened: %s', 'welg' ), esc_attr( $log->last_opened_at ) ); ?>">
                                        &#128065; <?php echo (int) $log->open_count; ?>
                                    </span>
                                <?php else : ?>
                                    <span class="welg-dim">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="welg-number-col">
                                <?php echo $log->click_count > 0 ? '<span class="welg-click-chip">&#128309; ' . (int) $log->click_count . '</span>' : '<span class="welg-dim">—</span>'; ?>
                            </td>
                            <td class="welg-truncate">
                                <?php echo esc_html( $log->source_plugin ?: '—' ); ?>
                            </td>
                            <td class="welg-actions-col">
                                <button class="welg-btn-icon welg-open-preview" data-id="<?php echo (int) $log->id; ?>" title="<?php esc_attr_e( 'Preview & Resend', 'welg' ); ?>">
                                    <span class="dashicons dashicons-visibility"></span>
                                </button>
                                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=welg_export_eml&id=' . $log->id ), 'welg_export_eml' ) ); ?>"
                                   class="welg-btn-icon" title="<?php esc_attr_e( 'Download .eml', 'welg' ); ?>">
                                    <span class="dashicons dashicons-download"></span>
                                </a>
                                <a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=welg_delete_log&id=' . $log->id ), 'welg_delete_log' ) ); ?>"
                                   class="welg-btn-icon welg-btn-danger welg-confirm-delete" title="<?php esc_attr_e( 'Delete', 'welg' ); ?>">
                                    <span class="dashicons dashicons-trash"></span>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Pagination -->
            <?php if ( $pages > 1 ) : ?>
                <div class="welg-pagination tablenav-pages">
                    <?php
                    echo paginate_links( [
                        'base'    => add_query_arg( 'paged', '%#%' ),
                        'format'  => '',
                        'current' => $paged,
                        'total'   => $pages,
                        'type'    => 'list',
                    ] );
                    ?>
                    <span class="welg-total-info">
                        <?php printf( esc_html__( 'Showing %1$d–%2$d of %3$d', 'welg' ), $offset + 1, min( $offset + $per_page, $total ), $total ); ?>
                    </span>
                </div>
            <?php endif; ?>
        <?php else : ?>
            <div class="welg-empty-state">
                <span class="dashicons dashicons-email-alt"></span>
                <h3><?php esc_html_e( 'No emails found.', 'welg' ); ?></h3>
                <p><?php esc_html_e( 'Outgoing emails will appear here as they are sent.', 'welg' ); ?></p>
            </div>
        <?php endif; ?>
    </form>
</div>

<?php require WELG_PATH . 'admin/views/modal-preview.php'; ?>
