// Editor side of the PHP-registered blocks: a live server-rendered preview, settings from attributes.
( function ( wp ) {
	const { registerBlockType } = wp.blocks;
	const el = wp.element.createElement;
	const SSR = wp.serverSideRender;
	const { useBlockProps } = wp.blockEditor;

	Object.entries( window.aurelithBlocks || {} ).forEach( ( [ name, def ] ) => {
		registerBlockType( name, {
			apiVersion: 3,
			title: def.title,
			category: 'widgets',
			icon: 'grid-view',
			attributes: def.attributes,
			supports: { align: [ 'wide', 'full' ] },
			edit: ( props ) => el( 'div', useBlockProps(), el( SSR, { block: name, attributes: props.attributes } ) ),
			save: () => null,
		} );
	} );
} )( window.wp );
