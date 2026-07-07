/* global jQuery, whmData */
( function ( $ ) {
	'use strict';

	$( function () {

		// Dismiss the hire-me notice and record via AJAX.
		$( document ).on( 'click', '#whm-dismiss', function () {
			var $btn    = $( this );
			var $notice = $( '#whm-notice' );

			$btn.prop( 'disabled', true ).text( 'Dismissing\u2026' );

			$.post(
				whmData.ajaxUrl,
				{
					action: 'welg_dismiss_hire_notice',
					nonce:  whmData.nonce,
				},
				function () {
					$notice.slideUp( 280, function () {
						$notice.remove();
					} );
				}
			).fail( function () {
				// Even on network error, hide it for the session.
				$notice.slideUp( 280 );
			} );
		} );

	} );

}( jQuery ) );
