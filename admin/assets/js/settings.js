/**
 * WPDesigner Lead Manager – settings screen: drag-and-drop form field
 * builder and live form style preview. Vanilla JS, no dependencies.
 * Saving always goes through the normal settings form; the server
 * re-validates everything.
 */
( function () {
	'use strict';

	var i18n = ( window.wdlmSettings && window.wdlmSettings.i18n ) || {};
	function $( sel, root ) { return ( root || document ).querySelector( sel ); }
	function $$( sel, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) ); }

	/* ------------------------------------------------------------------ */
	/* Field builder                                                       */
	/* ------------------------------------------------------------------ */

	var builder = $( '[data-wdlm-field-builder]' );
	if ( builder ) {
		var list = $( '[data-fb-list]', builder );
		var tpl = $( '[data-fb-template]', builder );
		var live = $( '[data-fb-live]', builder );
		var max = parseInt( builder.getAttribute( 'data-max' ), 10 ) || 20;
		var dragging = null;

		var announce = function ( msg ) {
			if ( live ) {
				live.textContent = '';
				setTimeout( function () { live.textContent = msg; }, 30 );
			}
		};
		var rowLabel = function ( row ) {
			var t = $( '.wdlm-fb-label-text', row );
			return t ? t.textContent : '';
		};
		var fmt = function ( str, a, b ) {
			return ( str || '' ).replace( '%1$s', a ).replace( '%2$s', b ).replace( '%s', a );
		};

		/* Keep input names in DOM order so PHP receives fields in display order. */
		var renumber = function () {
			$$( '.wdlm-fb-row', list ).forEach( function ( row, i ) {
				$$( '[name]', row ).forEach( function ( input ) {
					input.name = input.name.replace( /\[fields\]\[[^\]]+\]/, '[fields][' + i + ']' );
				} );
			} );
			var customs = $$( '.wdlm-fb-row[data-custom="1"]', list ).length;
			var add = $( '[data-fb-add]', builder );
			if ( add ) {
				add.disabled = customs >= max;
				$( '[data-fb-limit]', builder ).hidden = customs < max;
			}
		};

		var move = function ( row, dir ) {
			var sibling = dir < 0 ? row.previousElementSibling : row.nextElementSibling;
			if ( ! sibling ) {
				return;
			}
			if ( dir < 0 ) {
				list.insertBefore( row, sibling );
			} else {
				list.insertBefore( sibling, row );
			}
			renumber();
			var pos = $$( '.wdlm-fb-row', list ).indexOf( row ) + 1;
			announce( fmt( i18n.moved, rowLabel( row ), pos ) );
		};

		var syncRow = function ( row ) {
			var enabled = $( '[data-fb="enabled"]', row );
			row.classList.toggle( 'is-disabled', !! enabled && ! enabled.checked );
			var type = $( '[data-fb="type"]', row );
			if ( type ) {
				var opts = $( '.wdlm-fb-options', row );
				var hasOpts = type.value === 'select' || type.value === 'radio';
				opts.hidden = ! hasOpts;
				var ph = $( '.wdlm-fb-ph', row );
				if ( ph ) {
					ph.hidden = type.value === 'checkbox' || type.value === 'radio';
				}
				var badge = $( '.wdlm-fb-type', row );
				if ( badge ) {
					badge.textContent = type.options[ type.selectedIndex ].text;
				}
			}
		};

		var bindRow = function ( row ) {
			var handle = $( '.wdlm-fb-handle', row );
			handle.addEventListener( 'dragstart', function ( e ) {
				dragging = row;
				row.classList.add( 'is-dragging' );
				e.dataTransfer.effectAllowed = 'move';
				try {
					e.dataTransfer.setData( 'text/plain', row.getAttribute( 'data-key' ) );
					e.dataTransfer.setDragImage( row, 20, 20 );
				} catch ( err ) {}
			} );
			handle.addEventListener( 'dragend', function () {
				row.classList.remove( 'is-dragging' );
				$$( '.is-drop-before, .is-drop-after', list ).forEach( function ( r ) { r.classList.remove( 'is-drop-before', 'is-drop-after' ); } );
				if ( dragging ) {
					announce( fmt( i18n.moved, rowLabel( dragging ), $$( '.wdlm-fb-row', list ).indexOf( dragging ) + 1 ) );
				}
				dragging = null;
				renumber();
			} );
			$$( '[data-fb-move]', row ).forEach( function ( b ) {
				b.addEventListener( 'click', function () {
					move( row, parseInt( b.getAttribute( 'data-fb-move' ), 10 ) );
					b.focus();
				} );
			} );
			var edit = $( '[data-fb-edit]', row );
			edit.addEventListener( 'click', function () {
				var panel = $( '.wdlm-fb-panel', row );
				panel.hidden = ! panel.hidden;
				edit.setAttribute( 'aria-expanded', panel.hidden ? 'false' : 'true' );
				row.classList.toggle( 'is-open', ! panel.hidden );
				if ( ! panel.hidden ) {
					var first = $( 'input[type="text"]', panel );
					if ( first ) {
						first.focus();
					}
				}
			} );
			var label = $( '[data-fb="label"]', row );
			label.addEventListener( 'input', function () {
				$( '.wdlm-fb-label-text', row ).textContent = label.value || '…';
			} );
			$$( '[data-fb="enabled"], [data-fb="type"]', row ).forEach( function ( el ) {
				el.addEventListener( 'change', function () { syncRow( row ); } );
			} );
			var remove = $( '[data-fb-remove]', row );
			if ( remove ) {
				remove.addEventListener( 'click', function () {
					if ( ! window.confirm( fmt( i18n.confirmRemove, rowLabel( row ) ) ) ) {
						return;
					}
					var next = row.nextElementSibling || row.previousElementSibling;
					var name = rowLabel( row );
					row.parentNode.removeChild( row );
					renumber();
					announce( fmt( i18n.removed, name ) );
					var focusTarget = next ? $( '[data-fb-edit]', next ) : $( '[data-fb-add]', builder );
					if ( focusTarget ) {
						focusTarget.focus();
					}
				} );
			}
			syncRow( row );
		};

		list.addEventListener( 'dragover', function ( e ) {
			if ( ! dragging ) {
				return;
			}
			e.preventDefault();
			e.dataTransfer.dropEffect = 'move';
			var over = e.target.closest ? e.target.closest( '.wdlm-fb-row' ) : null;
			if ( ! over || over === dragging ) {
				return;
			}
			var rect = over.getBoundingClientRect();
			var after = e.clientY > rect.top + rect.height / 2;
			list.insertBefore( dragging, after ? over.nextElementSibling : over );
		} );
		list.addEventListener( 'drop', function ( e ) {
			if ( dragging ) {
				e.preventDefault();
			}
		} );

		$$( '.wdlm-fb-row', list ).forEach( bindRow );

		var add = $( '[data-fb-add]', builder );
		add.addEventListener( 'click', function () {
			if ( $$( '.wdlm-fb-row[data-custom="1"]', list ).length >= max ) {
				return;
			}
			var key = Math.random().toString( 36 ).slice( 2, 8 ) + Date.now().toString( 36 ).slice( -3 );
			var html = tpl.innerHTML.split( '__KEY__' ).join( key ).split( '__INDEX__' ).join( String( $$( '.wdlm-fb-row', list ).length ) );
			var holder = document.createElement( 'div' );
			holder.innerHTML = html.trim();
			var row = holder.firstElementChild;
			list.appendChild( row );
			bindRow( row );
			renumber();
			$( '[data-fb-edit]', row ).click();
			var label = $( '[data-fb="label"]', row );
			label.select();
			announce( i18n.added || '' );
		} );

		// Warn before leaving with unsaved builder changes.
		var dirty = false;
		builder.addEventListener( 'input', function () { dirty = true; } );
		builder.addEventListener( 'change', function () { dirty = true; } );
		list.addEventListener( 'drop', function () { dirty = true; } );
		builder.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-fb-move], [data-fb-remove], [data-fb-add]' ) ) {
				dirty = true;
			}
		} );
		var form = builder.closest( 'form' );
		if ( form ) {
			form.addEventListener( 'submit', function () { dirty = false; } );
		}
		window.addEventListener( 'beforeunload', function ( e ) {
			if ( dirty ) {
				e.preventDefault();
				e.returnValue = '';
			}
		} );

		renumber();
	}

	/* ------------------------------------------------------------------ */
	/* Form style: presets + live preview                                  */
	/* ------------------------------------------------------------------ */

	var style = $( '[data-wdlm-style]' );
	if ( style ) {
		var presets = JSON.parse( style.getAttribute( 'data-presets' ) || '{}' );
		var vars = JSON.parse( style.getAttribute( 'data-vars' ) || '{}' );
		var wrap = $( '[data-preview] .wdlm-form-wrap', style );
		var contrastBox = $( '[data-contrast]', style );
		var custom = $( '[data-preset-custom]', style );
		var applying = false;

		var lum = function ( hex ) {
			var m = /^#?([0-9a-f]{6})$/i.exec( hex || '' );
			if ( ! m ) {
				return 1;
			}
			var n = parseInt( m[ 1 ], 16 );
			return [ ( n >> 16 ) & 255, ( n >> 8 ) & 255, n & 255 ].map( function ( c ) {
				c /= 255;
				return c <= 0.03928 ? c / 12.92 : Math.pow( ( c + 0.055 ) / 1.055, 2.4 );
			} ).reduce( function ( acc, c, i ) { return acc + c * [ 0.2126, 0.7152, 0.0722 ][ i ]; }, 0 );
		};
		var ratio = function ( a, b ) {
			var l1 = lum( a ), l2 = lum( b );
			return ( Math.max( l1, l2 ) + 0.05 ) / ( Math.min( l1, l2 ) + 0.05 );
		};
		var val = function ( key ) {
			var el = $( '[data-color="' + key + '"]', style );
			return el ? el.value : '';
		};
		var checkContrast = function () {
			if ( ! contrastBox ) {
				return;
			}
			var pairs = [
				[ 'label_color', 'form_bg', i18n.pairLabels ],
				[ 'input_text', 'input_bg', i18n.pairInputs ],
				[ 'button_text_color', 'button_color', i18n.pairButton ],
				[ 'button_hover_text', 'button_hover', i18n.pairHover ],
			];
			var low = pairs.filter( function ( p ) { return ratio( val( p[ 0 ] ), val( p[ 1 ] ) ) < 4.5; } ).map( function ( p ) { return p[ 2 ]; } );
			contrastBox.hidden = ! low.length;
			contrastBox.textContent = low.length ? fmtList( i18n.lowContrast, low.join( ', ' ) ) : '';
		};
		var fmtList = function ( str, a ) { return ( str || '' ).replace( '%s', a ); };

		var paint = function () {
			if ( ! wrap ) {
				return;
			}
			Object.keys( vars ).forEach( function ( key ) {
				var v = val( key );
				if ( v ) {
					wrap.style.setProperty( vars[ key ], v );
				}
			} );
			$$( '[data-var]', style ).forEach( function ( input ) {
				var n = parseInt( input.value, 10 );
				if ( ! isNaN( n ) ) {
					wrap.style.setProperty( input.getAttribute( 'data-var' ), n + 'px' );
				}
			} );
			$$( '[data-class-prefix]', style ).forEach( function ( select ) {
				var prefix = select.getAttribute( 'data-class-prefix' );
				Array.prototype.slice.call( wrap.classList ).forEach( function ( c ) {
					if ( c.indexOf( prefix ) === 0 ) {
						wrap.classList.remove( c );
					}
				} );
				wrap.classList.add( prefix + select.value );
			} );
			var opt = $( '[name$="[show_optional]"]', style );
			if ( opt ) {
				$$( '.wdlm-optional', wrap ).forEach( function ( s ) { s.hidden = opt.value === 'no'; } );
			}
			checkContrast();
		};

		$$( '[data-preset]', style ).forEach( function ( radio ) {
			radio.addEventListener( 'change', function () {
				var colors = presets[ radio.value ];
				if ( ! colors ) {
					return;
				}
				applying = true;
				Object.keys( colors ).forEach( function ( key ) {
					var el = $( '[data-color="' + key + '"]', style );
					if ( el ) {
						el.value = colors[ key ];
					}
				} );
				applying = false;
				paint();
			} );
		} );
		$$( '[data-color]', style ).forEach( function ( input ) {
			input.addEventListener( 'input', function () {
				if ( ! applying && custom ) {
					custom.checked = true;
				}
				paint();
			} );
		} );
		$$( '[data-var], [data-class-prefix], [name$="[show_optional]"]', style ).forEach( function ( input ) {
			input.addEventListener( 'input', paint );
			input.addEventListener( 'change', paint );
		} );
		paint();
	}
} )();
