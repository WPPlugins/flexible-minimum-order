/* Withdrawal from contract — three deliberate steps:
   identify the order, choose the items, then confirm separately.
   The server re-checks everything; the browser only paces the journey. */
( function ( $ ) {
	'use strict';

	var cfg = window.flexmiorWd || {};

	function esc( s ) {
		return $( '<div>' ).text( s == null ? '' : s ).html();
	}

	function show( $wd, step ) {
		$wd.find( '.fmo-wd-step' ).prop( 'hidden', true );
		$wd.find( '.fmo-wd-' + step ).prop( 'hidden', false );
	}

	function say( $wd, text, kind ) {
		$wd.find( '.fmo-wd-msg' ).removeClass( 'ok err' ).addClass( kind || '' ).text( text || '' );
	}

	/* Render the order header and its items as pickable rows. */
	function fill( $wd, data ) {
		$wd.data( 'token', data.token );

		var head = '<div class="fmo-wd-order-card">' +
			'<span><strong>' + esc( cfg.orderLbl ) + '</strong> ' + esc( data.number ) + '</span>' +
			'<span><strong>' + esc( cfg.placedLbl ) + '</strong> ' + esc( data.date ) + '</span>' +
			'<span><strong>' + esc( cfg.totalLbl ) + '</strong> ' + esc( data.total ) + '</span>' +
			( data.deadline ? '<span class="fmo-wd-deadline"><strong>' + esc( cfg.untilLbl ) + '</strong> ' + esc( data.deadline ) + '</span>' : '' ) +
			'</div>';
		$wd.find( '.fmo-wd-order-head' ).html( head );

		var rows = '';
		$.each( data.items || [], function ( _, it ) {
			var qtyField = it.qty > 1
				? '<label class="fmo-wd-qty"><span>' + esc( cfg.qtyLbl ) + '</span>' +
				  '<input type="number" min="1" max="' + it.qty + '" value="' + it.qty + '" data-item="' + it.id + '"></label>'
				: '<input type="hidden" value="1" data-item="' + it.id + '">';
			rows += '<label class="fmo-wd-item">' +
				'<input type="checkbox" class="fmo-wd-pick" value="' + it.id + '">' +
				'<span class="fmo-wd-item-body">' +
					'<span class="fmo-wd-item-name">' + esc( it.name ) + '</span>' +
					'<span class="fmo-wd-item-meta">× ' + it.qty + ' · ' + esc( it.total ) + '</span>' +
				'</span>' + qtyField +
			'</label>';
		} );
		$wd.find( '.fmo-wd-items' ).html( rows );
	}

	/* Which items are ticked, and how many of each. */
	function chosen( $wd ) {
		var out = [];
		$wd.find( '.fmo-wd-pick:checked' ).each( function () {
			var id = $( this ).val();
			var $q = $wd.find( '[data-item="' + id + '"]' );
			out.push( { id: id, qty: parseInt( $q.val(), 10 ) || 1, name: $( this ).closest( '.fmo-wd-item' ).find( '.fmo-wd-item-name' ).text() } );
		} );
		return out;
	}

	/* ── Step 1: find the order ─────────────────────────────────────────── */
	$( document ).on( 'submit', '.fmo-wd-lookup', function ( e ) {
		e.preventDefault();
		var $wd = $( this ).closest( '.fmo-wd' );
		var $btn = $wd.find( '.fmo-wd-find' );
		var order = ( $wd.find( '.fmo-wd-order' ).val() || '' ).trim();
		var email = ( $wd.find( '.fmo-wd-email' ).val() || '' ).trim();
		if ( ! order || ! email ) { return; }

		$btn.prop( 'disabled', true );
		say( $wd, cfg.working );

		$.post( cfg.ajax, {
			action: 'flexmior_wd_lookup',
			nonce: cfg.nonce,
			order: order,
			email: email
		} ).done( function ( res ) {
			if ( res && res.success && res.data ) {
				say( $wd, '' );
				fill( $wd, res.data );
				show( $wd, 'request' );
			} else {
				say( $wd, ( res && res.data && res.data.message ) || cfg.error, 'err' );
			}
		} ).fail( function () {
			say( $wd, cfg.error, 'err' );
		} ).always( function () {
			$btn.prop( 'disabled', false );
		} );
	} );

	/* Ticking an item enables its quantity box. */
	$( document ).on( 'change', '.fmo-wd-pick', function () {
		var $row = $( this ).closest( '.fmo-wd-item' );
		$row.toggleClass( 'is-picked', this.checked );
		$row.find( '.fmo-wd-qty input' ).prop( 'disabled', ! this.checked );
	} );

	/* ── Step 2 → review ────────────────────────────────────────────────── */
	$( document ).on( 'click', '.fmo-wd-review', function () {
		var $wd = $( this ).closest( '.fmo-wd' );
		var picks = chosen( $wd );
		if ( ! picks.length ) {
			say( $wd, cfg.pickOne, 'err' );
			return;
		}
		say( $wd, '' );
		var list = '';
		$.each( picks, function ( _, p ) {
			list += '<li>' + esc( p.name ) + ' × ' + p.qty + '</li>';
		} );
		var reason = ( $wd.find( '.fmo-wd-reason' ).val() || '' ).trim();
		$wd.find( '.fmo-wd-summary' ).html(
			$wd.find( '.fmo-wd-order-head' ).html() +
			'<p class="fmo-wd-sum-label"><strong>' + esc( cfg.withdraw ) + '</strong></p>' +
			'<ul class="fmo-wd-sum-list">' + list + '</ul>' +
			( reason ? '<p class="fmo-wd-sum-reason">' + esc( reason ) + '</p>' : '' )
		);
		show( $wd, 'confirm' );
	} );

	$( document ).on( 'click', '.fmo-wd-back-1', function () {
		show( $( this ).closest( '.fmo-wd' ), 'lookup' );
	} );
	$( document ).on( 'click', '.fmo-wd-back-2', function () {
		show( $( this ).closest( '.fmo-wd' ), 'request' );
	} );

	/* ── Step 3: the separate, explicit confirmation ────────────────────── */
	$( document ).on( 'click', '.fmo-wd-send', function () {
		var $wd = $( this ).closest( '.fmo-wd' );
		var $btn = $( this );
		var picks = chosen( $wd );
		if ( ! picks.length ) {
			say( $wd, cfg.pickOne, 'err' );
			return;
		}

		var payload = {
			action: 'flexmior_wd_submit',
			nonce: cfg.nonce,
			token: $wd.data( 'token' ),
			confirmed: 1,
			reason: ( $wd.find( '.fmo-wd-reason' ).val() || '' ).trim(),
			items: {}
		};
		$.each( picks, function ( _, p ) {
			payload.items[ p.id ] = p.qty;
		} );

		$btn.prop( 'disabled', true );
		say( $wd, cfg.working );

		$.post( cfg.ajax, payload ).done( function ( res ) {
			if ( res && res.success && res.data ) {
				say( $wd, '' );
				$wd.find( '.fmo-wd-done' ).html( '<p class="fmo-wd-success">' + esc( res.data.message ) + '</p>' );
				show( $wd, 'done' );
			} else {
				say( $wd, ( res && res.data && res.data.message ) || cfg.error, 'err' );
				$btn.prop( 'disabled', false );
			}
		} ).fail( function () {
			say( $wd, cfg.error, 'err' );
			$btn.prop( 'disabled', false );
		} );
	} );
}( jQuery ) );
