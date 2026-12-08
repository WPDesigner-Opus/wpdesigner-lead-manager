/**
 * WPDesigner Lead Manager – enquiry form (vanilla JS, no dependencies).
 * Client-side checks are for convenience only; the server re-validates everything.
 */
( function () {
	'use strict';

	var cfg = window.wdlmForm || { ajaxUrl: '', i18n: {} };
	var t = function ( key ) { return ( cfg.i18n && cfg.i18n[ key ] ) || ''; };
	var EMAIL_RE = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
	var PHONE_RE = /^[0-9+\-().\s]{5,50}$/;

	function setError( field, message ) {
		var wrap = field.closest( '.wdlm-field' );
		var slot = wrap ? wrap.querySelector( '.wdlm-error' ) : null;
		if ( message ) {
			field.setAttribute( 'aria-invalid', 'true' );
			if ( slot ) {
				if ( ! slot.id ) {
					slot.id = field.id + '-error';
				}
				field.setAttribute( 'aria-describedby', slot.id );
				slot.textContent = message;
			}
		} else {
			field.removeAttribute( 'aria-invalid' );
			if ( slot ) {
				slot.textContent = '';
			}
		}
	}

	var URL_RE = /^(https?:\/\/)?[^\s\/]+\.[^\s]{2,}$/i;

	function validateField( field ) {
		var msg = '';
		if ( field.type === 'radio' ) {
			var group = field.form ? field.form.querySelectorAll( 'input[type="radio"][name="' + field.name + '"]' ) : [ field ];
			var picked = Array.prototype.some.call( group, function ( r ) { return r.checked; } );
			var set = field.closest( 'fieldset' );
			if ( set && set.getAttribute( 'data-required' ) && ! picked ) {
				msg = t( 'required' );
			}
			setError( group[ 0 ], msg );
			return ! msg;
		}
		var value = field.type === 'checkbox' ? field.checked : ( field.value || '' ).trim();
		if ( field.required && ! value ) {
			if ( field.type === 'checkbox' ) {
				msg = field.getAttribute( 'data-kind' ) === 'consent' ? t( 'consent' ) : t( 'checkbox' );
			} else {
				msg = t( 'required' );
			}
		} else if ( field.type === 'email' && value && ! EMAIL_RE.test( value ) ) {
			msg = t( 'email' );
		} else if ( field.type === 'tel' && value && ! PHONE_RE.test( value ) ) {
			msg = t( 'phone' );
		} else if ( field.type === 'number' && field.validity && field.validity.badInput ) {
			msg = t( 'number' );
		} else if ( field.getAttribute( 'data-kind' ) === 'url' && value && ! URL_RE.test( value ) ) {
			msg = t( 'url' );
		}
		setError( field, msg );
		return ! msg;
	}

	function notice( form, type, message ) {
		var box = form.querySelector( '.wdlm-notice' );
		if ( ! box ) {
			return;
		}
		box.className = 'wdlm-notice is-' + type;
		box.textContent = message;
		box.hidden = false;
		if ( typeof box.scrollIntoView === 'function' ) {
			box.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
		}
	}

	function refreshToken( form ) {
		// Fetch a fresh nonce/time token so full-page caching cannot break the form.
		var body = new URLSearchParams();
		body.append( 'action', 'wdlm_form_token' );
		return fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( r ) { return r.ok ? r.json() : null; } )
			.then( function ( json ) {
				if ( json && json.success && json.data ) {
					form.querySelector( '[name="nonce"]' ).value = json.data.nonce;
					form.querySelector( '[name="ts"]' ).value = json.data.ts;
				}
			} )
			.catch( function () {} );
	}

	function init( form ) {
		if ( form.dataset.wdlmReady ) {
			return;
		}
		form.dataset.wdlmReady = '1';
		form.querySelector( '[name="page_url"]' ).value = window.location.href.slice( 0, 2000 );
		form.querySelector( '[name="referrer"]' ).value = ( document.referrer || '' ).slice( 0, 2000 );
		refreshToken( form );

		var fields = Array.prototype.filter.call(
			form.querySelectorAll( 'input:not([type="hidden"]):not([name="website"]), select, textarea' ),
			function ( f ) {
				// Validate a radio group once, through its first button.
				return f.type !== 'radio' || form.querySelector( 'input[type="radio"][name="' + f.name + '"]' ) === f;
			}
		);
		form.querySelectorAll( 'input[type="radio"]' ).forEach( function ( r ) {
			r.addEventListener( 'change', function () {
				var first = form.querySelector( 'input[type="radio"][name="' + r.name + '"]' );
				if ( first.getAttribute( 'aria-invalid' ) ) {
					validateField( first );
				}
			} );
		} );
		fields.forEach( function ( f ) {
			f.addEventListener( 'blur', function () { if ( f.value || f.type === 'checkbox' ) { validateField( f ); } } );
			f.addEventListener( 'input', function () { if ( f.getAttribute( 'aria-invalid' ) ) { validateField( f ); } } );
			f.addEventListener( 'change', function () { if ( f.getAttribute( 'aria-invalid' ) ) { validateField( f ); } } );
		} );

		form.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( form.dataset.busy ) {
				return; // Prevent double submission.
			}
			var ok = true;
			var firstInvalid = null;
			fields.forEach( function ( f ) {
				if ( ! validateField( f ) ) {
					ok = false;
					firstInvalid = firstInvalid || f;
				}
			} );
			if ( ! ok ) {
				notice( form, 'error', t( 'fix' ) );
				if ( firstInvalid ) {
					firstInvalid.focus();
				}
				return;
			}

			var button = form.querySelector( '.wdlm-submit' );
			var label = button.querySelector( '.wdlm-submit-label' );
			var original = label.textContent;
			form.dataset.busy = '1';
			button.disabled = true;
			button.classList.add( 'is-loading' );
			label.textContent = t( 'sending' );

			fetch( cfg.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: new FormData( form ) } )
				.then( function ( r ) {
					return r.json().catch( function () { return null; } );
				} )
				.then( function ( json ) {
					if ( json && json.success ) {
						var redirect = json.data.redirect || form.getAttribute( 'data-redirect' );
						if ( form.getAttribute( 'data-after' ) === 'redirect' && redirect && ! json.data.duplicate ) {
							window.location.assign( redirect );
							return;
						}
						notice( form, 'success', json.data.message );
						form.reset();
						fields.forEach( function ( f ) { setError( f, '' ); } );
						if ( form.getAttribute( 'data-after' ) === 'hide' ) {
							form.classList.add( 'is-done' );
						}
						/* Lets analytics or theme code react to a new lead. */
						form.dispatchEvent( new CustomEvent( 'wdlm:submitted', { bubbles: true } ) );
						return;
					}
					var data = ( json && json.data ) || {};
					if ( data.fields ) {
						Object.keys( data.fields ).forEach( function ( name ) {
							var f = form.querySelector( '[name="' + CSS.escape( name ) + '"]' );
							if ( f ) {
								setError( f, data.fields[ name ] );
							}
						} );
					}
					notice( form, 'error', data.message || t( 'network' ) );
				} )
				.catch( function () {
					notice( form, 'error', t( 'network' ) );
				} )
				.finally( function () {
					delete form.dataset.busy;
					button.disabled = false;
					button.classList.remove( 'is-loading' );
					label.textContent = original;
					refreshToken( form );
				} );
		} );
	}

	function boot() {
		document.querySelectorAll( 'form.wdlm-form' ).forEach( init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
	// Elementor renders widgets dynamically in the editor preview.
	window.addEventListener( 'elementor/frontend/init', boot );
} )();
