<?php
defined( 'ABSPATH' ) || exit;

/**
 * Statistics and analytics calculations.
 */
class WELG_Analyzer {

    /** Full summary stats for dashboard. */
    public static function get_summary_stats(): array {
        global $wpdb;
        $t = $wpdb->prefix . 'welg_logs';

        $all_time   = get_option( 'welg_stats', [] );
        $today      = date( 'Y-m-d' );
        $yesterday  = date( 'Y-m-d', strtotime( '-1 day' ) );
        $week_start = date( 'Y-m-d', strtotime( '-6 days' ) );
        $month_start = date( 'Y-m-d', strtotime( '-29 days' ) );

        $today_sent   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE DATE(timestamp)=%s AND status='sent'", $today ) );
        $today_failed = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE DATE(timestamp)=%s AND status='failed'", $today ) );
        $today_opens  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(open_count) FROM {$t} WHERE DATE(timestamp)=%s", $today ) );
        $today_clicks = (int) $wpdb->get_var( $wpdb->prepare( "SELECT SUM(click_count) FROM {$t} WHERE DATE(timestamp)=%s", $today ) );

        $week_sent   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE DATE(timestamp)>=%s AND status='sent'", $week_start ) );
        $week_failed = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE DATE(timestamp)>=%s AND status='failed'", $week_start ) );

        $month_sent    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE DATE(timestamp)>=%s AND status='sent'", $month_start ) );
        $month_failed  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE DATE(timestamp)>=%s AND status='failed'", $month_start ) );

        $total_in_db   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t}" );
        $failed_in_db  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE status='failed'" );
        $total_opens   = (int) $wpdb->get_var( "SELECT SUM(open_count) FROM {$t}" );
        $total_clicks  = (int) $wpdb->get_var( "SELECT SUM(click_count) FROM {$t}" );

        $open_rate = $total_in_db > 0 ? round( ( $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE open_count > 0" ) / $total_in_db ) * 100, 1 ) : 0;
        $click_rate = $total_in_db > 0 ? round( ( $wpdb->get_var( "SELECT COUNT(*) FROM {$t} WHERE click_count > 0" ) / $total_in_db ) * 100, 1 ) : 0;

        return [
            'total_sent'    => $all_time['total_sent']   ?? 0,
            'total_failed'  => $all_time['total_failed'] ?? 0,
            'total_resent'  => $all_time['total_resent'] ?? 0,
            'total_opens'   => $all_time['total_opens']  ?? 0,
            'total_clicks'  => $all_time['total_clicks'] ?? 0,
            'today_sent'    => $today_sent,
            'today_failed'  => $today_failed,
            'today_opens'   => $today_opens,
            'today_clicks'  => $today_clicks,
            'week_sent'     => $week_sent,
            'week_failed'   => $week_failed,
            'month_sent'    => $month_sent,
            'month_failed'  => $month_failed,
            'in_db'         => $total_in_db,
            'failed_in_db'  => $failed_in_db,
            'db_opens'      => $total_opens,
            'db_clicks'     => $total_clicks,
            'open_rate'     => $open_rate,
            'click_rate'    => $click_rate,
            'failure_rate'  => $total_in_db > 0 ? round( ( $failed_in_db / $total_in_db ) * 100, 1 ) : 0,
        ];
    }

    /** 7 or 30-day chart data. */
    public static function get_chart_data( int $days = 7 ): array {
        global $wpdb;
        $t      = $wpdb->prefix . 'welg_logs';
        $labels = [];
        $sent   = [];
        $failed = [];
        $opens  = [];

        for ( $i = $days - 1; $i >= 0; $i-- ) {
            $date     = date( 'Y-m-d', strtotime( "-{$i} days" ) );
            $labels[] = date( $days > 7 ? 'M j' : 'D M j', strtotime( $date ) );
            $sent[]   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE log_date=%s AND status='sent'", $date ) );
            $failed[] = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$t} WHERE log_date=%s AND status='failed'", $date ) );
            $opens[]  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(open_count),0) FROM {$t} WHERE log_date=%s", $date ) );
        }
        return compact( 'labels', 'sent', 'failed', 'opens' );
    }

    /** Top 10 recipients by email count. */
    public static function get_top_recipients( int $limit = 10 ): array {
        global $wpdb;
        return (array) $wpdb->get_results( $wpdb->prepare(
            "SELECT to_email, COUNT(*) as cnt FROM {$wpdb->prefix}welg_logs GROUP BY to_email ORDER BY cnt DESC LIMIT %d",
            $limit
        ) );
    }

    /** Top 10 subjects. */
    public static function get_top_subjects( int $limit = 10 ): array {
        global $wpdb;
        return (array) $wpdb->get_results( $wpdb->prepare(
            "SELECT subject, COUNT(*) as cnt FROM {$wpdb->prefix}welg_logs GROUP BY subject ORDER BY cnt DESC LIMIT %d",
            $limit
        ) );
    }

    /** Per-plugin breakdown. */
    public static function get_plugin_breakdown(): array {
        global $wpdb;
        return (array) $wpdb->get_results(
            "SELECT source_plugin, status, COUNT(*) as cnt
             FROM {$wpdb->prefix}welg_logs
             WHERE source_plugin != ''
             GROUP BY source_plugin, status
             ORDER BY cnt DESC"
        );
    }

    /** Emails by hour-of-day for heatmap. */
    public static function get_hourly_distribution(): array {
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT HOUR(timestamp) as hour, COUNT(*) as cnt
             FROM {$wpdb->prefix}welg_logs
             GROUP BY HOUR(timestamp)
             ORDER BY hour"
        );
        $dist = array_fill( 0, 24, 0 );
        foreach ( $rows as $r ) {
            $dist[ (int) $r->hour ] = (int) $r->cnt;
        }
        return $dist;
    }

    /** DB table sizes. */
    public static function get_db_sizes(): array {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare(
            "SELECT table_name, ROUND((data_length + index_length)/1024/1024, 2) AS size_mb
             FROM information_schema.TABLES
             WHERE table_schema = %s
               AND table_name IN (%s, %s)",
            DB_NAME,
            $wpdb->prefix . 'welg_logs',
            $wpdb->prefix . 'welg_tracking_events'
        ) );
        $result = [];
        foreach ( $rows as $r ) {
            $result[ $r->table_name ] = (float) $r->size_mb;
        }
        return $result;
    }
}
