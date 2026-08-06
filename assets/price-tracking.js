/* Price Tracking — range switch + notify-me subscription. Progressive enhancement:
   the chart is server-rendered, JS only swaps ranges and posts the sign-up. */
( function ( $ ) {
	'use strict';

	var cfg = window.flexmiorPT || {};

	function switchRange( $root, range ) {
		var pid = $root.data( 'product' );
		if ( ! pid || ! cfg.ajax ) {
			return;
		}
		var $body = $root.find( '.fmo-pt-body' );
		$body.css( 'opacity', 0.5 );
		$.post( cfg.ajax, {
			action: 'flexmior_pt_chart',
			nonce: cfg.nonce,
			product_id: pid,
			range: range
		} ).done( function ( res ) {
			if ( res && res.success && res.data && res.data.html ) {
				$body.html( res.data.html );
				$root.data( 'range', range );
			}
		} ).always( function () {
			$body.css( 'opacity', 1 );
		} );
	}

	function subscribe( $form ) {
		var $root = $form.closest( '.fmo-pt' );
		var $msg = $form.find( '.fmo-pt-notify-msg' );
		var $btn = $form.find( '.fmo-pt-notify-btn' );
		var email = ( $form.find( '.fmo-pt-notify-email' ).val() || '' ).trim();

		$msg.removeClass( 'ok err' ).text( '' );
		if ( ! email ) {
			return;
		}
		$btn.prop( 'disabled', true );
		$.post( cfg.ajax, {
			action: 'flexmior_pt_subscribe',
			nonce: cfg.nonce,
			product_id: $root.data( 'product' ),
			email: email
		} ).done( function ( res ) {
			var ok = res && res.success;
			$msg.addClass( ok ? 'ok' : 'err' ).text( ( res && res.data && res.data.message ) || '' );
			if ( ok ) {
				$form.find( '.fmo-pt-notify-email' ).val( '' );
			}
		} ).fail( function () {
			$msg.addClass( 'err' ).text( 'Error. Please try again.' );
		} ).always( function () {
			$btn.prop( 'disabled', false );
		} );
	}

	$( document ).on( 'click', '.fmo-pt-range', function () {
		var $b = $( this );
		if ( $b.hasClass( 'on' ) ) {
			return;
		}
		switchRange( $b.closest( '.fmo-pt' ), $b.data( 'range' ) );
	} );

	$( document ).on( 'submit', '.fmo-pt-notify', function ( e ) {
		e.preventDefault();
		subscribe( $( this ) );
	} );
}( jQuery ) );
