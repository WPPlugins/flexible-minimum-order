<?php
/**
 * View: bgn_eur_page_html
 *
 * Rendered inside Flexmior_Settings_Page::bgn_eur_page_html().
 * The $this-> reference is valid because this file is require()d from within
 * the corresponding method context.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	return;
}
if ( ! class_exists( 'WooCommerce' ) ) {
	echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'WooCommerce is required for BGN → EUR.', 'flexible-minimum-order' ) . '</p></div></div>';
	return;
}

// ── Save ──────────────────────────────────────────────────────────────────────
if ( isset( $_POST['flexmior_save_bgn_eur'] ) ) {
	if ( isset( $_POST['flexmior_bgn_eur_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_bgn_eur_nonce'] ) ), 'flexmior_save_bgn_eur' ) ) {

		update_option( 'flexmior_bgn_eur_format',           sanitize_text_field( wp_unslash( $_POST['flexmior_bgn_eur_format'] ?? 'brackets' ) ) );
		update_option( 'flexmior_bgn_eur_position',         sanitize_text_field( wp_unslash( $_POST['flexmior_bgn_eur_position'] ?? 'after' ) ) );
		update_option( 'flexmior_bgn_eur_show_single',      isset( $_POST['flexmior_bgn_eur_show_single'] ) ? 1 : 0 );
		update_option( 'flexmior_bgn_eur_show_cart_item',   isset( $_POST['flexmior_bgn_eur_show_cart_item'] ) ? 1 : 0 );
		update_option( 'flexmior_bgn_eur_show_cart_total',  isset( $_POST['flexmior_bgn_eur_show_cart_total'] ) ? 1 : 0 );
		update_option( 'flexmior_bgn_eur_show_mini_cart',   isset( $_POST['flexmior_bgn_eur_show_mini_cart'] ) ? 1 : 0 );
		update_option( 'flexmior_bgn_eur_show_order',       isset( $_POST['flexmior_bgn_eur_show_order'] ) ? 1 : 0 );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'flexible-minimum-order' ) . '</p></div>';
	}
}

// ── Read current values ───────────────────────────────────────────────────────
$format          = get_option( 'flexmior_bgn_eur_format',          'brackets' );
$position        = get_option( 'flexmior_bgn_eur_position',        'after' );
$show_single     = (int) get_option( 'flexmior_bgn_eur_show_single',     1 );
$show_cart_item  = (int) get_option( 'flexmior_bgn_eur_show_cart_item',  1 );
$show_cart_total = (int) get_option( 'flexmior_bgn_eur_show_cart_total', 1 );
$show_mini_cart  = (int) get_option( 'flexmior_bgn_eur_show_mini_cart',  1 );
$show_order      = (int) get_option( 'flexmior_bgn_eur_show_order',      1 );

// Currency detection — feature works for both BGN and EUR stores.
$current_currency   = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';
$unsupported_currency = ( '' !== $current_currency && ! in_array( $current_currency, array( 'BGN', 'EUR' ), true ) );
?>

<style>
.fmo-bgn-eur-row { display: flex; gap: 24px; align-items: flex-start; margin-top: 24px; }
.fmo-bgn-eur-left  { flex: 1.1; min-width: 0; display: flex; flex-direction: column; gap: 20px; }
.fmo-bgn-eur-right { flex: 1;   min-width: 0; display: flex; flex-direction: column; gap: 20px; }
@media (max-width: 900px) { .fmo-bgn-eur-row { flex-direction: column; } }

.fmo-rate-badge {
	display: inline-flex; align-items: center; gap: 8px;
	background: #f0f6fc; border: 1px solid #c3d9f0;
	border-radius: 8px; padding: 10px 16px;
	font-size: 15px; font-weight: 600; color: #1d2327;
	margin-bottom: 4px;
}
.fmo-rate-badge .fmo-rate-lock { color: #2271b1; font-size: 18px; }
.fmo-rate-note { font-size: 12px; color: #646970; margin: 0; line-height: 1.5; }

.fmo-format-cards { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 4px; }
.fmo-format-card {
	display: flex; align-items: flex-start; gap: 10px;
	padding: 12px 14px; border: 2px solid #e5e7eb;
	border-radius: 10px; cursor: pointer; background: #fff;
	transition: border-color .15s, background .15s;
}
.fmo-format-card input[type="radio"] { margin-top: 2px; flex-shrink: 0; accent-color: #2271b1; }
.fmo-format-card.fmo-format-active { border-color: #2271b1; background: #f0f6fc; }
.fmo-format-card-label { font-weight: 600; font-size: 13px; color: #1d2327; margin-bottom: 2px; }
.fmo-format-card-preview { font-size: 12px; color: #646970; }

.fmo-bgn-eur-preview {
	background: #f9fafb; border: 1px solid #e5e7eb;
	border-radius: 8px; padding: 14px 16px;
	font-size: 14px; margin-top: 8px;
}
.fmo-bgn-eur-preview .fmo-eur-preview-price { color: #646970; font-size: 0.88em; }
</style>

<div class="wrap fmo-admin">
	<div class="fmo-header">
		<h1 class="fmo-title"><?php esc_html_e( 'BGN ↔ EUR Dual Currency', 'flexible-minimum-order' ); ?></h1>
		<p class="fmo-subtitle"><?php esc_html_e( 'Show a second currency next to every price — works in both directions: BGN store shows EUR, EUR store shows лв.', 'flexible-minimum-order' ); ?></p>
	</div>

	<?php if ( $unsupported_currency ) : ?>
	<div class="notice notice-warning">
		<p>
			<?php
			printf(
				/* translators: %s: current currency code */
				esc_html__( 'Your store currency is %s. This feature activates only when the store currency is BGN or EUR.', 'flexible-minimum-order' ),
				'<strong>' . esc_html( $current_currency ) . '</strong>'
			);
			?>
		</p>
	</div>
	<?php elseif ( '' !== $current_currency ) : ?>
	<?php if ( 'BGN' === $current_currency ) : ?>
	<div class="notice notice-info" style="border-left-color:#2271b1;">
		<p>🇧🇬 <?php esc_html_e( 'Active mode: store currency is BGN — EUR equivalent will be shown next to every price.', 'flexible-minimum-order' ); ?>
		&nbsp;<strong>10.00 лв. <span style="color:#646970;">(5.11 €)</span></strong></p>
	</div>
	<?php else : ?>
	<div class="notice notice-info" style="border-left-color:#2271b1;">
		<p>🇪🇺 <?php esc_html_e( 'Active mode: store currency is EUR — BGN (лв.) equivalent will be shown next to every price.', 'flexible-minimum-order' ); ?>
		&nbsp;<strong>10.00 € <span style="color:#646970;">(19.56 лв.)</span></strong></p>
	</div>
	<?php endif; ?>
	<?php endif; ?>

	<form method="post" action="">
		<?php wp_nonce_field( 'flexmior_save_bgn_eur', 'flexmior_bgn_eur_nonce' ); ?>

		<div class="fmo-settings-container">
			<div class="fmo-bgn-eur-row">

				<!-- ── LEFT: Display Locations ──────────────────── -->
				<div class="fmo-bgn-eur-left">

					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Display Locations', 'flexible-minimum-order' ); ?></h2>
						<p class="fmo-section-subtitle"><?php esc_html_e( 'Choose where the EUR equivalent is shown.', 'flexible-minimum-order' ); ?></p>

						<div class="fmo-card-body">

							<label class="fmo-checkbox-label">
								<input type="checkbox" name="flexmior_bgn_eur_show_single" value="1" <?php checked( $show_single, 1 ); ?>>
								<span class="fmo-checkbox-text">
									<strong><?php esc_html_e( 'Product prices', 'flexible-minimum-order' ); ?></strong>
									<small><?php esc_html_e( 'Shop listings, single product pages, variable products', 'flexible-minimum-order' ); ?></small>
								</span>
							</label>

							<label class="fmo-checkbox-label">
								<input type="checkbox" name="flexmior_bgn_eur_show_cart_item" value="1" <?php checked( $show_cart_item, 1 ); ?>>
								<span class="fmo-checkbox-text">
									<strong><?php esc_html_e( 'Cart item prices & subtotals', 'flexible-minimum-order' ); ?></strong>
									<small><?php esc_html_e( 'Each line in the cart table', 'flexible-minimum-order' ); ?></small>
								</span>
							</label>

							<label class="fmo-checkbox-label">
								<input type="checkbox" name="flexmior_bgn_eur_show_cart_total" value="1" <?php checked( $show_cart_total, 1 ); ?>>
								<span class="fmo-checkbox-text">
									<strong><?php esc_html_e( 'Cart & checkout order total', 'flexible-minimum-order' ); ?></strong>
									<small><?php esc_html_e( 'The grand total row at the bottom of the cart', 'flexible-minimum-order' ); ?></small>
								</span>
							</label>

							<label class="fmo-checkbox-label">
								<input type="checkbox" name="flexmior_bgn_eur_show_mini_cart" value="1" <?php checked( $show_mini_cart, 1 ); ?>>
								<span class="fmo-checkbox-text">
									<strong><?php esc_html_e( 'Mini cart (cart widget)', 'flexible-minimum-order' ); ?></strong>
									<small><?php esc_html_e( 'Dropdown/sidebar cart widget', 'flexible-minimum-order' ); ?></small>
								</span>
							</label>

							<label class="fmo-checkbox-label">
								<input type="checkbox" name="flexmior_bgn_eur_show_order" value="1" <?php checked( $show_order, 1 ); ?>>
								<span class="fmo-checkbox-text">
									<strong><?php esc_html_e( 'Order confirmation & emails', 'flexible-minimum-order' ); ?></strong>
									<small><?php esc_html_e( 'Thank you page, My Account orders, and order emails', 'flexible-minimum-order' ); ?></small>
								</span>
							</label>

						</div><!-- .fmo-card-body -->
					</div><!-- .fmo-card -->

				</div><!-- .fmo-bgn-eur-left -->

				<!-- ── RIGHT: Appearance ────────────────────────── -->
				<div class="fmo-bgn-eur-right">

					<!-- Fixed rate info -->
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Conversion Rate', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<div class="fmo-rate-badge">
								<span class="fmo-rate-lock dashicons dashicons-lock"></span>
								1 EUR = 1.95583 лв.
							</div>
							<p class="fmo-rate-note">
								<?php esc_html_e( 'Official fixed rate set by the European Central Bank for Bulgaria\'s Eurozone accession. It cannot be changed — using any other rate is illegal under EU law.', 'flexible-minimum-order' ); ?>
							</p>
							<p class="fmo-rate-note" style="margin-top:8px;">
								<strong><?php esc_html_e( 'Direction:', 'flexible-minimum-order' ); ?></strong>
								<?php if ( 'BGN' === $current_currency ) : ?>
									<?php esc_html_e( 'BGN → EUR (divide by 1.95583)', 'flexible-minimum-order' ); ?>
								<?php elseif ( 'EUR' === $current_currency ) : ?>
									<?php esc_html_e( 'EUR → BGN (multiply by 1.95583)', 'flexible-minimum-order' ); ?>
								<?php else : ?>
									<?php esc_html_e( 'Inactive — set store currency to BGN or EUR.', 'flexible-minimum-order' ); ?>
								<?php endif; ?>
							</p>
						</div>
					</div>

					<!-- Format -->
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Display Format', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">

							<?php
							// Direction-aware example values.
							if ( 'EUR' === $current_currency ) {
								$ex_primary   = '10.00 €';
								$ex_secondary = '19.56 лв.';
								$pos_after_lbl  = esc_html__( 'After EUR price', 'flexible-minimum-order' );
								$pos_before_lbl = esc_html__( 'Before EUR price', 'flexible-minimum-order' );
							} else {
								$ex_primary   = '10.00 лв.';
								$ex_secondary = '5.11 €';
								$pos_after_lbl  = esc_html__( 'After BGN price', 'flexible-minimum-order' );
								$pos_before_lbl = esc_html__( 'Before BGN price', 'flexible-minimum-order' );
							}
							?>
							<div class="fmo-format-cards" id="fmo-format-cards">
								<label class="fmo-format-card <?php echo 'brackets' === $format ? 'fmo-format-active' : ''; ?>">
									<input type="radio" name="flexmior_bgn_eur_format" value="brackets" <?php checked( $format, 'brackets' ); ?>>
									<div>
										<div class="fmo-format-card-label"><?php esc_html_e( 'Brackets', 'flexible-minimum-order' ); ?></div>
										<div class="fmo-format-card-preview"><?php echo esc_html( $ex_primary ); ?> <span style="color:#646970;">(<?php echo esc_html( $ex_secondary ); ?>)</span></div>
									</div>
								</label>
								<label class="fmo-format-card <?php echo 'slash' === $format ? 'fmo-format-active' : ''; ?>">
									<input type="radio" name="flexmior_bgn_eur_format" value="slash" <?php checked( $format, 'slash' ); ?>>
									<div>
										<div class="fmo-format-card-label"><?php esc_html_e( 'Slash', 'flexible-minimum-order' ); ?></div>
										<div class="fmo-format-card-preview"><?php echo esc_html( $ex_primary ); ?> <span style="color:#646970;">/ <?php echo esc_html( $ex_secondary ); ?></span></div>
									</div>
								</label>
							</div>

							<div class="fmo-field" style="margin-top: 18px;">
								<label class="fmo-field-label"><?php esc_html_e( 'Secondary price position', 'flexible-minimum-order' ); ?></label>
								<div>
									<label class="fmo-checkbox-label" style="margin-bottom: 6px;">
										<input type="radio" name="flexmior_bgn_eur_position" value="after" <?php checked( $position, 'after' ); ?>>
										<span class="fmo-checkbox-text"><?php echo esc_html( $pos_after_lbl ); ?></span>
									</label>
									<label class="fmo-checkbox-label">
										<input type="radio" name="flexmior_bgn_eur_position" value="before" <?php checked( $position, 'before' ); ?>>
										<span class="fmo-checkbox-text"><?php echo esc_html( $pos_before_lbl ); ?></span>
									</label>
								</div>
							</div>

							<!-- Live preview -->
							<div class="fmo-bgn-eur-preview" id="fmo-bgn-eur-preview">
								<strong><?php esc_html_e( 'Preview:', 'flexible-minimum-order' ); ?></strong>
								&nbsp;<span id="fmo-preview-output"><?php echo esc_html( $ex_primary ); ?> <span class="fmo-eur-preview-price">(<?php echo esc_html( $ex_secondary ); ?>)</span></span>
							</div>

						</div>
					</div>

				</div><!-- .fmo-bgn-eur-right -->
			</div><!-- .fmo-bgn-eur-row -->

			<div class="fmo-actions" style="margin-top: 8px;">
				<button type="submit" name="flexmior_save_bgn_eur" class="fmo-btn fmo-btn-primary">
					<?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?>
				</button>
			</div>
		</div><!-- .fmo-settings-container -->
	</form>
