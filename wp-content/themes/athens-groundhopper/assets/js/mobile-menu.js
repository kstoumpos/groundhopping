/**
 * Mobile menu (header.php): the hamburger button shows/hides
 * #ag-mobile-menu below the lg breakpoint (phones and tablets). Closes on Escape, on picking a
 * link (so in-page anchors like /#radar don't leave it covering the page)
 * and when the window grows past the breakpoint.
 */
( function () {
	var button = document.getElementById( 'ag-menu-toggle' );
	var panel = document.getElementById( 'ag-mobile-menu' );
	if ( ! button || ! panel ) {
		return;
	}

	function setOpen( open ) {
		panel.classList.toggle( 'hidden', ! open );
		button.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		button.setAttribute( 'aria-label', open ? button.dataset.labelClose : button.dataset.labelOpen );
		button.querySelector( '.ag-icon-open' ).classList.toggle( 'hidden', open );
		button.querySelector( '.ag-icon-close' ).classList.toggle( 'hidden', ! open );
	}

	button.addEventListener( 'click', function () {
		setOpen( 'true' !== button.getAttribute( 'aria-expanded' ) );
	} );

	panel.addEventListener( 'click', function ( e ) {
		if ( e.target.closest( 'a' ) ) {
			setOpen( false );
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( 'Escape' === e.key && 'true' === button.getAttribute( 'aria-expanded' ) ) {
			setOpen( false );
			button.focus();
		}
	} );

	window.matchMedia( '(min-width: 1024px)' ).addEventListener( 'change', function ( mq ) {
		if ( mq.matches ) {
			setOpen( false );
		}
	} );
}() );
