<?php
/**
 * Plugin Name:       Webpenter Email Log Guru
 * Plugin URI:        https://webpenter.com/plugins/email-log-guru
 * Description:       Premium full-featured email logger for WordPress. Logs every outgoing email with full details — HTML preview, open & click tracking, resend, export, SMTP test, failure alerts, and 30+ settings.
 * Version:           1.0.0
 * Author:            Webpenter
 * Author URI:        https://webpenter.com
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain:       welg
 * Domain Path:       /languages
 * Requires at least: 5.6
 * Requires PHP:      7.4
 */

defined( 'ABSPATH' ) || exit;

// ─── Constants ────────────────────────────────────────────────────────────────
define( 'WELG_VERSION',   '1.0.0' );
define( 'WELG_FILE',      __FILE__ );
define( 'WELG_PATH',      plugin_dir_path( __FILE__ ) );
define( 'WELG_URL',       plugin_dir_url( __FILE__ ) );
define( 'WELG_BASENAME',  plugin_basename( __FILE__ ) );

// ─── Autoloader ───────────────────────────────────────────────────────────────
spl_autoload_register( function ( string $class ): void {
    $map = [
        'WELG_Installer'  => WELG_PATH . 'includes/class-installer.php',
        'WELG_Core'       => WELG_PATH . 'includes/class-core.php',
        'WELG_Logger'     => WELG_PATH . 'includes/class-logger.php',
        'WELG_Tracker'    => WELG_PATH . 'includes/class-tracker.php',
        'WELG_Resend'     => WELG_PATH . 'includes/class-resend.php',
        'WELG_Export'     => WELG_PATH . 'includes/class-export.php',
        'WELG_Notifier'   => WELG_PATH . 'includes/class-notifier.php',
        'WELG_Analyzer'   => WELG_PATH . 'includes/class-analyzer.php',
        'WELG_Admin'      => WELG_PATH . 'admin/class-admin.php',
        'WELG_HireMe'     => WELG_PATH . 'includes/class-hire-me.php',
    ];
    if ( isset( $map[ $class ] ) && file_exists( $map[ $class ] ) ) {
        require_once $map[ $class ];
    }
} );

// ─── Activation / Deactivation ────────────────────────────────────────────────
register_activation_hook(   __FILE__, [ 'WELG_Installer', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'WELG_Installer', 'deactivate' ] );

// ─── Boot ─────────────────────────────────────────────────────────────────────
add_action( 'plugins_loaded', function (): void {
    load_plugin_textdomain( 'welg', false, dirname( WELG_BASENAME ) . '/languages' );
    WELG_Core::instance();
    if ( is_admin() ) {
        WELG_Admin::instance();
        WELG_HireMe::instance();
    }
} );