</div>

<script>
(function($){
	// Format card active state.
	$('#fmo-format-cards .fmo-format-card input').on('change', function(){
		$('#fmo-format-cards .fmo-format-card').removeClass('fmo-format-active');
		$(this).closest('.fmo-format-card').addClass('fmo-format-active');
		updatePreview();
	});

	$('input[name="flexmior_bgn_eur_position"]').on('change', updatePreview);

	var isEurStore = <?php echo 'EUR' === $current_currency ? 'true' : 'false'; ?>;
	var primaryEx   = isEurStore ? '10.00 €'    : '10.00 лв.';
	var secondaryEx = isEurStore ? '19.56 лв.' : '5.11 €';

	function updatePreview() {
		var format   = $('input[name="flexmior_bgn_eur_format"]:checked').val();
		var position = $('input[name="flexmior_bgn_eur_position"]:checked').val();
		var secondary;

		if ( 'slash' === format ) {
			secondary = '<span class="fmo-eur-preview-price">/ ' + secondaryEx + '</span>';
		} else {
			secondary = '<span class="fmo-eur-preview-price">(' + secondaryEx + ')</span>';
		}

		var output = ( 'before' === position )
			? secondary + '&nbsp;' + primaryEx
			: primaryEx + '&nbsp;' + secondary;

		$('#fmo-preview-output').html(output);
	}
}(jQuery));
</script>
