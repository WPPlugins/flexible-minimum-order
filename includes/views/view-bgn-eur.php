<?php
/**
 * View: bgn_eur_page_html — Secondary Currency Prices.
 *
 * Rendered inside Flexmior_Settings_Page::bgn_eur_page_html().
 *
 * Lets the admin show one or more secondary currencies next to every price, each
 * with a manual conversion rate ("1 [store currency] = rate [secondary]"). The
 * BGN↔EUR pair is auto-locked to the legal fixed rate 1.95583.
 *
 * Option keys are kept as flexmior_bgn_eur_* for backward compatibility; the list of
 * currencies lives in flexmior_secondary_currencies.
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
	echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'WooCommerce is required for Secondary Currency Prices.', 'flexible-minimum-order' ) . '</p></div></div>';
	return;
}

if ( ! defined( 'FLEXMIOR_BGN_EUR_FIXED' ) ) {
	define( 'FLEXMIOR_BGN_EUR_FIXED', 1.95583 );
}

$store_currency = function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '';
$all_currencies = function_exists( 'get_woocommerce_currencies' ) ? get_woocommerce_currencies() : array();

/**
 * Whether a store/secondary pair is the legally-fixed BGN↔EUR pair.
 *
 * @param string $store     Store currency.
 * @param string $secondary Secondary currency.
 * @return bool
 */
$flexmior_is_fixed_pair = static function ( $store, $secondary ) {
	return ( 'BGN' === $store && 'EUR' === $secondary ) || ( 'EUR' === $store && 'BGN' === $secondary );
};

/**
 * Resolve the store → secondary multiplier, forcing the fixed rate for BGN↔EUR.
 *
 * @param string $store     Store currency.
 * @param string $secondary Secondary currency.
 * @param float  $custom    Entered rate.
 * @return float
 */
$flexmior_resolve_rate = static function ( $store, $secondary, $custom ) {
	if ( 'BGN' === $store && 'EUR' === $secondary ) {
		return 1 / FLEXMIOR_BGN_EUR_FIXED;
	}
	if ( 'EUR' === $store && 'BGN' === $secondary ) {
		return FLEXMIOR_BGN_EUR_FIXED;
	}
	return (float) $custom;
};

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

		// Secondary currencies list.
		$posted_codes = isset( $_POST['flexmior_sec_currency'] ) ? (array) wp_unslash( $_POST['flexmior_sec_currency'] ) : array();
		$posted_rates = isset( $_POST['flexmior_sec_rate'] ) ? (array) wp_unslash( $_POST['flexmior_sec_rate'] ) : array();
		$allowed      = array_keys( $all_currencies );

		$rows = array();
		$seen = array();
		foreach ( $posted_codes as $i => $code ) {
			$code = strtoupper( sanitize_text_field( $code ) );
			if ( '' === $code || $code === $store_currency || ! in_array( $code, $allowed, true ) || isset( $seen[ $code ] ) ) {
				continue;
			}
			$raw_rate = isset( $posted_rates[ $i ] ) ? str_replace( ',', '.', sanitize_text_field( $posted_rates[ $i ] ) ) : '0';
			$rate     = $flexmior_resolve_rate( $store_currency, $code, (float) $raw_rate );
			if ( $rate <= 0 ) {
				continue;
			}
			$seen[ $code ] = true;
			$rows[]        = array(
				'currency' => $code,
				'rate'     => round( $rate, 6 ),
			);
		}
		update_option( 'flexmior_secondary_currencies', $rows );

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

$currencies = get_option( 'flexmior_secondary_currencies', array() );
if ( ! is_array( $currencies ) || empty( $currencies ) ) {
	// Seed the editor with the legacy counterpart for BGN/EUR stores, else one empty row.
	if ( 'BGN' === $store_currency ) {
		$currencies = array( array( 'currency' => 'EUR', 'rate' => round( 1 / FLEXMIOR_BGN_EUR_FIXED, 6 ) ) );
	} elseif ( 'EUR' === $store_currency ) {
		$currencies = array( array( 'currency' => 'BGN', 'rate' => FLEXMIOR_BGN_EUR_FIXED ) );
	} else {
		$currencies = array( array( 'currency' => '', 'rate' => '' ) );
	}
}
?>

