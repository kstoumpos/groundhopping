/**
 * Header ticker pause button (header.php). The scroll itself is pure CSS
 * (.ag-ticker-track in src/input.css); this only toggles .is-paused on
 * the ticker and keeps the button's label/icon in step. WCAG 2.2.2:
 * text that moves for more than 5 s must be stoppable.
 */
( function () {
	'use strict';

	document.querySelectorAll( '.ag-ticker' ).forEach( function ( ticker ) {
		var button = ticker.querySelector( '.ag-ticker-toggle' );
		if ( ! button ) {
			return;
		}
		button.addEventListener( 'click', function () {
			var paused = ! ticker.classList.contains( 'is-paused' );
			ticker.classList.toggle( 'is-paused', paused );
			button.setAttribute( 'aria-pressed', paused ? 'true' : 'false' );
			button.setAttribute( 'aria-label', paused ? button.dataset.labelPlay : button.dataset.labelPause );
			button.querySelector( '.ag-icon-pause' ).classList.toggle( 'hidden', paused );
			button.querySelector( '.ag-icon-play' ).classList.toggle( 'hidden', ! paused );
		} );
	} );
}() );
