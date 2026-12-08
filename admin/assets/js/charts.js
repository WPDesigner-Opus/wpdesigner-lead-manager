/**
 * WPDesigner Lead Manager – tiny dependency-free SVG/HTML charts.
 * All text is inserted with textContent (no HTML injection).
 */
( function ( window ) {
	'use strict';

	var SVG_NS = 'http://www.w3.org/2000/svg';
	var STATUS_COLORS = {
		new: '#2563eb', contacted: '#4f46e5', qualified: '#7c3aed',
		proposal_sent: '#d97706', converted: '#059669', lost: '#dc2626'
	};
	var PRIORITY_COLORS = { low: '#64748b', medium: '#0284c7', high: '#ea580c', urgent: '#dc2626' };
	var PALETTE = [ '#2563eb', '#0d9488', '#7c3aed', '#d97706', '#db2777', '#0891b2', '#65a30d', '#475569' ];

	function el( name, attrs ) {
		var node = document.createElementNS( SVG_NS, name );
		Object.keys( attrs || {} ).forEach( function ( k ) { node.setAttribute( k, attrs[ k ] ); } );
		return node;
	}

	function clear( container ) {
		while ( container.firstChild ) {
			container.removeChild( container.firstChild );
		}
	}

	function empty( container, message ) {
		clear( container );
		var div = document.createElement( 'div' );
		div.className = 'wdlm-chart-empty';
		div.textContent = message || '';
		container.appendChild( div );
	}

	function niceMax( v ) {
		if ( v <= 4 ) { return 4; }
		var pow = Math.pow( 10, Math.floor( Math.log10( v ) ) );
		var n = v / pow;
		var nice = n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10;
		return nice * pow;
	}

	/**
	 * Line/area chart for time series: [{label, value}].
	 */
	function line( container, points, opts ) {
		opts = opts || {};
		clear( container );
		var total = points.reduce( function ( s, p ) { return s + p.value; }, 0 );
		if ( ! points.length || ! total ) {
			empty( container, opts.emptyText );
			return;
		}
		var W = 720, H = 240, P = { t: 12, r: 12, b: 28, l: 34 };
		var iw = W - P.l - P.r, ih = H - P.t - P.b;
		var max = niceMax( Math.max.apply( null, points.map( function ( p ) { return p.value; } ) ) );
		var step = points.length > 1 ? iw / ( points.length - 1 ) : 0;
		var x = function ( i ) { return P.l + ( points.length > 1 ? i * step : iw / 2 ); };
		var y = function ( v ) { return P.t + ih - ( v / max ) * ih; };

		var svg = el( 'svg', { viewBox: '0 0 ' + W + ' ' + H, role: 'img', 'aria-label': opts.label || '' } );
		var axis = el( 'g', { 'class': 'wdlm-axis' } );
		for ( var g = 0; g <= 4; g++ ) {
			var gv = ( max / 4 ) * g;
			var gy = y( gv );
			axis.appendChild( el( 'line', { x1: P.l, x2: W - P.r, y1: gy, y2: gy, 'class': 'wdlm-gridline' } ) );
			var tl = el( 'text', { x: P.l - 6, y: gy + 4, 'text-anchor': 'end' } );
			tl.textContent = String( Math.round( gv ) );
			axis.appendChild( tl );
		}
		var every = Math.max( 1, Math.ceil( points.length / 8 ) );
		points.forEach( function ( p, i ) {
			var isLast = i === points.length - 1;
			if ( ( i % every === 0 && ( isLast || points.length - 1 - i >= every / 2 ) ) || isLast ) {
				var t = el( 'text', { x: x( i ), y: H - 8, 'text-anchor': 'middle' } );
				t.textContent = p.label;
				axis.appendChild( t );
			}
		} );
		svg.appendChild( axis );

		var d = points.map( function ( p, i ) { return ( i ? 'L' : 'M' ) + x( i ).toFixed( 1 ) + ' ' + y( p.value ).toFixed( 1 ); } ).join( ' ' );
		var area = d + ' L' + x( points.length - 1 ).toFixed( 1 ) + ' ' + ( P.t + ih ) + ' L' + x( 0 ).toFixed( 1 ) + ' ' + ( P.t + ih ) + ' Z';
		var defs = el( 'defs' );
		var grad = el( 'linearGradient', { id: 'wdlm-grad', x1: '0', x2: '0', y1: '0', y2: '1' } );
		grad.appendChild( el( 'stop', { offset: '0%', 'stop-color': '#2563eb', 'stop-opacity': '0.25' } ) );
		grad.appendChild( el( 'stop', { offset: '100%', 'stop-color': '#2563eb', 'stop-opacity': '0' } ) );
		defs.appendChild( grad );
		svg.appendChild( defs );
		svg.appendChild( el( 'path', { d: area, fill: 'url(#wdlm-grad)' } ) );
		svg.appendChild( el( 'path', { d: d, fill: 'none', stroke: '#2563eb', 'stroke-width': '2.5', 'stroke-linejoin': 'round', 'stroke-linecap': 'round' } ) );

		var tip = document.createElement( 'div' );
		tip.className = 'wdlm-tooltip';
		tip.hidden = true;

		points.forEach( function ( p, i ) {
			var c = el( 'circle', { cx: x( i ), cy: y( p.value ), r: points.length > 60 ? 0 : 3.5, fill: '#fff', stroke: '#2563eb', 'stroke-width': '2' } );
			svg.appendChild( c );
			var hit = el( 'rect', { x: x( i ) - Math.max( step / 2, 4 ), y: P.t, width: Math.max( step, 8 ), height: ih, fill: 'transparent' } );
			var title = el( 'title' );
			title.textContent = p.label + ': ' + p.value;
			hit.appendChild( title );
			hit.addEventListener( 'mouseenter', function () {
				tip.textContent = p.label + ': ' + p.value;
				tip.hidden = false;
				var rect = svg.getBoundingClientRect();
				tip.style.left = ( x( i ) / W * rect.width ) + 'px';
				tip.style.top = ( y( p.value ) / H * rect.height ) + 'px';
			} );
			hit.addEventListener( 'mouseleave', function () { tip.hidden = true; } );
			svg.appendChild( hit );
		} );

		container.appendChild( svg );
		container.appendChild( tip );
	}

	/**
	 * Horizontal bars: [{key, label, value}].
	 */
	function bars( container, items, opts ) {
		opts = opts || {};
		clear( container );
		var total = items.reduce( function ( s, it ) { return s + it.value; }, 0 );
		if ( ! items.length || ! total ) {
			empty( container, opts.emptyText );
			return;
		}
		var max = Math.max.apply( null, items.map( function ( it ) { return it.value; } ) ) || 1;
		var ul = document.createElement( 'ul' );
		ul.className = 'wdlm-bars';
		items.slice( 0, opts.limit || 10 ).forEach( function ( it, i ) {
			var li = document.createElement( 'li' );
			var label = document.createElement( 'span' );
			label.className = 'wdlm-bar-label';
			label.textContent = it.label;
			label.title = it.label;
			var track = document.createElement( 'span' );
			track.className = 'wdlm-bar-track';
			var fill = document.createElement( 'span' );
			fill.className = 'wdlm-bar-fill';
			var color = ( opts.colors && opts.colors[ it.key ] ) || PALETTE[ i % PALETTE.length ];
			fill.style.background = color;
			fill.style.width = ( it.value / max * 100 ).toFixed( 1 ) + '%';
			track.appendChild( fill );
			var val = document.createElement( 'span' );
			val.className = 'wdlm-bar-value';
			var pct = Math.round( it.value / total * 100 );
			val.textContent = it.value + ( opts.percent ? ' (' + pct + '%)' : '' );
			li.appendChild( label );
			li.appendChild( track );
			li.appendChild( val );
			ul.appendChild( li );
		} );
		container.appendChild( ul );
	}

	/**
	 * Render every [data-wdlm-chart] inside root from a dashboard payload.
	 */
	function renderAll( root, data, emptyText ) {
		root.querySelectorAll( '[data-wdlm-chart]' ).forEach( function ( c ) {
			var key = c.getAttribute( 'data-wdlm-chart' );
			if ( ! data[ key ] ) {
				return;
			}
			if ( key === 'growth' ) {
				line( c, data.growth, { emptyText: emptyText, label: c.getAttribute( 'aria-label' ) } );
			} else {
				bars( c, data[ key ], {
					emptyText: emptyText,
					percent: true,
					colors: key === 'by_status' ? STATUS_COLORS : ( key === 'by_priority' ? PRIORITY_COLORS : null )
				} );
			}
		} );
	}

	window.WDLMCharts = { line: line, bars: bars, renderAll: renderAll };
} )( window );
