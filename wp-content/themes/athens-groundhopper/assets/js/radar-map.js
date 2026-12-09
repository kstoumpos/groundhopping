/**
 * Weekend Radar — a Leaflet map of the grounds hosting a match on the
 * upcoming Saturday/Sunday (ag_upcoming_weekend_range() in functions.php),
 * filtered by the Saturday/Sunday toggle pills. Fetches from the
 * ag_radar_map AJAX action and re-fetches on every pill click. Deliberately
 * separate from the Hopping Match Finder (assets/js/match-finder.js,
 * #ag-finder-results) — this is just a map of this one weekend, not a
 * calendar search. No-ops if the map container or the localized
 * agRadarMap object (ajaxUrl/nonce/defaultCenter/defaultZoom/leafletJs/
 * leafletCss) isn't on the page.
 *
 * Performance (Dec 2026): Leaflet (~150 KB) and the map tiles are NOT
 * loaded with the page. They load when the map is about to scroll into
 * view, or when a day pill is pressed — whichever comes first.
 */
( function () {
	'use strict';

	var mapEl = document.getElementById( 'ag-radar-map' );
	var note  = document.getElementById( 'ag-radar-unmapped-note' );
	var pills = document.querySelectorAll( '[data-ag-day]' );

	if ( ! mapEl || 'undefined' === typeof window.agRadarMap ) {
		return;
	}

	var map          = null;
	var markersLayer = null;
	var i18n         = window.agRadarMap.i18n || {};
	var loading      = false;

	function loadLeaflet( done ) {
		if ( 'undefined' !== typeof window.L ) {
			done();
			return;
		}
		if ( loading ) {
			return;
		}
		loading = true;
		var pending = 2; // the CSS and the JS: start once both are in.
		function one() {
			pending -= 1;
			if ( 0 === pending ) {
				done();
			}
		}
		var css     = document.createElement( 'link' );
		css.rel     = 'stylesheet';
		css.href    = window.agRadarMap.leafletCss;
		css.onload  = one;
		css.onerror = one;
		document.head.appendChild( css );
		var js    = document.createElement( 'script' );
		js.src    = window.agRadarMap.leafletJs;
		js.onload = one;
		document.head.appendChild( js );
	}

	function ensureMap() {
		if ( ! map ) {
			loadLeaflet( start );
		}
	}

	function start() {
	if ( map || 'undefined' === typeof window.L ) {
		return;
	}

	// cdnjs serves the marker images alongside leaflet.js, but Leaflet's own
	// auto-detection of imagePath can miss a CDN <script> tag — set it
	// explicitly rather than risk broken/invisible pins.
	L.Icon.Default.prototype.options.imagePath = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/';

	var center = ( window.agRadarMap.defaultCenter && window.agRadarMap.defaultCenter.length === 2 )
		? window.agRadarMap.defaultCenter
		: [ 37.9838, 23.7275 ];
	var zoom = window.agRadarMap.defaultZoom || 10;

	map = L.map( mapEl ).setView( center, zoom );
	L.tileLayer( 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
		maxZoom: 19,
		attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
	} ).addTo( map );

	markersLayer = L.layerGroup().addTo( map );

	fetchAndRender();
	} // start()

	function activeDays() {
		var days = [];
		pills.forEach( function ( pill ) {
			if ( 'true' === pill.getAttribute( 'aria-pressed' ) ) {
				days.push( pill.getAttribute( 'data-ag-day' ) );
			}
		} );
		return days;
	}

	function escapeHtml( str ) {
		var div = document.createElement( 'div' );
		div.textContent = String( str || '' );
		return div.innerHTML;
	}

	function renderMarkers( markers ) {
		if ( ! markersLayer ) {
			return;
		}
		markersLayer.clearLayers();

		if ( ! markers || ! markers.length ) {
			return;
		}

		var bounds = [];
		markers.forEach( function ( ground ) {
			var popupHtml = '<strong>' + escapeHtml( ground.groundName ) + '</strong><br>'
				+ ground.fixtures.map( function ( fx ) {
					var line = escapeHtml( fx.title ) + ' — ' + escapeHtml( fx.kickoff );
					if ( fx.doorPrice ) {
						line += ' · ' + escapeHtml( fx.doorPrice );
					}
					return '<a href="' + encodeURI( fx.url ) + '" style="color:inherit;">' + line + '</a>';
				} ).join( '<br>' )
				+ '<br><a href="' + encodeURI( ground.groundUrl ) + '">' + escapeHtml( i18n.groundGuide || 'Ground guide' ) + ' &rarr;</a>';

			markersLayer.addLayer( L.marker( [ ground.lat, ground.lng ] ).bindPopup( popupHtml ) );
			bounds.push( [ ground.lat, ground.lng ] );
		} );

		if ( bounds.length > 1 ) {
			map.fitBounds( bounds, { padding: [ 30, 30 ] } );
		} else if ( 1 === bounds.length ) {
			map.setView( bounds[ 0 ], 14 );
		}
	}

	function updateNote( unmappedCount ) {
		if ( ! note ) {
			return;
		}
		if ( unmappedCount > 0 ) {
			note.textContent = String( ( 1 === unmappedCount ? i18n.unmappedOne : i18n.unmappedMany ) || '%d' )
				.replace( '%d', unmappedCount );
			note.classList.remove( 'hidden' );
		} else {
			note.textContent = '';
			note.classList.add( 'hidden' );
		}
	}

	function fetchAndRender() {
		if ( ! map ) {
			ensureMap(); // start() fetches once Leaflet is in.
			return;
		}
		var days = activeDays();

		if ( ! days.length ) {
			renderMarkers( [] );
			if ( note ) {
				note.textContent = i18n.pickADay || 'Select Saturday or Sunday to see this weekend’s matches.';
				note.classList.remove( 'hidden' );
			}
			return;
		}

		var body = new FormData();
		body.append( 'action', 'ag_radar_map' );
		body.append( 'nonce', window.agRadarMap.nonce );
		body.append( 'ag_lang', window.agRadarMap.lang || 'en' );
		days.forEach( function ( day ) {
			body.append( 'days[]', day );
		} );

		fetch( window.agRadarMap.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) { return response.json(); } )
			.then( function ( json ) {
				if ( json && json.success && json.data ) {
					renderMarkers( json.data.markers );
					updateNote( json.data.unmapped_count || 0 );
				}
			} )
			.catch( function () {
				/* Network hiccup — leave the last known-good markers on the map. */
			} );
	}

	pills.forEach( function ( pill ) {
		pill.addEventListener( 'click', function () {
			var nowActive = 'true' !== pill.getAttribute( 'aria-pressed' );
			pill.setAttribute( 'aria-pressed', nowActive ? 'true' : 'false' );
			pill.classList.toggle( 'outline-white', nowActive );
			pill.classList.toggle( 'outline-transparent', ! nowActive );
			fetchAndRender();
		} );
	} );

	// Load the map shortly before it scrolls into view.
	if ( 'IntersectionObserver' in window ) {
		var io = new IntersectionObserver( function ( entries ) {
			if ( entries.some( function ( e ) { return e.isIntersecting; } ) ) {
				io.disconnect();
				ensureMap();
			}
		}, { rootMargin: '400px 0px' } );
		io.observe( mapEl );
	} else {
		ensureMap();
	}
}() );
