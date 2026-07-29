/**
 * Quick View Settings panel save handler.
 *
 * Scoped to .zypento-quick-view-settings-content (the form inside
 * the Quick View Settings panel rendered by
 * partials/admin/main.php). POSTs to
 * zypentoAdminVariables.api.quickView.settings.
 *
 * Reads:
 *   - .zypento-toggle[data-name="shop_enabled"][data-on]
 *   - .zypento-toggle[data-name="category_enabled"][data-on]
 *   - .zypento-toggle[data-name="show_stock"][data-on]
 *
 * Payload shape (matches the cart-recovery pattern):
 *   nonce: zypentoAdminVariables.quickViewNonce   (zypento-quick-view nonce)
 *   value: JSON of { shop_enabled: '0' | '1', category_enabled: '0' | '1', show_stock: '0' | '1' }
 */

(function ( $ ) {
	'use strict';

	$( function () {

		function labelFor ( key, fallback ) {
			if (
				'undefined' !== typeof zypentoAdminVariables &&
				zypentoAdminVariables.labels &&
				zypentoAdminVariables.labels.quickView &&
				zypentoAdminVariables.labels.quickView[ key ]
			) {
				return zypentoAdminVariables.labels.quickView[ key ];
			}
			return fallback;
		}

		function setMsg ( $msgEl, text, kind ) {
			$msgEl.text( text || '' )
				.attr( { 'data-type': kind || '' } )
				.css( { 'display': text ? 'block' : 'none' } );
		}

		$( document ).on( 'click', '.zypento-quick-view-settings-content .zypento-quick-view-submit', function () {

			var $form  = $( this ).closest( '.zypento-quick-view-settings-content' );
			var $msgEl = $form.find( '.zypento-quick-view-message' );

			if ( 'undefined' === typeof zypentoAdminVariables ) {
				setMsg( $msgEl, 'Missing admin variables — reload the page.', 'error' );
				return;
			}
			if (
				! zypentoAdminVariables.api ||
				! zypentoAdminVariables.api.quickView ||
				! zypentoAdminVariables.api.quickView.settings
			) {
				setMsg( $msgEl, 'Missing endpoint URL — reload the page.', 'error' );
				return;
			}

			var values = {};

			// Toggles — same data-on convention as other plugins.
			$form.find( '.zypento-toggle[data-name]' ).each( function () {
				var name = $( this ).attr( 'data-name' );
				if ( ! name ) { return; }
				values[ name ] = 'yes' === $( this ).attr( 'data-on' ) ? '1' : '0';
			} );

			// Inputs — name → value.
			$form.find( 'input[name]' ).each( function () {
				values[ $( this ).attr( 'name' ) ] = $( this ).val();
			} );

			setMsg( $msgEl, labelFor( 'wait', 'Please wait...' ), '' );

			$.ajax( {
				type: 'POST',
				url:  zypentoAdminVariables.api.quickView.settings,
				data: {
					nonce: zypentoAdminVariables.quickViewNonce,
					value: JSON.stringify( values )
				},
				beforeSend: function ( xhr ) {
					xhr.setRequestHeader( 'X-WP-Nonce', zypentoAdminVariables.wpRestNonce );
				},
				timeout: 10000,
				success: function ( jsonData ) {
					if ( jsonData && jsonData.result ) {
						setMsg( $msgEl, labelFor( 'success', 'Settings saved.' ), 'success' );
						return;
					}
					setMsg( $msgEl, labelFor( 'error', 'Something went wrong, please try again.' ), 'error' );
				},
				error: function () {
					setMsg( $msgEl, labelFor( 'error', 'Network error — try again.' ), 'error' );
				}
			} );

		} );

	} );

})( jQuery );
