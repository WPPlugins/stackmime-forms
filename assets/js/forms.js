/**
 * StackMime Forms front-end.
 * API for custom-built forms:  StackMimeForms.submit('quote', { name: '…', phone: '…' })
 *   → Promise<{ ok: boolean, message: string, errors: object }>
 */
( function () {
	'use strict';
	var cfg = window.StackMimeFormsConfig || { rest: '/wp-json/stackmime-forms/v1/', forms: [], minSeconds: 3, failText: 'Sorry, something went wrong.' };
	var tokens = {};

	// Works with pretty permalinks (/wp-json/…/) and plain ones (?rest_route=/…/).
	function endpoint( path, query ) {
		var u = cfg.rest + path;
		return query ? u + ( u.indexOf( '?' ) === -1 ? '?' : '&' ) + query : u;
	}

	function sleep( ms ) {
		return new Promise( function ( r ) { setTimeout( r, ms ); } );
	}

	function fetchToken( form ) {
		var p = fetch( endpoint( 'token', '_=' + Date.now() ), {
			method: 'POST',
			credentials: 'same-origin',
			cache: 'no-store',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( { form: form } )
		} )
			.then( function ( r ) { return r.json(); } )
			.then( function ( j ) {
				if ( ! j.token ) { throw new Error( 'token' ); }
				tokens[ form ] = { token: j.token, at: Date.now() };
				return tokens[ form ];
			} );
		tokens[ form ] = { pending: p };
		return p;
	}

	function getToken( form ) {
		var t = tokens[ form ];
		if ( t && t.token ) { return Promise.resolve( t ); }
		if ( t && t.pending ) { return t.pending; }
		return fetchToken( form );
	}

	function post( payload ) {
		return fetch( endpoint( 'submit' ), {
			method: 'POST',
			credentials: 'same-origin',
			cache: 'no-store',
			headers: { 'Content-Type': 'application/json' },
			body: JSON.stringify( payload )
		} ).then( function ( r ) {
			return r.json().catch( function () { return {}; } ).then( function ( j ) { return { status: r.status, json: j }; } );
		} );
	}

	function submit( form, fields, honeypot ) {
		var payload = { form: form, fields: fields || {}, _sm_hp: honeypot || '', page: location.href };
		var send = function () {
			return getToken( form ).then( function ( t ) {
				var wait = cfg.minSeconds * 1000 + 250 - ( Date.now() - t.at );
				return ( wait > 0 ? sleep( wait ) : Promise.resolve() ).then( function () {
					payload.token = t.token;
					return post( payload );
				} );
			} );
		};
		return send().then( function ( res ) {
			if ( res.json && ( 'token_retry' === res.json.code || 'token_expired' === res.json.code ) ) {
				delete tokens[ form ];
				return send(); // Fresh token, then one more try.
			}
			return res;
		} ).then( function ( res ) {
			delete tokens[ form ];
			fetchToken( form ).catch( function () {} ); // Ready for another submission.
			var j = res.json || {};
			return { ok: !! j.success, message: j.message || ( j.success ? '' : cfg.failText ), errors: j.errors || {} };
		} ).catch( function () {
			return { ok: false, message: cfg.failText, errors: {} };
		} );
	}

	window.StackMimeForms = { submit: submit, prepare: function ( f ) { getToken( f ).catch( function () {} ); } };
	( cfg.forms || [] ).forEach( function ( f ) { getToken( f ).catch( function () {} ); } );

	/* Forms rendered by the [stackmime_form] shortcode and the StackMime Form block */
	var t = cfg.i18n || {};
	function setError( el, key, text ) {
		var input = el.querySelector( '[name="' + key + '"]' ) || el.querySelector( '[name="' + key + '[]"]' );
		if ( ! input ) { return; }
		var group = input.closest( '.sm-group' );
		var target = group || input;
		target.setAttribute( 'aria-invalid', 'true' );
		var id = group ? group.id : input.id;
		var p = document.getElementById( id + '-err' );
		if ( p ) { p.textContent = text; p.hidden = false; }
	}
	// Inputs an add-on has hidden (inside [hidden]) or disabled are not sent or checked.
	function skipped( input ) {
		return input.disabled || !! input.closest( '[hidden]' );
	}
	function collect( el ) {
		var data = {};
		el.querySelectorAll( 'input, select, textarea' ).forEach( function ( input ) {
			if ( ! input.name || '_sm_hp' === input.name || skipped( input ) ) { return; }
			if ( 'radio' === input.type ) {
				if ( ! ( input.name in data ) ) { data[ input.name ] = ''; }
				if ( input.checked ) { data[ input.name ] = input.value; }
				return;
			}
			if ( 'checkbox' === input.type ) {
				if ( ! /\[\]$/.test( input.name ) ) { data[ input.name ] = input.checked ? '1' : ''; return; }
				var k = input.name.replace( /\[\]$/, '' );
				if ( input.checked ) { data[ k ] = data[ k ] ? data[ k ] + ',' + input.value : input.value; } else if ( ! ( k in data ) ) { data[ k ] = ''; }
				return;
			}
			data[ input.name ] = input.value;
		} );
		return data;
	}
	document.querySelectorAll( 'form.sm-form' ).forEach( function ( el ) {
		var id = el.getAttribute( 'data-sm-form' );
		var btn = el.querySelector( '.sm-submit' );
		var status = el.querySelector( '.sm-status' );
		// Tells add-ons which fields have errors, e.g. so a multi-step form can show the right step.
		function invalid( errors ) {
			el.dispatchEvent( new CustomEvent( 'stackmime:invalid', { bubbles: true, detail: { form: id, errors: errors } } ) );
		}
		el.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			// Add-ons (for example a multi-step form) can take over this submit by cancelling the event.
			var before = new CustomEvent( 'stackmime:beforesubmit', { bubbles: true, cancelable: true, detail: { form: id } } );
			if ( ! el.dispatchEvent( before ) ) { return; }
			var data = collect( el );
			el.querySelectorAll( '.sm-error' ).forEach( function ( p ) { p.hidden = true; p.textContent = ''; } );
			el.querySelectorAll( '[aria-invalid]' ).forEach( function ( i ) { i.removeAttribute( 'aria-invalid' ); } );
			var first = null;
			function flag( key, text ) {
				errors[ key ] = text;
				setError( el, key, text );
				if ( ! first ) { first = el.querySelector( '[name="' + key + '"], [name="' + key + '[]"]' ); }
			}
			var errors = {};
			el.querySelectorAll( '[required]' ).forEach( function ( input ) {
				if ( skipped( input ) ) { return; }
				var v = data[ input.name ];
				if ( ! v || ! String( v ).trim() ) { flag( input.name, t.required || 'This is required.' ); }
			} );
			el.querySelectorAll( '.sm-group[data-required]' ).forEach( function ( g ) {
				if ( g.closest( '[hidden]' ) ) { return; }
				var input = g.querySelector( 'input' );
				var k = input ? input.name.replace( /\[\]$/, '' ) : '';
				if ( k && ! data[ k ] ) { flag( k, t.required || 'This is required.' ); }
			} );
			el.querySelectorAll( 'input[type="email"]' ).forEach( function ( input ) {
				if ( skipped( input ) ) { return; }
				if ( input.value && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( input.value ) ) { flag( input.name, t.email || 'Please enter a valid email address.' ); }
			} );
			if ( first ) {
				status.textContent = t.missing || 'Please fill in the highlighted fields.';
				invalid( errors );
				first.focus();
				return;
			}
			btn.disabled = true;
			status.textContent = t.sending || 'Sending…';
			el.classList.remove( 'sm-sent' );
			submit( id, data, el.querySelector( '[name="_sm_hp"]' ).value ).then( function ( r ) {
				btn.disabled = false;
				if ( r.ok ) {
					el.reset();
					el.classList.add( 'sm-sent' );
					status.textContent = r.message;
					el.dispatchEvent( new CustomEvent( 'stackmime:sent', { bubbles: true, detail: { form: id } } ) );
					return;
				}
				Object.keys( r.errors ).forEach( function ( k ) { setError( el, k, r.errors[ k ] ); } );
				status.textContent = r.message;
				if ( Object.keys( r.errors ).length ) { invalid( r.errors ); }
			} );
		} );
	} );
} )();
