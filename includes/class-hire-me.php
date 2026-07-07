<?php
defined( 'ABSPATH' ) || exit;

/**
 * Freelancer "Available for Hire" advertisement.
 *
 * Placements:
 *   1. Dashboard widget
 *   2. Admin bar node
 *   3. Dismissible admin notice (per-user, resets every 7 days)
 *   4. Admin footer text
 *   5. Plugin row meta
 *   6. Plugin action links
 *
 * To update contact info, edit the constants below.
 */
class WELG_HireMe {

    private static ?self $instance = null;

    // ── Contact details — edit these ─────────────────────────────────────────
    private const NAME      = 'Webpenter';
    private const TAGLINE   = 'Custom WordPress Developer & Plugin Specialist';
    private const BIO       = 'I build fast, reliable WordPress plugins and themes. Available for freelance projects worldwide.';
    private const EMAIL     = 'hello@webpenter.com';
    private const WEBSITE   = 'https://webpenter.com';
    private const WHATSAPP  = '';   // e.g. '447700900123' (digits only, no +)
    private const UPWORK    = '';   // full profile URL
    private const FIVERR    = '';   // full profile URL
    private const LINKEDIN  = '';   // full profile URL
    private const SKILLS    = [ 'Custom Plugins', 'Theme Development', 'WooCommerce', 'API Integrations', 'Performance', 'Bug Fixes' ];
    private const SERVICES  = [ 'Plugin Development', 'Theme Customization', 'Site Migration', 'Speed Optimization' ];
    private const NOTICE_DAYS = 7;  // days before dismissed notice reappears

    // ─────────────────────────────────────────────────────────────────────────

