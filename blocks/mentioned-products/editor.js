/* Editor side of the MEG Products mentioned block. No build step. */
( function ( wp ) {
	'use strict';

	var el = wp.element.createElement;
	var __ = wp.i18n.__;

	wp.blocks.registerBlockType( 'meg-product-articles/mentioned-products', {
		edit: function ( props ) {
			return el(
				'div',
				wp.blockEditor.useBlockProps(),
				el(
					wp.blockEditor.InspectorControls,
					null,
					el(
						wp.components.PanelBody,
						{ title: __( 'Products', 'meg-product-articles' ) },
						el( wp.components.TextControl, {
							label: __( 'Heading', 'meg-product-articles' ),
							value: props.attributes.heading,
							__next40pxDefaultSize: true,
							__nextHasNoMarginBottom: true,
							onChange: function ( value ) {
								props.setAttributes( { heading: value } );
							},
						} )
					)
				),
				el( wp.components.Placeholder, {
					icon: 'products',
					label: __( 'MEG Products mentioned', 'meg-product-articles' ),
					instructions: __( 'The products linked to this post are listed here on the shop.', 'meg-product-articles' ),
				} )
			);
		},
		save: function () {
			return null;
		},
	} );
} )( window.wp );
