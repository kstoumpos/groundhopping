/**
 * Single Ground page — a small static Leaflet map pinning this one
 * ground's location. No AJAX: the ground's lat/lng/title/zoom come from
 * the localized agGroundMap object (see ag_enqueue_ground_map() in
 * functions.php). No-ops if the map container, Leaflet, or that object
 * isn't on the page — a ground with no ag_lat/ag_lng yet never prints the
 * container (see single-ground.php), so there's nothing to initialize.
 */
( function () {
	'use strict';

	var mapEl = document.getElementById( 'ag-ground-map' );

	if ( ! mapEl || 'undefined' === typeof window.L || 'undefined' === typeof window.agGroundMap ) {
		return;
	}

	// cdnjs serves the marker images alongside leaflet.js, but Leaflet's own
	// auto-detection of imagePath can miss a CDN <script> tag — set it
	// explicitly rather than risk a broken/invisible pin.
	L.Icon.Default.prototype.options.imagePath = 'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/';

	var lat  = parseFloat( window.agGroundMap.lat );
	var lng  = parseFloat( window.agGroundMap.lng );
	var zoom = window.agGroundMap.zoom || 15;

	// scrollWheelZoom off: a ground this size on a long content page
	// shouldn't hijack the page scroll the moment the cursor passes over it.
	var map = L.map( mapEl, { scrollWheelZoom: false } ).setView( [ lat, lng ], zoom );
	L.tileLayer( 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
		maxZoom: 19,
		attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
	} ).addTo( map );

	L.marker( [ lat, lng ] ).addTo( map ).bindPopup( window.agGroundMap.title || '' );
}() );
