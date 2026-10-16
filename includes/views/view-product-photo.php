<?php
/**
 * View: product_photo_page_html — Product Photo Upload settings.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

// The customisable customer texts: key => admin label + help.
$fmo_ph_fields = array(
	'label'    => array( __( 'Field label (default)', 'flexible-minimum-order' ), __( 'Shown above the field when a product sets no label of its own.', 'flexible-minimum-order' ) ),
	'choose'   => array( __( 'Choose-image button', 'flexible-minimum-order' ), '' ),
	'hint'     => array( __( 'Hint under the button', 'flexible-minimum-order' ), __( 'Use {formats} for the format list and {max} for the size limit.', 'flexible-minimum-order' ) ),
	'remove'   => array( __( 'Remove button', 'flexible-minimum-order' ), '' ),
	'required' => array( __( 'Message when a required photo is missing', 'flexible-minimum-order' ), '' ),
	'too_big'  => array( __( 'Error: image too large', 'flexible-minimum-order' ), '' ),
	'bad_type' => array( __( 'Error: wrong file type', 'flexible-minimum-order' ), '' ),
);

$fmo_ph_all_formats = Flexmior_Feature_Product_Photo::all_formats();

// ── Save ────────────────────────────────────────────────────────────────────────
if ( isset( $_POST['flexmior_save_photo'] ) ) {
	if ( isset( $_POST['flexmior_photo_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_photo_nonce'] ) ), 'flexmior_save_photo' ) ) {
		update_option( 'flexmior_photo_max_mb', max( 1, min( 64, absint( wp_unslash( $_POST['flexmior_photo_max_mb'] ?? 5 ) ) ) ) );
		update_option( 'flexmior_photo_allow_guests', isset( $_POST['flexmior_photo_allow_guests'] ) ? 1 : 0 );

		$fmo_posted_accent = isset( $_POST['flexmior_photo_accent'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_photo_accent'] ) ) : '';
		update_option( 'flexmior_photo_accent', $fmo_posted_accent ? $fmo_posted_accent : '#2271b1' );

		// Formats — keep only known keys, never save an empty set.
		$fmo_posted_formats = isset( $_POST['flexmior_photo_formats'] ) && is_array( $_POST['flexmior_photo_formats'] )
			? array_map( 'sanitize_key', wp_unslash( $_POST['flexmior_photo_formats'] ) )
			: array();
		$fmo_posted_formats = array_values( array_intersect( array_keys( $fmo_ph_all_formats ), $fmo_posted_formats ) );
		update_option( 'flexmior_photo_formats', $fmo_posted_formats ? $fmo_posted_formats : array_keys( $fmo_ph_all_formats ) );

		// Texts — a default set (lang key '') plus any language overrides. The
		// nested array is sanitised field by field in the loop below.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value is run through sanitize_text_field() before use.
		$fmo_texts_in  = isset( $_POST['flexmior_photo_texts'] ) && is_array( $_POST['flexmior_photo_texts'] ) ? wp_unslash( $_POST['flexmior_photo_texts'] ) : array();
		$fmo_texts_out = array();
		foreach ( $fmo_texts_in as $fmo_lang => $fmo_set ) {
			$fmo_lang = ( 'default' === $fmo_lang ) ? '' : strtolower( preg_replace( '/[^a-z]/i', '', (string) $fmo_lang ) );
			if ( ! is_array( $fmo_set ) ) {
				continue;
			}
			$fmo_clean = array();
			foreach ( array_keys( $fmo_ph_fields ) as $fmo_key ) {
				$fmo_val = isset( $fmo_set[ $fmo_key ] ) ? sanitize_text_field( $fmo_set[ $fmo_key ] ) : '';
				if ( '' !== $fmo_val ) {
					$fmo_clean[ $fmo_key ] = $fmo_val;
				}
			}
			// Skip a named language block with no code and no content.
			if ( '' === $fmo_lang && empty( $fmo_clean ) ) {
				continue;
			}
			if ( '' !== $fmo_lang || ! empty( $fmo_clean ) ) {
				$fmo_texts_out[ $fmo_lang ] = $fmo_clean;
			}
		}
		update_option( 'flexmior_photo_texts', $fmo_texts_out );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'flexible-minimum-order' ) . '</p></div>';
	}
}

$fmo_ph_max      = max( 1, (int) get_option( 'flexmior_photo_max_mb', 5 ) );
$fmo_ph_guests   = (bool) get_option( 'flexmior_photo_allow_guests', 1 );
$fmo_ph_accent   = sanitize_hex_color( (string) get_option( 'flexmior_photo_accent', '#2271b1' ) );
$fmo_ph_accent   = $fmo_ph_accent ? $fmo_ph_accent : '#2271b1';
$fmo_ph_formats  = Flexmior_Feature_Product_Photo::enabled_formats();
$fmo_ph_texts    = get_option( 'flexmior_photo_texts', array() );
$fmo_ph_texts    = is_array( $fmo_ph_texts ) ? $fmo_ph_texts : array();

// Build the list of blocks to render: the default set first, then each language.
$fmo_ph_blocks = array( '' => isset( $fmo_ph_texts[''] ) ? $fmo_ph_texts[''] : array() );
foreach ( $fmo_ph_texts as $fmo_k => $fmo_v ) {
	if ( '' !== $fmo_k ) {
		$fmo_ph_blocks[ $fmo_k ] = $fmo_v;
	}
}

global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$fmo_ph_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value = %s", '_flexmior_photo_enabled', 'yes' ) );

/**
 * Render one text block's fields (default or a language).
 *
 * @param string $lang   Language key ('' for default).
 * @param array  $values Saved values for this block.
 * @param array  $fields Field definitions.
 * @return void
 */
