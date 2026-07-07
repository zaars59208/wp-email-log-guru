<?php
defined( 'ABSPATH' ) || exit;

/**
 * Re-sends a logged email, optionally with modified fields.
 */
class WELG_Resend {

    /** AJAX handler — accepts POST { id, to, cc, bcc, subject, message } */
    public static function ajax_resend(): void {
        check_ajax_referer( 'welg_admin', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( __( 'Unauthorized.', 'welg' ) );
        }

        $id  = absint( $_POST['id'] ?? 0 );
        $log = WELG_Logger::get_by_id( $id );

        if ( ! $log ) {
            wp_send_json_error( __( 'Log entry not found.', 'welg' ) );
        }

        // Allow optional overrides from the modal form.
        $to      = sanitize_text_field( wp_unslash( $_POST['to']      ?? $log->to_email ) );
        $subject = sanitize_text_field( wp_unslash( $_POST['subject'] ?? $log->subject ) );
        $message = wp_kses_post( wp_unslash( $_POST['message'] ?? ( $log->message_html ?: $log->message_text ) ) );
        $cc      = sanitize_text_field( wp_unslash( $_POST['cc']  ?? $log->cc ) );
        $bcc     = sanitize_text_field( wp_unslash( $_POST['bcc'] ?? $log->bcc ) );

        $headers = [ "From: {$log->from_name} <{$log->from_email}>" ];
        if ( $cc )  { $headers[] = "Cc: {$cc}"; }
        if ( $bcc ) { $headers[] = "Bcc: {$bcc}"; }

        $is_html = ( $log->content_type === 'text/html' );
        if ( $is_html ) {
            $headers[] = 'Content-Type: text/html; charset=UTF-8';
        }

        $result = wp_mail( $to, $subject, $message, $headers );

        // Update log record.
        global $wpdb;
        $wpdb->query( $wpdb->prepare(
            "UPDATE {$wpdb->prefix}welg_logs SET resend_count = resend_count + 1, last_resent_at = NOW() WHERE id = %d",
            $id
        ) );

        $stats = get_option( 'welg_stats', [] );
        $stats['total_resent'] = ( $stats['total_resent'] ?? 0 ) + 1;
        update_option( 'welg_stats', $stats );

        if ( $result ) {
            wp_send_json_success( [ 'message' => sprintf( __( 'Email resent successfully to %s.', 'welg' ), $to ) ] );
        } else {
            wp_send_json_error( __( 'Failed to resend email. Check your SMTP configuration.', 'welg' ) );
        }
    }
}
