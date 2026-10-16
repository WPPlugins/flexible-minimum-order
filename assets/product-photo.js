/* Product Photo Upload — choose, validate, preview and upload, then carry a token. */
( function ( $ ) {
	'use strict';

	var cfg = window.flexmiorPhoto || {};
	var i18n = cfg.i18n || {};

	function bytesLimit() {
		return ( parseFloat( cfg.maxMb ) || 5 ) * 1024 * 1024;
	}

	function extOk( name ) {
		var m = ( name || '' ).toLowerCase().match( /\.([a-z0-9]+)$/ );
		if ( ! m ) {
			return false;
		}
		return ( cfg.types || [ 'jpg', 'jpeg', 'png', 'gif', 'webp' ] ).indexOf( m[ 1 ] ) !== -1;
	}

	$( function () {
		var $wrap = $( '.fmo-photo' );
		if ( ! $wrap.length ) {
			return;
		}

		$wrap.each( function () {
			var $w = $( this );
			var $input = $w.find( '.fmo-photo-input' );
			var $token = $w.find( '.fmo-photo-token' );
			var $drop = $w.find( '.fmo-photo-drop' );
			var $preview = $w.find( '.fmo-photo-preview' );
			var $thumb = $w.find( '.fmo-photo-thumb' );
			var $name = $w.find( '.fmo-photo-name' );
			var $error = $w.find( '.fmo-photo-error' );

			function showError( msg ) {
				$error.text( msg ).prop( 'hidden', false );
			}
			function clearError() {
				$error.text( '' ).prop( 'hidden', true );
			}

			function reset() {
				$token.val( '' );
				$input.val( '' );
				$preview.prop( 'hidden', true );
				$thumb.attr( 'src', '' );
				$name.text( '' );
			}

			function upload( file ) {
				clearError();
				if ( ! file ) {
					return;
				}
				if ( ! extOk( file.name ) ) {
					showError( i18n.badType || 'Please choose an image.' );
					return;
				}
				if ( file.size > bytesLimit() ) {
					showError( i18n.tooBig || 'That image is too large.' );
					return;
				}

				var data = new FormData();
				data.append( 'action', 'flexmior_photo_upload' );
				data.append( 'nonce', cfg.nonce );
				data.append( 'file', file );

				$w.addClass( 'is-busy' );
				$.ajax( {
					url: cfg.ajaxurl,
					method: 'POST',
					data: data,
					processData: false,
					contentType: false
				} ).done( function ( res ) {
					if ( res && res.success && res.data && res.data.token ) {
						$token.val( res.data.token );
						$thumb.attr( 'src', res.data.url || '' );
						$name.text( res.data.name || '' );
						$preview.prop( 'hidden', false );
					} else {
						reset();
						showError( ( res && res.data && res.data.message ) || i18n.failed || 'Upload failed.' );
					}
				} ).fail( function () {
					reset();
					showError( i18n.failed || 'Upload failed.' );
				} ).always( function () {
					$w.removeClass( 'is-busy' );
				} );
			}

			$input.on( 'change', function () {
				upload( this.files && this.files[ 0 ] );
			} );

			// Drag and drop onto the box.
			$drop.on( 'dragover', function ( e ) {
				e.preventDefault();
				$w.addClass( 'is-drag' );
			} ).on( 'dragleave drop', function () {
				$w.removeClass( 'is-drag' );
			} ).on( 'drop', function ( e ) {
				var dt = e.originalEvent && e.originalEvent.dataTransfer;
				if ( dt && dt.files && dt.files.length ) {
					e.preventDefault();
					upload( dt.files[ 0 ] );
				}
			} );

			$w.on( 'click', '.fmo-photo-remove', function ( e ) {
				e.preventDefault();
				reset();
				clearError();
			} );

			// Block the form submit while a required photo is missing.
			$w.closest( 'form.cart' ).on( 'submit', function ( e ) {
				if ( '1' === String( $w.data( 'required' ) ) && ! $token.val() ) {
					e.preventDefault();
					showError( i18n.required || 'Please upload a photo first.' );
					$w[ 0 ].scrollIntoView( { block: 'center' } );
				}
			} );
		} );
	} );
} )( jQuery );
