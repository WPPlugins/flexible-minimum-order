/* Health & Load Guard — dashboard actions.
   Every button posts one intent to the guard's single endpoint and reports back. */
( function ( $ ) {
	'use strict';

	var cfg = window.flexmiorPerf || {};

	var CONFIRM = {
		clear_data: 'This permanently deletes all collected monitoring data. Continue?',
		disable: 'Disable and quarantine this plugin now? It will stop loading until you re-enable it.'
	};

	function flash( $msg, text, ok ) {
		$msg.removeClass( 'ok err' ).addClass( ok ? 'ok' : 'err' ).text( text );
	}

	$( document ).on( 'click', '.fmo-perf-btn', function () {
		var $btn = $( this );
		var action = $btn.data( 'do' );
		var plugin = $btn.data( 'plugin' ) || '';
		var $msg = $( '.fmo-perf-msg' ).first();

		if ( $btn.data( 'confirm' ) && CONFIRM[ action ] && ! window.confirm( CONFIRM[ action ] ) ) {
			return;
		}

		$btn.prop( 'disabled', true );

		$.post( cfg.ajax, {
			action: 'flexmior_perf_action',
			nonce: cfg.nonce,
			do: action,
			plugin: plugin
		} ).done( function ( res ) {
			if ( res && res.success ) {
				flash( $msg, ( res.data && res.data.message ) || 'Done.', true );
				/* State-changing actions are easiest to read after a reload. */
				if ( action !== 'profile_now' ) {
					window.setTimeout( function () { window.location.reload(); }, 700 );
				} else {
					$btn.prop( 'disabled', false );
				}
				return;
			}
			flash( $msg, ( res && res.data && res.data.message ) || 'Something went wrong.', false );
			$btn.prop( 'disabled', false );
		} ).fail( function () {
			flash( $msg, 'Request failed. Please try again.', false );
			$btn.prop( 'disabled', false );
		} );
	} );

	/* Highlight the chosen reaction mode as you pick it. */
	$( document ).on( 'change', 'input[name="guard_mode"]', function () {
		$( '.fmo-perf-modes label' ).removeClass( 'is-picked' );
		$( this ).closest( 'label' ).addClass( 'is-picked' );
	} );
}( jQuery ) );

( function ( $ ) {
	'use strict';
	var cfg = window.flexmiorPerf || {};

	/* Tick a recommendation: persist it and reflect the new progress at once. */
	$( document ).on( 'change', '.fmo-perf-reco-box', function () {
		var $box = $( this );
		var $item = $box.closest( '.fmo-perf-reco-item' );
		var key = $box.data( 'key' );
		var done = $box.is( ':checked' );

		/* An auto-"good" item is satisfied regardless; others follow the tick. */
		if ( ! $item.hasClass( 'is-good' ) ) {
			$item.toggleClass( 'is-satisfied', done );
		}

		$.post( cfg.ajax, {
			action: 'flexmior_perf_action',
			nonce: cfg.nonce,
			do: 'reco_toggle',
			key: key,
			done: done ? 1 : ''
		} ).done( function ( res ) {
			if ( res && res.success && res.data ) {
				var total = res.data.total;
				var d = res.data.done;
				$( '.fmo-perf-reco-done' ).text( d );
				$( '.fmo-perf-reco-total' ).text( total );
				$( '.fmo-perf-reco-bar span' ).css( 'width', total > 0 ? Math.round( d / total * 100 ) + '%' : '0%' );
			}
		} );
	} );
}( jQuery ) );
