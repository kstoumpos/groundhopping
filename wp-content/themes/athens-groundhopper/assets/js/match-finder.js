/**
 * Hopping Match Finder — wires the homepage filter bar (month, area, tier
 * pills) to its OWN results grid, #ag-finder-results, via AJAX. Calls the
 * ag_filter_fixtures action (functions.php), which re-runs the fixtures
 * query with the filters applied and returns fixture-card markup. This is
 * deliberately separate from Weekend Radar's map (assets/js/radar-map.js,
 * #ag-radar-map) — Match Finder searches the whole calendar by month,
 * Weekend Radar is just a map of this coming Saturday/Sunday. No-ops
 * entirely if the finder markup or the localized agMatchFinder object
 * (ajaxUrl/nonce) isn't on the page.
 */
( function () {
	'use strict';

	var monthSelect = document.getElementById( 'ag-finder-month' );
	var areaSelect  = document.getElementById( 'ag-finder-area' );
	var results     = document.getElementById( 'ag-finder-results' );
	var pills       = document.querySelectorAll( '[data-ag-tier]' );

	if ( ! results || 'undefined' === typeof window.agMatchFinder ) {
		return;
	}

	function activeTiers() {
		var tiers = [];
		pills.forEach( function ( pill ) {
			if ( 'true' === pill.getAttribute( 'aria-pressed' ) ) {
				tiers.push( pill.getAttribute( 'data-ag-tier' ) );
			}
		} );
		return tiers;
	}

	function fetchResults() {
		results.setAttribute( 'aria-busy', 'true' );

		var body = new FormData();
		body.append( 'action', 'ag_filter_fixtures' );
		body.append( 'nonce', window.agMatchFinder.nonce );
		body.append( 'ag_lang', window.agMatchFinder.lang || 'en' );
		body.append( 'month', monthSelect && monthSelect.value ? monthSelect.value : '' );
		body.append( 'area', areaSelect && areaSelect.value ? areaSelect.value : '' );
		activeTiers().forEach( function ( tier ) {
			body.append( 'tiers[]', tier );
		} );

		fetch( window.agMatchFinder.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: body,
		} )
			.then( function ( response ) { return response.json(); } )
			.then( function ( json ) {
				if ( json && json.success && json.data && 'string' === typeof json.data.html ) {
					results.innerHTML = json.data.html;
				}
			} )
			.catch( function () {
				/* Network hiccup — leave the last known-good results on screen. */
			} )
			.then( function () {
				results.removeAttribute( 'aria-busy' );
			} );
	}

	if ( monthSelect ) {
		monthSelect.addEventListener( 'change', fetchResults );
	}
	if ( areaSelect ) {
		areaSelect.addEventListener( 'change', fetchResults );
	}
	pills.forEach( function ( pill ) {
		pill.addEventListener( 'click', function () {
			var nowActive = 'true' !== pill.getAttribute( 'aria-pressed' );
			pill.setAttribute( 'aria-pressed', nowActive ? 'true' : 'false' );
			pill.classList.toggle( 'outline-white', nowActive );
			pill.classList.toggle( 'outline-transparent', ! nowActive );
			fetchResults();
		} );
	} );
}() );
