<?php
/**
 * View: Quick Order — Settings (field builder + display + emails).
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

// phpcs:disable WordPress.WP.I18n.TextDomainMismatch

// Handle non-AJAX save of general options.
if ( isset( $_POST['flexmior_qo_save_options'] ) ) {
	if ( isset( $_POST['flexmior_qo_options_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_qo_options_nonce'] ) ), 'flexmior_qo_save_options' ) ) {

		update_option( Flexmior_Quick_Order::OPT_AUTO_RENDER, isset( $_POST['auto_render'] ) ? 1 : 0 );
		update_option( Flexmior_Quick_Order::OPT_DISPLAY_MODE, isset( $_POST['display_mode'] ) && $_POST['display_mode'] === 'modal' ? 'modal' : 'inline' );
		update_option( Flexmior_Quick_Order::OPT_FORM_TITLE, sanitize_text_field( wp_unslash( $_POST['form_title'] ?? '' ) ) );
		update_option( Flexmior_Quick_Order::OPT_BUTTON_TEXT, sanitize_text_field( wp_unslash( $_POST['button_text'] ?? '' ) ) );
		update_option( Flexmior_Quick_Order::OPT_TRIGGER_TEXT, sanitize_text_field( wp_unslash( $_POST['trigger_text'] ?? '' ) ) );
		update_option( Flexmior_Quick_Order::OPT_SUCCESS_TEXT, sanitize_text_field( wp_unslash( $_POST['success_text'] ?? '' ) ) );
		update_option( Flexmior_Quick_Order::OPT_EMAIL_ADMIN, isset( $_POST['email_admin'] ) ? 1 : 0 );
		update_option( Flexmior_Quick_Order::OPT_EMAIL_CUSTOMER, isset( $_POST['email_customer'] ) ? 1 : 0 );
		update_option( Flexmior_Quick_Order::OPT_EMAIL_TO, sanitize_email( wp_unslash( $_POST['email_to'] ?? '' ) ) );
		update_option( Flexmior_Quick_Order::OPT_RATE_LIMIT, max( 1, (int) ( $_POST['rate_limit'] ?? 5 ) ) );
		update_option( Flexmior_Quick_Order::OPT_COLLAPSIBLE, isset( $_POST['collapsible'] ) ? 1 : 0 );
		update_option( Flexmior_Quick_Order::OPT_COLLAPSED_TEXT, sanitize_text_field( wp_unslash( $_POST['collapsed_text'] ?? '' ) ) );

		// Appearance / button styling.
		// Colors: store as hex (#rrggbb) when valid, otherwise empty string (= use default).
		$hex_clean = function( $v ) {
			$v = sanitize_text_field( wp_unslash( $v ) );
			return preg_match( '/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', $v ) ? $v : '';
		};
		update_option( Flexmior_Quick_Order::OPT_BTN_BG,       $hex_clean( $_POST['btn_bg'] ?? '' ) );
		update_option( Flexmior_Quick_Order::OPT_BTN_BG_HOVER, $hex_clean( $_POST['btn_bg_hover'] ?? '' ) );
		update_option( Flexmior_Quick_Order::OPT_BTN_COLOR,    $hex_clean( $_POST['btn_color'] ?? '' ) );

		$size = (int) ( $_POST['btn_font_size'] ?? 0 );
		update_option( Flexmior_Quick_Order::OPT_BTN_FONT_SIZE, ( $size >= 8 && $size <= 60 ) ? $size : 0 );

		$font = sanitize_text_field( wp_unslash( $_POST['btn_font'] ?? '' ) );
		$allowed_fonts = array( '', 'inherit', 'Arial, sans-serif', 'Helvetica, Arial, sans-serif', 'Georgia, serif', 'Tahoma, Geneva, sans-serif', '"Times New Roman", Times, serif', '"Courier New", Courier, monospace', '"Trebuchet MS", sans-serif', 'Verdana, Geneva, sans-serif', 'system-ui, -apple-system, sans-serif', 'Roboto, sans-serif', '"Open Sans", sans-serif', '"Segoe UI", sans-serif' );
		update_option( Flexmior_Quick_Order::OPT_BTN_FONT, in_array( $font, $allowed_fonts, true ) ? $font : '' );

		$weight = sanitize_text_field( wp_unslash( $_POST['btn_weight'] ?? '' ) );
		$allowed_weights = array( '', 'normal', '500', '600', '700', 'bold' );
		update_option( Flexmior_Quick_Order::OPT_BTN_WEIGHT, in_array( $weight, $allowed_weights, true ) ? $weight : '' );

		// Padding (eg "11px 22px") and radius (eg "5px") — light validation.
		$padding = sanitize_text_field( wp_unslash( $_POST['btn_padding'] ?? '' ) );
		update_option( Flexmior_Quick_Order::OPT_BTN_PADDING, preg_match( '/^[0-9px%emrh\s\.\-]+$/i', $padding ) ? $padding : '' );

		$radius = sanitize_text_field( wp_unslash( $_POST['btn_radius'] ?? '' ) );
		update_option( Flexmior_Quick_Order::OPT_BTN_RADIUS, preg_match( '/^[0-9px%emrh\s\.\-]+$/i', $radius ) ? $radius : '' );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'flexible-minimum-order' ) . '</p></div>';
	}
}

$auto_render    = (int) get_option( Flexmior_Quick_Order::OPT_AUTO_RENDER, 1 );
$display_mode   = get_option( Flexmior_Quick_Order::OPT_DISPLAY_MODE, 'inline' );
$form_title     = get_option( Flexmior_Quick_Order::OPT_FORM_TITLE, __( 'Quick Order', 'flexible-minimum-order' ) );
$button_text    = get_option( Flexmior_Quick_Order::OPT_BUTTON_TEXT, __( 'Order now', 'flexible-minimum-order' ) );
$trigger_text   = get_option( Flexmior_Quick_Order::OPT_TRIGGER_TEXT, __( 'Quick Order', 'flexible-minimum-order' ) );
$success_text   = get_option( Flexmior_Quick_Order::OPT_SUCCESS_TEXT, __( 'Thank you! We will contact you shortly.', 'flexible-minimum-order' ) );
$email_admin    = (int) get_option( Flexmior_Quick_Order::OPT_EMAIL_ADMIN, 1 );
$email_customer = (int) get_option( Flexmior_Quick_Order::OPT_EMAIL_CUSTOMER, 1 );
$email_to       = get_option( Flexmior_Quick_Order::OPT_EMAIL_TO, '' );
$rate_limit     = (int) get_option( Flexmior_Quick_Order::OPT_RATE_LIMIT, 5 );
$collapsible    = (int) get_option( Flexmior_Quick_Order::OPT_COLLAPSIBLE, 0 );
$collapsed_text = get_option( Flexmior_Quick_Order::OPT_COLLAPSED_TEXT, __( 'Quick Order', 'flexible-minimum-order' ) );

// Appearance
$btn_bg         = get_option( Flexmior_Quick_Order::OPT_BTN_BG, '' );
$btn_bg_hover   = get_option( Flexmior_Quick_Order::OPT_BTN_BG_HOVER, '' );
$btn_color      = get_option( Flexmior_Quick_Order::OPT_BTN_COLOR, '' );
$btn_font_size  = (int) get_option( Flexmior_Quick_Order::OPT_BTN_FONT_SIZE, 0 );
$btn_font       = get_option( Flexmior_Quick_Order::OPT_BTN_FONT, '' );
$btn_padding    = get_option( Flexmior_Quick_Order::OPT_BTN_PADDING, '' );
$btn_radius     = get_option( Flexmior_Quick_Order::OPT_BTN_RADIUS, '' );
$btn_weight     = get_option( Flexmior_Quick_Order::OPT_BTN_WEIGHT, '' );

$font_choices = array(
	''                                          => __( 'Default (theme)', 'flexible-minimum-order' ),
	'inherit'                                   => __( 'Inherit', 'flexible-minimum-order' ),
	'Arial, sans-serif'                         => 'Arial',
	'Helvetica, Arial, sans-serif'              => 'Helvetica',
	'Georgia, serif'                            => 'Georgia',
	'Tahoma, Geneva, sans-serif'                => 'Tahoma',
	'"Times New Roman", Times, serif'           => 'Times New Roman',
	'"Courier New", Courier, monospace'         => 'Courier New',
	'"Trebuchet MS", sans-serif'                => 'Trebuchet MS',
	'Verdana, Geneva, sans-serif'               => 'Verdana',
	'system-ui, -apple-system, sans-serif'      => 'System UI',
	'Roboto, sans-serif'                        => 'Roboto',
	'"Open Sans", sans-serif'                   => 'Open Sans',
	'"Segoe UI", sans-serif'                    => 'Segoe UI',
);

$fields         = Flexmior_Quick_Order::get_fields();
?>
<div class="wrap fmo-qo-admin">
	<h1><?php esc_html_e( 'Quick Order — Settings', 'flexible-minimum-order' ); ?></h1>

	<p class="description">
		<?php esc_html_e( 'Configure the Quick Order form (fields, display, emails). Submissions are listed under "Quick Orders" in the menu.', 'flexible-minimum-order' ); ?>
	</p>

	<style>
		.fmo-qo-admin .card { padding: 18px 22px; margin: 18px 0; max-width: 100%; }
		.fmo-qo-admin h2.title { margin-top: 0; }
		.fmo-qo-fields-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
		.fmo-qo-fields-table th, .fmo-qo-fields-table td { padding: 8px 10px; border-bottom: 1px solid #e5e7eb; vertical-align: middle; }
		.fmo-qo-fields-table th { background: #f3f4f6; text-align: left; font-weight: 600; }
		.fmo-qo-fields-table td input[type=text],
		.fmo-qo-fields-table td input[type=email],
		.fmo-qo-fields-table td select { width: 100%; }
		.fmo-qo-handle { cursor: grab; color: #9ca3af; font-size: 18px; }
		.fmo-qo-handle:active { cursor: grabbing; }
		.fmo-qo-remove { color: #dc2626; cursor: pointer; background: none; border: none; font-size: 17px; }
		.fmo-qo-add-row { margin-top: 12px; }
		.fmo-qo-options-help { color: #6b7280; font-size: 12px; margin-top: 2px; }
		.fmo-qo-shortcode-box { background: #f3f4f6; padding: 8px 12px; border-left: 4px solid #2563eb; font-family: Menlo, Consolas, monospace; display: inline-block; }
	</style>

	<form method="post">
		<?php wp_nonce_field( 'flexmior_qo_save_options', 'flexmior_qo_options_nonce' ); ?>

		<!-- Display options -->
		<div class="card">
			<h2 class="title"><?php esc_html_e( 'Display', 'flexible-minimum-order' ); ?></h2>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Auto-render under Add to Cart', 'flexible-minimum-order' ); ?></th>
					<td>
						<label><input type="checkbox" name="auto_render" value="1" <?php checked( $auto_render, 1 ); ?>> <?php esc_html_e( 'Show automatically on every single product page', 'flexible-minimum-order' ); ?></label>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Display mode', 'flexible-minimum-order' ); ?></th>
					<td>
						<label><input type="radio" name="display_mode" value="inline" <?php checked( $display_mode, 'inline' ); ?>> <?php esc_html_e( 'Inline (form shown directly below Add to Cart)', 'flexible-minimum-order' ); ?></label><br>
						<label><input type="radio" name="display_mode" value="modal" <?php checked( $display_mode, 'modal' ); ?>> <?php esc_html_e( 'Modal (small button shown below Add to Cart; clicking opens a popup)', 'flexible-minimum-order' ); ?></label>
					</td>
				</tr>
				<tr class="fmo-qo-inline-only">
					<th><?php esc_html_e( 'Collapsible (inline only)', 'flexible-minimum-order' ); ?></th>
					<td>
						<label><input type="checkbox" name="collapsible" value="1" <?php checked( $collapsible, 1 ); ?>> <?php esc_html_e( 'Show the form collapsed as a button — click to expand', 'flexible-minimum-order' ); ?></label>
						<p class="description"><?php esc_html_e( 'Only applies when "Inline" display mode is selected. The form starts hidden behind a single button; clicking it slides the form open.', 'flexible-minimum-order' ); ?></p>
					</td>
				</tr>
				<tr class="fmo-qo-inline-only">
					<th><?php esc_html_e( 'Collapsed button text', 'flexible-minimum-order' ); ?></th>
					<td><input type="text" name="collapsed_text" value="<?php echo esc_attr( $collapsed_text ); ?>" class="regular-text" placeholder="Quick Order"></td>
				</tr>
				<script>
				jQuery(function($){
					function syncInlineOnly(){
						var mode = $('input[name="display_mode"]:checked').val();
						$('.fmo-qo-inline-only').toggle( mode === 'inline' );
					}
					$('input[name="display_mode"]').on('change', syncInlineOnly);
					syncInlineOnly();
				});
				</script>
				<tr>
					<th><?php esc_html_e( 'Shortcode', 'flexible-minimum-order' ); ?></th>
					<td>
						<span class="fmo-qo-shortcode-box">[flexmior_quick_order]</span>
						<p class="description"><?php esc_html_e( 'Use [flexmior_quick_order product_id="123"] to embed for a specific product, or [flexmior_quick_order mode="modal"] for a popup.', 'flexible-minimum-order' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Form title', 'flexible-minimum-order' ); ?></th>
					<td><input type="text" name="form_title" value="<?php echo esc_attr( $form_title ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Submit button text', 'flexible-minimum-order' ); ?></th>
					<td><input type="text" name="button_text" value="<?php echo esc_attr( $button_text ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Modal trigger button text', 'flexible-minimum-order' ); ?></th>
					<td><input type="text" name="trigger_text" value="<?php echo esc_attr( $trigger_text ); ?>" class="regular-text"></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Success message', 'flexible-minimum-order' ); ?></th>
					<td><input type="text" name="success_text" value="<?php echo esc_attr( $success_text ); ?>" class="regular-text"></td>
				</tr>
			</table>
		</div>

		<!-- Email settings -->
		<div class="card">
			<h2 class="title"><?php esc_html_e( 'Email notifications', 'flexible-minimum-order' ); ?></h2>
			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Notify admin', 'flexible-minimum-order' ); ?></th>
					<td><label><input type="checkbox" name="email_admin" value="1" <?php checked( $email_admin, 1 ); ?>> <?php esc_html_e( 'Send an email when a new submission arrives', 'flexible-minimum-order' ); ?></label></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Admin email address', 'flexible-minimum-order' ); ?></th>
					<td>
						<input type="email" name="email_to" value="<?php echo esc_attr( $email_to ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
						<p class="description"><?php esc_html_e( 'Leave empty to use the WordPress admin email.', 'flexible-minimum-order' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Customer confirmation', 'flexible-minimum-order' ); ?></th>
					<td><label><input type="checkbox" name="email_customer" value="1" <?php checked( $email_customer, 1 ); ?>> <?php esc_html_e( 'Send a confirmation email to the customer (if they entered an email)', 'flexible-minimum-order' ); ?></label></td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Rate limit', 'flexible-minimum-order' ); ?></th>
					<td>
						<input type="number" name="rate_limit" value="<?php echo esc_attr( $rate_limit ); ?>" min="1" max="60" style="width: 80px;"> <?php esc_html_e( 'submissions per minute per IP', 'flexible-minimum-order' ); ?>
					</td>
				</tr>
			</table>
		</div>

		<!-- Appearance -->
		<div class="card">
			<h2 class="title"><?php esc_html_e( 'Button appearance', 'flexible-minimum-order' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Customise the submit / modal-trigger button. Leave a field empty to keep the default styling.', 'flexible-minimum-order' ); ?></p>

			<table class="form-table">
				<tr>
					<th><?php esc_html_e( 'Background color', 'flexible-minimum-order' ); ?></th>
					<td>
						<input type="color" name="btn_bg" value="<?php echo esc_attr( $btn_bg ? $btn_bg : '#2563eb' ); ?>" class="fmo-qo-color">
						<label><input type="checkbox" class="fmo-qo-color-enable" data-target="btn_bg" <?php checked( $btn_bg !== '' ); ?>> <?php esc_html_e( 'Override default', 'flexible-minimum-order' ); ?></label>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Hover background color', 'flexible-minimum-order' ); ?></th>
					<td>
						<input type="color" name="btn_bg_hover" value="<?php echo esc_attr( $btn_bg_hover ? $btn_bg_hover : '#1d4ed8' ); ?>" class="fmo-qo-color">
						<label><input type="checkbox" class="fmo-qo-color-enable" data-target="btn_bg_hover" <?php checked( $btn_bg_hover !== '' ); ?>> <?php esc_html_e( 'Override default', 'flexible-minimum-order' ); ?></label>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Text color', 'flexible-minimum-order' ); ?></th>
					<td>
						<input type="color" name="btn_color" value="<?php echo esc_attr( $btn_color ? $btn_color : '#ffffff' ); ?>" class="fmo-qo-color">
						<label><input type="checkbox" class="fmo-qo-color-enable" data-target="btn_color" <?php checked( $btn_color !== '' ); ?>> <?php esc_html_e( 'Override default', 'flexible-minimum-order' ); ?></label>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Font family', 'flexible-minimum-order' ); ?></th>
					<td>
						<select name="btn_font" id="btn_font">
							<?php foreach ( $font_choices as $value => $label ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $btn_font, $value ); ?> style="font-family: <?php echo $value ? esc_attr( $value ) : 'inherit'; ?>;"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Font size (px)', 'flexible-minimum-order' ); ?></th>
					<td>
						<input type="number" name="btn_font_size" id="btn_font_size" value="<?php echo esc_attr( $btn_font_size ? $btn_font_size : '' ); ?>" min="8" max="60" placeholder="15" style="width: 80px;">
						<span class="description"><?php esc_html_e( 'Default: 15px. Leave empty to use default.', 'flexible-minimum-order' ); ?></span>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Font weight', 'flexible-minimum-order' ); ?></th>
					<td>
						<select name="btn_weight" id="btn_weight">
							<option value=""<?php selected( $btn_weight, '' ); ?>><?php esc_html_e( 'Default', 'flexible-minimum-order' ); ?></option>
							<option value="normal"<?php selected( $btn_weight, 'normal' ); ?>>Normal</option>
							<option value="500"<?php selected( $btn_weight, '500' ); ?>>500</option>
							<option value="600"<?php selected( $btn_weight, '600' ); ?>>600</option>
							<option value="700"<?php selected( $btn_weight, '700' ); ?>>700</option>
							<option value="bold"<?php selected( $btn_weight, 'bold' ); ?>>Bold</option>
						</select>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Padding', 'flexible-minimum-order' ); ?></th>
					<td>
						<input type="text" name="btn_padding" id="btn_padding" value="<?php echo esc_attr( $btn_padding ); ?>" placeholder="11px 22px" class="regular-text">
						<p class="description"><?php esc_html_e( 'CSS shorthand, e.g. "11px 22px". Leave empty for default.', 'flexible-minimum-order' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Border radius', 'flexible-minimum-order' ); ?></th>
					<td>
						<input type="text" name="btn_radius" id="btn_radius" value="<?php echo esc_attr( $btn_radius ); ?>" placeholder="5px" style="width: 120px;">
						<p class="description"><?php esc_html_e( 'e.g. "5px" or "999px" for fully rounded.', 'flexible-minimum-order' ); ?></p>
					</td>
				</tr>
				<tr>
					<th><?php esc_html_e( 'Preview', 'flexible-minimum-order' ); ?></th>
					<td>
						<div style="padding: 18px; background: #fafbfc; border: 1px dashed #d1d5db; border-radius: 6px; display: inline-block;">
							<button type="button" id="fmo-qo-preview-btn" style="background:#2563eb; color:#fff; border:none; padding:11px 22px; border-radius:5px; font-size:15px; font-weight:600; cursor:pointer;"><?php echo esc_html( $button_text ); ?></button>
						</div>
						<p class="description" style="margin-top:8px;"><?php esc_html_e( 'Live preview — reflects current settings. Save to apply on the frontend.', 'flexible-minimum-order' ); ?></p>
					</td>
				</tr>
			</table>
		</div>

		<p><button type="submit" name="flexmior_qo_save_options" class="button button-primary"><?php esc_html_e( 'Save settings', 'flexible-minimum-order' ); ?></button></p>
	</form>

	<script>
	jQuery(function($){
		var $preview = $('#fmo-qo-preview-btn');
		if (!$preview.length) return;

		// Track which color overrides are active. When unchecked, send empty value on save.
		$('.fmo-qo-color-enable').each(function(){
			var $cb = $(this);
			var target = $cb.data('target');
			var $col = $('input[name="'+target+'"]');
			function syncDisable(){
				if (!$cb.is(':checked')){
					$col.prop('disabled', true).css('opacity', .5);
					// On submit, replace value with empty so server stores "no override".
					if (!$col.data('orig-value')) $col.data('orig-value', $col.val());
					$col.attr('data-send-empty', '1');
				} else {
					$col.prop('disabled', false).css('opacity', 1);
					$col.removeAttr('data-send-empty');
				}
				updatePreview();
			}
			$cb.on('change', syncDisable);
			$col.on('input change', updatePreview);
			syncDisable();
		});

		$('#btn_font, #btn_font_size, #btn_weight, #btn_padding, #btn_radius').on('input change', updatePreview);

		// Before form submit, clear values for unchecked color overrides so server stores empty.
		$preview.closest('form').on('submit', function(){
			$('.fmo-qo-color').filter('[data-send-empty="1"]').val('');
		});

		function val(name){ return $('input[name="'+name+'"], select[name="'+name+'"]').val(); }
		function enabled(target){ return $('.fmo-qo-color-enable[data-target="'+target+'"]').is(':checked'); }

		function updatePreview(){
			var bg     = enabled('btn_bg')    ? val('btn_bg')    : '#2563eb';
			var color  = enabled('btn_color') ? val('btn_color') : '#ffffff';
			var size   = parseInt(val('btn_font_size'),10) || 15;
			var font   = val('btn_font') || 'inherit';
			var weight = val('btn_weight') || '600';
			var pad    = val('btn_padding') || '11px 22px';
			var rad    = val('btn_radius')  || '5px';
			$preview.css({
				background: bg,
				color: color,
				fontSize: size + 'px',
				fontFamily: font,
				fontWeight: weight,
				padding: pad,
				borderRadius: rad
			});
		}

		// Hover preview.
		$preview.on('mouseenter', function(){
			var hover = enabled('btn_bg_hover') ? val('btn_bg_hover') : '#1d4ed8';
			$(this).css('background', hover);
		}).on('mouseleave', function(){
			updatePreview();
		});

		updatePreview();
	});
	</script>

	<!-- Field builder -->
	<div class="card">
		<h2 class="title"><?php esc_html_e( 'Form fields', 'flexible-minimum-order' ); ?></h2>
		<p class="description"><?php esc_html_e( 'Drag rows to reorder. Use a unique key per field (lowercase, a–z, 0–9, underscore).', 'flexible-minimum-order' ); ?></p>

		<table class="fmo-qo-fields-table" id="fmo-qo-fields-table">
			<thead>
				<tr>
					<th style="width: 24px;"></th>
					<th style="width: 16%;"><?php esc_html_e( 'Key', 'flexible-minimum-order' ); ?></th>
					<th style="width: 22%;"><?php esc_html_e( 'Label', 'flexible-minimum-order' ); ?></th>
					<th style="width: 12%;"><?php esc_html_e( 'Type', 'flexible-minimum-order' ); ?></th>
					<th style="width: 18%;"><?php esc_html_e( 'Placeholder', 'flexible-minimum-order' ); ?></th>
					<th style="width: 18%;"><?php esc_html_e( 'Options', 'flexible-minimum-order' ); ?><br><span class="fmo-qo-options-help"><?php esc_html_e( '(comma-separated, for select/radio)', 'flexible-minimum-order' ); ?></span></th>
					<th style="width: 8%;"><?php esc_html_e( 'Required', 'flexible-minimum-order' ); ?></th>
					<th style="width: 24px;"></th>
				</tr>
			</thead>
			<tbody id="fmo-qo-fields-body">
				<?php foreach ( $fields as $idx => $f ) : ?>
					<tr>
						<td><span class="fmo-qo-handle dashicons dashicons-menu"></span></td>
						<td><input type="text" class="fmo-qo-key" value="<?php echo esc_attr( $f['key'] ); ?>"></td>
						<td><input type="text" class="fmo-qo-label" value="<?php echo esc_attr( $f['label'] ); ?>"></td>
						<td>
							<select class="fmo-qo-type">
								<?php foreach ( array( 'text', 'textarea', 'email', 'tel', 'number', 'select', 'checkbox', 'radio' ) as $t ) : ?>
									<option value="<?php echo esc_attr( $t ); ?>" <?php selected( $f['type'], $t ); ?>><?php echo esc_html( $t ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
						<td><input type="text" class="fmo-qo-placeholder" value="<?php echo esc_attr( $f['placeholder'] ?? '' ); ?>"></td>
						<td><input type="text" class="fmo-qo-options" value="<?php echo esc_attr( implode( ', ', (array) ( $f['options'] ?? array() ) ) ); ?>"></td>
						<td style="text-align: center;"><input type="checkbox" class="fmo-qo-required" <?php checked( ! empty( $f['required'] ) ); ?>></td>
						<td><button type="button" class="fmo-qo-remove dashicons dashicons-trash" title="<?php esc_attr_e( 'Remove', 'flexible-minimum-order' ); ?>"></button></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<div class="fmo-qo-add-row">
			<button type="button" class="button" id="fmo-qo-add-field">+ <?php esc_html_e( 'Add field', 'flexible-minimum-order' ); ?></button>
			<button type="button" class="button button-primary" id="fmo-qo-save-fields" style="margin-left: 10px;"><?php esc_html_e( 'Save fields', 'flexible-minimum-order' ); ?></button>
			<span id="fmo-qo-save-status" style="margin-left: 12px; color: #059669; display: none;"></span>
		</div>
	</div>
</div>

<script>
jQuery(function($){
	var $body = $('#fmo-qo-fields-body');

	$('#fmo-qo-fields-table').sortable && $body.sortable({ handle: '.fmo-qo-handle', items: '> tr' });

	$('#fmo-qo-add-field').on('click', function(){
		var row = '<tr>'
			+ '<td><span class="fmo-qo-handle dashicons dashicons-menu"></span></td>'
			+ '<td><input type="text" class="fmo-qo-key" value=""></td>'
			+ '<td><input type="text" class="fmo-qo-label" value=""></td>'
			+ '<td><select class="fmo-qo-type">'
				+ ['text','textarea','email','tel','number','select','checkbox','radio'].map(function(t){return '<option value="'+t+'">'+t+'</option>';}).join('')
			+ '</select></td>'
			+ '<td><input type="text" class="fmo-qo-placeholder" value=""></td>'
			+ '<td><input type="text" class="fmo-qo-options" value=""></td>'
			+ '<td style="text-align:center;"><input type="checkbox" class="fmo-qo-required"></td>'
			+ '<td><button type="button" class="fmo-qo-remove dashicons dashicons-trash"></button></td>'
		+ '</tr>';
		$body.append(row);
	});

	$body.on('click', '.fmo-qo-remove', function(){
		$(this).closest('tr').remove();
	});

	$('#fmo-qo-save-fields').on('click', function(){
		var fields = [];
		$body.find('tr').each(function(){
			var $tr = $(this);
			var opts = $tr.find('.fmo-qo-options').val() || '';
			fields.push({
				key:         $tr.find('.fmo-qo-key').val(),
				label:       $tr.find('.fmo-qo-label').val(),
				type:        $tr.find('.fmo-qo-type').val(),
				placeholder: $tr.find('.fmo-qo-placeholder').val(),
				options:     opts.split(',').map(function(s){return s.trim();}).filter(Boolean),
				required:    $tr.find('.fmo-qo-required').is(':checked') ? 1 : 0
			});
		});

		var $btn = $(this).prop('disabled', true);
		$.post(flexmiorAdmin.ajaxUrl, {
			action: 'flexmior_quick_order_save_fields',
			nonce: flexmiorAdmin.nonce,
			fields: JSON.stringify(fields)
		}).done(function(res){
			$btn.prop('disabled', false);
			if (res && res.success) {
				$('#fmo-qo-save-status').text('<?php echo esc_js( __( '✓ Saved', 'flexible-minimum-order' ) ); ?>').fadeIn().delay(1500).fadeOut();
			} else {
				alert(res && res.data && res.data.message ? res.data.message : 'Save failed.');
			}
		}).fail(function(){
			$btn.prop('disabled', false);
			alert('Save failed.');
		});
	});
});
</script>
