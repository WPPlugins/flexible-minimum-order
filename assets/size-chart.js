/**
 * Size Chart popup.
 *
 * The trigger button and the modal are rendered server-side, so this only opens
 * and closes the dialog. Toggling a class (rather than animating the inline
 * display) is what lets the CSS centre the box.
 */
( function () {
	'use strict';

	function init() {
		var modal = document.getElementById( 'flexmior-size-chart-popup' );

		if ( ! modal ) {
			return;
		}

		var box      = modal.querySelector( '.flexmior-size-chart-modal__box' );
		var closeBtn = modal.querySelector( '.flexmior-size-chart-modal__close' );
		var lastFocus = null;

		function open( e ) {
			if ( e ) {
				e.preventDefault();
			}

			lastFocus = document.activeElement;
			modal.classList.add( 'is-open' );
			modal.setAttribute( 'aria-hidden', 'false' );
			document.body.style.overflow = 'hidden';

			if ( closeBtn ) {
				closeBtn.focus();
			}
		}

		function close() {
			modal.classList.remove( 'is-open' );
			modal.setAttribute( 'aria-hidden', 'true' );
			document.body.style.overflow = '';

			if ( lastFocus && typeof lastFocus.focus === 'function' ) {
				lastFocus.focus();
			}
		}

		var triggers = document.querySelectorAll( '.flexmior-size-chart-popup-trigger' );
		for ( var i = 0; i < triggers.length; i++ ) {
			triggers[ i ].addEventListener( 'click', open );
		}

		if ( closeBtn ) {
			closeBtn.addEventListener( 'click', close );
		}

		// Click on the backdrop (but not inside the box) closes the dialog.
		modal.addEventListener( 'click', function ( e ) {
			if ( e.target === modal || ( box && ! box.contains( e.target ) ) ) {
				close();
			}
		} );

		document.addEventListener( 'keydown', function ( e ) {
			if ( ( 'Escape' === e.key || 'Esc' === e.key ) && modal.classList.contains( 'is-open' ) ) {
				close();
			}
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
