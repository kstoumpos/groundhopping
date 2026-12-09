/**
 * Hero photo slider — crossfades between up to 3 Ground featured images
 * behind the homepage hero. Vanilla JS, no dependencies. No-ops entirely
 * if there's nothing to slide (front-page.php only prints the
 * data-ag-hero-slider attribute when there are 2+ slides).
 *
 * Accessibility (Dec 2026):
 * - never auto-advances when the OS asks for reduced motion;
 * - a pause/play button ([data-ag-hero-toggle]) stops it for good
 *   (WCAG 2.2.2), and it also holds still while hovered or while
 *   keyboard focus is inside the hero;
 * - hidden slides are aria-hidden + inert, so screen readers and Tab
 *   only ever meet the slide that is actually showing;
 * - the active dot carries aria-current.
 */
( function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	document.querySelectorAll( '[data-ag-hero-slider]' ).forEach( function ( root ) {
		var slides = root.querySelectorAll( '[data-ag-hero-slide]' );
		var dots   = root.querySelectorAll( '[data-ag-hero-dot]' );
		var toggle = root.querySelector( '[data-ag-hero-toggle]' );

		if ( slides.length < 2 ) {
			return;
		}

		// Slides 2–3 ship without a src (see ag_hero_img_html()) so they
		// don't compete with slide 1, the LCP image. Fill them in here.
		function loadSlide( slide ) {
			var img = slide.querySelector( 'img[data-ag-src]' );
			if ( ! img ) {
				return;
			}
			if ( img.dataset.agSrcset ) {
				img.srcset = img.dataset.agSrcset;
			}
			img.src = img.dataset.agSrc;
			img.removeAttribute( 'data-ag-src' );
			img.removeAttribute( 'data-ag-srcset' );
		}
		function loadAll() {
			slides.forEach( loadSlide );
		}
		if ( 'complete' === document.readyState ) {
			setTimeout( loadAll, 1500 );
		} else {
			window.addEventListener( 'load', function () {
				setTimeout( loadAll, 1500 );
			} );
		}

		var current = 0;
		var timer   = null;
		var paused  = reduceMotion; // user's explicit choice (or OS setting)
		var held    = false;        // temporary: hover / focus inside

		function show( index ) {
			loadSlide( slides[ index ] );
			slides.forEach( function ( slide, i ) {
				var active = i === index;
				slide.classList.toggle( 'opacity-100', active );
				slide.classList.toggle( 'opacity-0', ! active );
				slide.classList.toggle( 'pointer-events-none', ! active );
				if ( active ) {
					slide.removeAttribute( 'aria-hidden' );
					slide.removeAttribute( 'inert' );
				} else {
					slide.setAttribute( 'aria-hidden', 'true' );
					slide.setAttribute( 'inert', '' );
				}
			} );
			dots.forEach( function ( dot, i ) {
				var mark = dot.querySelector( '[data-ag-hero-dot-mark]' ) || dot;
				mark.classList.toggle( 'bg-white', i === index );
				mark.classList.toggle( 'bg-white/40', i !== index );
				if ( i === index ) {
					dot.setAttribute( 'aria-current', 'true' );
				} else {
					dot.removeAttribute( 'aria-current' );
				}
			} );
			current = index;
		}

		function stop() {
			clearInterval( timer );
			timer = null;
		}

		function restart() {
			stop();
			if ( paused || held ) {
				return;
			}
			timer = setInterval( function () {
				show( ( current + 1 ) % slides.length );
			}, 6000 );
		}

		function renderToggle() {
			if ( ! toggle ) {
				return;
			}
			toggle.setAttribute( 'aria-pressed', paused ? 'true' : 'false' );
			toggle.setAttribute( 'aria-label', paused ? toggle.dataset.labelPlay : toggle.dataset.labelPause );
			toggle.querySelector( '.ag-icon-pause' ).classList.toggle( 'hidden', paused );
			toggle.querySelector( '.ag-icon-play' ).classList.toggle( 'hidden', ! paused );
		}

		dots.forEach( function ( dot, i ) {
			dot.addEventListener( 'click', function () {
				show( i );
				restart();
			} );
		} );

		if ( toggle ) {
			toggle.addEventListener( 'click', function () {
				paused = ! paused;
				renderToggle();
				restart();
			} );
		}

		function hold( on ) {
			held = on;
			restart();
		}
		root.addEventListener( 'mouseenter', function () { hold( true ); } );
		root.addEventListener( 'mouseleave', function () { hold( false ); } );
		root.addEventListener( 'focusin', function () { hold( true ); } );
		root.addEventListener( 'focusout', function ( e ) {
			if ( ! root.contains( e.relatedTarget ) ) {
				hold( false );
			}
		} );

		renderToggle();
		restart();
	} );
}() );
