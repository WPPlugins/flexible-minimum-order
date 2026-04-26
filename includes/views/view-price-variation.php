<?php
/**
 * View: price_variation_page_html
 *
 * Rendered inside Flexmior_Settings_Page::price_variation_page_html().
 * The $this-> reference is valid because this file is require()d from within
 * the corresponding method context.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

	// Проверяваме дали потребителят има права.
if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

	// Обработваме запазването на настройките.
if ( isset( $_POST['flexmior_save_price_variation'] ) ) {
	if ( isset( $_POST['flexmior_price_variation_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_price_variation_nonce'] ) ), 'flexmior_save_price_variation' ) ) {
		$template                 = isset( $_POST['flexmior_price_variation_template'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_price_variation_template'] ) ) : 'table';
		$show_stock               = isset( $_POST['flexmior_price_variation_show_stock'] ) && $_POST['flexmior_price_variation_show_stock'] === '1' ? 1 : 0;
		$show_sale_badge          = isset( $_POST['flexmior_price_variation_show_sale_badge'] ) && $_POST['flexmior_price_variation_show_sale_badge'] === '1' ? 1 : 0;
		$show_sku                 = isset( $_POST['flexmior_price_variation_show_sku'] ) && $_POST['flexmior_price_variation_show_sku'] === '1' ? 1 : 0;
		$highlight_selected       = isset( $_POST['flexmior_price_variation_highlight_selected'] ) && $_POST['flexmior_price_variation_highlight_selected'] === '1' ? 1 : 0;
		$position                 = isset( $_POST['flexmior_price_variation_position'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_price_variation_position'] ) ) : 'after';
		$hide_out_of_stock        = isset( $_POST['flexmior_price_variation_hide_out_of_stock'] ) && $_POST['flexmior_price_variation_hide_out_of_stock'] === '1' ? 1 : 0;
		$hide_original_variations = isset( $_POST['flexmior_price_variation_hide_original_variations'] ) && $_POST['flexmior_price_variation_hide_original_variations'] === '1' ? 1 : 0;

		// Color settings - Table.
		$table_border_color = isset( $_POST['flexmior_price_variation_table_border_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_border_color'] ) ) : '#d1d5db';
		$table_header_bg    = isset( $_POST['flexmior_price_variation_table_header_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_header_bg'] ) ) : '#f9fafb';
		$table_header_text  = isset( $_POST['flexmior_price_variation_table_header_text'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_header_text'] ) ) : '#1d2327';
		$table_row_border   = isset( $_POST['flexmior_price_variation_table_row_border'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_row_border'] ) ) : '#e5e7eb';
		$table_hover_bg     = isset( $_POST['flexmior_price_variation_table_hover_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_hover_bg'] ) ) : '#f0f9f4';
		$table_selected_bg  = isset( $_POST['flexmior_price_variation_table_selected_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_table_selected_bg'] ) ) : '#e3f2fd';

		// Color settings - Badges and Elements.
		$stock_badge_bg          = isset( $_POST['flexmior_price_variation_stock_badge_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_stock_badge_bg'] ) ) : '#d4edda';
		$stock_badge_text        = isset( $_POST['flexmior_price_variation_stock_badge_text'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_stock_badge_text'] ) ) : '#155724';
		$out_of_stock_badge_bg   = isset( $_POST['flexmior_price_variation_out_of_stock_badge_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_out_of_stock_badge_bg'] ) ) : '#f8d7da';
		$out_of_stock_badge_text = isset( $_POST['flexmior_price_variation_out_of_stock_badge_text'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_out_of_stock_badge_text'] ) ) : '#721c24';
		$sale_badge_bg           = isset( $_POST['flexmior_price_variation_sale_badge_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_sale_badge_bg'] ) ) : '#dc2626';
		$sale_badge_text         = isset( $_POST['flexmior_price_variation_sale_badge_text'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_sale_badge_text'] ) ) : '#ffffff';
		$price_color             = isset( $_POST['flexmior_price_variation_price_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_price_color'] ) ) : '#2271b1';
		$sale_price_color        = isset( $_POST['flexmior_price_variation_sale_price_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_sale_price_color'] ) ) : '#dc2626';
		$regular_price_color     = isset( $_POST['flexmior_price_variation_regular_price_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_regular_price_color'] ) ) : '#8c8f94';
		$wrapper_bg              = isset( $_POST['flexmior_price_variation_wrapper_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_wrapper_bg'] ) ) : '#ffffff';
		$wrapper_border          = isset( $_POST['flexmior_price_variation_wrapper_border'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_wrapper_border'] ) ) : '#e5e7eb';
		$text_color              = isset( $_POST['flexmior_price_variation_text_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_text_color'] ) ) : '#374151';

		// Size settings.
		$table_font_size        = isset( $_POST['flexmior_price_variation_table_font_size'] ) ? absint( $_POST['flexmior_price_variation_table_font_size'] ) : 14;
		$table_padding          = isset( $_POST['flexmior_price_variation_table_padding'] ) ? absint( $_POST['flexmior_price_variation_table_padding'] ) : 12;
		$table_header_font_size = isset( $_POST['flexmior_price_variation_table_header_font_size'] ) ? absint( $_POST['flexmior_price_variation_table_header_font_size'] ) : 13;

		// Checkbox template settings.
		$checkbox_size           = isset( $_POST['flexmior_price_variation_checkbox_size'] ) ? absint( $_POST['flexmior_price_variation_checkbox_size'] ) : 24;
		$checkbox_bg             = isset( $_POST['flexmior_price_variation_checkbox_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_checkbox_bg'] ) ) : '#ffffff';
		$checkbox_border         = isset( $_POST['flexmior_price_variation_checkbox_border'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_checkbox_border'] ) ) : '#2271b1';
		$checkbox_selected_bg    = isset( $_POST['flexmior_price_variation_checkbox_selected_bg'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_checkbox_selected_bg'] ) ) : '#2271b1';
		$checkbox_selected_check = isset( $_POST['flexmior_price_variation_checkbox_selected_check'] ) ? sanitize_hex_color( wp_unslash( $_POST['flexmior_price_variation_checkbox_selected_check'] ) ) : '#ffffff';

		update_option( 'flexmior_price_variation_template', $template );
		update_option( 'flexmior_price_variation_show_stock', $show_stock );
		update_option( 'flexmior_price_variation_show_sale_badge', $show_sale_badge );
		update_option( 'flexmior_price_variation_show_sku', $show_sku );
		update_option( 'flexmior_price_variation_highlight_selected', $highlight_selected );
		update_option( 'flexmior_price_variation_position', $position );
		update_option( 'flexmior_price_variation_hide_out_of_stock', $hide_out_of_stock );
		update_option( 'flexmior_price_variation_hide_original_variations', $hide_original_variations );

		// Color options.
		update_option( 'flexmior_price_variation_table_border_color', $table_border_color );
		update_option( 'flexmior_price_variation_table_header_bg', $table_header_bg );
		update_option( 'flexmior_price_variation_table_header_text', $table_header_text );
		update_option( 'flexmior_price_variation_table_row_border', $table_row_border );
		update_option( 'flexmior_price_variation_table_hover_bg', $table_hover_bg );
		update_option( 'flexmior_price_variation_table_selected_bg', $table_selected_bg );

		// Size options.
		update_option( 'flexmior_price_variation_table_font_size', $table_font_size );
		update_option( 'flexmior_price_variation_table_padding', $table_padding );
		update_option( 'flexmior_price_variation_table_header_font_size', $table_header_font_size );

		// Checkbox template options.
		update_option( 'flexmior_price_variation_checkbox_size', $checkbox_size );
		update_option( 'flexmior_price_variation_checkbox_bg', $checkbox_bg );
		update_option( 'flexmior_price_variation_checkbox_border', $checkbox_border );
		update_option( 'flexmior_price_variation_checkbox_selected_bg', $checkbox_selected_bg );
		update_option( 'flexmior_price_variation_checkbox_selected_check', $checkbox_selected_check );

		// Badge and Element Colors.
		update_option( 'flexmior_price_variation_stock_badge_bg', $stock_badge_bg );
		update_option( 'flexmior_price_variation_stock_badge_text', $stock_badge_text );
		update_option( 'flexmior_price_variation_out_of_stock_badge_bg', $out_of_stock_badge_bg );
		update_option( 'flexmior_price_variation_out_of_stock_badge_text', $out_of_stock_badge_text );
		update_option( 'flexmior_price_variation_sale_badge_bg', $sale_badge_bg );
		update_option( 'flexmior_price_variation_sale_badge_text', $sale_badge_text );
		update_option( 'flexmior_price_variation_price_color', $price_color );
		update_option( 'flexmior_price_variation_sale_price_color', $sale_price_color );
		update_option( 'flexmior_price_variation_regular_price_color', $regular_price_color );
		update_option( 'flexmior_price_variation_wrapper_bg', $wrapper_bg );
		update_option( 'flexmior_price_variation_wrapper_border', $wrapper_border );
		update_option( 'flexmior_price_variation_text_color', $text_color );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
	}
}

	// Вземаме текущите настройки.
	$template                 = get_option( 'flexmior_price_variation_template', 'table' );
	$show_stock               = get_option( 'flexmior_price_variation_show_stock', 1 );
	$show_sale_badge          = get_option( 'flexmior_price_variation_show_sale_badge', 1 );
	$show_sku                 = get_option( 'flexmior_price_variation_show_sku', 0 );
	$highlight_selected       = get_option( 'flexmior_price_variation_highlight_selected', 1 );
	$position                 = get_option( 'flexmior_price_variation_position', 'after' );
	$hide_out_of_stock        = get_option( 'flexmior_price_variation_hide_out_of_stock', 0 );
	$hide_original_variations = get_option( 'flexmior_price_variation_hide_original_variations', 0 );

	// Color settings.
	$table_border_color = get_option( 'flexmior_price_variation_table_border_color', '#d1d5db' );
	$table_header_bg    = get_option( 'flexmior_price_variation_table_header_bg', '#f9fafb' );
	$table_header_text  = get_option( 'flexmior_price_variation_table_header_text', '#1d2327' );
	$table_row_border   = get_option( 'flexmior_price_variation_table_row_border', '#e5e7eb' );
	$table_hover_bg     = get_option( 'flexmior_price_variation_table_hover_bg', '#f0f9f4' );
	$table_selected_bg  = get_option( 'flexmior_price_variation_table_selected_bg', '#e3f2fd' );

	// Size settings.
	$table_font_size        = get_option( 'flexmior_price_variation_table_font_size', 14 );
	$table_padding          = get_option( 'flexmior_price_variation_table_padding', 12 );
	$table_header_font_size = get_option( 'flexmior_price_variation_table_header_font_size', 13 );

	// Checkbox template settings.
	$checkbox_size           = get_option( 'flexmior_price_variation_checkbox_size', 24 );
	$checkbox_bg             = get_option( 'flexmior_price_variation_checkbox_bg', '#ffffff' );
	$checkbox_border         = get_option( 'flexmior_price_variation_checkbox_border', '#2271b1' );
	$checkbox_selected_bg    = get_option( 'flexmior_price_variation_checkbox_selected_bg', '#2271b1' );
	$checkbox_selected_check = get_option( 'flexmior_price_variation_checkbox_selected_check', '#ffffff' );

	// Badge and Element Colors.
	$stock_badge_bg          = get_option( 'flexmior_price_variation_stock_badge_bg', '#d4edda' );
	$stock_badge_text        = get_option( 'flexmior_price_variation_stock_badge_text', '#155724' );
	$out_of_stock_badge_bg   = get_option( 'flexmior_price_variation_out_of_stock_badge_bg', '#f8d7da' );
	$out_of_stock_badge_text = get_option( 'flexmior_price_variation_out_of_stock_badge_text', '#721c24' );
	$sale_badge_bg           = get_option( 'flexmior_price_variation_sale_badge_bg', '#dc2626' );
	$sale_badge_text         = get_option( 'flexmior_price_variation_sale_badge_text', '#ffffff' );
	$price_color             = get_option( 'flexmior_price_variation_price_color', '#2271b1' );
	$sale_price_color        = get_option( 'flexmior_price_variation_sale_price_color', '#dc2626' );
	$regular_price_color     = get_option( 'flexmior_price_variation_regular_price_color', '#8c8f94' );
	$wrapper_bg              = get_option( 'flexmior_price_variation_wrapper_bg', '#ffffff' );
	$wrapper_border          = get_option( 'flexmior_price_variation_wrapper_border', '#e5e7eb' );
	$text_color              = get_option( 'flexmior_price_variation_text_color', '#374151' );
?>
<style>
/* Local fallback admin styles for consistent look */
.fmo-admin .fmo-settings-container {
	max-width: 1680px;
}
.fmo-admin .fmo-pv-columns {
	display: grid;
	grid-template-columns: 1.05fr 1fr 1fr;
	gap: 20px;
	align-items: start;
}
.fmo-admin .fmo-pv-col {
	display: flex;
	flex-direction: column;
	gap: 20px;
}
@media (max-width: 1100px) {
	.fmo-admin .fmo-pv-columns {
		grid-template-columns: 1fr;
	}
}
@media (max-width: 1500px) {
	.fmo-admin .fmo-pv-columns {
		grid-template-columns: 1fr 1fr;
	}
}
.fmo-admin .fmo-card {
	background: #fff;
	border: 1px solid #dcdcde;
	border-radius: 12px;
	padding: 18px 20px;
	box-shadow: 0 1px 3px rgba(16, 24, 40, 0.05);
}
.fmo-admin .fmo-card-title {
	margin: 0 0 6px;
	font-size: 19px;
	font-weight: 600;
	color: #1d2327;
}
.fmo-admin .fmo-section-subtitle {
	margin: 0 0 14px;
	color: #646970;
	font-size: 13px;
}
.fmo-admin .fmo-field {
	display: grid;
	grid-template-columns: 220px 1fr;
	gap: 14px;
	padding: 10px 0;
	border-top: 1px solid #f0f0f1;
}
.fmo-admin .fmo-field:first-of-type {
	border-top: 0;
	padding-top: 0;
}
.fmo-admin .fmo-field-label label {
	font-weight: 600;
	color: #1d2327;
}
.fmo-admin .fmo-field-description {
	margin: 7px 0 0;
	color: #646970;
	font-size: 12px;
}
.fmo-admin .fmo-input {
	border: 1px solid #8c8f94;
	border-radius: 6px;
	padding: 7px 10px;
	font-size: 13px;
	background: #fff;
}
.fmo-admin .fmo-input:focus {
	border-color: #2271b1;
	box-shadow: 0 0 0 1px #2271b1;
	outline: none;
}
.fmo-admin .fmo-checkbox-label {
	display: inline-flex;
	align-items: center;
	gap: 8px;
}
.fmo-admin .fmo-unit {
	color: #646970;
	font-size: 12px;
}
.fmo-admin .fmo-actions {
	margin-top: 16px;
}
.fmo-admin .fmo-btn {
	display: inline-flex;
	align-items: center;
	justify-content: center;
	border-radius: 8px;
	padding: 8px 16px;
	font-size: 13px;
	font-weight: 600;
	cursor: pointer;
	border: 1px solid transparent;
}
.fmo-admin .fmo-btn-primary {
	background: #2271b1;
	border-color: #2271b1;
	color: #fff;
}
.fmo-admin .fmo-btn-primary:hover {
	background: #135e96;
	border-color: #135e96;
}
@media (max-width: 900px) {
	.fmo-admin .fmo-field {
		grid-template-columns: 1fr;
		gap: 8px;
	}
}
/* Template picker cards */
.fmo-tpl-grid {
	display: grid;
	grid-template-columns: 1fr 1fr;
	gap: 10px;
	margin-top: 8px;
}
.fmo-tpl-card {
	display: flex;
	align-items: flex-start;
	gap: 10px;
	padding: 12px 14px;
	border: 2px solid #e5e7eb;
	border-radius: 10px;
	cursor: pointer;
	background: #fff;
	transition: border-color 0.15s, background 0.15s;
}
.fmo-tpl-card:hover {
	border-color: #2271b1;
}
.fmo-tpl-card.fmo-tpl-active {
	border-color: #2271b1;
	background: #f0f6fc;
}
.fmo-tpl-card input[type="radio"] {
	margin-top: 2px;
	flex-shrink: 0;
	accent-color: #2271b1;
}
.fmo-tpl-card-title {
	font-size: 13px;
	font-weight: 600;
	color: #111827;
	display: block;
	margin-bottom: 2px;
	line-height: 1.3;
}
.fmo-tpl-card-desc {
	font-size: 11px;
	color: #6b7280;
	line-height: 1.4;
}
/* Color row inside fmo-field-input */
.fmo-color-row {
	display: flex;
	align-items: center;
	gap: 10px;
}
.fmo-color-row .fmo-color-input {
	width: 46px;
	height: 36px;
	padding: 2px;
	flex-shrink: 0;
}
.fmo-color-row .fmo-color-hex {
	width: 100px;
	font-family: monospace;
	font-size: 13px;
}
</style>

