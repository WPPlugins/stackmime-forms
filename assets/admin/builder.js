/* StackMime Forms builder: a small, dependency-free field editor with a live preview.
 *
 * Add-ons can extend it by pushing an object onto window.StackMimeFormsBuilderExt before the page finishes loading:
 *   { fieldBody: function ( field, index, api ) { return 'html'; },   // extra settings in a field's panel
 *     preview: function ( field, index, api ) { return 'html' | null; } } // preview for a field type
 * Inputs with data-prop="x_something" are saved on the field automatically.
 */
( function () {
	'use strict';
	function start() {
	var cfg = window.StackMimeFormsBuilder;
	var root = document.getElementById( 'smf-builder' );
	if ( ! cfg || ! root ) {
		return;
	}
	var t = cfg.i18n;
	var form = JSON.parse( JSON.stringify( cfg.form ) );
	form.fields = form.fields || [];
	form.settings = form.settings || {};
	var list = document.getElementById( 'smf-fields' );
	var preview = document.getElementById( 'smf-preview' );
	var dirtyFlag = document.getElementById( 'smf-dirty' );
	var open = -1;
	var dirty = false;
	var uid = 0;
	var ext = Array.isArray( window.StackMimeFormsBuilderExt ) ? window.StackMimeFormsBuilderExt : [];
	var display = cfg.displayTypes || [ 'section' ];
	var api;
	function isDisplay( type ) {
		return display.indexOf( type ) !== -1 || ! cfg.types[ type ];
	}
	function extHtml( name, f, i ) {
		return ext.map( function ( x ) { return 'function' === typeof x[ name ] ? ( x[ name ]( f, i, api ) || '' ) : ''; } ).join( '' );
	}

	function esc( s ) {
		return String( null == s ? '' : s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}
	function slug( s ) {
		return String( s || '' ).toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' ).replace( /[^a-z0-9]+/g, '_' ).replace( /^_+|_+$/g, '' ).slice( 0, 40 );
	}
	function isOptions( type ) {
		return cfg.optionTypes.indexOf( type ) !== -1;
	}
	function optionLabels( f ) {
		if ( Array.isArray( f.options ) ) {
			return f.options;
		}
		return Object.keys( f.options || {} ).map( function ( k ) { return f.options[ k ]; } );
	}
	function markDirty() {
		dirty = true;
		dirtyFlag.hidden = false;
	}

	/* ---------- Field list ---------- */
	function row( label, inner, help ) {
		var id = 'smf-in-' + ( ++uid );
		return '<div class="smf-prop"><label for="' + id + '">' + esc( label ) + '</label>' + inner.replace( '%id%', id ) + ( help ? '<p class="smui-help">' + esc( help ) + '</p>' : '' ) + '</div>';
	}
	function body( f ) {
		var h = '';
		h += row( 'section' === f.type ? t.text : t.label, '<input type="text" id="%id%" data-prop="label" value="' + esc( f.label ) + '">' );
		if ( isDisplay( f.type ) ) {
			h += row( t.help, '<textarea id="%id%" data-prop="help" rows="3">' + esc( f.help ) + '</textarea>' );
			if ( ! cfg.types[ f.type ] ) {
				h += '<p class="smui-help">' + esc( t.inactive ) + '</p>';
			}
			return h + extHtml( 'fieldBody', f, form.fields.indexOf( f ) );
		}
		if ( isOptions( f.type ) ) {
			h += row( t.options, '<textarea id="%id%" data-prop="options" rows="4">' + esc( optionLabels( f ).join( '\n' ) ) + '</textarea>' );
		}
		if ( [ 'consent', 'radio', 'choices' ].indexOf( f.type ) === -1 ) {
			h += row( t.placeholder, '<input type="text" id="%id%" data-prop="placeholder" value="' + esc( f.placeholder ) + '">' );
		}
		h += row( t.help, '<input type="text" id="%id%" data-prop="help" value="' + esc( f.help ) + '">' );
		if ( 'choices' === f.type ) {
			h += row( t.maxChoices, '<input type="number" min="0" max="100" id="%id%" data-prop="max_choices" value="' + esc( f.max_choices || 0 ) + '" class="smui-w-sm">' );
		}
		h += '<div class="smf-prop smf-prop--inline">';
		h += '<label class="smui-toggle"><input type="checkbox" data-prop="required"' + ( f.required ? ' checked' : '' ) + '><span class="smui-switch" aria-hidden="true"></span><span class="smui-toggle-text">' + esc( t.required ) + '</span></label>';
		h += '<label class="smf-width"><span class="smui-sr">' + esc( t.width ) + '</span><select data-prop="width"><option value="full"' + ( 'half' !== f.width ? ' selected' : '' ) + '>' + esc( t.full ) + '</option><option value="half"' + ( 'half' === f.width ? ' selected' : '' ) + '>' + esc( t.half ) + '</option></select></label>';
		h += '</div>';
		h += extHtml( 'fieldBody', f, form.fields.indexOf( f ) );
		h += row( t.key, '<input type="text" id="%id%" data-prop="key" value="' + esc( f.key ) + '" spellcheck="false">', t.keyHelp );
		return h;
	}
	function renderList() {
		if ( ! form.fields.length ) {
			list.innerHTML = '<li class="smf-empty">' + esc( t.empty ) + '</li>';
			return;
		}
		list.innerHTML = form.fields.map( function ( f, i ) {
			var isOpen = i === open;
			return '<li class="smf-field' + ( isOpen ? ' is-open' : '' ) + '" data-i="' + i + '" draggable="true">' +
				'<div class="smf-field-head">' +
					'<span class="smf-grip" title="' + esc( t.drag ) + '" aria-hidden="true">⋮⋮</span>' +
					'<button type="button" class="smf-field-title" data-act="toggle" aria-expanded="' + ( isOpen ? 'true' : 'false' ) + '">' +
						'<span class="smf-type">' + esc( cfg.types[ f.type ] || f.type ) + '</span>' +
						'<span class="smf-name">' + esc( f.label || '—' ) + ( f.required ? ' <span class="smf-star" aria-hidden="true">*</span>' : '' ) + '</span>' +
						( 'half' === f.width ? '<span class="smf-half">½</span>' : '' ) +
					'</button>' +
					'<span class="smf-tools">' +
						'<button type="button" data-act="up" aria-label="' + esc( t.moveUp ) + '"' + ( 0 === i ? ' disabled' : '' ) + '>↑</button>' +
						'<button type="button" data-act="down" aria-label="' + esc( t.moveDown ) + '"' + ( i === form.fields.length - 1 ? ' disabled' : '' ) + '>↓</button>' +
						'<button type="button" data-act="copy" aria-label="' + esc( t.duplicate ) + '">⧉</button>' +
						'<button type="button" data-act="remove" class="smf-del" aria-label="' + esc( t.remove ) + '">✕</button>' +
					'</span>' +
				'</div>' +
				( isOpen ? '<div class="smf-field-body">' + body( f ) + '<p><button type="button" class="smui-btn smui-btn--ghost smui-btn--sm" data-act="toggle">' + esc( t.done ) + '</button></p></div>' : '' ) +
			'</li>';
		} ).join( '' );
	}

	/* ---------- Preview (same classes as the front end) ---------- */
	function renderPreview() {
		var h = '<div class="sm-form">';
		form.fields.forEach( function ( f, i ) {
			var req = f.required ? ' <span class="sm-req">*</span>' : '';
			var id = 'smf-pv-' + i;
			var custom = extHtml( 'preview', f, i );
			if ( custom ) {
				h += custom;
				return;
			}
			if ( 'section' !== f.type && isDisplay( f.type ) ) {
				h += '<div class="sm-display sm-display--' + esc( f.type ) + '">' + ( f.label ? '<p class="sm-display-title">' + esc( f.label ) + '</p>' : '' ) + '</div>';
				return;
			}
			if ( 'section' === f.type ) {
				h += '<div class="sm-section">' + ( f.label ? '<p class="sm-section-title">' + esc( f.label ) + '</p>' : '' ) + ( f.help ? '<p class="sm-section-text">' + esc( f.help ) + '</p>' : '' ) + '</div>';
				return;
			}
			h += '<div class="sm-field sm-field--' + esc( f.type ) + ( 'half' === f.width ? ' sm-field--half' : '' ) + ( i === open ? ' smf-pv-active' : '' ) + '">';
			if ( 'consent' === f.type ) {
				h += '<label class="sm-check"><input type="checkbox" tabindex="-1"><span>' + esc( f.label ) + req + '</span></label>';
			} else if ( 'radio' === f.type || 'choices' === f.type ) {
				h += '<p class="sm-label">' + esc( f.label ) + req + '</p><span class="sm-choices">' + optionLabels( f ).map( function ( o ) {
					return '<label class="sm-check"><input type="' + ( 'radio' === f.type ? 'radio' : 'checkbox' ) + '" tabindex="-1" name="pv' + i + '"><span>' + esc( o ) + '</span></label>';
				} ).join( '' ) + '</span>';
			} else {
				h += '<label class="sm-label" for="' + id + '">' + esc( f.label ) + req + '</label>';
				if ( 'textarea' === f.type ) {
					h += '<textarea id="' + id + '" rows="4" tabindex="-1" placeholder="' + esc( f.placeholder ) + '"></textarea>';
				} else if ( 'select' === f.type ) {
					h += '<select id="' + id + '" tabindex="-1"><option>' + esc( f.placeholder || t.choose ) + '</option>' + optionLabels( f ).map( function ( o ) { return '<option>' + esc( o ) + '</option>'; } ).join( '' ) + '</select>';
				} else {
					var type = [ 'email', 'tel', 'date', 'number', 'url' ].indexOf( f.type ) !== -1 ? f.type : 'text';
					h += '<input id="' + id + '" type="' + type + '" tabindex="-1" placeholder="' + esc( f.placeholder ) + '">';
				}
			}
			if ( f.help ) {
				h += '<p class="sm-help">' + esc( f.help ) + '</p>';
			}
			h += '</div>';
		} );
		h += '<div class="sm-actions"><button type="button" class="sm-submit" tabindex="-1">' + esc( form.settings.submit_label || t.send ) + '</button></div></div>';
		preview.innerHTML = h;
	}
	function render() {
		renderList();
		renderPreview();
	}

	/* ---------- Editing ---------- */
	function newField( type ) {
		var f = { type: type, label: cfg.types[ type ], key: '', required: false, width: 'full', placeholder: '', help: '', isNew: true };
		if ( isOptions( type ) ) {
			f.options = [ 'Option 1', 'Option 2' ];
		}
		if ( isDisplay( type ) ) {
			delete f.required;
			delete f.width;
		}
		f.key = uniqueKey( slug( f.label ) || 'field' );
		return f;
	}
	function uniqueKey( base, skip ) {
		var key = base;
		var n = 2;
		var taken = function ( k ) {
			return form.fields.some( function ( f, i ) { return i !== skip && f.key === k; } );
		};
		while ( taken( key ) ) {
			key = base + '_' + n++;
		}
		return key;
	}

	document.getElementById( 'smf-add' ).innerHTML = Object.keys( cfg.types ).map( function ( type ) {
		return '<button type="button" class="smui-btn smui-btn--ghost smui-btn--sm" data-add="' + esc( type ) + '">+ ' + esc( cfg.types[ type ] ) + '</button>';
	} ).join( '' );
	document.getElementById( 'smf-add' ).addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-add]' );
		if ( ! b ) {
			return;
		}
		form.fields.push( newField( b.getAttribute( 'data-add' ) ) );
		open = form.fields.length - 1;
		markDirty();
		render();
		var li = list.querySelector( '.is-open input[data-prop="label"]' );
		if ( li ) {
			li.focus();
			li.select();
		}
	} );

	list.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( '[data-act]' );
		if ( ! b ) {
			return;
		}
		var li = b.closest( '.smf-field' );
		var i = +li.getAttribute( 'data-i' );
		var act = b.getAttribute( 'data-act' );
		var focusAct = act;
		if ( 'toggle' === act ) {
			open = open === i ? -1 : i;
		} else if ( 'up' === act && i > 0 ) {
			form.fields.splice( i - 1, 0, form.fields.splice( i, 1 )[ 0 ] );
			open = open === i ? i - 1 : open;
			i -= 1;
			markDirty();
		} else if ( 'down' === act && i < form.fields.length - 1 ) {
			form.fields.splice( i + 1, 0, form.fields.splice( i, 1 )[ 0 ] );
			open = open === i ? i + 1 : open;
			i += 1;
			markDirty();
		} else if ( 'copy' === act ) {
			var copy = JSON.parse( JSON.stringify( form.fields[ i ] ) );
			copy.key = uniqueKey( copy.key || 'field' );
			form.fields.splice( i + 1, 0, copy );
			open = i + 1;
			markDirty();
		} else if ( 'remove' === act ) {
			if ( ! window.confirm( t.removeAsk ) ) {
				return;
			}
			form.fields.splice( i, 1 );
			open = -1;
			markDirty();
		}
		render();
		var again = list.querySelector( '.smf-field[data-i="' + i + '"] [data-act="' + focusAct + '"]' );
		if ( again && ! again.disabled ) {
			again.focus();
		}
	} );

	list.addEventListener( 'input', function ( e ) {
		var el = e.target;
		var prop = el.getAttribute( 'data-prop' );
		if ( ! prop ) {
			return;
		}
		var i = +el.closest( '.smf-field' ).getAttribute( 'data-i' );
		var f = form.fields[ i ];
		if ( 'required' === prop ) {
			f.required = el.checked;
		} else if ( 'options' === prop ) {
			f.options = el.value.split( '\n' );
		} else if ( 'max_choices' === prop ) {
			f.max_choices = parseInt( el.value, 10 ) || 0;
		} else if ( 'key' === prop ) {
			f.key = slug( el.value );
			f.keyEdited = true;
		} else if ( 'checkbox' === el.type ) {
			f[ prop ] = el.checked;
		} else {
			f[ prop ] = el.value;
			if ( 'label' === prop && f.isNew && ! f.keyEdited && ! isDisplay( f.type ) ) {
				f.key = uniqueKey( slug( el.value ) || 'field', i );
				var k = el.closest( '.smf-field' ).querySelector( '[data-prop="key"]' );
				if ( k ) {
					k.value = f.key;
				}
			}
		}
		markDirty();
		var head = el.closest( '.smf-field' ).querySelector( '.smf-name' );
		if ( head ) {
			head.innerHTML = esc( f.label || '—' ) + ( f.required ? ' <span class="smf-star" aria-hidden="true">*</span>' : '' );
		}
		renderPreview();
	} );
	list.addEventListener( 'change', function ( e ) {
		if ( 'width' === e.target.getAttribute( 'data-prop' ) || 'required' === e.target.getAttribute( 'data-prop' ) ) {
			var i = +e.target.closest( '.smf-field' ).getAttribute( 'data-i' );
			form.fields[ i ][ e.target.getAttribute( 'data-prop' ) ] = 'required' === e.target.getAttribute( 'data-prop' ) ? e.target.checked : e.target.value;
			markDirty();
			renderPreview();
		}
	} );

	/* Drag and drop (pointer users; keyboard users have the arrow buttons) */
	var dragFrom = -1;
	list.addEventListener( 'dragstart', function ( e ) {
		var li = e.target.closest( '.smf-field' );
		if ( ! li || e.target.closest( 'input, textarea, select' ) ) {
			return;
		}
		dragFrom = +li.getAttribute( 'data-i' );
		li.classList.add( 'is-dragging' );
		e.dataTransfer.effectAllowed = 'move';
		e.dataTransfer.setData( 'text/plain', String( dragFrom ) );
	} );
	list.addEventListener( 'dragover', function ( e ) {
		if ( dragFrom < 0 ) {
			return;
		}
		e.preventDefault();
		var li = e.target.closest( '.smf-field' );
		list.querySelectorAll( '.is-over' ).forEach( function ( x ) { x.classList.remove( 'is-over' ); } );
		if ( li ) {
			li.classList.add( 'is-over' );
		}
	} );
	list.addEventListener( 'drop', function ( e ) {
		e.preventDefault();
		var li = e.target.closest( '.smf-field' );
		if ( dragFrom < 0 || ! li ) {
			return;
		}
		var to = +li.getAttribute( 'data-i' );
		if ( to !== dragFrom ) {
			var moved = form.fields.splice( dragFrom, 1 )[ 0 ];
			form.fields.splice( to, 0, moved );
			open = -1;
			markDirty();
		}
		dragFrom = -1;
		render();
	} );
	list.addEventListener( 'dragend', function () {
		dragFrom = -1;
		list.querySelectorAll( '.is-dragging, .is-over' ).forEach( function ( x ) { x.classList.remove( 'is-dragging', 'is-over' ); } );
	} );

	/* Title and settings */
	document.getElementById( 'smf-title' ).addEventListener( 'input', function ( e ) {
		form.title = e.target.value;
		markDirty();
	} );
	root.querySelectorAll( '[data-setting]' ).forEach( function ( el ) {
		el.addEventListener( 'input', function () {
			form.settings[ el.getAttribute( 'data-setting' ) ] = el.value;
			markDirty();
			if ( 'submit_label' === el.getAttribute( 'data-setting' ) ) {
				renderPreview();
			}
		} );
	} );

	root.addEventListener( 'submit', function () {
		var out = JSON.parse( JSON.stringify( form ) );
		out.fields.forEach( function ( f ) {
			delete f.keyEdited;
			delete f.isNew;
			if ( Array.isArray( f.options ) ) {
				f.options = f.options.map( function ( o ) { return String( o ).trim(); } ).filter( Boolean );
			} else if ( f.options ) {
				f.options = optionLabels( f );
			}
		} );
		document.getElementById( 'smf-json' ).value = JSON.stringify( out );
		dirty = false;
	} );
	window.addEventListener( 'beforeunload', function ( e ) {
		if ( dirty ) {
			e.preventDefault();
			e.returnValue = t.unsaved;
		}
	} );

	api = {
		form: form,
		types: cfg.types,
		isDisplay: isDisplay,
		esc: esc,
		render: render,
		renderPreview: renderPreview,
		markDirty: markDirty
	};
	window.StackMimeFormsBuilderAPI = api;
	render();
	}
	// Wait for the page so add-on scripts can register first, whatever order they load in.
	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
