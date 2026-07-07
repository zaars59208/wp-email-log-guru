/* Webpenter Email Log Guru — Admin JS */
(function ($) {
    'use strict';

    var selectedIds = [];

    // ── Confirm dialogs ──────────────────────────────────────────────────────
    $(document).on('click', '.welg-confirm-purge', function (e) {
        if (!confirm(welg.confirm_purge)) { e.preventDefault(); }
    });
    $(document).on('click', '.welg-confirm-purge-failed', function (e) {
        if (!confirm(welg.confirm_purge)) { e.preventDefault(); }
    });
    $(document).on('click', '.welg-confirm-delete', function (e) {
        if (!confirm(welg.confirm_delete)) { e.preventDefault(); }
    });

    // ── Bulk selection ───────────────────────────────────────────────────────
    $(document).on('change', '#welg-check-all', function () {
        $('.welg-row-cb').prop('checked', this.checked);
        updateSelectedCount();
    });
    $(document).on('change', '.welg-row-cb', function () {
        updateSelectedCount();
    });
    function updateSelectedCount() {
        selectedIds = [];
        $('.welg-row-cb:checked').each(function () {
            selectedIds.push(parseInt(this.value, 10));
        });
        var n = selectedIds.length;
        $('#welg-selected-count').text(n > 0 ? n + ' selected' : '');
    }

    $('#welg-bulk-apply').on('click', function () {
        var action = $('#welg-bulk-action').val();
        if (!action || selectedIds.length === 0) { return; }
        if (action === 'delete') {
            if (!confirm(welg.confirm_delete)) { return; }
            $.post(welg.ajax_url, {
                action: 'welg_delete_bulk',
                nonce:  welg.nonce,
                ids:    selectedIds,
            }, function (res) {
                if (res.success) {
                    location.reload();
                }
            });
        }
    });

    // ── Email Preview Modal ──────────────────────────────────────────────────
    function openModal(id) {
        $('#welg-modal-overlay').fadeIn(150);
        $('#welg-preview-to, #welg-preview-from, #welg-preview-subject').text('…');
        $('#welg-html-frame').attr('srcdoc', '<p style="font-family:sans-serif;padding:20px;color:#888;">Loading…</p>');
        $('#welg-preview-text, #welg-preview-headers').text('Loading…');
        $('#welg-resend-id').val(id);

        $.post(welg.ajax_url, { action: 'welg_preview', nonce: welg.nonce, id: id }, function (res) {
            if (!res.success) { return; }
            var d = res.data;
            $('#welg-preview-to').text(d.to);
            $('#welg-preview-from').text(d.from);
            $('#welg-preview-subject').text(d.subject);
            $('#welg-html-frame').attr('srcdoc', d.html || '<p style="font-family:sans-serif;padding:20px;color:#888;">No HTML content.</p>');
            $('#welg-preview-text').text(d.text || '(no plain text)');
            $('#welg-preview-headers').text(d.headers || '(no headers logged)');
            $('#welg-resend-to').val(d.to);
            $('#welg-resend-subject').val(d.subject);
        });
    }

    $(document).on('click', '.welg-open-preview', function (e) {
        e.preventDefault();
        openModal($(this).data('id'));
    });

    // Close modal
    $(document).on('click', '.welg-modal-close, .welg-modal-overlay', function (e) {
        if ($(e.target).is('.welg-modal-overlay') || $(e.target).is('.welg-modal-close')) {
            $('#welg-modal-overlay').fadeOut(150);
        }
    });
    $(document).on('keyup', function (e) {
        if (e.key === 'Escape') { $('#welg-modal-overlay').fadeOut(150); }
    });

    // ── Modal tabs ───────────────────────────────────────────────────────────
    $(document).on('click', '.welg-modal-tab', function () {
        $('.welg-modal-tab').removeClass('active');
        $(this).addClass('active');
        var tab = $(this).data('tab');
        $('.welg-modal-body').hide();
        $('#welg-tab-' + tab).show();
    });

    // ── Resend email ─────────────────────────────────────────────────────────
    $(document).on('click', '#welg-do-resend', function () {
        var id = $('#welg-resend-id').val();
        if (!id) { return; }
        if (!confirm(welg.confirm_resend)) { return; }

        var $btn = $(this).prop('disabled', true).text(welg.sending);
        $('#welg-resend-result').hide().removeClass('success error');

        $.post(welg.ajax_url, {
            action:  'welg_resend',
            nonce:   welg.nonce,
            id:      id,
            to:      $('#welg-resend-to').val(),
            cc:      $('#welg-resend-cc').val(),
            bcc:     $('#welg-resend-bcc').val(),
            subject: $('#welg-resend-subject').val(),
        }, function (res) {
            $btn.prop('disabled', false).text('Resend Email');
            var $result = $('#welg-resend-result').show();
            if (res.success) {
                $result.addClass('success').text(res.data.message || welg.sent_ok);
            } else {
                $result.addClass('error').text(res.data || welg.error);
            }
        }).fail(function () {
            $btn.prop('disabled', false).text('Resend Email');
            $('#welg-resend-result').show().addClass('error').text(welg.error);
        });
    });

    // ── Test email (Tools page) ───────────────────────────────────────────────
    $(document).on('click', '#welg-send-test', function () {
        var $btn = $(this).prop('disabled', true).text(welg.sending);
        $('#welg-test-result').hide().removeClass('success error');

        $.post(welg.ajax_url, {
            action:  'welg_test_email',
            nonce:   welg.nonce,
            to:      $('#welg-test-to').val(),
            subject: $('#welg-test-subject').val(),
        }, function (res) {
            $btn.prop('disabled', false).html('<span class="dashicons dashicons-email-alt" style="vertical-align:middle;"></span> Send Test Email');
            var $r = $('#welg-test-result').show();
            if (res.success && res.data.sent) {
                $r.addClass('success').text('✓ Test email sent to ' + res.data.to);
            } else {
                $r.addClass('error').text('✗ Failed to send. Check your mail configuration.');
            }
        }).fail(function () {
            $btn.prop('disabled', false).html('<span class="dashicons dashicons-email-alt" style="vertical-align:middle;"></span> Send Test Email');
            $('#welg-test-result').show().addClass('error').text(welg.error);
        });
    });

    // ── Dismiss notices ───────────────────────────────────────────────────────
    $(document).on('click', '.notice .notice-dismiss', function () {
        $(this).closest('.notice').slideUp(200);
    });

}(jQuery));