<style>
.fmo-bgn-eur-row { display: flex; gap: 24px; align-items: flex-start; margin-top: 24px; }
.fmo-bgn-eur-left  { flex: 1.1; min-width: 0; display: flex; flex-direction: column; gap: 20px; }
.fmo-bgn-eur-right { flex: 1;   min-width: 0; display: flex; flex-direction: column; gap: 20px; }
@media (max-width: 900px) { .fmo-bgn-eur-row { flex-direction: column; } }

.fmo-cur-row { display: flex; gap: 10px; align-items: flex-start; margin-bottom: 10px; }
.fmo-cur-row select { min-width: 150px; }
.fmo-cur-rate-wrap { flex: 1; min-width: 0; }
.fmo-cur-rate-wrap input { width: 100%; }
.fmo-cur-hint { font-size: 11px; color: #646970; margin: 3px 0 0; line-height: 1.4; }
.fmo-cur-hint .fmo-lock { color: #2271b1; font-weight: 600; }
.fmo-cur-remove { background: #fff; border: 1px solid #d63638; color: #d63638; border-radius: 6px; cursor: pointer; padding: 6px 10px; font-size: 13px; line-height: 1.2; height: 34px; }
.fmo-cur-remove:hover { background: #d63638; color: #fff; }
.fmo-add-currency { margin-top: 4px; }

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
		<h1 class="fmo-title"><?php esc_html_e( 'Secondary Currency Prices', 'flexible-minimum-order' ); ?></h1>
		<p class="fmo-subtitle"><?php esc_html_e( 'Show one or more secondary currencies next to every price — product pages, cart, orders and emails. Set your own rate per currency (BGN↔EUR uses the fixed legal rate automatically).', 'flexible-minimum-order' ); ?></p>
	</div>

	<?php if ( '' !== $store_currency ) : ?>
	<div class="notice notice-info" style="border-left-color:#2271b1;">
		<p>
			<?php
			printf(
				/* translators: %s: store currency code */
				esc_html__( 'Store currency: %s. Every configured secondary currency is calculated from this currency using the rate you set below.', 'flexible-minimum-order' ),
				'<strong>' . esc_html( $store_currency ) . '</strong>'
			);
			?>
		</p>
	</div>
	<?php endif; ?>

	<form method="post" action="">
		<?php wp_nonce_field( 'flexmior_save_bgn_eur', 'flexmior_bgn_eur_nonce' ); ?>

		<div class="fmo-settings-container">
			<div class="fmo-bgn-eur-row">

				<!-- ── LEFT: Display Locations ──────────────────── -->
				<div class="fmo-bgn-eur-left">

					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Display Locations', 'flexible-minimum-order' ); ?></h2>
						<p class="fmo-section-subtitle"><?php esc_html_e( 'Choose where the secondary price is shown.', 'flexible-minimum-order' ); ?></p>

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

				<!-- ── RIGHT: Currencies + Appearance ───────────── -->
				<div class="fmo-bgn-eur-right">

					<!-- Secondary currencies + rates -->
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Secondary Currencies & Rates', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<p class="fmo-section-subtitle" style="margin-top:0;">
								<?php esc_html_e( 'Add each currency you want to display and its rate. Rate = how much 1 unit of the store currency equals in that currency.', 'flexible-minimum-order' ); ?>
							</p>

							<div id="fmo-currency-list">
								<?php foreach ( $currencies as $row ) : ?>
									<?php
									$code   = isset( $row['currency'] ) ? strtoupper( (string) $row['currency'] ) : '';
									$rate   = isset( $row['rate'] ) ? $row['rate'] : '';
									$locked = $flexmior_is_fixed_pair( $store_currency, $code );
									if ( $locked ) {
										$rate = $flexmior_resolve_rate( $store_currency, $code, 0 );
									}
									?>
									<div class="fmo-cur-row">
										<select name="flexmior_sec_currency[]" class="fmo-cur-select">
											<option value=""><?php esc_html_e( '— Select —', 'flexible-minimum-order' ); ?></option>
											<?php foreach ( $all_currencies as $c_code => $c_name ) : ?>
												<?php if ( $c_code === $store_currency ) { continue; } ?>
												<option value="<?php echo esc_attr( $c_code ); ?>"
													data-symbol="<?php echo esc_attr( html_entity_decode( get_woocommerce_currency_symbol( $c_code ) ) ); ?>"
													<?php selected( $code, $c_code ); ?>>
													<?php echo esc_html( $c_code . ' — ' . $c_name ); ?>
												</option>
											<?php endforeach; ?>
										</select>
										<div class="fmo-cur-rate-wrap">
											<input type="text" inputmode="decimal" name="flexmior_sec_rate[]"
												class="fmo-cur-rate" value="<?php echo esc_attr( $rate ); ?>"
												placeholder="0.00" <?php echo $locked ? 'readonly' : ''; ?>>
											<p class="fmo-cur-hint"></p>
										</div>
										<button type="button" class="fmo-cur-remove" aria-label="<?php esc_attr_e( 'Remove', 'flexible-minimum-order' ); ?>">&times;</button>
									</div>
								<?php endforeach; ?>
							</div>

							<button type="button" class="fmo-btn fmo-btn-secondary fmo-add-currency" id="fmo-add-currency">
								+ <?php esc_html_e( 'Add currency', 'flexible-minimum-order' ); ?>
							</button>

							<p class="fmo-cur-hint" style="margin-top:12px;">
								<span class="dashicons dashicons-lock" style="color:#2271b1;font-size:15px;width:15px;height:15px;"></span>
								<?php esc_html_e( 'The BGN ↔ EUR pair is fixed by EU law at 1 EUR = 1.95583 BGN and cannot be changed.', 'flexible-minimum-order' ); ?>
							</p>
						</div>
					</div>

					<!-- Format -->
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Display Format', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">

							<div class="fmo-format-cards" id="fmo-format-cards">
								<label class="fmo-format-card <?php echo 'brackets' === $format ? 'fmo-format-active' : ''; ?>">
									<input type="radio" name="flexmior_bgn_eur_format" value="brackets" <?php checked( $format, 'brackets' ); ?>>
									<div>
										<div class="fmo-format-card-label"><?php esc_html_e( 'Brackets', 'flexible-minimum-order' ); ?></div>
										<div class="fmo-format-card-preview">10.00 (5.11)</div>
									</div>
								</label>
								<label class="fmo-format-card <?php echo 'slash' === $format ? 'fmo-format-active' : ''; ?>">
									<input type="radio" name="flexmior_bgn_eur_format" value="slash" <?php checked( $format, 'slash' ); ?>>
									<div>
										<div class="fmo-format-card-label"><?php esc_html_e( 'Slash', 'flexible-minimum-order' ); ?></div>
										<div class="fmo-format-card-preview">10.00 / 5.11</div>
									</div>
								</label>
							</div>

							<div class="fmo-field" style="margin-top: 18px;">
								<label class="fmo-field-label"><?php esc_html_e( 'Secondary price position', 'flexible-minimum-order' ); ?></label>
								<div>
									<label class="fmo-checkbox-label" style="margin-bottom: 6px;">
										<input type="radio" name="flexmior_bgn_eur_position" value="after" <?php checked( $position, 'after' ); ?>>
										<span class="fmo-checkbox-text"><?php esc_html_e( 'After the main price', 'flexible-minimum-order' ); ?></span>
									</label>
									<label class="fmo-checkbox-label">
										<input type="radio" name="flexmior_bgn_eur_position" value="before" <?php checked( $position, 'before' ); ?>>
										<span class="fmo-checkbox-text"><?php esc_html_e( 'Before the main price', 'flexible-minimum-order' ); ?></span>
									</label>
								</div>
							</div>

							<!-- Live preview -->
							<div class="fmo-bgn-eur-preview" id="fmo-bgn-eur-preview">
								<strong><?php esc_html_e( 'Preview:', 'flexible-minimum-order' ); ?></strong>
								&nbsp;<span id="fmo-preview-output"></span>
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
	var STORE  = <?php echo wp_json_encode( $store_currency ); ?>;
	var FIXED  = <?php echo wp_json_encode( FLEXMIOR_BGN_EUR_FIXED ); ?>;
	var BASE   = 10;

	function isFixedPair(code){
		return (STORE === 'BGN' && code === 'EUR') || (STORE === 'EUR' && code === 'BGN');
	}
	function fixedRate(code){
		if (STORE === 'BGN' && code === 'EUR') return 1 / FIXED;
		if (STORE === 'EUR' && code === 'BGN') return FIXED;
		return 0;
	}

	// Apply lock/hint state to a single row.
	function refreshRow($row){
		var code = $row.find('.fmo-cur-select').val();
		var $rate = $row.find('.fmo-cur-rate');
		var $hint = $row.find('.fmo-cur-hint').first();
		if (code && isFixedPair(code)){
			$rate.val((fixedRate(code)).toFixed(5)).prop('readonly', true);
			$hint.html('<span class="fmo-lock">🔒 ' + '1 ' + STORE + ' = ' + fixedRate(code).toFixed(5) + ' ' + code + '</span> (' + '<?php echo esc_js( __( 'fixed by EU law', 'flexible-minimum-order' ) ); ?>' + ')');
		} else {
			$rate.prop('readonly', false);
			if (code){
				$hint.text('1 ' + STORE + ' = ' + ($rate.val() || '?') + ' ' + code);
			} else {
				$hint.text('');
			}
		}
	}

	function refreshAll(){
		$('#fmo-currency-list .fmo-cur-row').each(function(){ refreshRow($(this)); });
		updatePreview();
	}

	// Build a template row from the first row's select options.
	function addRow(){
		var $first = $('#fmo-currency-list .fmo-cur-row').first();
		var $clone = $first.clone();
		$clone.find('.fmo-cur-select').val('');
		$clone.find('.fmo-cur-rate').val('').prop('readonly', false);
		$clone.find('.fmo-cur-hint').text('');
		$('#fmo-currency-list').append($clone);
	}

	$('#fmo-add-currency').on('click', addRow);

	$('#fmo-currency-list').on('click', '.fmo-cur-remove', function(){
		if ($('#fmo-currency-list .fmo-cur-row').length > 1){
			$(this).closest('.fmo-cur-row').remove();
		} else {
			var $row = $(this).closest('.fmo-cur-row');
			$row.find('.fmo-cur-select').val('');
			$row.find('.fmo-cur-rate').val('');
			refreshRow($row);
		}
		updatePreview();
	});

	$('#fmo-currency-list').on('change', '.fmo-cur-select', function(){
		refreshRow($(this).closest('.fmo-cur-row'));
		updatePreview();
	});
	$('#fmo-currency-list').on('input', '.fmo-cur-rate', function(){
		refreshRow($(this).closest('.fmo-cur-row'));
		updatePreview();
	});

	// Format cards.
	$('#fmo-format-cards .fmo-format-card input').on('change', function(){
		$('#fmo-format-cards .fmo-format-card').removeClass('fmo-format-active');
		$(this).closest('.fmo-format-card').addClass('fmo-format-active');
		updatePreview();
	});
	$('input[name="flexmior_bgn_eur_position"]').on('change', updatePreview);

	function updatePreview(){
		var format   = $('input[name="flexmior_bgn_eur_format"]:checked').val();
		var position = $('input[name="flexmior_bgn_eur_position"]:checked').val();

		var parts = [];
		$('#fmo-currency-list .fmo-cur-row').each(function(){
			var $row = $(this);
			var code = $row.find('.fmo-cur-select').val();
			if (!code) return;
			var rate = isFixedPair(code) ? fixedRate(code) : parseFloat(($row.find('.fmo-cur-rate').val() || '').replace(',', '.'));
			if (!rate || rate <= 0) return;
			var sym = $row.find('.fmo-cur-select option:selected').data('symbol') || code;
			parts.push((BASE * rate).toFixed(2) + ' ' + sym);
		});

		var primary = BASE.toFixed(2) + ' ' + STORE;
		if (!parts.length){
			$('#fmo-preview-output').html(primary);
			return;
		}
		var joined = parts.join(' / ');
		var secondary = ('slash' === format)
			? '<span class="fmo-eur-preview-price">/ ' + joined + '</span>'
			: '<span class="fmo-eur-preview-price">(' + joined + ')</span>';

		var output = ('before' === position) ? secondary + '&nbsp;' + primary : primary + '&nbsp;' + secondary;
		$('#fmo-preview-output').html(output);
	}

	refreshAll();
}(jQuery));
</script>
