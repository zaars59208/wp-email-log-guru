<?php defined( 'ABSPATH' ) || exit; ?>
<!-- Email Preview / Resend Modal -->
<div id="welg-modal-overlay" class="welg-modal-overlay" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="welg-modal-title">
    <div class="welg-modal">
        <div class="welg-modal-header">
            <h2 id="welg-modal-title"><?php esc_html_e( 'Email Preview', 'welg' ); ?></h2>
            <button class="welg-modal-close" aria-label="<?php esc_attr_e( 'Close', 'welg' ); ?>">&times;</button>
        </div>

        <!-- Meta bar -->
        <div class="welg-modal-meta">
            <div class="welg-meta-row"><strong><?php esc_html_e( 'To:', 'welg' ); ?></strong> <span id="welg-preview-to"></span></div>
            <div class="welg-meta-row"><strong><?php esc_html_e( 'From:', 'welg' ); ?></strong> <span id="welg-preview-from"></span></div>
            <div class="welg-meta-row"><strong><?php esc_html_e( 'Subject:', 'welg' ); ?></strong> <span id="welg-preview-subject"></span></div>
        </div>

        <!-- Tab pills -->
        <div class="welg-modal-tabs">
            <button class="welg-modal-tab active" data-tab="html"><?php esc_html_e( 'HTML', 'welg' ); ?></button>
            <button class="welg-modal-tab" data-tab="text"><?php esc_html_e( 'Plain Text', 'welg' ); ?></button>
            <button class="welg-modal-tab" data-tab="headers"><?php esc_html_e( 'Headers', 'welg' ); ?></button>
            <button class="welg-modal-tab" data-tab="resend"><?php esc_html_e( 'Resend', 'welg' ); ?></button>
        </div>

        <!-- HTML preview in sandboxed iframe -->
        <div class="welg-modal-body" id="welg-tab-html">
            <iframe id="welg-html-frame" class="welg-email-frame" sandbox="allow-same-origin" title="Email HTML Preview"></iframe>
        </div>

        <!-- Plain text -->
        <div class="welg-modal-body" id="welg-tab-text" style="display:none;">
            <pre id="welg-preview-text" class="welg-pre"></pre>
        </div>

        <!-- Headers -->
        <div class="welg-modal-body" id="welg-tab-headers" style="display:none;">
            <pre id="welg-preview-headers" class="welg-pre"></pre>
        </div>

        <!-- Resend form -->
        <div class="welg-modal-body" id="welg-tab-resend" style="display:none;">
            <div class="welg-resend-notice">
                <?php esc_html_e( 'Optionally edit the fields below before resending.', 'welg' ); ?>
            </div>
            <input type="hidden" id="welg-resend-id" />
            <table class="welg-resend-table">
                <tr>
                    <th><?php esc_html_e( 'To', 'welg' ); ?></th>
                    <td><input type="email" id="welg-resend-to" class="regular-text" /></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'CC', 'welg' ); ?></th>
                    <td><input type="text" id="welg-resend-cc" class="regular-text" /></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'BCC', 'welg' ); ?></th>
                    <td><input type="text" id="welg-resend-bcc" class="regular-text" /></td>
                </tr>
                <tr>
                    <th><?php esc_html_e( 'Subject', 'welg' ); ?></th>
                    <td><input type="text" id="welg-resend-subject" class="regular-text" /></td>
                </tr>
            </table>
            <div id="welg-resend-result" class="welg-resend-result" style="display:none;"></div>
            <button id="welg-do-resend" class="button button-primary welg-resend-btn">
                <?php esc_html_e( 'Resend Email', 'welg' ); ?>
            </button>
        </div>
    </div>
</div>
