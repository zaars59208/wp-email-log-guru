<?php
defined( 'ABSPATH' ) || exit;

/**
 * Export email logs as CSV or JSON.
 */
class WELG_Export {

    /** Stream a CSV file to the browser. */
    public static function csv( array $filter_args = [] ): void {
        $logs = WELG_Logger::get_logs( array_merge( $filter_args, [ 'limit' => 50000, 'offset' => 0 ] ) );

        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="welg-email-log-' . date( 'Y-m-d' ) . '.csv"' );
        header( 'Pragma: no-cache' );
        header( 'Expires: 0' );

        $out = fopen( 'php://output', 'w' );
        // UTF-8 BOM for Excel compatibility.
        fputs( $out, "\xEF\xBB\xBF" );

        fputcsv( $out, [
            'ID', 'Date', 'To', 'From', 'CC', 'BCC', 'Reply-To',
            'Subject', 'Status', 'Content Type', 'Opens', 'Clicks',
            'Resent', 'Mailer', 'Source Plugin', 'Source Hook',
            'User ID', 'IP Address', 'Error', 'Message ID',
        ] );

        foreach ( $logs as $log ) {
            fputcsv( $out, [
                $log->id,
                $log->timestamp,
                $log->to_email,
                $log->from_name ? "{$log->from_name} <{$log->from_email}>" : $log->from_email,
                $log->cc,
                $log->bcc,
                $log->reply_to,
                $log->subject,
                $log->status,
                $log->content_type,
                $log->open_count,
                $log->click_count,
                $log->resend_count,
                $log->mailer,
                $log->source_plugin,
                $log->source_hook,
                $log->user_id,
                $log->ip_address,
                $log->error_message,
                $log->message_id,
            ] );
        }
        fclose( $out );
        exit;
    }

    /** Stream a JSON file to the browser. */
    public static function json( array $filter_args = [] ): void {
        $logs = WELG_Logger::get_logs( array_merge( $filter_args, [ 'limit' => 50000, 'offset' => 0 ] ) );

        header( 'Content-Type: application/json; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="welg-email-log-' . date( 'Y-m-d' ) . '.json"' );
        header( 'Pragma: no-cache' );

        // phpcs:ignore WordPress.Security.EscapeOutput
        echo wp_json_encode( $logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE );
        exit;
    }

    /** Export a single email's full data as a .eml-style text file. */
    public static function single_eml( int $id ): void {
        $log = WELG_Logger::get_by_id( $id );
        if ( ! $log ) {
            wp_die( 'Log not found.' );
        }

        header( 'Content-Type: message/rfc822' );
        header( 'Content-Disposition: attachment; filename="email-' . $id . '.eml"' );
        header( 'Pragma: no-cache' );

        $from     = $log->from_name ? "{$log->from_name} <{$log->from_email}>" : $log->from_email;
        $date_str = date( 'r', strtotime( $log->timestamp ) );

        echo "From: {$from}\r\n";
        echo "To: {$log->to_email}\r\n";
        if ( $log->cc )       { echo "Cc: {$log->cc}\r\n"; }
        if ( $log->bcc )      { echo "Bcc: {$log->bcc}\r\n"; }
        if ( $log->reply_to ) { echo "Reply-To: {$log->reply_to}\r\n"; }
        echo "Subject: {$log->subject}\r\n";
        echo "Date: {$date_str}\r\n";
        if ( $log->message_id ) { echo "Message-ID: {$log->message_id}\r\n"; }
        echo "MIME-Version: 1.0\r\n";

        if ( $log->content_type === 'text/html' ) {
            echo "Content-Type: text/html; charset=UTF-8\r\n\r\n";
            echo $log->message_html;
        } else {
            echo "Content-Type: text/plain; charset=UTF-8\r\n\r\n";
            echo $log->message_text;
        }
        exit;
    }
}