<div class="wrap fmo-admin">
	<div class="fmo-header">
		<h1 class="fmo-title"><?php esc_html_e( 'Price Variation Settings', 'flexible-minimum-order' ); ?></h1>
		<p class="fmo-subtitle"><?php esc_html_e( 'Configure how price variations are displayed for variable products.', 'flexible-minimum-order' ); ?></p>
	</div>

	<form method="post" action="">
		<?php wp_nonce_field( 'flexmior_save_price_variation', 'flexmior_price_variation_nonce' ); ?>

		<div class="fmo-settings-container">
			<div class="fmo-pv-columns">
				<div class="fmo-pv-col">
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Display Template', 'flexible-minimum-order' ); ?></h2>
						<p class="fmo-section-subtitle"><?php esc_html_e( 'Choose how price variations are displayed on product pages.', 'flexible-minimum-order' ); ?></p>

						<?php
						$tpl_options = array(
							'table'    => array( __( 'Table – Classic', 'flexible-minimum-order' ),   __( 'Traditional table layout', 'flexible-minimum-order' ) ),
							'cards'    => array( __( 'Cards – Modern', 'flexible-minimum-order' ),    __( 'Modern card-based layout', 'flexible-minimum-order' ) ),
							'compact'  => array( __( 'Compact – Minimal', 'flexible-minimum-order' ), __( 'Minimalist list layout', 'flexible-minimum-order' ) ),
							'grid'     => array( __( 'Grid – Business', 'flexible-minimum-order' ),   __( 'Professional grid layout', 'flexible-minimum-order' ) ),
							'checkbox' => array( __( 'Checkbox – Square', 'flexible-minimum-order' ), __( 'Square checkbox selection', 'flexible-minimum-order' ) ),
						);
						?>
						<div class="fmo-tpl-grid">
							<?php foreach ( $tpl_options as $tpl_val => $tpl_info ) :
								$is_active = ( $template === $tpl_val );
							?>
							<label id="fmo-tpl-label-<?php echo esc_attr( $tpl_val ); ?>"
								class="fmo-tpl-card<?php echo $is_active ? ' fmo-tpl-active' : ''; ?>">
								<input type="radio" name="flexmior_price_variation_template"
									value="<?php echo esc_attr( $tpl_val ); ?>"
									<?php checked( $template, $tpl_val ); ?>>
								<div>
									<span class="fmo-tpl-card-title"><?php echo esc_html( $tpl_info[0] ); ?></span>
									<span class="fmo-tpl-card-desc"><?php echo esc_html( $tpl_info[1] ); ?></span>
								</div>
							</label>
							<?php endforeach; ?>
						</div>
					</div>

					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Display Options', 'flexible-minimum-order' ); ?></h2>
						<p class="fmo-section-subtitle"><?php esc_html_e( 'Choose what information appears in the variation widget.', 'flexible-minimum-order' ); ?></p>

						<?php
						$display_opts = array(
							array(
								'name'  => 'flexmior_price_variation_show_stock',
								'val'   => $show_stock,
								'label' => __( 'Show Stock Status', 'flexible-minimum-order' ),
								'desc'  => __( 'Display stock availability for each variation.', 'flexible-minimum-order' ),
							),
							array(
								'name'  => 'flexmior_price_variation_show_sale_badge',
								'val'   => $show_sale_badge,
								'label' => __( 'Show Sale Badge', 'flexible-minimum-order' ),
								'desc'  => __( 'Highlight variations that are on sale with a badge.', 'flexible-minimum-order' ),
							),
							array(
								'name'  => 'flexmior_price_variation_show_sku',
								'val'   => $show_sku,
								'label' => __( 'Show SKU', 'flexible-minimum-order' ),
								'desc'  => __( 'Display the product SKU for each variation.', 'flexible-minimum-order' ),
							),
							array(
								'name'  => 'flexmior_price_variation_highlight_selected',
								'val'   => $highlight_selected,
								'label' => __( 'Highlight Selected Row', 'flexible-minimum-order' ),
								'desc'  => __( 'Visually highlight the row when a customer selects a variation.', 'flexible-minimum-order' ),
							),
							array(
								'name'  => 'flexmior_price_variation_hide_out_of_stock',
								'val'   => $hide_out_of_stock,
								'label' => __( 'Hide Out-of-Stock Variations', 'flexible-minimum-order' ),
								'desc'  => __( 'Remove out-of-stock variations from the display.', 'flexible-minimum-order' ),
							),
							array(
								'name'  => 'flexmior_price_variation_hide_original_variations',
								'val'   => $hide_original_variations,
								'label' => __( 'Hide WooCommerce Dropdowns', 'flexible-minimum-order' ),
								'desc'  => __( 'Replace default WooCommerce variation selects with this widget.', 'flexible-minimum-order' ),
							),
						);
						foreach ( $display_opts as $opt ) :
						?>
						<div class="fmo-field">
							<div class="fmo-field-label">
								<label for="<?php echo esc_attr( $opt['name'] ); ?>"><?php echo esc_html( $opt['label'] ); ?></label>
							</div>
							<div class="fmo-field-input">
								<label class="fmo-checkbox-label">
									<input type="checkbox"
										id="<?php echo esc_attr( $opt['name'] ); ?>"
										name="<?php echo esc_attr( $opt['name'] ); ?>"
										value="1"
										<?php checked( $opt['val'], 1 ); ?>
										class="fmo-checkbox">
									<span class="fmo-checkbox-text"><?php esc_html_e( 'Enabled', 'flexible-minimum-order' ); ?></span>
								</label>
								<p class="fmo-field-description"><?php echo esc_html( $opt['desc'] ); ?></p>
							</div>
						</div>
						<?php endforeach; ?>
					</div>

					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Position', 'flexible-minimum-order' ); ?></h2>
						<p class="fmo-section-subtitle"><?php esc_html_e( 'Where should the widget appear on the product page?', 'flexible-minimum-order' ); ?></p>

						<div class="fmo-field">
							<div class="fmo-field-label">
								<label><?php esc_html_e( 'Display Position', 'flexible-minimum-order' ); ?></label>
							</div>
							<div class="fmo-field-input">
								<label class="fmo-checkbox-label" style="margin-bottom: 8px;">
									<input type="radio" name="flexmior_price_variation_position" value="before" <?php checked( $position, 'before' ); ?> class="fmo-checkbox">
									<span class="fmo-checkbox-text"><?php esc_html_e( 'Before Variations Form', 'flexible-minimum-order' ); ?></span>
								</label>
								<label class="fmo-checkbox-label">
									<input type="radio" name="flexmior_price_variation_position" value="after" <?php checked( $position, 'after' ); ?> class="fmo-checkbox">
									<span class="fmo-checkbox-text"><?php esc_html_e( 'After Variations Form (Default)', 'flexible-minimum-order' ); ?></span>
								</label>
							</div>
						</div>
					</div>
				</div>

				<div class="fmo-pv-col">
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Size & Spacing', 'flexible-minimum-order' ); ?></h2>
						<p class="fmo-section-subtitle"><?php esc_html_e( 'Adjust font sizes and cell padding.', 'flexible-minimum-order' ); ?></p>

						<div class="fmo-field">
							<div class="fmo-field-label">
								<label for="flexmior_price_variation_table_font_size"><?php esc_html_e( 'Row Font Size', 'flexible-minimum-order' ); ?></label>
							</div>
							<div class="fmo-field-input">
								<div style="display:flex;align-items:center;gap:8px;">
									<input type="number" id="flexmior_price_variation_table_font_size" name="flexmior_price_variation_table_font_size" value="<?php echo esc_attr( $table_font_size ); ?>" min="10" max="20" class="fmo-input" style="width:80px;">
									<span class="fmo-unit">px</span>
								</div>
								<p class="fmo-field-description"><?php esc_html_e( '10–20 px', 'flexible-minimum-order' ); ?></p>
							</div>
						</div>

						<div class="fmo-field">
							<div class="fmo-field-label">
								<label for="flexmior_price_variation_table_header_font_size"><?php esc_html_e( 'Header Font Size', 'flexible-minimum-order' ); ?></label>
							</div>
							<div class="fmo-field-input">
								<div style="display:flex;align-items:center;gap:8px;">
									<input type="number" id="flexmior_price_variation_table_header_font_size" name="flexmior_price_variation_table_header_font_size" value="<?php echo esc_attr( $table_header_font_size ); ?>" min="10" max="18" class="fmo-input" style="width:80px;">
									<span class="fmo-unit">px</span>
								</div>
								<p class="fmo-field-description"><?php esc_html_e( '10–18 px', 'flexible-minimum-order' ); ?></p>
							</div>
						</div>

						<div class="fmo-field">
							<div class="fmo-field-label">
								<label for="flexmior_price_variation_table_padding"><?php esc_html_e( 'Cell Padding', 'flexible-minimum-order' ); ?></label>
							</div>
							<div class="fmo-field-input">
								<div style="display:flex;align-items:center;gap:8px;">
									<input type="number" id="flexmior_price_variation_table_padding" name="flexmior_price_variation_table_padding" value="<?php echo esc_attr( $table_padding ); ?>" min="8" max="20" class="fmo-input" style="width:80px;">
									<span class="fmo-unit">px</span>
								</div>
								<p class="fmo-field-description"><?php esc_html_e( '8–20 px', 'flexible-minimum-order' ); ?></p>
							</div>
						</div>
					</div>

					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Table Colors', 'flexible-minimum-order' ); ?></h2>
						<p class="fmo-section-subtitle"><?php esc_html_e( 'Colors used inside the variation table.', 'flexible-minimum-order' ); ?></p>

						<?php
						$table_color_fields = array(
							array( 'flexmior_price_variation_table_border_color', __( 'Table Border', 'flexible-minimum-order' ),         $table_border_color ),
							array( 'flexmior_price_variation_table_header_bg',    __( 'Header Background', 'flexible-minimum-order' ),    $table_header_bg ),
							array( 'flexmior_price_variation_table_header_text',  __( 'Header Text', 'flexible-minimum-order' ),          $table_header_text ),
							array( 'flexmior_price_variation_table_row_border',   __( 'Row Border', 'flexible-minimum-order' ),           $table_row_border ),
							array( 'flexmior_price_variation_table_hover_bg',     __( 'Hover Row Background', 'flexible-minimum-order' ), $table_hover_bg ),
							array( 'flexmior_price_variation_table_selected_bg',  __( 'Selected Row Background', 'flexible-minimum-order' ), $table_selected_bg ),
						);
						foreach ( $table_color_fields as $cf ) :
						?>
						<div class="fmo-field">
							<div class="fmo-field-label">
								<label for="<?php echo esc_attr( $cf[0] ); ?>"><?php echo esc_html( $cf[1] ); ?></label>
							</div>
							<div class="fmo-field-input">
								<div class="fmo-color-row">
									<input type="color" id="<?php echo esc_attr( $cf[0] ); ?>" name="<?php echo esc_attr( $cf[0] ); ?>" value="<?php echo esc_attr( $cf[2] ); ?>" class="fmo-color-input fmo-color-picker">
									<input type="text" value="<?php echo esc_attr( $cf[2] ); ?>" class="fmo-input fmo-color-hex" data-target="<?php echo esc_attr( $cf[0] ); ?>" maxlength="7" placeholder="#000000">
								</div>
							</div>
						</div>
						<?php endforeach; ?>
					</div>

					<div class="fmo-card" id="fmo-checkbox-settings-card" <?php echo ( 'checkbox' !== $template ) ? 'style="display:none;"' : ''; ?>>
						<h2 class="fmo-card-title"><?php esc_html_e( 'Checkbox Template Settings', 'flexible-minimum-order' ); ?></h2>
						<p class="fmo-section-subtitle"><?php esc_html_e( 'Extra styling for the Checkbox – Square template.', 'flexible-minimum-order' ); ?></p>

						<div class="fmo-field">
							<div class="fmo-field-label">
								<label for="flexmior_price_variation_checkbox_size"><?php esc_html_e( 'Indicator Size', 'flexible-minimum-order' ); ?></label>
							</div>
							<div class="fmo-field-input">
								<div style="display:flex;align-items:center;gap:8px;">
									<input type="number" id="flexmior_price_variation_checkbox_size" name="flexmior_price_variation_checkbox_size" value="<?php echo esc_attr( $checkbox_size ); ?>" min="16" max="40" class="fmo-input" style="width:80px;">
									<span class="fmo-unit">px</span>
								</div>
								<p class="fmo-field-description"><?php esc_html_e( '16–40 px', 'flexible-minimum-order' ); ?></p>
							</div>
						</div>

						<?php
						$checkbox_color_fields = array(
							array( 'flexmior_price_variation_checkbox_bg',             __( 'Checkbox Background', 'flexible-minimum-order' ), $checkbox_bg ),
							array( 'flexmior_price_variation_checkbox_border',         __( 'Checkbox Border', 'flexible-minimum-order' ),     $checkbox_border ),
							array( 'flexmior_price_variation_checkbox_selected_bg',    __( 'Selected Fill', 'flexible-minimum-order' ),       $checkbox_selected_bg ),
							array( 'flexmior_price_variation_checkbox_selected_check', __( 'Checkmark Color', 'flexible-minimum-order' ),     $checkbox_selected_check ),
						);
						foreach ( $checkbox_color_fields as $cf ) :
						?>
						<div class="fmo-field">
							<div class="fmo-field-label">
								<label for="<?php echo esc_attr( $cf[0] ); ?>"><?php echo esc_html( $cf[1] ); ?></label>
							</div>
							<div class="fmo-field-input">
								<div class="fmo-color-row">
									<input type="color" id="<?php echo esc_attr( $cf[0] ); ?>" name="<?php echo esc_attr( $cf[0] ); ?>" value="<?php echo esc_attr( $cf[2] ); ?>" class="fmo-color-input fmo-color-picker">
									<input type="text" value="<?php echo esc_attr( $cf[2] ); ?>" class="fmo-input fmo-color-hex" data-target="<?php echo esc_attr( $cf[0] ); ?>" maxlength="7" placeholder="#000000">
								</div>
							</div>
						</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="fmo-pv-col">
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Badge & Element Colors', 'flexible-minimum-order' ); ?></h2>
						<p class="fmo-section-subtitle"><?php esc_html_e( 'Colors for badges, prices, and the widget wrapper.', 'flexible-minimum-order' ); ?></p>

						<?php
						$badge_color_fields = array(
							array( 'flexmior_price_variation_stock_badge_bg',          __( 'In Stock – Background', 'flexible-minimum-order' ),      $stock_badge_bg ),
							array( 'flexmior_price_variation_stock_badge_text',        __( 'In Stock – Text', 'flexible-minimum-order' ),            $stock_badge_text ),
							array( 'flexmior_price_variation_out_of_stock_badge_bg',   __( 'Out of Stock – Background', 'flexible-minimum-order' ),  $out_of_stock_badge_bg ),
							array( 'flexmior_price_variation_out_of_stock_badge_text', __( 'Out of Stock – Text', 'flexible-minimum-order' ),        $out_of_stock_badge_text ),
							array( 'flexmior_price_variation_sale_badge_bg',           __( 'Sale Badge – Background', 'flexible-minimum-order' ),    $sale_badge_bg ),
							array( 'flexmior_price_variation_sale_badge_text',         __( 'Sale Badge – Text', 'flexible-minimum-order' ),          $sale_badge_text ),
							array( 'flexmior_price_variation_price_color',             __( 'Price Color', 'flexible-minimum-order' ),                $price_color ),
							array( 'flexmior_price_variation_sale_price_color',        __( 'Sale Price Color', 'flexible-minimum-order' ),           $sale_price_color ),
							array( 'flexmior_price_variation_regular_price_color',     __( 'Strikethrough Price', 'flexible-minimum-order' ),        $regular_price_color ),
							array( 'flexmior_price_variation_wrapper_bg',              __( 'Widget Background', 'flexible-minimum-order' ),          $wrapper_bg ),
							array( 'flexmior_price_variation_wrapper_border',          __( 'Widget Border', 'flexible-minimum-order' ),              $wrapper_border ),
							array( 'flexmior_price_variation_text_color',              __( 'General Text', 'flexible-minimum-order' ),               $text_color ),
						);
						foreach ( $badge_color_fields as $cf ) :
						?>
						<div class="fmo-field">
							<div class="fmo-field-label">
								<label for="<?php echo esc_attr( $cf[0] ); ?>"><?php echo esc_html( $cf[1] ); ?></label>
							</div>
							<div class="fmo-field-input">
								<div class="fmo-color-row">
									<input type="color" id="<?php echo esc_attr( $cf[0] ); ?>" name="<?php echo esc_attr( $cf[0] ); ?>" value="<?php echo esc_attr( $cf[2] ); ?>" class="fmo-color-input fmo-color-picker">
									<input type="text" value="<?php echo esc_attr( $cf[2] ); ?>" class="fmo-input fmo-color-hex" data-target="<?php echo esc_attr( $cf[0] ); ?>" maxlength="7" placeholder="#000000">
								</div>
							</div>
						</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

			<div class="fmo-actions">
				<button type="submit" name="flexmior_save_price_variation" class="fmo-btn fmo-btn-primary">
					<?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?>
				</button>
			</div>

		</div>
	</form>
</div>
<script>
jQuery(document).ready(function ($) {
	// Color picker ↔ hex text sync.
	$(document).on('input change', '.fmo-color-picker', function () {
		$('.fmo-color-hex[data-target="' + $(this).attr('id') + '"]').val( $(this).val() );
	});
	$(document).on('input', '.fmo-color-hex', function () {
		var hex = $(this).val().trim();
		if ( /^#[0-9a-fA-F]{6}$/.test(hex) ) {
			$('#' + $(this).data('target')).val(hex);
		}
	});

	// Template card active highlight + show/hide Checkbox Settings.
	$('input[name="flexmior_price_variation_template"]').on('change', function () {
		$('input[name="flexmior_price_variation_template"]').each(function () {
			var $lbl = $(this).closest('.fmo-tpl-card');
			if ( $(this).is(':checked') ) {
				$lbl.addClass('fmo-tpl-active');
			} else {
				$lbl.removeClass('fmo-tpl-active');
			}
		});
		if ( $(this).val() === 'checkbox' ) {
			$('#fmo-checkbox-settings-card').slideDown(200);
		} else {
			$('#fmo-checkbox-settings-card').slideUp(200);
		}
	});
});
</script>
<?php
