<?php
/**
 * View: main_settings_page_html
 *
 * Rendered inside Flexmior_Settings_Page::main_settings_page_html().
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

// ── Reset ─────────────────────────────────────────────────────────────────────
if ( isset( $_POST['flexmior_reset_settings'] ) ) {
	if ( isset( $_POST['flexmior_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_settings_nonce'] ) ), 'flexmior_save_settings' ) ) {
		$this->reset_all_settings();
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'All settings have been reset to default values!', 'flexible-minimum-order' ) . '</p></div>';
	}
}

// ── Save ──────────────────────────────────────────────────────────────────────
if ( isset( $_POST['flexmior_save_settings'] ) ) {
	if ( isset( $_POST['flexmior_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_settings_nonce'] ) ), 'flexmior_save_settings' ) ) {

		// Basic settings.
		$enabled                = isset( $_POST['flexmior_min_order_enabled'] ) ? 1 : 0;
		$amount                 = isset( $_POST['flexmior_min_order_amount'] ) ? (float) sanitize_text_field( wp_unslash( $_POST['flexmior_min_order_amount'] ) ) : 0;
		$display_locations      = isset( $_POST['flexmior_display_locations'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_display_locations'] ) ) : 'all';
		$custom_message_enabled = isset( $_POST['flexmior_custom_message_enabled'] ) ? 1 : 0;
		$message                = isset( $_POST['flexmior_min_order_message_text'] ) ? sanitize_textarea_field( wp_unslash( $_POST['flexmior_min_order_message_text'] ) ) : '';
		$show_notice_icon       = isset( $_POST['flexmior_show_notice_icon'] ) ? 1 : 0;

		update_option( 'flexmior_min_order_enabled', $enabled );
		update_option( 'flexmior_min_order_amount', $amount );
		update_option( 'flexmior_show_notice_icon', $show_notice_icon );
		update_option( 'flexmior_display_locations', $display_locations );
		update_option( 'flexmior_custom_message_enabled', $custom_message_enabled );
		update_option( 'flexmior_min_order_message_text', $message );

		// Visual settings.
		$text_color           = isset( $_POST['flexmior_text_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_text_color'] ) ) : '#333333';
		$background_color     = isset( $_POST['flexmior_background_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_background_color'] ) ) : '#f8f9fa';
		$border_color         = isset( $_POST['flexmior_border_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_border_color'] ) ) : '#e5e7eb';
		$minimum_amount_color = ! empty( $_POST['flexmior_minimum_amount_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_minimum_amount_color'] ) ) : '';
		$current_amount_color = ! empty( $_POST['flexmior_current_amount_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_current_amount_color'] ) ) : '';
		$remaining_amount_color = ! empty( $_POST['flexmior_remaining_amount_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_remaining_amount_color'] ) ) : '';
		$font_family          = isset( $_POST['flexmior_font_family'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_font_family'] ) ) : 'inherit';
		$font_size            = isset( $_POST['flexmior_font_size'] ) ? intval( $_POST['flexmior_font_size'] ) : 14;
		$font_weight          = isset( $_POST['flexmior_font_weight'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_font_weight'] ) ) : 'normal';

		update_option( 'flexmior_text_color', $text_color );
		update_option( 'flexmior_background_color', $background_color );
		update_option( 'flexmior_border_color', $border_color );
		update_option( 'flexmior_minimum_amount_color', $minimum_amount_color );
		update_option( 'flexmior_current_amount_color', $current_amount_color );
		update_option( 'flexmior_remaining_amount_color', $remaining_amount_color );
		update_option( 'flexmior_font_family', $font_family );
		update_option( 'flexmior_font_size', $font_size );
		update_option( 'flexmior_font_weight', $font_weight );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
	}
}

// ── Read current values ───────────────────────────────────────────────────────
$enabled                = (int) get_option( 'flexmior_min_order_enabled', 0 );
$amount                 = get_option( 'flexmior_min_order_amount', 0 );
$display_locations      = get_option( 'flexmior_display_locations', 'all' );
$custom_message_enabled = (int) get_option( 'flexmior_custom_message_enabled', 0 );
$message                = get_option( 'flexmior_min_order_message_text', '' );
$show_notice_icon       = (int) get_option( 'flexmior_show_notice_icon', 0 );

$text_color             = get_option( 'flexmior_text_color', '#333333' );
$background_color       = get_option( 'flexmior_background_color', '#f8f9fa' );
$border_color           = get_option( 'flexmior_border_color', '#e5e7eb' );
$minimum_amount_color   = get_option( 'flexmior_minimum_amount_color', '' );
$current_amount_color   = get_option( 'flexmior_current_amount_color', '' );
$remaining_amount_color = get_option( 'flexmior_remaining_amount_color', '' );
$font_family            = get_option( 'flexmior_font_family', 'inherit' );
$font_size              = (int) get_option( 'flexmior_font_size', 14 );
$font_weight            = get_option( 'flexmior_font_weight', 'normal' );

// Currency symbol for preview.
$currency_symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
?>
<style>
.fmo-ms-row {
	display: flex;
	gap: 24px;
	align-items: flex-start;
	margin-top: 24px;
}
.fmo-ms-left,
.fmo-ms-right {
	flex: 1;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 20px;
}
@media (max-width: 900px) {
	.fmo-ms-row { flex-direction: column; }
}

/* Toggle switch */
.fmo-toggle-row {
	display: flex;
	align-items: center;
	gap: 12px;
	padding: 14px 0;
	border-bottom: 1px solid #f0f0f1;
}
.fmo-toggle-row:last-child { border-bottom: none; }
.fmo-toggle-label {
	flex: 1;
}
.fmo-toggle-label strong {
	display: block;
	font-size: 13px;
	font-weight: 600;
	color: #1d2327;
	margin-bottom: 2px;
}
.fmo-toggle-label span {
	font-size: 12px;
	color: #646970;
}
.fmo-toggle-switch {
	position: relative;
	display: inline-block;
	width: 44px;
	height: 24px;
	flex-shrink: 0;
}
.fmo-toggle-switch input {
	opacity: 0;
	width: 0;
	height: 0;
	position: absolute;
}
.fmo-toggle-slider {
	position: absolute;
	inset: 0;
	background: #c3c4c7;
	border-radius: 24px;
	cursor: pointer;
	transition: background 0.2s;
}
.fmo-toggle-slider::before {
	content: '';
	position: absolute;
	width: 18px;
	height: 18px;
	left: 3px;
	top: 3px;
	background: #fff;
	border-radius: 50%;
	transition: transform 0.2s;
	box-shadow: 0 1px 3px rgba(0,0,0,.2);
}
.fmo-toggle-switch input:checked + .fmo-toggle-slider { background: #2271b1; }
.fmo-toggle-switch input:checked + .fmo-toggle-slider::before { transform: translateX(20px); }

/* Preview box */
.fmo-msg-preview {
	padding: 12px 16px;
	border-radius: 6px;
	border: 1px solid #e5e7eb;
	background: #f8f9fa;
	font-size: 14px;
	color: #333;
	margin-top: 10px;
	transition: all .2s;
	line-height: 1.5;
}

/* Color row */
.fmo-color-row {
	display: flex;
	align-items: center;
	gap: 10px;
}
.fmo-color-row input[type="color"] {
	width: 36px;
	height: 36px;
	padding: 2px;
	border: 1px solid #ddd;
	border-radius: 6px;
	cursor: pointer;
	background: none;
}
.fmo-color-row .fmo-color-label {
	font-size: 13px;
	color: #1d2327;
	font-weight: 500;
}
.fmo-color-row .fmo-color-desc {
	font-size: 11px;
	color: #646970;
	margin-top: 1px;
}

/* Shortcode badge */
.fmo-shortcode-badge {
	display: inline-flex;
	align-items: center;
	gap: 8px;
	background: #f0f6fc;
	border: 1px solid #c3d9f0;
	border-radius: 6px;
	padding: 10px 14px;
	font-family: monospace;
	font-size: 13px;
	color: #2271b1;
	cursor: pointer;
	user-select: all;
	margin-top: 8px;
}
.fmo-shortcode-badge:hover { background: #e8f0fa; }
.fmo-copied-tip {
	display: none;
	font-size: 11px;
	color: #00a32a;
	font-family: inherit;
	margin-left: 4px;
}
</style>

<div class="wrap fmo-admin">
	<div class="fmo-header">
		<h1 class="fmo-title"><?php esc_html_e( 'Minimum Order Settings', 'flexible-minimum-order' ); ?></h1>
		<p class="fmo-subtitle"><?php esc_html_e( 'Set a minimum cart amount and customise the notice appearance', 'flexible-minimum-order' ); ?></p>
	</div>

	<form method="post" action="" id="fmo-settings-form">
		<?php wp_nonce_field( 'flexmior_save_settings', 'flexmior_settings_nonce' ); ?>

		<div class="fmo-ms-row">

			<!-- ── Left column: Basic Settings ── -->
			<div class="fmo-ms-left">

				<!-- Enable + Amount card -->
				<div class="fmo-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Basic Settings', 'flexible-minimum-order' ); ?></h2>
					<p class="fmo-section-subtitle"><?php esc_html_e( 'Core minimum-order configuration', 'flexible-minimum-order' ); ?></p>

					<!-- Enable toggle -->
					<div class="fmo-toggle-row">
						<div class="fmo-toggle-label">
							<strong><?php esc_html_e( 'Enable Minimum Order', 'flexible-minimum-order' ); ?></strong>
							<span><?php esc_html_e( 'Block checkout when cart is below the threshold', 'flexible-minimum-order' ); ?></span>
						</div>
						<label class="fmo-toggle-switch">
							<input type="checkbox" name="flexmior_min_order_enabled" id="flexmior_min_order_enabled" value="1" <?php checked( $enabled, 1 ); ?> />
							<span class="fmo-toggle-slider"></span>
						</label>
					</div>

					<!-- Amount -->
					<div class="fmo-field" style="margin-top:16px;">
						<div class="fmo-field-label">
							<label for="flexmior_min_order_amount"><?php esc_html_e( 'Minimum Order Amount', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<div style="display:flex;align-items:center;gap:6px;">
								<span style="font-size:15px;color:#646970;"><?php echo esc_html( $currency_symbol ); ?></span>
								<input type="number" id="flexmior_min_order_amount" name="flexmior_min_order_amount"
									value="<?php echo esc_attr( $amount ); ?>" min="0" step="0.01" class="fmo-input" style="max-width:120px;" />
							</div>
							<p class="fmo-field-description"><?php esc_html_e( 'Cart subtotal must reach this amount before checkout is allowed.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>

					<!-- Display locations -->
					<div class="fmo-field">
						<div class="fmo-field-label">
							<label for="flexmior_display_locations"><?php esc_html_e( 'Display Locations', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<select id="flexmior_display_locations" name="flexmior_display_locations" class="fmo-select">
								<option value="all"           <?php selected( $display_locations, 'all' ); ?>><?php esc_html_e( 'All locations (Checkout + Cart + Shortcode)', 'flexible-minimum-order' ); ?></option>
								<option value="checkout_cart" <?php selected( $display_locations, 'checkout_cart' ); ?>><?php esc_html_e( 'Checkout + Cart only', 'flexible-minimum-order' ); ?></option>
								<option value="checkout_only" <?php selected( $display_locations, 'checkout_only' ); ?>><?php esc_html_e( 'Checkout only', 'flexible-minimum-order' ); ?></option>
								<option value="cart_only"     <?php selected( $display_locations, 'cart_only' ); ?>><?php esc_html_e( 'Cart only', 'flexible-minimum-order' ); ?></option>
								<option value="shortcode_only"<?php selected( $display_locations, 'shortcode_only' ); ?>><?php esc_html_e( 'Shortcode only', 'flexible-minimum-order' ); ?></option>
							</select>
							<p class="fmo-field-description"><?php esc_html_e( 'Where the minimum-order notice is shown to customers.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div><!-- /fmo-field Display Locations -->

					<!-- Show WooCommerce icon toggle -->
					<div class="fmo-toggle-row">
						<div class="fmo-toggle-label">
							<strong><?php esc_html_e( 'Show Notice Icon', 'flexible-minimum-order' ); ?></strong>
							<span><?php esc_html_e( 'Show the WooCommerce icon before the notice text.', 'flexible-minimum-order' ); ?></span>
						</div>
						<label class="fmo-toggle-switch">
							<input type="checkbox" name="flexmior_show_notice_icon" id="flexmior_show_notice_icon" value="1" <?php checked( $show_notice_icon, 1 ); ?> />
							<span class="fmo-toggle-slider"></span>
						</label>
					</div>

				</div><!-- /Basic Settings card -->

				<!-- Custom Message card -->
				<div class="fmo-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Custom Message', 'flexible-minimum-order' ); ?></h2>
					<p class="fmo-section-subtitle"><?php esc_html_e( 'Override the default notice text shown to customers', 'flexible-minimum-order' ); ?></p>

					<!-- Enable custom message toggle -->
					<div class="fmo-toggle-row">
						<div class="fmo-toggle-label">
							<strong><?php esc_html_e( 'Use Custom Message', 'flexible-minimum-order' ); ?></strong>
							<span><?php esc_html_e( 'Replace the built-in notice with your own text', 'flexible-minimum-order' ); ?></span>
						</div>
						<label class="fmo-toggle-switch">
							<input type="checkbox" name="flexmior_custom_message_enabled" id="flexmior_custom_message_enabled" value="1"
								<?php checked( $custom_message_enabled, 1 ); ?> />
							<span class="fmo-toggle-slider"></span>
						</label>
					</div>

					<!-- Message textarea — shown only when toggle is on -->
					<div id="fmo-custom-message-field" style="margin-top:16px;<?php echo $custom_message_enabled ? '' : 'display:none;'; ?>">
						<textarea id="flexmior_min_order_message_text" name="flexmior_min_order_message_text"
							rows="3" class="fmo-textarea" style="width:100%;"
							placeholder="<?php esc_attr_e( 'Add {remaining_amount} more to place your order (minimum {minimum_amount}).', 'flexible-minimum-order' ); ?>"
							><?php echo esc_textarea( $message ); ?></textarea>
						<p class="fmo-field-description" style="margin-top:6px;">
							<?php esc_html_e( 'Available placeholders:', 'flexible-minimum-order' ); ?>
							<code>{minimum_amount}</code> &nbsp;
							<code>{current_amount}</code> &nbsp;
							<code>{remaining_amount}</code>
						</p>

						<!-- Live preview -->
						<div class="fmo-msg-preview" id="fmo-msg-live-preview">
							<?php
							$preview_text = $message ?: sprintf(
								/* translators: 1: remaining amount placeholder, 2: minimum amount placeholder */
								__( 'Add %1$s more to place your order (minimum %2$s).', 'flexible-minimum-order' ),
								'{remaining_amount}',
								'{minimum_amount}'
							);
							echo esc_html( $preview_text );
							?>
						</div>
					</div>
				</div><!-- /Custom Message card -->

				<!-- Shortcode card -->
				<div class="fmo-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Shortcode', 'flexible-minimum-order' ); ?></h2>
					<p class="fmo-section-subtitle"><?php esc_html_e( 'Embed the minimum-order notice anywhere on your site', 'flexible-minimum-order' ); ?></p>
					<div class="fmo-shortcode-badge" id="fmo-shortcode-copy" title="<?php esc_attr_e( 'Click to copy', 'flexible-minimum-order' ); ?>">
						📋 <span>[flexmior_minimum_order_notice]</span>
						<span class="fmo-copied-tip" id="fmo-copied-tip"><?php esc_html_e( 'Copied!', 'flexible-minimum-order' ); ?></span>
					</div>
					<p class="fmo-field-description" style="margin-top:8px;"><?php esc_html_e( 'Paste into any page, post, or widget area.', 'flexible-minimum-order' ); ?></p>
				</div><!-- /Shortcode card -->

			</div><!-- /fmo-ms-left -->

			<!-- ── Right column: Visual Settings ── -->
			<div class="fmo-ms-right">

				<!-- Colors card -->
				<div class="fmo-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Notice Colors', 'flexible-minimum-order' ); ?></h2>
					<p class="fmo-section-subtitle"><?php esc_html_e( 'Customise the look of the minimum-order notice', 'flexible-minimum-order' ); ?></p>

					<?php
					$color_fields = array(
						'flexmior_text_color'             => array( __( 'Text Color', 'flexible-minimum-order' ), __( 'Notice text', 'flexible-minimum-order' ), $text_color ),
						'flexmior_background_color'       => array( __( 'Background', 'flexible-minimum-order' ), __( 'Notice background', 'flexible-minimum-order' ), $background_color ),
						'flexmior_border_color'           => array( __( 'Border', 'flexible-minimum-order' ), __( 'Notice border', 'flexible-minimum-order' ), $border_color ),
						'flexmior_minimum_amount_color'   => array( __( '{minimum_amount}', 'flexible-minimum-order' ), __( 'Highlight colour for minimum amount', 'flexible-minimum-order' ), $minimum_amount_color ),
						'flexmior_current_amount_color'   => array( __( '{current_amount}', 'flexible-minimum-order' ), __( 'Highlight colour for current cart total', 'flexible-minimum-order' ), $current_amount_color ),
						'flexmior_remaining_amount_color' => array( __( '{remaining_amount}', 'flexible-minimum-order' ), __( 'Highlight colour for remaining amount', 'flexible-minimum-order' ), $remaining_amount_color ),
					);
					foreach ( $color_fields as $name => $info ) :
						list( $label, $desc, $val ) = $info;
						$fallback = in_array( $name, array( 'flexmior_minimum_amount_color', 'flexmior_current_amount_color', 'flexmior_remaining_amount_color' ), true )
							? '#333333' : $val;
					?>
					<div class="fmo-field" style="padding:10px 0;border-bottom:1px solid #f0f0f1;">
						<div class="fmo-field-label">
							<label for="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></label>
						</div>
						<div class="fmo-field-input">
							<div class="fmo-color-row">
								<input type="color" id="<?php echo esc_attr( $name ); ?>"
									name="<?php echo esc_attr( $name ); ?>"
									value="<?php echo esc_attr( $val ?: $fallback ); ?>"
									class="fmo-color-input" />
								<div>
									<div class="fmo-color-label"><?php echo esc_html( $label ); ?></div>
									<div class="fmo-color-desc"><?php echo esc_html( $desc ); ?></div>
								</div>
							</div>
						</div>
					</div>
					<?php endforeach; ?>
				</div><!-- /Colors card -->

				<!-- Typography card -->
				<div class="fmo-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Typography', 'flexible-minimum-order' ); ?></h2>
					<p class="fmo-section-subtitle"><?php esc_html_e( 'Font settings for the notice', 'flexible-minimum-order' ); ?></p>

					<div class="fmo-field">
						<div class="fmo-field-label">
							<label for="flexmior_font_family"><?php esc_html_e( 'Font Family', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<select id="flexmior_font_family" name="flexmior_font_family" class="fmo-select">
								<option value="inherit"                     <?php selected( $font_family, 'inherit' ); ?>><?php esc_html_e( 'Inherit from theme', 'flexible-minimum-order' ); ?></option>
								<option value="Arial, sans-serif"           <?php selected( $font_family, 'Arial, sans-serif' ); ?>>Arial</option>
								<option value="Helvetica, sans-serif"       <?php selected( $font_family, 'Helvetica, sans-serif' ); ?>>Helvetica</option>
								<option value="Georgia, serif"              <?php selected( $font_family, 'Georgia, serif' ); ?>>Georgia</option>
								<option value="Verdana, sans-serif"         <?php selected( $font_family, 'Verdana, sans-serif' ); ?>>Verdana</option>
								<option value="Tahoma, sans-serif"          <?php selected( $font_family, 'Tahoma, sans-serif' ); ?>>Tahoma</option>
								<option value="Trebuchet MS, sans-serif"    <?php selected( $font_family, 'Trebuchet MS, sans-serif' ); ?>>Trebuchet MS</option>
								<option value="Times New Roman, serif"      <?php selected( $font_family, 'Times New Roman, serif' ); ?>>Times New Roman</option>
								<option value="Courier New, monospace"      <?php selected( $font_family, 'Courier New, monospace' ); ?>>Courier New</option>
							</select>
						</div>
					</div>

					<div class="fmo-field">
						<div class="fmo-field-label">
							<label for="flexmior_font_size"><?php esc_html_e( 'Font Size', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<div style="display:flex;align-items:center;gap:6px;">
								<input type="number" id="flexmior_font_size" name="flexmior_font_size"
									value="<?php echo esc_attr( $font_size ); ?>" min="10" max="24" class="fmo-input" style="max-width:80px;" />
								<span class="fmo-unit">px</span>
							</div>
							<p class="fmo-field-description"><?php esc_html_e( '10 – 24 px', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>

					<div class="fmo-field">
						<div class="fmo-field-label">
							<label for="flexmior_font_weight"><?php esc_html_e( 'Font Weight', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<select id="flexmior_font_weight" name="flexmior_font_weight" class="fmo-select">
								<option value="normal"  <?php selected( $font_weight, 'normal' ); ?>><?php esc_html_e( 'Normal', 'flexible-minimum-order' ); ?></option>
								<option value="bold"    <?php selected( $font_weight, 'bold' ); ?>><?php esc_html_e( 'Bold', 'flexible-minimum-order' ); ?></option>
								<option value="lighter" <?php selected( $font_weight, 'lighter' ); ?>><?php esc_html_e( 'Light', 'flexible-minimum-order' ); ?></option>
								<option value="bolder"  <?php selected( $font_weight, 'bolder' ); ?>><?php esc_html_e( 'Bolder', 'flexible-minimum-order' ); ?></option>
							</select>
						</div>
					</div>

					<!-- Live visual preview -->
					<div id="fmo-visual-preview" class="fmo-msg-preview" style="margin-top:16px;
						color:<?php echo esc_attr( $text_color ); ?>;
						background:<?php echo esc_attr( $background_color ); ?>;
						border-color:<?php echo esc_attr( $border_color ); ?>;
						font-family:<?php echo esc_attr( $font_family ); ?>;
						font-size:<?php echo esc_attr( $font_size ); ?>px;
						font-weight:<?php echo esc_attr( $font_weight ); ?>;">
						<?php esc_html_e( 'Add more items to reach the minimum order amount.', 'flexible-minimum-order' ); ?>
					</div>
				</div><!-- /Typography card -->

			</div><!-- /fmo-ms-right -->
		</div><!-- /fmo-ms-row -->

		<!-- ── Save / Reset buttons ── -->
		<div class="fmo-actions" style="margin-top:24px;">
			<button type="submit" name="flexmior_save_settings" class="fmo-btn fmo-btn-primary">
				<?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?>
			</button>
			<button type="submit" name="flexmior_reset_settings" class="fmo-btn fmo-btn-danger"
				onclick="return confirm('<?php echo esc_js( __( 'Reset all settings to defaults? This cannot be undone.', 'flexible-minimum-order' ) ); ?>')">
				<?php esc_html_e( 'Reset to Defaults', 'flexible-minimum-order' ); ?>
			</button>
		</div>

	</form>
</div><!-- /wrap -->

<script>
(function(){
	// Toggle custom message field
	var toggle = document.getElementById('flexmior_custom_message_enabled');
	var field  = document.getElementById('fmo-custom-message-field');
	if ( toggle && field ) {
		toggle.addEventListener('change', function(){
			field.style.display = this.checked ? '' : 'none';
		});
	}

	// Live text preview
	var textarea = document.getElementById('flexmior_min_order_message_text');
	var preview  = document.getElementById('fmo-msg-live-preview');
	if ( textarea && preview ) {
		textarea.addEventListener('input', function(){
			preview.textContent = this.value || '<?php echo esc_js( __( 'Add more items to reach the minimum order amount.', 'flexible-minimum-order' ) ); ?>';
		});
	}

	// Live visual preview (colors + typography)
	var vp = document.getElementById('fmo-visual-preview');
	function updateVisual(){
		if ( ! vp ) return;
		var tc = document.getElementById('flexmior_text_color');
		var bc = document.getElementById('flexmior_background_color');
		var bdc = document.getElementById('flexmior_border_color');
		var ff = document.getElementById('flexmior_font_family');
		var fs = document.getElementById('flexmior_font_size');
		var fw = document.getElementById('flexmior_font_weight');
		if (tc)  vp.style.color      = tc.value;
		if (bc)  vp.style.background = bc.value;
		if (bdc) vp.style.borderColor = bdc.value;
		if (ff)  vp.style.fontFamily  = ff.value;
		if (fs)  vp.style.fontSize    = fs.value + 'px';
		if (fw)  vp.style.fontWeight  = fw.value;
	}
	['flexmior_text_color','flexmior_background_color','flexmior_border_color',
	 'flexmior_font_family','flexmior_font_size','flexmior_font_weight'].forEach(function(id){
		var el = document.getElementById(id);
		if (el) el.addEventListener('input', updateVisual);
		if (el) el.addEventListener('change', updateVisual);
	});

	// Copy shortcode
	var sc = document.getElementById('fmo-shortcode-copy');
	var tip = document.getElementById('fmo-copied-tip');
	if (sc) {
		sc.addEventListener('click', function(){
			navigator.clipboard.writeText('[flexmior_minimum_order_notice]').then(function(){
				if (tip) { tip.style.display = 'inline'; setTimeout(function(){ tip.style.display='none'; }, 2000); }
			});
		});
	}
})();
</script>
