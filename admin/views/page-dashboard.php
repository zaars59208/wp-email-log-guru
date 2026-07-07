<?php
defined( 'ABSPATH' ) || exit;

$stats      = WELG_Analyzer::get_summary_stats();
$chart7     = WELG_Analyzer::get_chart_data( 7 );
$chart30    = WELG_Analyzer::get_chart_data( 30 );
$top_recip  = WELG_Analyzer::get_top_recipients( 8 );
$top_subj   = WELG_Analyzer::get_top_subjects( 8 );
$recent     = WELG_Logger::get_logs( [ 'limit' => 8, 'orderby' => 'timestamp', 'order' => 'DESC' ] );
$is_enabled = WELG_Core::setting( 'enabled', true );
?>
<div class="wrap welg-wrap">
    <h1 class="welg-page-title">
        <span class="dashicons dashicons-email-alt"></span>
        <?php esc_html_e( 'Email Log Guru — Dashboard', 'welg' ); ?>
        <span class="welg-badge <?php echo $is_enabled ? 'active' : 'inactive'; ?>">
            <?php echo $is_enabled ? esc_html__( 'Logging Active', 'welg' ) : esc_html__( 'Logging Disabled', 'welg' ); ?>
        </span>
    </h1>

    <?php if ( ! $is_enabled ) : ?>
        <div class="notice notice-warning"><p>
            <?php printf( esc_html__( 'Email logging is disabled. %s', 'welg' ),
                '<a href="' . esc_url( admin_url( 'admin.php?page=welg-settings' ) ) . '">' . esc_html__( 'Enable it here', 'welg' ) . '</a>'
            ); ?>
        </p></div>
    <?php endif; ?>

    <!-- KPI Cards -->
    <div class="welg-kpi-grid">
        <?php
        $kpis = [
            [ 'label' => __( 'Sent Today', 'welg' ),    'value' => $stats['today_sent'],   'icon' => 'dashicons-yes-alt',             'color' => 'green'  ],
            [ 'label' => __( 'Failed Today', 'welg' ),  'value' => $stats['today_failed'], 'icon' => 'dashicons-dismiss',             'color' => 'red'    ],
            [ 'label' => __( 'This Week', 'welg' ),     'value' => $stats['week_sent'],    'icon' => 'dashicons-calendar-alt',        'color' => 'blue'   ],
            [ 'label' => __( 'Opens (DB)', 'welg' ),    'value' => $stats['db_opens'],     'icon' => 'dashicons-visibility',          'color' => 'purple' ],
            [ 'label' => __( 'Clicks (DB)', 'welg' ),   'value' => $stats['db_clicks'],    'icon' => 'dashicons-admin-links',         'color' => 'orange' ],
            [ 'label' => __( 'Open Rate', 'welg' ),     'value' => $stats['open_rate'] . '%', 'icon' => 'dashicons-chart-bar',       'color' => 'teal'   ],
            [ 'label' => __( 'Failure Rate', 'welg' ),  'value' => $stats['failure_rate'] . '%', 'icon' => 'dashicons-warning',      'color' => 'amber'  ],
            [ 'label' => __( 'Total in DB', 'welg' ),   'value' => number_format_i18n( $stats['in_db'] ), 'icon' => 'dashicons-database', 'color' => 'slate' ],
        ];
        foreach ( $kpis as $k ) :
        ?>
            <div class="welg-kpi-card welg-color-<?php echo esc_attr( $k['color'] ); ?>">
                <span class="welg-kpi-icon dashicons <?php echo esc_attr( $k['icon'] ); ?>"></span>
                <div>
                    <div class="welg-kpi-value"><?php echo esc_html( $k['value'] ); ?></div>
                    <div class="welg-kpi-label"><?php echo esc_html( $k['label'] ); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Charts row -->
    <div class="welg-grid-2-1">
        <div class="welg-card">
            <div class="welg-card-header">
                <h2><?php esc_html_e( 'Email Activity', 'welg' ); ?></h2>
                <div class="welg-chart-tabs">
                    <button class="welg-chart-tab active" data-period="7"><?php esc_html_e( '7 Days', 'welg' ); ?></button>
                    <button class="welg-chart-tab" data-period="30"><?php esc_html_e( '30 Days', 'welg' ); ?></button>
                </div>
            </div>
            <canvas id="welg-main-chart" height="110"></canvas>
        </div>

        <div class="welg-card">
            <h2><?php esc_html_e( 'Top Recipients', 'welg' ); ?></h2>
            <?php if ( $top_recip ) : ?>
                <ul class="welg-top-list">
                    <?php foreach ( $top_recip as $r ) : ?>
                        <li>
                            <span class="welg-top-label" title="<?php echo esc_attr( $r->to_email ); ?>">
                                <?php echo esc_html( $r->to_email ); ?>
                            </span>
                            <span class="welg-top-count"><?php echo number_format_i18n( $r->cnt ); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else : ?>
                <p class="welg-empty"><?php esc_html_e( 'No data yet.', 'welg' ); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent logs + Top Subjects -->
    <div class="welg-grid-2-1">
        <div class="welg-card">
            <div class="welg-card-header">
                <h2><?php esc_html_e( 'Recent Emails', 'welg' ); ?></h2>
                <a href="<?php echo esc_url( admin_url( 'admin.php?page=welg-logs' ) ); ?>" class="welg-view-all"><?php esc_html_e( 'View All', 'welg' ); ?></a>
            </div>
            <?php if ( $recent ) : ?>
                <table class="widefat welg-table welg-table-compact">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Date', 'welg' ); ?></th>
                            <th><?php esc_html_e( 'To', 'welg' ); ?></th>
                            <th><?php esc_html_e( 'Subject', 'welg' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'welg' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $recent as $log ) : ?>
                            <tr>
                                <td><?php echo esc_html( date_i18n( 'M j H:i', strtotime( $log->timestamp ) ) ); ?></td>
                                <td class="welg-truncate" title="<?php echo esc_attr( $log->to_email ); ?>">
                                    <?php echo esc_html( $log->to_email ); ?>
                                </td>
                                <td class="welg-truncate" title="<?php echo esc_attr( $log->subject ); ?>">
                                    <a href="#" class="welg-open-preview" data-id="<?php echo (int) $log->id; ?>">
                                        <?php echo esc_html( $log->subject ?: __( '(no subject)', 'welg' ) ); ?>
                                    </a>
                                </td>
                                <td><span class="welg-status welg-status-<?php echo esc_attr( $log->status ); ?>"><?php echo esc_html( ucfirst( $log->status ) ); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p class="welg-empty"><?php esc_html_e( 'No emails logged yet.', 'welg' ); ?></p>
            <?php endif; ?>
        </div>

        <div class="welg-card">
            <h2><?php esc_html_e( 'Popular Subjects', 'welg' ); ?></h2>
            <?php if ( $top_subj ) : ?>
                <ul class="welg-top-list">
                    <?php foreach ( $top_subj as $s ) : ?>
                        <li>
                            <span class="welg-top-label" title="<?php echo esc_attr( $s->subject ); ?>">
                                <?php echo esc_html( $s->subject ?: __( '(no subject)', 'welg' ) ); ?>
                            </span>
                            <span class="welg-top-count"><?php echo number_format_i18n( $s->cnt ); ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else : ?>
                <p class="welg-empty"><?php esc_html_e( 'No data yet.', 'welg' ); ?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick actions -->
    <div class="welg-quick-actions">
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=welg-logs' ) ); ?>" class="button button-primary"><?php esc_html_e( 'View All Logs', 'welg' ); ?></a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=welg-analytics' ) ); ?>" class="button"><?php esc_html_e( 'Analytics', 'welg' ); ?></a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=welg-tools' ) ); ?>" class="button"><?php esc_html_e( 'Tools & Test', 'welg' ); ?></a>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=welg-settings' ) ); ?>" class="button"><?php esc_html_e( 'Settings', 'welg' ); ?></a>
    </div>
