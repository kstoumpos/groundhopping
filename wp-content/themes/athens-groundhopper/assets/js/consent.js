/**
 * Cookie consent banner (inc/consent.php) and consent-gated Google
 * Analytics. gtag.js is only ever requested after the visitor clicks
 * "Accept statistics" — on this page or on an earlier visit (cookie
 * agConsent.cookie = "granted"). "Reject" stores "denied", stops GA if
 * it was running and removes the _ga cookies it had set.
 */
( function () {
	'use strict';

	var cfg = window.agConsent || {};
	var banner = document.getElementById( 'ag-consent' );
	var COOKIE = cfg.cookie || 'ag_consent';
	var gaLoaded = false;
	var returnFocus = null;

	function readChoice() {
		var match = document.cookie.match( new RegExp( '(?:^|; )' + COOKIE + '=(granted|denied)' ) );
		return match ? match[ 1 ] : '';
	}

	function saveChoice( value ) {
		var maxAge = ( parseInt( cfg.days, 10 ) || 180 ) * 86400;
		document.cookie = COOKIE + '=' + value + '; Max-Age=' + maxAge + '; Path=/; SameSite=Lax' +
			( 'https:' === location.protocol ? '; Secure' : '' );
	}

	function loadAnalytics() {
		var id = cfg.measurementId;
		if ( gaLoaded || ! id ) {
			return;
		}
		gaLoaded = true;
		window[ 'ga-disable-' + id ] = false;
		window.dataLayer = window.dataLayer || [];
		window.gtag = window.gtag || function () {
			window.dataLayer.push( arguments );
		};
		window.gtag( 'js', new Date() );
		window.gtag( 'config', id );
		var s = document.createElement( 'script' );
		s.async = true;
		s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent( id );
		document.head.appendChild( s );
	}

	function stopAnalytics() {
		if ( cfg.measurementId ) {
			window[ 'ga-disable-' + cfg.measurementId ] = true;
		}
		// Remove GA cookies on every domain level they might have been set on.
		var parts = location.hostname.split( '.' );
		var domains = [ '' ];
		for ( var i = 0; i < parts.length - 1; i++ ) {
			domains.push( '; Domain=.' + parts.slice( i ).join( '.' ) );
		}
		document.cookie.split( '; ' ).forEach( function ( c ) {
			var name = c.split( '=' )[ 0 ];
			if ( '_ga' === name || 0 === name.indexOf( '_ga_' ) || '_gid' === name ) {
				domains.forEach( function ( d ) {
					document.cookie = name + '=; Max-Age=0; Path=/' + d;
				} );
			}
		} );
	}

	function show() {
		if ( ! banner ) {
			return;
		}
		banner.hidden = false;
	}

	function hide() {
		if ( ! banner ) {
			return;
		}
		banner.hidden = true;
		if ( returnFocus && document.contains( returnFocus ) ) {
			returnFocus.focus();
		}
		returnFocus = null;
	}

	// Apply an earlier choice straight away.
	var choice = readChoice();
	if ( 'granted' === choice ) {
		loadAnalytics();
	} else if ( ! choice ) {
		show();
	}

	if ( banner ) {
		banner.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '[data-ag-consent]' );
			if ( ! btn ) {
				return;
			}
			var value = btn.getAttribute( 'data-ag-consent' );
			saveChoice( value );
			if ( 'granted' === value ) {
				loadAnalytics();
			} else {
				stopAnalytics();
			}
			hide();
		} );
	}

	// Escape closes a re-opened banner (only once a choice exists — a
	// first-time visitor still has to pick one).
	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && banner && ! banner.hidden && readChoice() ) {
			hide();
		}
	} );

	// "Cookie settings" in the footer re-opens the banner and moves focus
	// into it, so keyboard and screen-reader users land on the choices.
	document.addEventListener( 'click', function ( e ) {
		var opener = e.target.closest( '[data-ag-consent-open]' );
		if ( ! opener || ! banner ) {
			return;
		}
		returnFocus = opener;
		show();
		var first = banner.querySelector( '[data-ag-consent]' );
		if ( first ) {
			first.focus();
		}
	} );
}() );
