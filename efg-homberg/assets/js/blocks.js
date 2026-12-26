( function ( wp ) {
	const { createElement: el, Fragment } = wp.element;
	const { InspectorControls, useBlockProps } = wp.blockEditor;
	const { PanelBody, RangeControl, SelectControl, ToggleControl, Disabled } = wp.components;
	const Render = wp.serverSideRender;

	Object.entries( window.efgBlocks || {} ).forEach( ( [ name, block ] ) => {
		wp.blocks.registerBlockType( 'efg/' + name, {
			apiVersion: 3,
			title: block.title,
			icon: block.icon,
			category: 'widgets',
			attributes: block.attributes,
			supports: { html: false },
			edit( { attributes, setAttributes } ) {
				return el( Fragment, null,
					el( InspectorControls, null,
						el( PanelBody, { title: 'Einstellungen' },
							el( RangeControl, { label: 'Anzahl', min: 1, max: 100, value: attributes.number, onChange: ( number ) => setAttributes( { number } ) } ),
							el( SelectControl, { label: 'Kategorie', options: block.categories, value: attributes.category, onChange: ( category ) => setAttributes( { category } ) } ),
							name === 'events' && el( ToggleControl, { label: 'Vergangene statt kommende Termine', checked: attributes.past, onChange: ( past ) => setAttributes( { past } ) } )
						)
					),
					el( 'div', useBlockProps(), el( Disabled, null, el( Render, { block: 'efg/' + name, attributes, skipBlockSupportAttributes: true } ) ) )
				);
			},
			save: () => null,
		} );
	} );
} )( window.wp );