</div>

<script>
(function () {
    var data7  = <?php echo wp_json_encode( $chart7 ); ?>;
    var data30 = <?php echo wp_json_encode( $chart30 ); ?>;

    function makeChart(data) {
        var ctx = document.getElementById('welg-main-chart');
        if (window._welgChart) window._welgChart.destroy();
        window._welgChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.labels,
                datasets: [
                    { label: '<?php echo esc_js( __( 'Sent', 'welg' ) ); ?>', data: data.sent, borderColor: '#2271b1', backgroundColor: 'rgba(34,113,177,.1)', tension: .3, fill: true },
                    { label: '<?php echo esc_js( __( 'Failed', 'welg' ) ); ?>', data: data.failed, borderColor: '#d63638', backgroundColor: 'rgba(214,54,56,.08)', tension: .3, fill: true },
                    { label: '<?php echo esc_js( __( 'Opens', 'welg' ) ); ?>', data: data.opens, borderColor: '#00a32a', backgroundColor: 'rgba(0,163,42,.08)', tension: .3, fill: false, borderDash: [4,3] },
                ]
            },
            options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { y: { beginAtZero: true } } }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        makeChart(data7);
        document.querySelectorAll('.welg-chart-tab').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.welg-chart-tab').forEach(function(b){ b.classList.remove('active'); });
                this.classList.add('active');
                makeChart(this.dataset.period === '30' ? data30 : data7);
            });
        });
    });
}());
</script>

<!-- Email Preview Modal -->
<?php require WELG_PATH . 'admin/views/modal-preview.php'; ?>
