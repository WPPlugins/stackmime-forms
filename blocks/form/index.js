/* StackMime Form block (no build step: plain wp.* globals). */
( function ( blocks, el, components, blockEditor, i18n, ServerSideRender ) {
	'use strict';
	var __ = i18n.__;
	var h = el.createElement;
	var data = window.StackMimeFormsBlock || { forms: [], newUrl: '' };

	blocks.registerBlockType( 'stackmime/form', {
		edit: function ( props ) {
			var blockProps = blockEditor.useBlockProps();
			var options = [ { value: '', label: __( 'Choose a form…', 'stackmime-forms' ) } ].concat(
				data.forms.map( function ( f ) { return { value: f.id, label: f.title }; } )
			);
			var picker = h( components.SelectControl, {
				label: __( 'Form', 'stackmime-forms' ),
				value: props.attributes.formId,
				options: options,
				onChange: function ( v ) { props.setAttributes( { formId: v } ); },
				__nextHasNoMarginBottom: true,
				__next40pxDefaultSize: true
			} );
			var inspector = h( blockEditor.InspectorControls, {},
				h( components.PanelBody, { title: __( 'Form', 'stackmime-forms' ) },
					picker,
					data.newUrl ? h( 'p', { style: { marginTop: '12px' } }, h( 'a', { href: data.newUrl, target: '_blank', rel: 'noopener' }, __( 'Create or edit forms', 'stackmime-forms' ) ) ) : null
				)
			);
			if ( ! props.attributes.formId ) {
				return h( 'div', blockProps, inspector,
					h( components.Placeholder, { icon: 'feedback', label: __( 'StackMime Form', 'stackmime-forms' ), instructions: data.forms.length ? __( 'Choose which form to show.', 'stackmime-forms' ) : __( 'You have no forms yet. Create one under StackMime Forms → Forms.', 'stackmime-forms' ) },
						data.forms.length ? picker : ( data.newUrl ? h( components.Button, { variant: 'primary', href: data.newUrl, target: '_blank' }, __( 'Create a form', 'stackmime-forms' ) ) : null )
					)
				);
			}
			return h( 'div', blockProps, inspector,
				h( components.Disabled, {}, h( ServerSideRender, { block: 'stackmime/form', attributes: props.attributes } ) )
			);
		},
		save: function () { return null; }
	} );
} )( window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor, window.wp.i18n, window.wp.serverSideRender );
