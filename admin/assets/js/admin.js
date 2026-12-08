/**
 * WPDesigner Lead Manager – admin interface (vanilla JS).
 * Talks to the wdlm/v1 REST API with the wp_rest nonce. Every server response
 * is rendered with textContent, never innerHTML, so stored data cannot inject markup.
 */
( function () {
	'use strict';

	var cfg = window.wdlmAdmin || {};
	var i18n = cfg.i18n || {};
	var app = document.querySelector( '.wdlm-app' );
	if ( ! app ) {
		return;
	}

	/* ------------------------------------------------------------------ */
	/* Helpers                                                             */
	/* ------------------------------------------------------------------ */

	function $( sel, root ) { return ( root || document ).querySelector( sel ); }
	function $$( sel, root ) { return Array.prototype.slice.call( ( root || document ).querySelectorAll( sel ) ); }

	function h( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( k === 'text' ) {
				node.textContent = attrs[ k ];
			} else if ( k === 'class' ) {
				node.className = attrs[ k ];
			} else if ( k.indexOf( 'data-' ) === 0 || k.indexOf( 'aria-' ) === 0 || k === 'type' || k === 'title' || k === 'href' ) {
				node.setAttribute( k, attrs[ k ] );
			} else {
				node[ k ] = attrs[ k ];
			}
		} );
		( children || [] ).forEach( function ( c ) {
			if ( c ) {
				node.appendChild( typeof c === 'string' ? document.createTextNode( c ) : c );
			}
		} );
		return node;
	}

	function clear( node ) {
		while ( node && node.firstChild ) {
			node.removeChild( node.firstChild );
		}
	}

	var toastTimer;
	function toast( message, isError ) {
		var box = $( '.wdlm-toast', app );
		if ( ! box ) {
			return;
		}
		box.textContent = message;
		box.className = 'wdlm-toast' + ( isError ? ' is-error' : '' );
		box.hidden = false;
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () { box.hidden = true; }, 3200 );
	}

	function api( path, options ) {
		options = options || {};
		var init = {
			method: options.method || 'GET',
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': cfg.nonce, Accept: 'application/json' }
		};
		if ( options.data ) {
			init.headers[ 'Content-Type' ] = 'application/json';
			init.body = JSON.stringify( options.data );
		}
		return fetch( cfg.root + path.replace( /^\//, '' ), init ).then( function ( r ) {
			return r.json().catch( function () { return {}; } ).then( function ( body ) {
				if ( ! r.ok ) {
					var err = new Error( ( body && body.message ) || i18n.error );
					err.status = r.status;
					throw err;
				}
				return body;
			} );
		} );
	}

	function formData( form ) {
		var out = {};
		new FormData( form ).forEach( function ( v, k ) { out[ k ] = v; } );
		return out;
	}

	function readJSON( id ) {
		var node = document.getElementById( id );
		if ( ! node ) {
			return null;
		}
		try {
			return JSON.parse( node.textContent );
		} catch ( e ) {
			return null;
		}
	}

	function store( key, value ) {
		try {
			if ( value === undefined ) {
				return window.localStorage.getItem( key );
			}
			window.localStorage.setItem( key, value );
		} catch ( e ) {}
		return null;
	}

	/* ------------------------------------------------------------------ */
	/* Navigation: collapsible sidebar + mobile drawer                     */
	/* ------------------------------------------------------------------ */

	if ( store( 'wdlmCollapsed' ) === '1' && window.innerWidth > 1200 ) {
		app.classList.add( 'is-collapsed' );
	}
	var collapseBtn = $( '[data-wdlm-collapse]', app );
	if ( collapseBtn ) {
		collapseBtn.addEventListener( 'click', function () {
			if ( window.innerWidth <= 1200 ) {
				app.classList.toggle( 'is-expanded' );
			} else {
				app.classList.toggle( 'is-collapsed' );
				store( 'wdlmCollapsed', app.classList.contains( 'is-collapsed' ) ? '1' : '0' );
			}
		} );
	}
	var openBtn = $( '[data-wdlm-drawer-open]', app );
	function setDrawer( open ) {
		app.classList.toggle( 'is-drawer-open', open );
		var backdrop = $( '.wdlm-backdrop', app );
		if ( backdrop ) {
			backdrop.hidden = ! open;
		}
		if ( openBtn ) {
			openBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		}
		if ( open ) {
			var first = $( '.wdlm-sidebar nav a', app );
			if ( first ) { first.focus(); }
		} else if ( openBtn ) {
			openBtn.focus();
		}
	}
	if ( openBtn ) {
		openBtn.addEventListener( 'click', function () { setDrawer( true ); } );
	}
	$$( '[data-wdlm-drawer-close]', app ).forEach( function ( b ) {
		b.addEventListener( 'click', function () { setDrawer( false ); } );
	} );
	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) {
			if ( app.classList.contains( 'is-drawer-open' ) ) {
				setDrawer( false );
			}
			$$( '.wdlm-modal:not([hidden])', app ).forEach( closeModal );
		}
	} );

	/* ------------------------------------------------------------------ */
	/* Confirmation before destructive actions                             */
	/* ------------------------------------------------------------------ */

	$$( '[data-wdlm-confirm]', app ).forEach( function ( link ) {
		link.addEventListener( 'click', function ( e ) {
			var type = link.getAttribute( 'data-wdlm-confirm' );
			var msg = type === 'delete' ? i18n.confirmDelete : i18n.confirmBulk;
			if ( ! window.confirm( msg ) ) {
				e.preventDefault();
			}
		} );
	} );

	/* ------------------------------------------------------------------ */
	/* Leads list: selection, bulk actions, inline status/priority         */
	/* ------------------------------------------------------------------ */

	var bulkForm = $( '[data-wdlm-bulk-form]', app );
	if ( bulkForm ) {
		var selectAll = $( '[data-wdlm-select-all]', bulkForm );
		var rows = $$( '[data-wdlm-row-cb]', bulkForm );
		var countEl = $( '[data-wdlm-selected-count]', bulkForm );
		var updateCount = function () {
			var n = rows.filter( function ( r ) { return r.checked; } ).length;
			if ( countEl ) {
				countEl.textContent = n ? n + ' ✓' : '';
			}
			if ( selectAll ) {
				selectAll.checked = n > 0 && n === rows.length;
				selectAll.indeterminate = n > 0 && n < rows.length;
			}
		};
		if ( selectAll ) {
			selectAll.addEventListener( 'change', function () {
				rows.forEach( function ( r ) { r.checked = selectAll.checked; } );
				updateCount();
			} );
		}
		rows.forEach( function ( r ) { r.addEventListener( 'change', updateCount ); } );
		bulkForm.addEventListener( 'submit', function ( e ) {
			var action = bulkForm.querySelector( '[name="bulk_action"]' ).value;
			var n = rows.filter( function ( r ) { return r.checked; } ).length;
			if ( ! action ) {
				e.preventDefault();
				toast( i18n.noAction, true );
				return;
			}
			if ( ! n ) {
				e.preventDefault();
				toast( i18n.noSelection, true );
				return;
			}
			if ( action === 'export' ) {
				return;
			}
			if ( ! window.confirm( action === 'delete' ? i18n.confirmBulkDel : i18n.confirmBulk ) ) {
				e.preventDefault();
			}
		} );
	}

	$$( '[data-wdlm-inline]', app ).forEach( function ( select ) {
		var previous = select.value;
		select.addEventListener( 'change', function () {
			var field = select.getAttribute( 'data-wdlm-inline' );
			var data = {};
			data[ field ] = select.value;
			select.disabled = true;
			api( 'leads/' + parseInt( select.getAttribute( 'data-lead-id' ), 10 ), { method: 'PATCH', data: data } )
				.then( function () {
					select.className = select.className.replace( new RegExp( 'wdlm-' + field + '-\\S+' ), 'wdlm-' + field + '-' + select.value );
					previous = select.value;
					toast( i18n.saved );
				} )
				.catch( function ( err ) {
					select.value = previous;
					toast( err.message, true );
				} )
				.finally( function () { select.disabled = false; } );
		} );
	} );

	/* ------------------------------------------------------------------ */
	/* Dashboard & reports: charts and date range                          */
	/* ------------------------------------------------------------------ */

	var dashData = readJSON( 'wdlm-dashboard-data' );
	if ( dashData && window.WDLMCharts ) {
		window.WDLMCharts.renderAll( app, dashData, i18n.noData );
	}

	function toggleCustom( select ) {
		var wrap = select.form && select.form.querySelector( '.wdlm-custom-range' );
		if ( wrap ) {
			wrap.hidden = select.value !== 'custom';
		}
	}
	$$( '[data-wdlm-range-toggle]', app ).forEach( function ( s ) {
		s.addEventListener( 'change', function () { toggleCustom( s ); } );
	} );

	var rangeForm = $( '[data-wdlm-range-form]', app );
	if ( rangeForm ) {
		var rangeSelect = $( '[data-wdlm-range]', rangeForm );
		var loadStats = function () {
			var params = new URLSearchParams();
			params.set( 'range', rangeSelect.value );
			if ( rangeSelect.value === 'custom' ) {
				params.set( 'from', rangeForm.querySelector( '[name="from"]' ).value );
				params.set( 'to', rangeForm.querySelector( '[name="to"]' ).value );
			}
			app.setAttribute( 'aria-busy', 'true' );
			return api( 'stats?' + params.toString() ).then( function ( data ) {
				var s = data.summary || {};
				$$( '[data-wdlm-stat]', app ).forEach( function ( node ) {
					var k = node.getAttribute( 'data-wdlm-stat' );
					if ( s[ k ] === undefined ) {
						return;
					}
					node.textContent = k === 'conversion_rate' ? Number( s[ k ] ).toFixed( 1 ) + '%' : Number( s[ k ] ).toLocaleString();
				} );
				window.WDLMCharts.renderAll( app, data, i18n.noData );
				var label = $( '[data-wdlm-range-label]', app );
				if ( label && data.range ) {
					label.textContent = data.range.from_local + ' – ' + data.range.to_local;
				}
				var url = new URL( window.location.href );
				url.searchParams.set( 'range', rangeSelect.value );
				[ 'from', 'to' ].forEach( function ( k ) {
					if ( rangeSelect.value === 'custom' ) {
						url.searchParams.set( k, params.get( k ) );
					} else {
						url.searchParams.delete( k );
					}
				} );
				window.history.replaceState( null, '', url.toString() );
			} ).catch( function ( err ) {
				toast( err.message, true );
			} ).finally( function () { app.removeAttribute( 'aria-busy' ); } );
		};
		rangeSelect.addEventListener( 'change', function () {
			toggleCustom( rangeSelect );
			if ( rangeSelect.value !== 'custom' ) {
				loadStats();
			}
		} );
		rangeForm.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			loadStats();
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Modal (Quick Add Lead)                                              */
	/* ------------------------------------------------------------------ */

	var lastFocus = null;
	function openModal( modal ) {
		lastFocus = document.activeElement;
		modal.hidden = false;
		var first = modal.querySelector( 'input, select, textarea' );
		if ( first ) { first.focus(); }
	}
	function closeModal( modal ) {
		modal.hidden = true;
		if ( lastFocus ) { lastFocus.focus(); }
	}
	$$( '[data-wdlm-modal-open]', app ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			var m = document.getElementById( b.getAttribute( 'data-wdlm-modal-open' ) );
			if ( m ) { openModal( m ); }
		} );
	} );
	$$( '[data-wdlm-modal-close]', app ).forEach( function ( b ) {
		b.addEventListener( 'click', function () { closeModal( b.closest( '.wdlm-modal' ) ); } );
	} );
	var quickAdd = $( '[data-wdlm-quick-add]', app );
	if ( quickAdd ) {
		quickAdd.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var err = $( '.wdlm-form-error', quickAdd );
			var data = formData( quickAdd );
			if ( ! data.name || ! data.email ) {
				err.textContent = i18n.error;
				err.hidden = false;
				return;
			}
			var btn = quickAdd.querySelector( '[type="submit"]' );
			btn.disabled = true;
			api( 'leads', { method: 'POST', data: data } ).then( function ( lead ) {
				window.location.href = lead.url;
			} ).catch( function ( ex ) {
				err.textContent = ex.message;
				err.hidden = false;
				btn.disabled = false;
			} );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Lead details                                                         */
	/* ------------------------------------------------------------------ */

	var details = $( '[data-wdlm-lead]', app );
	if ( details ) {
		var leadId = parseInt( details.getAttribute( 'data-wdlm-lead' ), 10 );
		var initial = readJSON( 'wdlm-lead-data' ) || {};

		var renderNotes = function ( notes ) {
			var list = $( '[data-wdlm-notes]', details );
			clear( list );
			if ( ! notes.length ) {
				list.appendChild( h( 'li', { 'class': 'wdlm-empty-li', text: i18n.noNotes } ) );
				list.firstChild.style.background = 'transparent';
				list.firstChild.style.border = '0';
				return;
			}
			notes.forEach( function ( n ) {
				var del = h( 'button', { type: 'button', text: i18n.delete, 'data-note-id': String( n.id ) } );
				list.appendChild( h( 'li', {}, [
					h( 'div', { 'class': 'wdlm-note-text', text: n.note } ),
					h( 'div', { 'class': 'wdlm-note-meta' }, [ h( 'span', { text: n.author + ' · ' + n.created_at } ), del ] )
				] ) );
			} );
		};

		var renderActivities = function ( items ) {
			var list = $( '[data-wdlm-activities]', details );
			clear( list );
			if ( ! items.length ) {
				list.appendChild( h( 'li', { text: i18n.noActivity } ) );
				return;
			}
			items.forEach( function ( a ) {
				list.appendChild( h( 'li', {}, [
					h( 'div', { text: a.description } ),
					h( 'div', { 'class': 'wdlm-tl-meta', text: a.user + ' · ' + a.created_at } )
				] ) );
			} );
		};

		var renderFollowups = function ( items ) {
			var list = $( '[data-wdlm-followups]', details );
			clear( list );
			if ( ! items.length ) {
				list.appendChild( h( 'li', { 'class': 'wdlm-muted', text: i18n.noFollowups } ) );
				return;
			}
			items.forEach( function ( f ) {
				var actions = h( 'div', { 'class': 'wdlm-fu-actions' } );
				if ( f.status === 'pending' ) {
					actions.appendChild( h( 'button', { type: 'button', 'class': 'wdlm-btn wdlm-btn-sm', text: i18n.complete, 'data-fu': String( f.id ), 'data-status': 'completed' } ) );
					actions.appendChild( h( 'button', { type: 'button', 'class': 'wdlm-btn wdlm-btn-sm wdlm-btn-ghost', text: i18n.cancel, 'data-fu': String( f.id ), 'data-status': 'cancelled' } ) );
				} else {
					actions.appendChild( h( 'button', { type: 'button', 'class': 'wdlm-btn wdlm-btn-sm wdlm-btn-ghost', text: i18n.reopen, 'data-fu': String( f.id ), 'data-status': 'pending' } ) );
				}
				var badges = h( 'div', {}, [
					h( 'strong', { text: f.due_at } ), ' ',
					h( 'span', { 'class': 'wdlm-badge wdlm-fu-' + f.status, text: i18n[ f.status ] || f.status } ),
					f.overdue ? h( 'span', { 'class': 'wdlm-badge wdlm-badge-danger', text: i18n.overdue } ) : null,
					f.reminded ? h( 'span', { 'class': 'wdlm-badge wdlm-badge-muted', text: i18n.reminded } ) : null
				] );
				list.appendChild( h( 'li', { 'class': ( f.overdue ? 'is-overdue' : '' ) + ( f.status !== 'pending' ? ' is-done' : '' ) }, [
					h( 'div', { 'class': 'wdlm-fu-main' }, [
						badges,
						f.description ? h( 'div', { text: f.description } ) : null,
						h( 'div', { 'class': 'wdlm-muted wdlm-small', text: i18n.assignedTo + ': ' + f.assignee } )
					] ),
					actions
				] ) );
			} );
		};

		var refresh = function ( what ) {
			var jobs = [];
			if ( what.indexOf( 'notes' ) > -1 ) {
				jobs.push( api( 'leads/' + leadId + '/notes' ).then( renderNotes ) );
			}
			if ( what.indexOf( 'followups' ) > -1 ) {
				jobs.push( api( 'leads/' + leadId + '/followups' ).then( renderFollowups ) );
			}
			jobs.push( api( 'leads/' + leadId + '/activities' ).then( renderActivities ) );
			return Promise.all( jobs );
		};

		renderNotes( initial.notes || [] );
		renderActivities( initial.activities || [] );
		renderFollowups( initial.followups || [] );

		$$( '[data-wdlm-quick]', details ).forEach( function ( select ) {
			var previous = select.value;
			select.addEventListener( 'change', function () {
				var data = {};
				data[ select.getAttribute( 'data-wdlm-quick' ) ] = select.value;
				select.disabled = true;
				api( 'leads/' + leadId, { method: 'PATCH', data: data } )
					.then( function () {
						previous = select.value;
						toast( i18n.saved );
						return refresh( [] );
					} )
					.catch( function ( err ) {
						select.value = previous;
						toast( err.message, true );
					} )
					.finally( function () { select.disabled = false; } );
			} );
		} );

		var noteForm = $( '[data-wdlm-note-form]', details );
		noteForm.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var ta = noteForm.querySelector( 'textarea' );
			if ( ! ta.value.trim() ) {
				ta.focus();
				return;
			}
			var btn = noteForm.querySelector( 'button' );
			btn.disabled = true;
			api( 'leads/' + leadId + '/notes', { method: 'POST', data: { note: ta.value } } )
				.then( function () {
					ta.value = '';
					toast( i18n.saved );
					return refresh( [ 'notes' ] );
				} )
				.catch( function ( err ) { toast( err.message, true ); } )
				.finally( function () { btn.disabled = false; } );
		} );
		$( '[data-wdlm-notes]', details ).addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '[data-note-id]' );
			if ( ! btn || ! window.confirm( i18n.confirmNote ) ) {
				return;
			}
			api( 'notes/' + parseInt( btn.getAttribute( 'data-note-id' ), 10 ), { method: 'DELETE' } )
				.then( function () { return refresh( [ 'notes' ] ); } )
				.catch( function ( err ) { toast( err.message, true ); } );
		} );

		var fuForm = $( '[data-wdlm-followup-form]', details );
		fuForm.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			var btn = fuForm.querySelector( '[type="submit"]' );
			btn.disabled = true;
			api( 'leads/' + leadId + '/followups', { method: 'POST', data: formData( fuForm ) } )
				.then( function () {
					fuForm.querySelector( '[name="description"]' ).value = '';
					toast( i18n.saved );
					return refresh( [ 'followups' ] );
				} )
				.catch( function ( err ) { toast( err.message, true ); } )
				.finally( function () { btn.disabled = false; } );
		} );
		$( '[data-wdlm-followups]', details ).addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '[data-fu]' );
			if ( ! btn ) {
				return;
			}
			var status = btn.getAttribute( 'data-status' );
			if ( status === 'cancelled' && ! window.confirm( i18n.confirmCancel ) ) {
				return;
			}
			api( 'followups/' + parseInt( btn.getAttribute( 'data-fu' ), 10 ), { method: 'PATCH', data: { status: status } } )
				.then( function () {
					toast( i18n.saved );
					return refresh( [ 'followups' ] );
				} )
				.catch( function ( err ) { toast( err.message, true ); } );
		} );
	}

	/* ------------------------------------------------------------------ */
	/* Follow-ups page                                                      */
	/* ------------------------------------------------------------------ */

	$$( '[data-wdlm-fu-action]', app ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var status = btn.getAttribute( 'data-wdlm-fu-action' );
			if ( status === 'cancelled' && ! window.confirm( i18n.confirmCancel ) ) {
				return;
			}
			btn.disabled = true;
			api( 'followups/' + parseInt( btn.getAttribute( 'data-id' ), 10 ), { method: 'PATCH', data: { status: status } } )
				.then( function () { window.location.reload(); } )
				.catch( function ( err ) {
					btn.disabled = false;
					toast( err.message, true );
				} );
		} );
	} );

	var standalone = $( '[data-wdlm-followup-standalone]', app );
	if ( standalone ) {
		var search = $( '[data-wdlm-lead-search]', standalone );
		var hidden = $( '[data-wdlm-lead-id]', standalone );
		var results = $( '.wdlm-lead-results', standalone );
		var timer;
		search.addEventListener( 'input', function () {
			hidden.value = '';
			clearTimeout( timer );
			var q = search.value.trim();
			if ( q.length < 2 ) {
				results.hidden = true;
				return;
			}
			timer = setTimeout( function () {
				api( 'leads?per_page=8&view=all&search=' + encodeURIComponent( q ) ).then( function ( leads ) {
					clear( results );
					if ( ! leads.length ) {
						results.appendChild( h( 'span', { 'class': 'wdlm-muted', text: i18n.noResults } ) );
						results.firstChild.style.padding = '10px 12px';
					}
					leads.forEach( function ( l ) {
						var b = h( 'button', { type: 'button', 'data-id': String( l.id ) }, [
							h( 'strong', { text: '#' + l.id + ' ' + l.name } ),
							h( 'span', { 'class': 'wdlm-muted', text: l.email + ( l.service ? ' · ' + l.service : '' ) } )
						] );
						b.setAttribute( 'role', 'option' );
						b.addEventListener( 'click', function () {
							hidden.value = String( l.id );
							search.value = '#' + l.id + ' ' + l.name;
							results.hidden = true;
						} );
						results.appendChild( b );
					} );
					results.hidden = false;
				} ).catch( function ( err ) { toast( err.message, true ); } );
			}, 250 );
		} );
		standalone.addEventListener( 'submit', function ( e ) {
			e.preventDefault();
			if ( ! hidden.value ) {
				toast( i18n.noSelection, true );
				search.focus();
				return;
			}
			var data = formData( standalone );
			api( 'leads/' + parseInt( hidden.value, 10 ) + '/followups', { method: 'POST', data: data } )
				.then( function () { window.location.reload(); } )
				.catch( function ( err ) { toast( err.message, true ); } );
		} );
	}
} )();
