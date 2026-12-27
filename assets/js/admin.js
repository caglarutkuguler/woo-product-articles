/* Product and article pickers. */
( function ( $ ) {
	'use strict';

	function init() {
		$( 'select.megv-art-search' ).each( function () {
			var select = $( this );

			if ( select.data( 'select2' ) || ! $.fn.selectWoo ) {
				return;
			}
			select.selectWoo( {
				width: '100%',
				minimumInputLength: 2,
				placeholder: select.data( 'placeholder' ),
				ajax: {
					url: window.megvArt.url,
					dataType: 'json',
					delay: 250,
					data: function ( params ) {
						return { action: 'megv_art_search', nonce: window.megvArt.nonce, type: select.data( 'type' ), term: params.term };
					},
					processResults: function ( response ) {
						return { results: response && response.success ? response.data : [] };
					},
				},
			} );
		} );
	}

	$( init );
} )( window.jQuery );
