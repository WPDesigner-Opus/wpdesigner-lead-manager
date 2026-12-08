/**
 * Lead Form block (editor). Plain script, no build step: uses the WordPress
 * globals listed as dependencies when the script is registered.
 */
( function ( wp ) {
	'use strict';
	if ( ! wp || ! wp.blocks ) {
		return;
	}
	var el = wp.element.createElement;
	var __ = wp.i18n.__;
	var be = wp.blockEditor;
	var c = wp.components;
	var SSR = wp.serverSideRender;
	var presets = ( window.wdlmBlock && window.wdlmBlock.presets ) || {};

	var presetOptions = [ { label: __( 'Use form style settings', 'wpdesigner-lead-manager' ), value: '' } ];
	Object.keys( presets ).forEach( function ( k ) {
		presetOptions.push( { label: presets[ k ], value: k } );
	} );

	wp.blocks.registerBlockType( 'wpdesigner-lead-manager/lead-form', {
		edit: function ( props ) {
			var a = props.attributes;
			var set = props.setAttributes;
			return el(
				'div',
				be.useBlockProps(),
				el(
					be.InspectorControls,
					null,
					el(
						c.PanelBody,
						{ title: __( 'Form', 'wpdesigner-lead-manager' ), initialOpen: true },
						el( c.ToggleControl, { label: __( 'Show title', 'wpdesigner-lead-manager' ), checked: !! a.showTitle, onChange: function ( v ) { set( { showTitle: v } ); }, __nextHasNoMarginBottom: true } ),
						el( c.TextControl, { label: __( 'Custom title', 'wpdesigner-lead-manager' ), help: __( 'Leave empty to use the title from the settings.', 'wpdesigner-lead-manager' ), value: a.title, onChange: function ( v ) { set( { title: v } ); }, __nextHasNoMarginBottom: true } ),
						el( c.ToggleControl, { label: __( 'Show intro text', 'wpdesigner-lead-manager' ), checked: !! a.showIntro, onChange: function ( v ) { set( { showIntro: v } ); }, __nextHasNoMarginBottom: true } ),
						el( c.TextControl, { label: __( 'Button text', 'wpdesigner-lead-manager' ), value: a.buttonText, onChange: function ( v ) { set( { buttonText: v } ); }, __nextHasNoMarginBottom: true } ),
						el( c.SelectControl, { label: __( 'Color preset', 'wpdesigner-lead-manager' ), value: a.preset, options: presetOptions, onChange: function ( v ) { set( { preset: v } ); }, __nextHasNoMarginBottom: true } )
					)
				),
				el( SSR, { block: 'wpdesigner-lead-manager/lead-form', attributes: a } )
			);
		},
		save: function () {
			return null; // Rendered on the server.
		},
	} );
} )( window.wp );
