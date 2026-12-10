/* Ecomuseo – comportamento di schede, percorsi e mappe. Tutto funziona anche senza JS:
   qui si aggiungono solo comodità (schede senza ricaricare, mappe, fisarmonica). */
( function () {
	'use strict';

	// Filtri dell'archivio: le tendine applicano subito il filtro.
	document.querySelectorAll( 'form[data-autosubmit] select' ).forEach( function ( s ) {
		s.addEventListener( 'change', function () {
			s.form.submit();
		} );
	} );

	// Letture della scheda: cambio di scheda senza ricaricare.
	var tabs = document.querySelectorAll( '.tabs [data-tab]' );
	function showTab( key, focus ) {
		tabs.forEach( function ( t ) {
			var on = t.dataset.tab === key;
			t.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			t.tabIndex = on ? 0 : -1;
			var panel = document.getElementById( 'lettura-' + t.dataset.tab );
			if ( panel ) {
				panel.hidden = ! on;
			}
			if ( on && focus ) {
				t.focus();
			}
		} );
		var url = new URL( window.location.href );
		url.searchParams.set( 'lettura', key );
		url.hash = 'letture';
		history.replaceState( null, '', url );
	}
	tabs.forEach( function ( t, i ) {
		t.tabIndex = t.getAttribute( 'aria-selected' ) === 'true' ? 0 : -1;
		t.addEventListener( 'click', function ( e ) {
			e.preventDefault();
			showTab( t.dataset.tab );
		} );
		t.addEventListener( 'keydown', function ( e ) {
			var d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
			if ( d ) {
				e.preventDefault();
				var n = tabs[ ( i + d + tabs.length ) % tabs.length ];
				showTab( n.dataset.tab, true );
			}
		} );
	} );

	// Fisarmonica delle tappe: una aperta alla volta, collegata ai pin.
	var acc = document.querySelector( '[data-acc]' );
	var pins = {};
	function setPin( i ) {
		Object.keys( pins ).forEach( function ( k ) {
			var el = pins[ k ].getElement && pins[ k ].getElement();
			var dot = el && el.querySelector( '.eco-pin' );
			if ( dot ) {
				dot.classList.toggle( 'on', String( k ) === String( i ) );
			}
		} );
	}
	function openTappa( i, scroll ) {
		if ( ! acc ) {
			return;
		}
		acc.querySelectorAll( 'details' ).forEach( function ( d ) {
			d.open = d.dataset.i === String( i );
			if ( d.open && scroll && window.innerWidth < 900 ) {
				d.scrollIntoView( { block: 'nearest' } );
			}
		} );
		setPin( i );
	}
	if ( acc ) {
		acc.addEventListener( 'toggle', function ( e ) {
			var d = e.target;
			if ( d.tagName === 'DETAILS' && d.open ) {
				acc.querySelectorAll( 'details' ).forEach( function ( x ) {
					if ( x !== d ) {
						x.open = false;
					}
				} );
				setPin( d.dataset.i );
			}
		}, true );
	}

	// Mappe. Leaflet viene caricato dopo questo script, solo nelle pagine con una mappa:
	// le mappe si disegnano quando la pagina è pronta.
	function initMaps() {
	if ( ! window.L ) {
		return;
	}
		var cfg = window.ecomuseoMappa || {};
		var stili = cfg.paesaggi || {};
	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = s == null ? '' : String( s );
		return d.innerHTML;
	}
	document.querySelectorAll( '.eco-map[data-map]' ).forEach( function ( el ) {
		var data;
		try {
			data = JSON.parse( el.dataset.map );
		} catch ( err ) {
			return;
		}
		var map = L.map( el, { scrollWheelZoom: false } ).setView( cfg.center || [ 41.882, 12.548 ], cfg.zoom || 14 );
		L.tileLayer( cfg.tiles, { maxZoom: 19, attribution: cfg.attrib } ).addTo( map );
		var bounds = [];

		( data.areas || [] ).forEach( function ( a ) {
			var layer = L.geoJSON( a.geometry, { style: { color: '#202020', weight: 1.5, fillColor: '#a1a00b', fillOpacity: 0.12 } } ).addTo( map );
			layer.bindTooltip( esc( a.nome ), { sticky: true } );
			layer.on( 'click', function () {
				window.location.href = a.url;
			} );
			bounds.push( layer.getBounds() );
		} );
		if ( data.area ) {
			var area = L.geoJSON( data.area, { style: { color: '#202020', weight: 2, fillColor: '#a1a00b', fillOpacity: 0.25 } } ).addTo( map );
			bounds.push( area.getBounds() );
		}

		data.features.forEach( function ( f ) {
			var p = f.properties;
			var c = f.geometry.coordinates;
			if ( p.forma ) {
				L.geoJSON( p.forma, { style: { color: '#a1a00b', weight: 4, fillOpacity: 0.15 } } ).addTo( map );
			}
			var st = stili[ p.paesaggio ] || null;
			var colore = st ? st.colore : '#202020';
			var html, icon;
			if ( data.numbered ) {
				html = '<span class="eco-pin n" style="--pc:' + colore + '">' + esc( p.n ) + '</span>';
				icon = L.divIcon( { html: html, className: '', iconSize: [ 32, 32 ], iconAnchor: [ 16, 16 ] } );
			} else {
				var svg = st ? '<svg viewBox="' + st.viewbox + '" aria-hidden="true"><path fill="#fff" d="' + st.path + '"/></svg>' : '';
				html = '<span class="eco-drop" style="--pc:' + colore + '">' + svg + '</span>';
				icon = L.divIcon( { html: html, className: '', iconSize: [ 30, 38 ], iconAnchor: [ 15, 38 ], popupAnchor: [ 0, -34 ] } );
			}
			var m = L.marker( [ c[ 1 ], c[ 0 ] ], {
				icon: icon,
				title: p.titolo,
				alt: p.titolo,
				keyboard: true
			} ).addTo( map );
			if ( data.numbered && acc ) {
				pins[ p.tappa ] = m;
				m.on( 'click', function () {
					openTappa( p.tappa, true );
				} );
			} else {
				m.bindPopup( '<b>' + esc( p.titolo ) + '</b>' + ( st ? esc( 'Paesaggio ' + st.nome.toLowerCase() ) + '<br>' : '' ) + ( p.tipologia ? esc( p.tipologia ) + '<br>' : '' ) + '<a href="' + esc( p.url ) + '">Apri la scheda</a>' );
			}
			if ( data.labels ) {
				m.bindTooltip( esc( p.titolo ), { direction: 'right', offset: data.numbered ? [ 12, 0 ] : [ 10, -20 ] } );
			}
			bounds.push( L.latLngBounds( [ [ c[ 1 ], c[ 0 ] ] ] ) );
		} );

		if ( bounds.length ) {
			var all = bounds[ 0 ];
			bounds.slice( 1 ).forEach( function ( b ) {
				all.extend( b );
			} );
			map.fitBounds( all, { padding: [ 30, 30 ], maxZoom: 16 } );
		}
		if ( data.numbered && acc ) {
			var open = acc.querySelector( 'details[open]' );
			setPin( open ? open.dataset.i : 0 );
		}
	} );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initMaps );
	} else {
		initMaps();
	}
}() );
