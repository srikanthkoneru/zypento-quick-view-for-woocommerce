/**
 * Shell tab navigation + right-rail scoping.
 *
 * SHARED — sync to every Zypento plugin.
 * Every plugin ships a byte-identical copy at
 * `assets/js/src/admin/settings.js`. WP enqueue-handle dedup
 * (`zypento-main`) picks one copy to actually serve, so any drift
 * makes behavior load-order dependent. Edit this file → paste the
 * same change into every other plugin's copy. See
 * architecture/plugin-shell.md "Shared-assets drift contract".
 *
 * Wired up by Core\Admin in the first-loaded Zypento plugin. All
 * Zypento plugins share this UX — clicking a nav item:
 *   1. Highlights it as active in the sidebar.
 *   2. Shows the matching `.zypento-panel[data-panel="..."]`,
 *      hides the rest.
 *   3. Shows right-rail cards whose data-rail-scope matches the
 *      newly active panel (or is omitted/"*"), hides others.
 *
 * Boots on DOMReady, picks the first nav item as the active one
 * unless something is already marked data-active="yes".
 */

(function ( $ ) {
	'use strict';

	$( function () {

		var $navItems  = $( '.zypento-nav-item' );
		var $panels    = $( '.zypento-panel' );
		var $railCards = $( '.zypento-rail-card' );

		if ( ! $navItems.length ) { return; }

		function activate ( target ) {
			if ( ! target ) { return; }

			// Sidebar — flip data-active on the matching item.
			$navItems.each( function () {
				var t = $( this ).attr( 'data-nav-target' );
				$( this ).attr( 'data-active', t === target ? 'yes' : '' );
			} );

			// Panels — show only the matching one.
			$panels.each( function () {
				var t = $( this ).attr( 'data-panel' );
				$( this ).attr( 'data-active', t === target ? 'yes' : '' );
			} );

			// Right-rail cards — visibility rules:
			//   - omitted or "*"     → always visible (global)
			//   - panel target       → visible only on that panel
			//   - "a, b" CSV         → visible on any matching panel
			//                          (use this to scope to a group)
			$railCards.each( function () {
				var scope = $( this ).attr( 'data-rail-scope' );
				if ( ! scope || '*' === scope ) {
					$( this ).css( { 'display': '' } );
					return;
				}
				var list = scope.split( ',' );
				var match = false;
				for ( var i = 0; i < list.length; i++ ) {
					if ( list[ i ].replace( /^\s+|\s+$/g, '' ) === target ) {
						match = true;
						break;
					}
				}
				$( this ).css( { 'display': match ? '' : 'none' } );
			} );

			// Notify any per-panel modules (eg. dashboard.js) that
			// their panel just became visible. Fired on every nav
			// click + on initial activation.
			$( document ).trigger( 'zypento:panel-shown', [ target ] );
		}

		// Click handler — delegate so dynamically-injected items
		// (e.g. from a plugin that lazy-renders) still work.
		$( document ).on( 'click', '.zypento-nav-item', function ( e ) {
			e.preventDefault();
			activate( $( this ).attr( 'data-nav-target' ) );
		} );

		// Keyboard activation since the item is role=button without
		// being a real button.
		$( document ).on( 'keydown', '.zypento-nav-item', function ( e ) {
			if ( 'Enter' !== e.key && ' ' !== e.key ) { return; }
			e.preventDefault();
			activate( $( this ).attr( 'data-nav-target' ) );
		} );

		// Toggle clicks — flip data-on for any .zypento-toggle.
		// Save handlers read [data-on="yes"] to determine state.
		$( document ).on( 'click', '.zypento-toggle[data-toggle]', function () {
			var $t = $( this );
			$t.attr( 'data-on', 'yes' === $t.attr( 'data-on' ) ? '' : 'yes' );
		} );

		// Initial activation — first nav item by default. If the
		// markup already declared an active one (e.g. via URL hash
		// or a server-side hint), respect that.
		var $preActive = $navItems.filter( '[data-active="yes"]' ).first();
		var initial    = $preActive.length
			? $preActive.attr( 'data-nav-target' )
			: $navItems.first().attr( 'data-nav-target' );

		activate( initial );

	} );

})( jQuery );
