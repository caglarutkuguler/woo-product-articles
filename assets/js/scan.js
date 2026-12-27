/* "Scan existing posts": one small request after another, with progress. */
( function ( $ ) {
	'use strict';

	var cfg = window.megvArtScan;
	var after = 0;
	var checked = 0;
	var linked = 0;

	function fill( text, first, second ) {
		return text.replace( '%1$s', first ).replace( '%2$s', second );
	}

	function stop( button ) {
		button.prop( 'disabled', false );
		$( '#megv-art-scan-status' ).text( cfg.failed );
	}

	function next( button ) {
		$.ajax( {
			url: cfg.url,
			method: 'POST',
			dataType: 'json',
			timeout: 60000,
			data: { action: 'megv_art_scan', nonce: cfg.nonce, after: after },
		} ).done( function ( response ) {
			if ( ! response || ! response.success ) {
				stop( button );
				return;
			}
			var data = response.data;
			after = data.after;
			checked += data.checked;
			linked += data.linked;
			$( '#megv-art-scan-bar' ).val( data.done || ! data.total ? 100 : Math.min( 99, Math.round( checked * 100 / data.total ) ) );
			if ( data.done ) {
				$( '#megv-art-scan-status' ).text( fill( cfg.done, checked, linked ) );
				button.prop( 'disabled', false );
				// The next run starts from the beginning.
				after = 0;
				checked = 0;
				linked = 0;
				return;
			}
			$( '#megv-art-scan-status' ).text( fill( cfg.running, checked, data.total ) );
			next( button );
		} ).fail( function () {
			stop( button );
		} );
	}

	$( document ).on( 'click', '#megv-art-scan', function () {
		var button = $( this );
		button.prop( 'disabled', true );
		$( '#megv-art-scan-bar' ).prop( 'hidden', false );
		next( button );
	} );
} )( window.jQuery );