function flexmior_ph_block( $lang, $values, $fields ) {
	$name_lang = '' === $lang ? 'default' : $lang;
	$is_def    = ( '' === $lang );
	?>
	<div class="fmo-ph-lang<?php echo $is_def ? ' is-default' : ''; ?>" data-lang="<?php echo esc_attr( $name_lang ); ?>">
		<div class="fmo-ph-lang-head">
			<?php if ( $is_def ) : ?>
				<strong><?php esc_html_e( 'Default (English / fallback)', 'flexible-minimum-order' ); ?></strong>
				<span class="fmo-ph-lang-note"><?php esc_html_e( 'Used when no language below matches. Leave a field empty to keep the built-in text.', 'flexible-minimum-order' ); ?></span>
			<?php else : ?>
				<label class="fmo-ph-lang-code">
					<?php esc_html_e( 'Language code', 'flexible-minimum-order' ); ?>
					<input type="text" class="fmo-ph-code" value="<?php echo esc_attr( $lang ); ?>" maxlength="5" placeholder="bg" size="4">
				</label>
				<button type="button" class="button-link fmo-ph-lang-remove"><?php esc_html_e( 'Remove language', 'flexible-minimum-order' ); ?></button>
			<?php endif; ?>
		</div>
		<div class="fmo-ph-lang-fields">
			<?php foreach ( $fields as $fmo_key => $fmo_meta ) : ?>
				<div class="fmo-ph-field">
					<label class="h"><?php echo esc_html( $fmo_meta[0] ); ?></label>
					<input type="text" class="large-text fmo-ph-text" data-key="<?php echo esc_attr( $fmo_key ); ?>"
						name="<?php echo esc_attr( 'flexmior_photo_texts[' . $name_lang . '][' . $fmo_key . ']' ); ?>"
						value="<?php echo esc_attr( isset( $values[ $fmo_key ] ) ? $values[ $fmo_key ] : '' ); ?>">
					<?php if ( '' !== $fmo_meta[1] ) : ?>
						<small><?php echo esc_html( $fmo_meta[1] ); ?></small>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}
?>

