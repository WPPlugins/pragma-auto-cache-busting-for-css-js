/**
 * Admin bar "Refresh CSS/JS versions now" without a page reload. The link still works without this file.
 */
( function () {
	'use strict';

	var CONFIG = window.pragmaAcbBar || {};
	var I18N = CONFIG.i18n || {};

	if ( ! window.fetch || ! window.FormData || ! CONFIG.ajaxUrl ) {
		return;
	}

	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest && event.target.closest( '#wp-admin-bar-' + CONFIG.nodeId + '-refresh > a' );

		if ( ! link ) {
			return;
		}

		event.preventDefault();

		var node = document.getElementById( 'wp-admin-bar-' + CONFIG.nodeId );
		var label = node && node.querySelector( '.ab-label' );

		if ( ! node || node.classList.contains( 'is-busy' ) ) {
			return;
		}

		var originalLink = link.textContent;
		var body = new window.FormData();

		body.append( 'action', CONFIG.action );
		body.append( '_ajax_nonce', CONFIG.nonce );

		node.classList.remove( 'is-done', 'is-failed' );
		node.classList.add( 'is-busy' );
		if ( label ) {
			label.textContent = I18N.refreshing;
		}

		window.fetch( CONFIG.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					throw new Error( 'refresh failed' );
				}
				node.classList.add( 'is-done' );
				if ( label ) {
					label.textContent = I18N.refreshed;
				}
				// The files on this very page were loaded before the refresh, so say so.
				link.textContent = I18N.reload;
				link.setAttribute( 'href', window.location.href );
				link.addEventListener( 'click', function ( reloadEvent ) {
					reloadEvent.stopPropagation();
				}, { once: true } );
			} )
			.catch( function () {
				node.classList.add( 'is-failed' );
				if ( label ) {
					label.textContent = I18N.failed;
				}
				link.textContent = originalLink;
			} )
			.then( function () {
				node.classList.remove( 'is-busy' );
			} );
	} );
}() );
