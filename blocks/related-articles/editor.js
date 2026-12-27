/* Editor side of the MEG Related articles block. No build step. */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'meg-product-articles/related-articles', {
		edit: function ( props ) {
			var field = function ( name, label, help, max ) {
				return el( wp.components.TextControl, {
					label: label,
					help: help,
					type: 'number',
					inputMode: 'numeric',
					min: 0,
					max: max,
					value: props.attributes[ name ] || '',
					__next40pxDefaultSize: true,
					__nextHasNoMarginBottom: true,
					onChange: function ( value ) {
						var change = {};
						change[ name ] = /^[0-9]{1,9}$/.test( value ) ? parseInt( value, 10 ) : 0;
						props.setAttributes( change );
					},
				} );
			};

			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						wp.components.PanelBody,
						{ title: __( 'Articles', 'meg-product-articles' ) },
						el( wp.components.TextControl, {
							label: __( 'Heading', 'meg-product-articles' ),
							value: props.attributes.heading,
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
							onChange: function ( value ) {
								props.setAttributes( { heading: value } );
							},
						} ),
						field( 'count', __( 'Number of articles', 'meg-product-articles' ), __( 'Empty uses the shop setting.', 'meg-product-articles' ), 12 ),
						field( 'productId', __( 'Product ID', 'meg-product-articles' ), __( 'Empty uses the product or category being viewed.', 'meg-product-articles' ) ),
						field( 'categoryId', __( 'Product category ID', 'meg-product-articles' ) )
					)
				),
				el( wp.components.Placeholder, {
					icon: 'admin-post',
					label: __( 'MEG Related articles', 'meg-product-articles' ),
					instructions: __( 'Articles for the product or product category are listed here on the shop.', 'meg-product-articles' ),
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
