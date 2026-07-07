<?php
defined( 'ABSPATH' ) || exit;

$stats    = WELG_Analyzer::get_summary_stats();
$chart30  = WELG_Analyzer::get_chart_data( 30 );
$hourly   = WELG_Analyzer::get_hourly_distribution();
$plugins  = WELG_Analyzer::get_plugin_breakdown();
$recip10  = WELG_Analyzer::get_top_recipients( 10 );
$subj10   = WELG_Analyzer::get_top_subjects( 10 );
$db_sizes = WELG_Analyzer::get_db_sizes();
global $wpdb;
?>
<div class="wrap welg-wrap">
    <h1 class="welg-page-title">
        <span class="dashicons dashicons-chart-bar"></span>
        <?php esc_html_e( 'Email Analytics', 'welg' ); ?>
    </h1>

    <!-- Summary row -->
    <div class="welg-analytics-summary">
        <?php
        $metrics = [
            [ __( 'Sent (30d)', 'welg' ),   $stats['month_sent']   ],
            [ __( 'Failed (30d)', 'welg' ),  $stats['month_failed'] ],
            [ __( 'Open Rate', 'welg' ),     $stats['open_rate']   . '%' ],
            [ __( 'Click Rate', 'welg' ),    $stats['click_rate']  . '%' ],
            [ __( 'Failure Rate', 'welg' ),  $stats['failure_rate']. '%' ],
            [ __( 'Total Resent', 'welg' ),  $stats['total_resent'] ],
        ];
        foreach ( $metrics as [$label, $val] ) :
        ?>
            <div class="welg-analytics-metric">
                <div class="welg-analytics-value"><?php echo esc_html( $val ); ?></div>
                <div class="welg-analytics-label"><?php echo esc_html( $label ); ?></div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- 30-day chart -->
    <div class="welg-card">
        <h2><?php esc_html_e( '30-Day Email Activity', 'welg' ); ?></h2>
        <canvas id="welg-chart-30" height="80"></canvas>
    </div>

    <!-- Hour heatmap -->
    <div class="welg-card">
        <h2><?php esc_html_e( 'Email Volume by Hour of Day', 'welg' ); ?></h2>
        <canvas id="welg-chart-hourly" height="60"></canvas>
    </div>

    <div class="welg-grid-2">
        <!-- Top recipients -->
        <div class="welg-card">
            <h2><?php esc_html_e( 'Top 10 Recipients', 'welg' ); ?></h2>
            <?php if ( $recip10 ) : ?>
                <table class="widefat welg-table">
                    <thead><tr><th><?php esc_html_e( 'Email', 'welg' ); ?></th><th><?php esc_html_e( 'Count', 'welg' ); ?></th></tr></thead>
                    <tbody>
                        <?php foreach ( $recip10 as $r ) : ?>
                            <tr>
                                <td><?php echo esc_html( $r->to_email ); ?></td>
                                <td><strong><?php echo number_format_i18n( $r->cnt ); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?><p class="welg-empty"><?php esc_html_e( 'No data.', 'welg' ); ?></p><?php endif; ?>
        </div>

        <!-- Top subjects -->
        <div class="welg-card">
            <h2><?php esc_html_e( 'Top 10 Subjects', 'welg' ); ?></h2>
            <?php if ( $subj10 ) : ?>
                <table class="widefat welg-table">
                    <thead><tr><th><?php esc_html_e( 'Subject', 'welg' ); ?></th><th><?php esc_html_e( 'Count', 'welg' ); ?></th></tr></thead>
                    <tbody>
                        <?php foreach ( $subj10 as $s ) : ?>
                            <tr>
                                <td><?php echo esc_html( $s->subject ?: __( '(no subject)', 'welg' ) ); ?></td>
                                <td><strong><?php echo number_format_i18n( $s->cnt ); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?><p class="welg-empty"><?php esc_html_e( 'No data.', 'welg' ); ?></p><?php endif; ?>
        </div>
    </div>

    <!-- Per-plugin breakdown -->
    <div class="welg-card">
        <h2><?php esc_html_e( 'Email Volume by Plugin', 'welg' ); ?></h2>
        <?php if ( $plugins ) :
            $plugin_grouped = [];
            foreach ( $plugins as $row ) {
                $plugin_grouped[ $row->source_plugin ][ $row->status ] = (int) $row->cnt;
            }
        ?>
            <table class="widefat welg-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'Plugin / Source', 'welg' ); ?></th>
                        <th><?php esc_html_e( 'Sent', 'welg' ); ?></th>
                        <th><?php esc_html_e( 'Failed', 'welg' ); ?></th>
                        <th><?php esc_html_e( 'Total', 'welg' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ( $plugin_grouped as $plugin => $counts ) :
                        $s_cnt = $counts['sent']   ?? 0;
                        $f_cnt = $counts['failed']  ?? 0;
                        $total = $s_cnt + $f_cnt;
                    ?>
                        <tr>
                            <td><code><?php echo esc_html( $plugin ?: '—' ); ?></code></td>
                            <td><?php echo number_format_i18n( $s_cnt ); ?></td>
                            <td><?php echo $f_cnt > 0 ? '<span style="color:#d63638;font-weight:600;">' . number_format_i18n( $f_cnt ) . '</span>' : '0'; ?></td>
                            <td><strong><?php echo number_format_i18n( $total ); ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else : ?><p class="welg-empty"><?php esc_html_e( 'No plugin data recorded yet.', 'welg' ); ?></p><?php endif; ?>
    </div>

    <!-- DB Info -->
    <div class="welg-card">
        <h2><?php esc_html_e( 'Database Storage', 'welg' ); ?></h2>
        <table class="welg-table widefat">
            <thead><tr><th><?php esc_html_e( 'Table', 'welg' ); ?></th><th><?php esc_html_e( 'Size (MB)', 'welg' ); ?></th><th><?php esc_html_e( 'Rows', 'welg' ); ?></th></tr></thead>
            <tbody>
                <?php
                $tables = [
                    $wpdb->prefix . 'welg_logs'            => WELG_Logger::count(),
                    $wpdb->prefix . 'welg_tracking_events' => (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}welg_tracking_events" ),
                ];
                foreach ( $tables as $tbl => $rows ) :
                    $size = $db_sizes[ $tbl ] ?? 0;
                ?>
                    <tr>
                        <td><code><?php echo esc_html( $tbl ); ?></code></td>
                        <td><?php echo esc_html( $size ); ?> MB</td>
                        <td><?php echo number_format_i18n( $rows ); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var d30 = <?php echo wp_json_encode( $chart30 ); ?>;
    new Chart(document.getElementById('welg-chart-30'), {
        type: 'bar',
        data: {
            labels: d30.labels,
            datasets: [
                { label: '<?php echo esc_js( __( 'Sent', 'welg' ) ); ?>', data: d30.sent, backgroundColor: 'rgba(34,113,177,.7)', borderRadius: 3 },
                { label: '<?php echo esc_js( __( 'Failed', 'welg' ) ); ?>', data: d30.failed, backgroundColor: 'rgba(214,54,56,.7)', borderRadius: 3 },
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'top' } }, scales: { x: { stacked: true }, y: { beginAtZero: true, stacked: true } } }
    });

    var hours = <?php echo wp_json_encode( array_keys( $hourly ) ); ?>;
    var hourVals = <?php echo wp_json_encode( array_values( $hourly ) ); ?>;
    new Chart(document.getElementById('welg-chart-hourly'), {
        type: 'bar',
        data: {
            labels: hours.map(function(h){ return h + ':00'; }),
            datasets: [{ label: '<?php echo esc_js( __( 'Emails', 'welg' ) ); ?>', data: hourVals, backgroundColor: 'rgba(0,163,42,.6)', borderRadius: 2 }]
        },
        options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
    });
});
</script>