    public static function instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
        add_action( 'wp_dashboard_setup',    [ $this, 'register_widget' ] );
        add_action( 'admin_bar_menu',        [ $this, 'admin_bar_node' ], 999 );
        add_action( 'admin_notices',         [ $this, 'admin_notice' ] );
        add_filter( 'admin_footer_text',     [ $this, 'footer_text' ] );
        add_filter( 'plugin_row_meta',       [ $this, 'row_meta' ], 10, 2 );
        add_filter( 'plugin_action_links_' . WELG_BASENAME, [ $this, 'action_links' ] );
        add_action( 'wp_ajax_welg_dismiss_hire_notice', [ $this, 'ajax_dismiss' ] );
    }

    // ══════════════════════════════════════════════════════════════════════════
    // ASSETS
    // ══════════════════════════════════════════════════════════════════════════

    public function enqueue(): void {
        wp_enqueue_style(
            'welg-hire-me',
            WELG_URL . 'admin/css/hire-me.css',
            [],
            WELG_VERSION
        );
        wp_enqueue_script(
            'welg-hire-me',
            WELG_URL . 'admin/js/hire-me.js',
            [ 'jquery' ],
            WELG_VERSION,
            true
        );
        wp_localize_script( 'welg-hire-me', 'whmData', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'welg_hire_notice' ),
        ] );
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PLACEMENT 1 — Dashboard Widget
    // ══════════════════════════════════════════════════════════════════════════

    public function register_widget(): void {
        wp_add_dashboard_widget(
            'welg_hire_me',
            '&#x1F4BC; ' . self::NAME . ' — Available for Hire',
            [ $this, 'render_widget' ]
        );
    }

    public function render_widget(): void {
        $initials = $this->initials( self::NAME );
        ?>
        <div class="whm-card">

            <div class="whm-col whm-col-left">
                <div class="whm-avatar"><?php echo esc_html( $initials ); ?></div>
                <h3 class="whm-name"><?php echo esc_html( self::NAME ); ?></h3>
                <span class="whm-badge">
                    <span class="whm-pulse"></span> Available Now
                </span>
                <p class="whm-tagline"><?php echo esc_html( self::TAGLINE ); ?></p>
                <p class="whm-bio"><?php echo esc_html( self::BIO ); ?></p>
            </div>

            <div class="whm-col whm-col-mid">
                <h4 class="whm-section-title">Skills</h4>
                <div class="whm-chips">
                    <?php foreach ( self::SKILLS as $skill ) : ?>
                        <span class="whm-chip"><?php echo esc_html( $skill ); ?></span>
                    <?php endforeach; ?>
                </div>
                <h4 class="whm-section-title">Services</h4>
                <ul class="whm-services">
                    <?php foreach ( self::SERVICES as $svc ) : ?>
                        <li><?php echo esc_html( $svc ); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>

            <div class="whm-col whm-col-right">
                <h4 class="whm-section-title">Get in Touch</h4>
                <?php $this->render_contact_buttons(); ?>
            </div>

        </div>
        <?php
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PLACEMENT 2 — Admin Bar Node
    // ══════════════════════════════════════════════════════════════════════════

    public function admin_bar_node( \WP_Admin_Bar $bar ): void {
        $bar->add_node( [
            'id'    => 'whm-hire',
            'title' => '<span class="whm-ab-dot"></span> Available for Hire',
            'href'  => admin_url( 'index.php#welg_hire_me' ),
            'meta'  => [ 'class' => 'whm-ab-node' ],
        ] );

        $bar->add_node( [
            'parent' => 'whm-hire',
            'id'     => 'whm-hire-email',
            'title'  => '&#x2709; Email Me',
            'href'   => 'mailto:' . self::EMAIL,
        ] );

        $bar->add_node( [
            'parent' => 'whm-hire',
            'id'     => 'whm-hire-web',
            'title'  => '&#x1F310; Website',
            'href'   => self::WEBSITE,
            'meta'   => [ 'target' => '_blank', 'rel' => 'noopener' ],
        ] );

        if ( self::WHATSAPP ) {
            $bar->add_node( [
                'parent' => 'whm-hire',
                'id'     => 'whm-hire-wa',
                'title'  => '&#x1F4AC; WhatsApp',
                'href'   => 'https://wa.me/' . ltrim( self::WHATSAPP, '+' ),
                'meta'   => [ 'target' => '_blank', 'rel' => 'noopener' ],
            ] );
        }

        $bar->add_node( [
            'parent' => 'whm-hire',
            'id'     => 'whm-hire-widget',
            'title'  => '&#x1F4CA; View Dashboard Widget &rarr;',
            'href'   => admin_url( 'index.php#welg_hire_me' ),
        ] );
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PLACEMENT 3 — Dismissible Admin Notice
    // ══════════════════════════════════════════════════════════════════════════

    public function admin_notice(): void {
        $user_id = get_current_user_id();
        $until   = (int) get_user_meta( $user_id, 'welg_hire_notice_dismissed_until', true );
        if ( $until > time() ) {
            return;
        }
        $initials = $this->initials( self::NAME );
        ?>
        <div class="whm-notice" id="whm-notice">
            <div class="whm-notice-avatar"><?php echo esc_html( $initials ); ?></div>
            <div class="whm-notice-body">
                <strong><?php echo esc_html( self::NAME ); ?></strong>
                <span class="whm-notice-tagline"><?php echo esc_html( self::TAGLINE ); ?></span>
            </div>
            <div class="whm-notice-actions">
                <a class="whm-btn whm-btn-solid"
                   href="mailto:<?php echo esc_attr( self::EMAIL ); ?>">
                    &#x1F4BC; Hire Me
                </a>
                <button class="whm-btn whm-btn-ghost" id="whm-dismiss" type="button">
                    Dismiss (<?php echo (int) self::NOTICE_DAYS; ?> days)
                </button>
            </div>
        </div>
        <?php
    }

    public function ajax_dismiss(): void {
        check_ajax_referer( 'welg_hire_notice', 'nonce' );
        $until = time() + ( self::NOTICE_DAYS * DAY_IN_SECONDS );
        update_user_meta( get_current_user_id(), 'welg_hire_notice_dismissed_until', $until );
        wp_send_json_success();
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PLACEMENT 4 — Admin Footer Text
    // ══════════════════════════════════════════════════════════════════════════

    public function footer_text( $text ): string {
        $text      = (string) $text;
        $link_name = '<a href="' . esc_url( self::WEBSITE ) . '" target="_blank" rel="noopener">' . esc_html( self::NAME ) . '</a>';
        $link_hire = '<a href="mailto:' . esc_attr( self::EMAIL ) . '">Hire Me &rarr;</a>';
        return $text . ' &nbsp;|&nbsp; Built by ' . $link_name . ' &mdash; Need custom WordPress work? ' . $link_hire;
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PLACEMENT 5 — Plugin Row Meta
    // ══════════════════════════════════════════════════════════════════════════

    public function row_meta( array $links, string $file ): array {
        if ( $file === WELG_BASENAME ) {
            $links[] = '<a href="mailto:' . esc_attr( self::EMAIL ) . '" style="color:#2e7d32;font-weight:600;">&#x1F4BC; Hire the Developer</a>';
        }
        return $links;
    }

    // ══════════════════════════════════════════════════════════════════════════
    // PLACEMENT 6 — Plugin Action Links
    // ══════════════════════════════════════════════════════════════════════════

    public function action_links( array $links ): array {
        $hire = '<a href="mailto:' . esc_attr( self::EMAIL ) . '" style="color:#2e7d32;font-weight:700;">Hire Me</a>';
        array_unshift( $links, $hire );
        return $links;
    }

    // ══════════════════════════════════════════════════════════════════════════
    // HELPERS
    // ══════════════════════════════════════════════════════════════════════════

    private function initials( string $name ): string {
        $words = preg_split( '/\s+/', trim( $name ) );
        $out   = '';
        foreach ( array_slice( $words, 0, 2 ) as $w ) {
            $out .= strtoupper( mb_substr( $w, 0, 1 ) );
        }
        return $out ?: 'WP';
    }

    private function render_contact_buttons(): void {
        $btns = [
            [ 'label' => '&#x2709; Email',    'url' => 'mailto:' . self::EMAIL, 'target' => '' ],
            [ 'label' => '&#x1F310; Website', 'url' => self::WEBSITE,           'target' => '_blank' ],
        ];
        if ( self::WHATSAPP ) {
            $btns[] = [ 'label' => '&#x1F4AC; WhatsApp', 'url' => 'https://wa.me/' . ltrim( self::WHATSAPP, '+' ), 'target' => '_blank' ];
        }
        if ( self::UPWORK ) {
            $btns[] = [ 'label' => '&#x1F4BC; Upwork', 'url' => self::UPWORK, 'target' => '_blank' ];
        }
        if ( self::FIVERR ) {
            $btns[] = [ 'label' => '&#x1F3AF; Fiverr', 'url' => self::FIVERR, 'target' => '_blank' ];
        }
        if ( self::LINKEDIN ) {
            $btns[] = [ 'label' => '&#x1F517; LinkedIn', 'url' => self::LINKEDIN, 'target' => '_blank' ];
        }
        foreach ( $btns as $btn ) {
            printf(
                '<a class="whm-btn whm-btn-solid" href="%s"%s>%s</a>',
                esc_url( $btn['url'] ),
                $btn['target'] ? ' target="' . esc_attr( $btn['target'] ) . '" rel="noopener"' : '',
                wp_kses( $btn['label'], [] )
            );
        }
    }
}
