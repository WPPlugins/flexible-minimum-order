/* Email signup form — posts to the capture endpoint. */
( function ( $ ) {
	'use strict';

	var cfg = window.flexmiorSubscribe || {};

	$( document ).on( 'submit', '.fmo-sub', function ( e ) {
		e.preventDefault();

		var $form = $( this );
		var $msg = $form.find( '.fmo-sub-msg' );
		var $btn = $form.find( '.fmo-sub-btn' );
		var $consent = $form.find( '.fmo-sub-consent-box' );
		var email = ( $form.find( '.fmo-sub-email' ).val() || '' ).trim();

		$msg.removeClass( 'ok err' ).text( '' );
		if ( ! email ) {
			return;
		}
		if ( $consent.length && ! $consent.is( ':checked' ) ) {
			$msg.addClass( 'err' ).text( $consent.next( 'span' ).text() );
			return;
		}

		var label = $btn.text();
		$btn.prop( 'disabled', true ).text( cfg.wait || '' );

		$.post( cfg.ajax, {
			action: 'flexmior_subscribe',
			nonce: cfg.nonce,
			email: email,
			name: ( $form.find( '.fmo-sub-name' ).val() || '' ).trim(),
			consent: $consent.length ? 1 : 0
		} ).done( function ( res ) {
			var ok = res && res.success;
			$msg.addClass( ok ? 'ok' : 'err' ).text( ( res && res.data && res.data.message ) || '' );
			if ( ok ) {
				$form.addClass( 'is-done' );
			}
		} ).fail( function () {
			$msg.addClass( 'err' ).text( cfg.error || '' );
		} ).always( function () {
			$btn.prop( 'disabled', false ).text( label );
		} );
	} );
}( jQuery ) );