<style>
.fmo-ph-grid { display: grid; grid-template-columns: minmax(0, 1.6fr) minmax(280px, 1fr); gap: 20px; align-items: start; margin-top: 24px; }
@media (max-width: 960px) { .fmo-ph-grid { grid-template-columns: 1fr; } }
.fmo-ph-field { margin-bottom: 18px; }
.fmo-ph-field label.h { display: block; font-weight: 600; margin-bottom: 6px; color: #1d2327; }
.fmo-ph-field input[type="number"] { width: 90px; }
.fmo-ph-field small { display: block; margin-top: 4px; color: #646970; font-size: 12px; }
.fmo-ph-check { display: flex; align-items: flex-start; gap: 10px; margin: 0; cursor: pointer; }
.fmo-ph-check input { margin-top: 3px; }
.fmo-ph-steps { margin: 0; padding-left: 18px; }
.fmo-ph-steps li { margin: 0 0 8px; color: #3c434a; font-size: 13px; line-height: 1.6; }
.fmo-ph-badge { display: inline-block; font-weight: 700; font-size: 24px; color: #1d2327; }
.fmo-ph-accent { display: flex; align-items: center; gap: 12px; }
.fmo-ph-accent input[type="color"] { width: 44px; height: 32px; padding: 2px; border: 1px solid #dcdcde; border-radius: 6px; background: #fff; cursor: pointer; }
.fmo-ph-accent-preview { display: inline-flex; padding: 8px 14px; border: 2px dashed; border-color: var(--fmo-ph-accent, #c3c4c7); border-radius: 10px; background: #fafbfc; transition: border-color .15s ease; }
.fmo-ph-accent-box { font-weight: 600; color: var(--fmo-ph-accent, #2271b1); }
.fmo-ph-formats { display: flex; flex-wrap: wrap; gap: 8px 16px; margin: 2px 0 0; }
.fmo-ph-formats label { display: flex; align-items: center; gap: 6px; margin: 0; font-size: 13px; }
.fmo-ph-full { grid-column: 1 / -1; }
.fmo-ph-lang { border: 1px solid #e2e4e7; border-radius: 10px; padding: 14px 16px; margin-bottom: 14px; background: #fff; }
.fmo-ph-lang.is-default { background: #f8fbff; border-color: #c3d9f0; }
.fmo-ph-lang-head { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid #f0f0f1; }
.fmo-ph-lang-head strong { font-size: 13.5px; }
.fmo-ph-lang-note { font-size: 11.5px; color: #646970; }
.fmo-ph-lang-code { display: flex; align-items: center; gap: 8px; font-weight: 600; font-size: 13px; }
.fmo-ph-lang-code input { width: 70px; }
.fmo-ph-lang-remove { margin-left: auto; color: #b32d2e; }
.fmo-ph-add { margin-top: 4px; }
</style>

<div class="wrap fmo-admin">
	<div class="fmo-header">
		<h1 class="fmo-title"><?php esc_html_e( 'Product Photo Upload', 'flexible-minimum-order' ); ?></h1>
		<p class="fmo-subtitle"><?php esc_html_e( 'Let customers attach a photo to a product — for printing, engraving or photo gifts. The image is saved with the order so you can download it to fulfil the job.', 'flexible-minimum-order' ); ?></p>
	</div>

	<form method="post" action="">
		<?php wp_nonce_field( 'flexmior_save_photo', 'flexmior_photo_nonce' ); ?>

		<div class="fmo-settings-container">
			<div class="fmo-ph-grid">

				<div class="fmo-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Upload limits', 'flexible-minimum-order' ); ?></h2>
					<div class="fmo-card-body">

						<div class="fmo-ph-field">
							<label class="h"><?php esc_html_e( 'Accepted image formats', 'flexible-minimum-order' ); ?></label>
							<div class="fmo-ph-formats">
								<?php foreach ( $fmo_ph_all_formats as $fmo_fmt => $fmo_mime ) : ?>
									<label>
										<input type="checkbox" name="flexmior_photo_formats[]" value="<?php echo esc_attr( $fmo_fmt ); ?>" <?php checked( in_array( $fmo_fmt, $fmo_ph_formats, true ) ); ?>>
										<?php echo esc_html( strtoupper( $fmo_fmt ) ); ?>
									</label>
								<?php endforeach; ?>
							</div>
							<small><?php esc_html_e( 'An upload is accepted only if its real content matches one of these. At least one is always kept.', 'flexible-minimum-order' ); ?></small>
						</div>

						<div class="fmo-ph-field">
							<label class="h" for="fmo-ph-max"><?php esc_html_e( 'Maximum file size (MB)', 'flexible-minimum-order' ); ?></label>
							<input type="number" id="fmo-ph-max" name="flexmior_photo_max_mb" min="1" max="64" value="<?php echo esc_attr( (string) $fmo_ph_max ); ?>">
							<small>
								<?php
								printf(
									/* translators: %s: server upload limit in megabytes */
									esc_html__( 'Your server currently allows up to %s MB per upload.', 'flexible-minimum-order' ),
									esc_html( (string) round( wp_max_upload_size() / MB_IN_BYTES, 1 ) )
								);
								?>
							</small>
						</div>

						<div class="fmo-ph-field">
							<label class="fmo-ph-check">
								<input type="checkbox" name="flexmior_photo_allow_guests" value="1" <?php checked( $fmo_ph_guests ); ?>>
								<span>
									<strong><?php esc_html_e( 'Let guests upload', 'flexible-minimum-order' ); ?></strong>
									<small><?php esc_html_e( 'On: anyone can upload while shopping (needed for guest checkout). Off: only logged-in customers.', 'flexible-minimum-order' ); ?></small>
								</span>
							</label>
						</div>

						<div class="fmo-ph-field">
							<label class="h" for="fmo-ph-accent"><?php esc_html_e( 'Button & accent colour', 'flexible-minimum-order' ); ?></label>
							<div class="fmo-ph-accent">
								<input type="color" id="fmo-ph-accent" name="flexmior_photo_accent" value="<?php echo esc_attr( $fmo_ph_accent ); ?>">
								<span class="fmo-ph-accent-preview" style="--fmo-ph-accent:<?php echo esc_attr( $fmo_ph_accent ); ?>;">
									<span class="fmo-ph-accent-box"><?php esc_html_e( 'Choose an image', 'flexible-minimum-order' ); ?></span>
								</span>
							</div>
							<small><?php esc_html_e( 'Colours the “Choose an image” button and the field’s highlight on the product page.', 'flexible-minimum-order' ); ?></small>
						</div>
					</div>
				</div>

				<div class="fmo-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'How to turn it on', 'flexible-minimum-order' ); ?></h2>
					<div class="fmo-card-body">
						<p style="margin-top:0;">
							<span class="fmo-ph-badge"><?php echo esc_html( (string) $fmo_ph_count ); ?></span>
							<?php esc_html_e( 'products currently accept a photo.', 'flexible-minimum-order' ); ?>
						</p>
						<ol class="fmo-ph-steps">
							<li><?php esc_html_e( 'Open a product → Product data → General.', 'flexible-minimum-order' ); ?></li>
							<li><?php esc_html_e( 'Tick “Customer photo upload”, and “Photo required” if a photo is mandatory.', 'flexible-minimum-order' ); ?></li>
							<li><?php esc_html_e( 'Optionally set the label the customer sees above the field.', 'flexible-minimum-order' ); ?></li>
							<li><?php esc_html_e( 'The upload box appears on that product’s page, above the Add to cart button.', 'flexible-minimum-order' ); ?></li>
						</ol>
						<p style="color:#646970;font-size:12px;margin-bottom:0;">
							<?php esc_html_e( 'The uploaded photo appears on the order (with a download link) and in the order email.', 'flexible-minimum-order' ); ?>
						</p>
					</div>
				</div>

				<div class="fmo-card fmo-ph-full">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Customer texts & languages', 'flexible-minimum-order' ); ?></h2>
					<div class="fmo-card-body">
						<p class="fmo-section-subtitle" style="margin-top:0;">
							<?php esc_html_e( 'Reword the texts the customer sees on the product page. Add a language to show different wording based on the shop language — the two-letter code (bg, de, en) is matched against the current language, and the Default set is used otherwise.', 'flexible-minimum-order' ); ?>
						</p>

						<div class="fmo-ph-langs">
							<?php
							foreach ( $fmo_ph_blocks as $fmo_lang => $fmo_vals ) {
								flexmior_ph_block( $fmo_lang, is_array( $fmo_vals ) ? $fmo_vals : array(), $fmo_ph_fields );
							}
							?>
						</div>

						<p class="fmo-ph-add">
							<button type="button" class="button fmo-ph-add-lang"><?php esc_html_e( '+ Add language', 'flexible-minimum-order' ); ?></button>
						</p>

						<template id="fmo-ph-lang-tpl">
							<?php flexmior_ph_block( '__LANG__', array(), $fmo_ph_fields ); ?>
						</template>
					</div>
				</div>

			</div>

			<div class="fmo-actions" style="margin-top:16px;">
				<button type="submit" name="flexmior_save_photo" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
			</div>
		</div>
	</form>
</div>

<script>
( function () {
	var box = document.querySelector( '.fmo-ph-langs' );
	var tpl = document.getElementById( 'fmo-ph-lang-tpl' );
	if ( ! box || ! tpl ) { return; }

	// Keep each field's name[] in sync with its language code so the save handler
	// files the values under the right language.
	function rename( block ) {
		var code = ( block.querySelector( '.fmo-ph-code' ) || {} ).value || '';
		code = code.toLowerCase().replace( /[^a-z]/g, '' ) || '__LANG__';
		block.setAttribute( 'data-lang', code );
		block.querySelectorAll( '.fmo-ph-text' ).forEach( function ( inp ) {
			inp.name = 'flexmior_photo_texts[' + code + '][' + inp.getAttribute( 'data-key' ) + ']';
		} );
	}

	document.querySelector( '.fmo-ph-add-lang' ).addEventListener( 'click', function () {
		var node = tpl.content.firstElementChild.cloneNode( true );
		box.appendChild( node );
		var code = node.querySelector( '.fmo-ph-code' );
		if ( code ) { code.value = ''; code.focus(); }
		rename( node );
	} );

	box.addEventListener( 'input', function ( e ) {
		if ( e.target.classList.contains( 'fmo-ph-code' ) ) {
			rename( e.target.closest( '.fmo-ph-lang' ) );
		}
	} );

	box.addEventListener( 'click', function ( e ) {
		if ( e.target.classList.contains( 'fmo-ph-lang-remove' ) ) {
			e.preventDefault();
			e.target.closest( '.fmo-ph-lang' ).remove();
		}
	} );

	// Live-preview the accent colour.
	var accent = document.getElementById( 'fmo-ph-accent' );
	var preview = document.querySelector( '.fmo-ph-accent-preview' );
	if ( accent && preview ) {
		accent.addEventListener( 'input', function () {
			preview.style.setProperty( '--fmo-ph-accent', accent.value );
		} );
	}
} )();
</script>
