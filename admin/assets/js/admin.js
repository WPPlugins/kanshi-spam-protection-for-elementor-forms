( function ( $ ) {
	'use strict';
	$( function () {
		var config = window.kanshiElementorFormsAdmin || {};
		var input = document.getElementById( 'elementor_pro_kanshi_spam_site_key' );
		var status = document.querySelector( '.kanshi-integration-box .kanshi-status' );
		if ( input && status ) {
			var box = status.parentElement;
			var table = input.closest( 'table.form-table' );
			var headings = document.querySelectorAll( '#elementor-settings-form h2' );
			var heading = null;
			headings.forEach( function ( item ) { if ( 'Kanshi' === item.textContent.trim() ) { heading = item; } } );
			if ( heading ) {
				box.insertBefore( heading, box.firstChild );
				if ( ! heading.querySelector( '.kanshi-section-logo' ) ) {
					var logo = document.createElement( 'img' );
					logo.className = 'kanshi-section-logo'; logo.src = config.logoUrl || ''; logo.alt = 'Kanshi';
					heading.insertBefore( logo, heading.firstChild );
				}
			}
			if ( table && table !== box ) { box.appendChild( table ); }
		}
		$( document ).on( 'click', '#kanshi-validate-sync', function () {
			var button = this, message = document.querySelector( '.kanshi-sync-message' ), data = new FormData();
			button.disabled = true;
			if ( message ) { message.textContent = config.syncingText || 'Syncing...'; }
			data.append( 'action', 'kanshi_elementor_forms_sync' ); data.append( 'nonce', config.nonce || '' ); data.append( 'site_key', input ? input.value : '' );
			window.fetch( config.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: data } )
				.then( function ( response ) { return response.json(); } )
				.then( function ( response ) {
					if ( ! response.success ) { throw new Error( response.data && response.data.message ? response.data.message : ( config.failedText || 'Sync failed.' ) ); }
					if ( message ) { message.textContent = response.data.message || 'Synchronized.'; }
					window.setTimeout( function () { window.location.reload(); }, 700 );
				} )
				.catch( function ( error ) { if ( message ) { message.textContent = error.message; } } )
				.finally( function () { button.disabled = false; } );
		} );
	} );
}( jQuery ) );
