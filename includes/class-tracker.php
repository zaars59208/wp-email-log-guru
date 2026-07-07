<?php
defined( 'ABSPATH' ) || exit;

/**
 * Open tracking (1×1 pixel) and click tracking (link wrapping).
 */
class WELG_Tracker {

    private const QUERY_OPEN  = 'welg_track_open';
    private const QUERY_CLICK = 'welg_track_click';

    // ── Handle GET request for tracking pixel or click redirect ───────────────
    public static function handle_tracking_request(): void {
        // Open pixel: /?welg_track_open=123&hash=abc
        if ( isset( $_GET[ self::QUERY_OPEN ] ) ) {
            $id   = absint( $_GET[ self::QUERY_OPEN ] );
            $hash = sanitize_text_field( wp_unslash( $_GET['hash'] ?? '' ) );

            if ( $id > 0 && hash_equals( self::open_hash( $id ), $hash ) ) {
                WELG_Logger::increment_open( $id );
                WELG_Logger::log_tracking_event( $id, 'open' );

                $stats             = get_option( 'welg_stats', [] );
                $stats['total_opens'] = ( $stats['total_opens'] ?? 0 ) + 1;
                update_option( 'welg_stats', $stats );
            }

            // Serve a 1×1 transparent GIF
            header( 'Content-Type: image/gif' );
            header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
            header( 'Pragma: no-cache' );
            header( 'Expires: Thu, 01 Jan 1970 00:00:00 GMT' );
            // phpcs:ignore WordPress.Security.EscapeOutput
            echo base64_decode( 'R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7' );
            exit;
        }

        // Click redirect: /?welg_track_click=123&hash=abc&url=https://...
        if ( isset( $_GET[ self::QUERY_CLICK ] ) ) {
            $id   = absint( $_GET[ self::QUERY_CLICK ] );
            $hash = sanitize_text_field( wp_unslash( $_GET['hash'] ?? '' ) );
            $url  = esc_url_raw( wp_unslash( $_GET['url'] ?? '' ) );

            if ( $id > 0 && ! empty( $url ) && hash_equals( self::click_hash( $id, $url ), $hash ) ) {
                WELG_Logger::increment_click( $id );
                WELG_Logger::log_tracking_event( $id, 'click', $url );

                $stats               = get_option( 'welg_stats', [] );
                $stats['total_clicks'] = ( $stats['total_clicks'] ?? 0 ) + 1;
                update_option( 'welg_stats', $stats );
            }

            if ( $url ) {
                wp_redirect( $url, 302 );
            } else {
                wp_redirect( home_url(), 302 );
            }
            exit;
        }
    }

    // ── Generate tracking pixel HTML ──────────────────────────────────────────
    public static function get_pixel_html( int $log_id ): string {
        $url = add_query_arg( [
            self::QUERY_OPEN => $log_id,
            'hash'           => self::open_hash( $log_id ),
        ], home_url( '/' ) );

        return '<img src="' . esc_url( $url ) . '" width="1" height="1" alt="" style="display:block;width:1px;height:1px;border:0;" />';
    }

    /** Inject the tracking pixel before </body> or at end of HTML. */
    public static function inject_pixel( string $html, string $pixel ): string {
        if ( stripos( $html, '</body>' ) !== false ) {
            return str_ireplace( '</body>', $pixel . '</body>', $html );
        }
        return $html . $pixel;
    }

    /** Wrap all <a href="…"> links in the HTML body with the click tracker. */
    public static function wrap_links( string $html, int $log_id ): string {
        return preg_replace_callback(
            '/<a([^>]*)\shref=["\']([^"\']+)["\']([^>]*)>/i',
            function ( array $m ) use ( $log_id ): string {
                $original_url = $m[2];

                // Don't wrap mailto:, tel:, anchors, or already-tracked URLs.
                if ( preg_match( '/^(mailto:|tel:|#|javascript:)/i', $original_url ) ) {
                    return $m[0];
                }
                if ( strpos( $original_url, self::QUERY_CLICK ) !== false ) {
                    return $m[0];
                }

                $tracked_url = add_query_arg( [
                    self::QUERY_CLICK => $log_id,
                    'hash'            => self::click_hash( $log_id, $original_url ),
                    'url'             => rawurlencode( $original_url ),
                ], home_url( '/' ) );

                return '<a' . $m[1] . ' href="' . esc_url( $tracked_url ) . '"' . $m[3] . '>';
            },
            $html
        ) ?? $html;
    }

    // ── HMAC hashes (prevent forged tracking hits) ────────────────────────────
    public static function open_hash( int $id ): string {
        return substr( hash_hmac( 'sha256', "open:{$id}", wp_salt( 'auth' ) ), 0, 16 );
    }

    public static function click_hash( int $id, string $url ): string {
        return substr( hash_hmac( 'sha256', "click:{$id}:{$url}", wp_salt( 'auth' ) ), 0, 16 );
    }
}
