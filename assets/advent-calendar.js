/* Advent Calendar — opens a door, shows its content in a modal.
   Door content is fetched on demand; the server re-checks the date, so nothing
   about future doors is ever present in the page. */
( function ( $ ) {
	'use strict';

	var cfg = window.flexmiorAdvent || {};

	/* Progress comes from the server (data-opened / data-streak) and is refreshed
	   from every open response — the browser is never the source of truth, because
	   which doors count is exactly what the bonus is awarded for. */
	function readOpened( $cal ) {
		var raw = String( $cal.data( 'opened' ) || '' );
		if ( ! raw ) {
			return [];
		}
		return raw.split( ',' ).map( function ( n ) {
			return parseInt( n, 10 );
		} ).filter( function ( n ) {
			return ! isNaN( n );
		} );
	}

	function setState( $cal, opened, streak, bonusUnlocked ) {
		if ( Array.isArray( opened ) ) {
			$cal.attr( 'data-opened', opened.join( ',' ) ).data( 'opened', opened.join( ',' ) );
		}
		if ( typeof streak === 'number' ) {
			$cal.data( 'streak', streak );
			var $s = $cal.find( '.fmo-adv-streak' );
			if ( $s.length ) {
				var need = parseInt( $s.data( 'required' ), 10 ) || 0;
				$s.text( $s.text().replace( /\d+/, streak ) );
				if ( streak >= need ) {
					$s.addClass( 'is-done' );
				}
			}
		}
		if ( bonusUnlocked ) {
			$cal.find( '.fmo-adv-bonus' ).removeClass( 'is-locked' ).addClass( 'is-open' );
		}
	}

	function todayISO() {
		var d = new Date();
		var m = String( d.getMonth() + 1 ).padStart( 2, '0' );
		var day = String( d.getDate() ).padStart( 2, '0' );
		return d.getFullYear() + '-' + m + '-' + day;
	}

	/* Visual state only — the server is the authority on what may be opened. */
	function paint( $cal ) {
		if ( $cal.hasClass( 'is-gated' ) ) {
			return;   // the server already rendered every door shut
		}
		var opened = readOpened( $cal );
		var today = todayISO();
		var allowMissed = String( $cal.data( 'allow-missed' ) ) !== '0';

		$cal.find( '.fmo-adv-door' ).not( '.fmo-adv-bonus' ).each( function () {
			var $d = $( this );
			var date = $d.data( 'date' );
			var day = parseInt( $d.data( 'day' ), 10 );
			var wasOpened = opened.indexOf( day ) !== -1;

			if ( date && date > today ) {
				$d.addClass( 'is-locked' ).removeClass( 'is-open is-today is-opened' );
				return;
			}

			/* A past day that was never collected stays shut when catching up is off. */
			if ( ! allowMissed && date !== today && ! wasOpened ) {
				$d.addClass( 'is-locked is-missed' ).removeClass( 'is-open is-today is-opened' );
				return;
			}

			$d.removeClass( 'is-locked is-missed' ).addClass( 'is-open' );
			$d.toggleClass( 'is-today', date === today );
			$d.toggleClass( 'is-opened', wasOpened );
		} );
	}

	function openModal( $cal, html ) {
		$cal.find( '.fmo-adv-modal-body' ).html( html );
		$cal.find( '.fmo-adv-modal' ).prop( 'hidden', false );
		$cal.find( '.fmo-adv-close' ).trigger( 'focus' );
	}

	function closeModal( $cal ) {
		$cal.find( '.fmo-adv-modal' ).prop( 'hidden', true );
	}

	/* ── Email gate ──────────────────────────────────────────────────────── */

	function gateOpenModal( $cal ) {
		var msg = $cal.find( '.fmo-adv-gatebar-text' ).text();
		$cal.find( '.fmo-adv-modal-body' ).html(
			'<p class="fmo-adv-msg">' + msg + '</p>' +
			'<div class="fmo-adv-gate"><input type="email" class="fmo-adv-email" placeholder="' + ( cfg.emailPlaceholder || '' ) + '">' +
			'<button type="button" class="fmo-adv-gate-modal-go">' + ( cfg.emailButton || 'OK' ) + '</button></div>' +
			'<p class="fmo-adv-gate-msg"></p>'
		);
		$cal.find( '.fmo-adv-modal' ).prop( 'hidden', false );
		$cal.find( '.fmo-adv-email' ).trigger( 'focus' );
	}

	/* Send the address, then unlock the grid in place — no reload. */
	function gateSubmit( $cal, email, $btn, $msg ) {
		if ( ! email ) {
			return;
		}
		$btn.prop( 'disabled', true );
		$msg.removeClass( 'ok err' ).text( '' );

		$.post( cfg.ajax, {
			action: 'flexmior_advent_gate',
			nonce: cfg.nonce,
			email: email
		} ).done( function ( res ) {
			if ( res && res.success ) {
				$cal.removeClass( 'is-gated' ).attr( 'data-needs-email', '0' );
				$cal.find( '.fmo-adv-door' ).removeClass( 'is-gated-door' ).removeAttr( 'aria-disabled' );
				$cal.find( '.fmo-adv-gatebar' ).slideUp( 200 );
				$cal.find( '.fmo-adv-modal' ).prop( 'hidden', true );
				setState( $cal, res.data.opened, res.data.streak, false );
				paint( $cal );
				return;
			}
			$msg.addClass( 'err' ).text( ( res && res.data && res.data.message ) || cfg.error || '' );
			$btn.prop( 'disabled', false );
		} ).fail( function () {
			$msg.addClass( 'err' ).text( cfg.error || '' );
			$btn.prop( 'disabled', false );
		} );
	}

	$( document ).on( 'submit', '.fmo-adv-gateform', function ( e ) {
		e.preventDefault();
		var $f = $( this ), $cal = $f.closest( '.fmo-adv' );
		gateSubmit( $cal, ( $f.find( '.fmo-adv-gate-email' ).val() || '' ).trim(),
			$f.find( '.fmo-adv-gate-go' ), $cal.find( '.fmo-adv-gatebar .fmo-adv-gate-msg' ) );
	} );

	$( document ).on( 'click', '.fmo-adv-gate-modal-go', function () {
		var $b = $( this ), $cal = $b.closest( '.fmo-adv' );
		gateSubmit( $cal, ( $cal.find( '.fmo-adv-email' ).val() || '' ).trim(),
			$b, $cal.find( '.fmo-adv-modal .fmo-adv-gate-msg' ) );
	} );

	$( document ).on( 'click', '.fmo-adv-door', function () {
		var $door = $( this );
		var $cal = $door.closest( '.fmo-adv' );
		var day = parseInt( $door.data( 'day' ), 10 );

		/* Gated: point at the way in instead of silently doing nothing. */
		if ( $cal.hasClass( 'is-gated' ) ) {
			if ( $cal.data( 'gate-style' ) === 'modal' ) {
				gateOpenModal( $cal );
			} else {
				var $bar = $cal.find( '.fmo-adv-gatebar' );
				$bar.addClass( 'is-flash' );
				window.setTimeout( function () { $bar.removeClass( 'is-flash' ); }, 500 );
				$cal.find( '.fmo-adv-gate-email' ).trigger( 'focus' );
			}
			return;
		}

		if ( $door.hasClass( 'is-locked' ) || ! cfg.ajax ) {
			return;
		}

		openModal( $cal, '<p class="fmo-adv-msg">' + ( cfg.loading || '' ) + '</p>' );

		$.post( cfg.ajax, {
			action: 'flexmior_advent_open',
			nonce: cfg.nonce,
			day: day
		} ).done( function ( res ) {
			if ( res && res.success && res.data && res.data.html ) {
				openModal( $cal, res.data.html );
				setState( $cal, res.data.opened, res.data.streak, res.data.bonusUnlocked );
				paint( $cal );
				return;
			}
			var msg = ( res && res.data && res.data.message ) || cfg.error || '';

			/* The server asks for an address before handing out the first gift. */
			if ( res && res.data && res.data.needsEmail ) {
				openModal( $cal,
					'<p class="fmo-adv-msg">' + msg + '</p>' +
					'<div class="fmo-adv-gate">' +
						'<input type="email" class="fmo-adv-email" placeholder="' + ( cfg.emailPlaceholder || '' ) + '">' +
						'<button type="button" class="fmo-adv-email-go" data-day="' + day + '">' + ( cfg.emailButton || 'OK' ) + '</button>' +
					'</div>' );
				$cal.find( '.fmo-adv-email' ).trigger( 'focus' );
				return;
			}

			openModal( $cal, '<p class="fmo-adv-msg">' + msg + '</p>' );
			if ( res && res.data && res.data.locked ) {
				$door.addClass( 'is-locked' ).removeClass( 'is-open is-today' );
			}
		} ).fail( function () {
			openModal( $cal, '<p class="fmo-adv-msg">' + ( cfg.error || '' ) + '</p>' );
		} );
	} );

	/* Submit the gate address, then retry the same door. */
	$( document ).on( 'click', '.fmo-adv-email-go', function () {
		var $btn = $( this );
		var $cal = $btn.closest( '.fmo-adv' );
		var email = ( $cal.find( '.fmo-adv-email' ).val() || '' ).trim();
		var day = parseInt( $btn.data( 'day' ), 10 );
		if ( ! email ) {
			return;
		}
		$btn.prop( 'disabled', true );

		$.post( cfg.ajax, {
			action: 'flexmior_advent_open',
			nonce: cfg.nonce,
			day: day,
			email: email
		} ).done( function ( res ) {
			if ( res && res.success && res.data && res.data.html ) {
				$cal.attr( 'data-needs-email', '0' );
				openModal( $cal, res.data.html );
				setState( $cal, res.data.opened, res.data.streak, res.data.bonusUnlocked );
				paint( $cal );
				return;
			}
			$cal.find( '.fmo-adv-msg' ).first().text( ( res && res.data && res.data.message ) || cfg.error || '' );
			$btn.prop( 'disabled', false );
		} ).fail( function () {
			$btn.prop( 'disabled', false );
		} );
	} );

	$( document ).on( 'click', '.fmo-adv-close', function () {
		closeModal( $( this ).closest( '.fmo-adv' ) );
	} );

	$( document ).on( 'click', '.fmo-adv-modal', function ( e ) {
		if ( e.target === this ) {
			closeModal( $( this ).closest( '.fmo-adv' ) );
		}
	} );

	$( document ).on( 'keyup', function ( e ) {
		if ( e.key === 'Escape' ) {
			$( '.fmo-adv' ).each( function () { closeModal( $( this ) ); } );
		}
	} );

	$( document ).on( 'click', '.fmo-adv-copy', function () {
		var $btn = $( this );
		var code = $btn.data( 'code' );
		var done = function () {
			$btn.text( cfg.copied || 'Copied!' );
			window.setTimeout( function () { $btn.text( cfg.copy || 'Copy' ); }, 2000 );
		};

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( code ).then( done ).catch( function () {} );
			return;
		}
		var tmp = document.createElement( 'textarea' );
		tmp.value = code;
		document.body.appendChild( tmp );
		tmp.select();
		try { document.execCommand( 'copy' ); done(); } catch ( e ) {}
		document.body.removeChild( tmp );
	} );

	function start( $cal ) {
		paint( $cal );
		if ( $cal.hasClass( 'is-gated' ) && $cal.data( 'gate-style' ) === 'modal' ) {
			gateOpenModal( $cal );
		}
	}

	$( function () {
		var $cals = $( '.fmo-adv' );
		if ( ! $cals.length ) {
			return;
		}

		// The HTML may have come from a page cache, so it can carry another visitor's
		// progress and a nonce that has since expired. Ask the server for this
		// visitor's own state first; fall back to whatever is in the markup if the
		// request fails.
		$.post( cfg.ajax, { action: 'flexmior_advent_state' } )
			.done( function ( res ) {
				if ( res && res.success && res.data ) {
					if ( res.data.nonce ) {
						cfg.nonce = res.data.nonce;
					}
					$cals.each( function () {
						var $cal = $( this );
						$cal.attr( 'data-opened', ( res.data.opened || [] ).join( ',' ) )
							.data( 'opened', ( res.data.opened || [] ).join( ',' ) );
						$cal.attr( 'data-streak', res.data.streak || 0 ).data( 'streak', res.data.streak || 0 );
						$cal.toggleClass( 'is-gated', !! res.data.needsEmail );
					} );
				}
			} )
			.always( function () {
				$cals.each( function () {
					start( $( this ) );
				} );
			} );
	} );
}( jQuery ) );
