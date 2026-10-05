<?php
/**
 * View: general_functions_page_html
 *
 * Rendered inside Flexmior_Settings_Page::general_functions_page_html().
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

	// Обработваме запазването на настройките за функциите.
if ( isset( $_POST['flexmior_save_general_functions'] ) ) {
	if ( isset( $_POST['flexmior_general_functions_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_general_functions_nonce'] ) ), 'flexmior_save_general_functions' ) ) {
		$minimum_order_enabled             = isset( $_POST['flexmior_feature_minimum_order_enabled'] ) && $_POST['flexmior_feature_minimum_order_enabled'] === '1' ? 1 : 0;
		$product_links_enabled             = isset( $_POST['flexmior_feature_product_links_enabled'] ) && $_POST['flexmior_feature_product_links_enabled'] === '1' ? 1 : 0;
		$auto_add_product_enabled          = isset( $_POST['flexmior_feature_auto_add_product_enabled'] ) && $_POST['flexmior_feature_auto_add_product_enabled'] === '1' ? 1 : 0;
		$url_transliteration_enabled       = isset( $_POST['flexmior_feature_url_transliteration_enabled'] ) && $_POST['flexmior_feature_url_transliteration_enabled'] === '1' ? 1 : 0;
		$redirect_enabled                  = isset( $_POST['flexmior_feature_redirect_enabled'] ) && $_POST['flexmior_feature_redirect_enabled'] === '1' ? 1 : 0;
		$checkout_field_editor_enabled     = isset( $_POST['flexmior_feature_checkout_field_editor_enabled'] ) && $_POST['flexmior_feature_checkout_field_editor_enabled'] === '1' ? 1 : 0;
		$price_variation_enabled           = isset( $_POST['flexmior_feature_price_variation_enabled'] ) && $_POST['flexmior_feature_price_variation_enabled'] === '1' ? 1 : 0;
		$size_chart_enabled                = isset( $_POST['flexmior_feature_size_chart_enabled'] ) && $_POST['flexmior_feature_size_chart_enabled'] === '1' ? 1 : 0;
		$product_generator_enabled         = isset( $_POST['flexmior_feature_product_generator_enabled'] ) && $_POST['flexmior_feature_product_generator_enabled'] === '1' ? 1 : 0;
		$bulk_edit_enabled                 = isset( $_POST['flexmior_feature_bulk_edit_enabled'] ) && $_POST['flexmior_feature_bulk_edit_enabled'] === '1' ? 1 : 0;
		$mass_discount_enabled             = isset( $_POST['flexmior_feature_mass_discount_enabled'] ) && $_POST['flexmior_feature_mass_discount_enabled'] === '1' ? 1 : 0;
		$quick_order_enabled               = isset( $_POST['flexmior_feature_quick_order_enabled'] ) && $_POST['flexmior_feature_quick_order_enabled'] === '1' ? 1 : 0;
		$conditional_free_shipping_enabled = isset( $_POST['flexmior_feature_conditional_free_shipping_enabled'] ) && $_POST['flexmior_feature_conditional_free_shipping_enabled'] === '1' ? 1 : 0;
		$bgn_eur_enabled                   = isset( $_POST['flexmior_feature_bgn_eur_enabled'] ) && $_POST['flexmior_feature_bgn_eur_enabled'] === '1' ? 1 : 0;
		$bogo_enabled                      = isset( $_POST['flexmior_feature_bogo_enabled'] ) && $_POST['flexmior_feature_bogo_enabled'] === '1' ? 1 : 0;
		$price_tracking_enabled            = isset( $_POST['flexmior_feature_price_tracking_enabled'] ) && $_POST['flexmior_feature_price_tracking_enabled'] === '1' ? 1 : 0;
		$email_capture_enabled             = isset( $_POST['flexmior_feature_email_capture_enabled'] ) && $_POST['flexmior_feature_email_capture_enabled'] === '1' ? 1 : 0;
		$perf_monitor_enabled              = isset( $_POST['flexmior_feature_perf_monitor_enabled'] ) && $_POST['flexmior_feature_perf_monitor_enabled'] === '1' ? 1 : 0;

		update_option( 'flexmior_feature_minimum_order_enabled', $minimum_order_enabled );
		update_option( 'flexmior_feature_product_links_enabled', $product_links_enabled );
		update_option( 'flexmior_feature_auto_add_product_enabled', $auto_add_product_enabled );
		update_option( 'flexmior_feature_url_transliteration_enabled', $url_transliteration_enabled );
		update_option( 'flexmior_feature_redirect_enabled', $redirect_enabled );
		update_option( 'flexmior_feature_checkout_field_editor_enabled', $checkout_field_editor_enabled );
		update_option( 'flexmior_feature_price_variation_enabled', $price_variation_enabled );
		update_option( 'flexmior_feature_size_chart_enabled', $size_chart_enabled );
		update_option( 'flexmior_feature_product_generator_enabled', $product_generator_enabled );
		update_option( 'flexmior_feature_bulk_edit_enabled', $bulk_edit_enabled );
		update_option( 'flexmior_feature_mass_discount_enabled', $mass_discount_enabled );
		update_option( 'flexmior_feature_quick_order_enabled', $quick_order_enabled );
		// Lazily install the Quick Order DB table when feature is turned on for the first time.
		if ( $quick_order_enabled && class_exists( 'Flexmior_Quick_Order' ) ) {
			Flexmior_Quick_Order::maybe_install_table();
		}
		update_option( 'flexmior_feature_conditional_free_shipping_enabled', $conditional_free_shipping_enabled );
		update_option( 'flexmior_feature_bgn_eur_enabled', $bgn_eur_enabled );
		update_option( 'flexmior_feature_bogo_enabled', $bogo_enabled );
		update_option( 'flexmior_feature_price_tracking_enabled', $price_tracking_enabled );
		update_option( 'flexmior_feature_email_capture_enabled', $email_capture_enabled );
		// Create the subscribers table the first time the feature is switched on.
		if ( $email_capture_enabled && class_exists( 'Flexmior_Feature_Email_Capture' ) ) {
			Flexmior_Feature_Email_Capture::install_table();
		}
		if ( ! $email_capture_enabled ) {
			wp_clear_scheduled_hook( 'flexmior_email_sync' );
		}
		// Lazily create the Price Tracking tables when the feature is first enabled.
		if ( $price_tracking_enabled && class_exists( 'Flexmior_Feature_Price_Tracking' ) ) {
			Flexmior_Feature_Price_Tracking::install_tables();
		}
		// Stop the daily notification cron when the feature is turned off.
		if ( ! $price_tracking_enabled ) {
			wp_clear_scheduled_hook( 'flexmior_price_tracking_cron' );
		}

		update_option( 'flexmior_feature_perf_monitor_enabled', $perf_monitor_enabled );
		// Create the monitoring tables the first time Health & Load is switched on.
		if ( $perf_monitor_enabled && class_exists( 'Flexmior_Perf_Store' ) ) {
			Flexmior_Perf_Store::install();
		}
		// Stop the daily cleanup cron when the feature is turned off.
		if ( ! $perf_monitor_enabled ) {
			wp_clear_scheduled_hook( 'flexmior_perf_prune' );
		}

		// Whether deleting the plugin should also remove everything it stored.
		update_option( 'flexmior_remove_data_on_uninstall', isset( $_POST['flexmior_remove_data_on_uninstall'] ) ? 1 : 0 );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully! Please refresh the page to see the updated menu.', 'flexible-minimum-order' ) . '</p></div>';

		// Презареждаме страницата за да се обновят менютата.
		echo '<script>setTimeout(function(){ window.location.reload(); }, 1000);</script>';
	}
}

	// Вземаме текущите настройки.
	$minimum_order_enabled             = get_option( 'flexmior_feature_minimum_order_enabled', 0 );
	$product_links_enabled             = get_option( 'flexmior_feature_product_links_enabled', 0 );
	$auto_add_product_enabled          = get_option( 'flexmior_feature_auto_add_product_enabled', 0 );
	$url_transliteration_enabled       = get_option( 'flexmior_feature_url_transliteration_enabled', 0 );
	$redirect_enabled                  = get_option( 'flexmior_feature_redirect_enabled', 0 );
	$checkout_field_editor_enabled     = get_option( 'flexmior_feature_checkout_field_editor_enabled', 0 );
	$price_variation_enabled           = get_option( 'flexmior_feature_price_variation_enabled', 0 );
	$size_chart_enabled                = get_option( 'flexmior_feature_size_chart_enabled', 0 );
	$product_generator_enabled         = get_option( 'flexmior_feature_product_generator_enabled', 0 );
	$bulk_edit_enabled                 = get_option( 'flexmior_feature_bulk_edit_enabled', 0 );
	$mass_discount_enabled             = get_option( 'flexmior_feature_mass_discount_enabled', 0 );
	$quick_order_enabled               = get_option( 'flexmior_feature_quick_order_enabled', 0 );
	$conditional_free_shipping_enabled = get_option( 'flexmior_feature_conditional_free_shipping_enabled', 0 );
	$bgn_eur_enabled                   = get_option( 'flexmior_feature_bgn_eur_enabled', 0 );
	$bogo_enabled                      = get_option( 'flexmior_feature_bogo_enabled', 0 );
	$price_tracking_enabled            = get_option( 'flexmior_feature_price_tracking_enabled', 0 );
	$email_capture_enabled             = get_option( 'flexmior_feature_email_capture_enabled', 0 );
	$perf_monitor_enabled              = get_option( 'flexmior_feature_perf_monitor_enabled', 0 );
?>
	<style>
	.fmo-feature-grid {
		display: grid;
		grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
		gap: 20px;
		margin: 20px 0;
		width: 100%;
		max-width: 100%;
		padding: 0 20px;
		box-sizing: border-box;
	}
	@media (min-width: 1200px) {
		.fmo-feature-grid {
			grid-template-columns: repeat(4, 1fr);
		}
	}
	@media (min-width: 900px) and (max-width: 1199px) {
		.fmo-feature-grid {
			grid-template-columns: repeat(3, 1fr);
		}
	}
	@media (min-width: 600px) and (max-width: 899px) {
		.fmo-feature-grid {
			grid-template-columns: repeat(2, 1fr);
		}
	}
	@media (max-width: 599px) {
		.fmo-feature-grid {
			grid-template-columns: 1fr;
		}
	}
	.fmo-feature-card-square {
		background: #fff;
		border: 2px solid #e5e7eb;
		border-radius: 12px;
		padding: 25px;
		transition: all 0.3s ease;
		position: relative;
		width: 100%;
		box-sizing: border-box;
		display: flex;
		flex-direction: column;
		min-height: 180px;
	}
	.fmo-feature-card-square:hover {
		border-color: #2271b1;
		box-shadow: 0 4px 12px rgba(0,0,0,0.1);
	}
	.fmo-feature-card-square.active {
		border-color: #46b450;
		background: #f0f9f4;
	}
	.fmo-feature-header {
		display: flex;
		flex-direction: column;
		height: 100%;
	}
	.fmo-feature-content {
		flex: 1;
		margin-bottom: 15px;
	}
	.fmo-feature-title {
		font-size: 18px;
		font-weight: 600;
		margin: 0 0 10px 0;
		color: #1d2327;
	}
	.fmo-feature-description {
		font-size: 13px;
		color: #646970;
		margin: 0;
		line-height: 1.6;
	}
	.fmo-feature-status {
		display: flex;
		flex-direction: column;
		align-items: flex-end;
		gap: 8px;
		margin-top: auto;
	}
	.fmo-toggle-switch {
		position: relative;
		display: inline-block;
		width: 60px;
		height: 34px;
		flex-shrink: 0;
	}
	.fmo-toggle-switch input {
		opacity: 0;
		width: 0;
		height: 0;
	}
	.fmo-toggle-slider {
		position: absolute;
		cursor: pointer;
		top: 0;
		left: 0;
		right: 0;
		bottom: 0;
		background-color: #ccc;
		transition: .4s;
		border-radius: 34px;
	}
	.fmo-toggle-slider:before {
		position: absolute;
		content: "";
		height: 26px;
		width: 26px;
		left: 4px;
		bottom: 4px;
		background-color: white;
		transition: .4s;
		border-radius: 50%;
	}
	.fmo-toggle-switch input:checked + .fmo-toggle-slider {
		background-color: #46b450;
	}
	.fmo-toggle-switch input:checked + .fmo-toggle-slider:before {
		transform: translateX(26px);
	}
	.fmo-toggle-switch input:focus + .fmo-toggle-slider {
		box-shadow: 0 0 1px #46b450;
	}
	.fmo-status-badge {
		padding: 3px 8px;
		border-radius: 3px;
		font-size: 11px;
		font-weight: 500;
		text-transform: uppercase;
		letter-spacing: 0.3px;
	}
	.fmo-status-badge.enabled {
		background: #d4edda;
		color: #155724;
		border: 1px solid #c3e6cb;
	}
	.fmo-status-badge.disabled {
		background: #f8d7da;
		color: #721c24;
		border: 1px solid #f5c6cb;
	}
	.fmo-feature-card-square.coming-soon {
		opacity: 0.7;
		border-color: #d1d5db;
		background: #f9fafb;
		cursor: not-allowed;
	}
	.fmo-feature-card-square.coming-soon:hover {
		border-color: #d1d5db;
		box-shadow: none;
	}
	.fmo-status-badge.coming-soon {
		background: #fff3cd;
		color: #856404;
		border: 1px solid #ffc107;
	}
	.fmo-status-badge.beta {
		background: #e3f2fd;
		color: #1565c0;
		border: 1px solid #90caf9;
		margin-left: 6px;
	}
	.fmo-coming-soon-icon {
		font-size: 24px;
		margin-bottom: 8px;
	}
	.fmo-field-card {
		transition: all 0.2s ease;
	}
	.fmo-field-card:hover {
		transform: translateY(-2px);
		box-shadow: 0 4px 12px rgba(34, 113, 177, 0.15) !important;
		border-color: #2271b1 !important;
	}
	.fmo-field-card:hover .dashicons-move {
		opacity: 1 !important;
		color: #2271b1 !important;
	}
	.fmo-field-card.ui-sortable-helper {
		box-shadow: 0 8px 24px rgba(0,0,0,0.2);
		transform: rotate(2deg);
		z-index: 1000;
	}
	.fmo-field-card.ui-sortable-placeholder {
		background: #f0f9f4;
		border: 2px dashed #46b450;
		opacity: 0.5;
		visibility: visible !important;
	}
	.toggle-default-field:hover,
	.toggle-default-required:hover {
		opacity: 0.9;
		transform: translateY(-1px);
		box-shadow: 0 2px 6px rgba(0,0,0,0.1);
	}
	.toggle-default-field:active,
	.toggle-default-required:active {
		transform: translateY(0);
		opacity: 1;
	}
	@media (max-width: 768px) {
		#default-fields-sortable {
			grid-template-columns: 1fr !important;
		}
	}
	@media (min-width: 769px) and (max-width: 1200px) {
		#default-fields-sortable {
			grid-template-columns: repeat(2, 1fr) !important;
		}
	}
	@media (min-width: 1400px) {
		#default-fields-sortable {
			grid-template-columns: repeat(4, 1fr) !important;
		}
	}
	.fmo-admin {
		width: 100% !important;
		max-width: 100% !important;
		margin: 0 !important;
		padding: 0 20px !important;
	}
	.fmo-settings-container {
		width: 100% !important;
		max-width: 100% !important;
		padding: 0 20px 0 0 !important;
		box-sizing: border-box;
	}
	.fmo-card {
		width: 100% !important;
		max-width: 100% !important;
		box-sizing: border-box;
		padding: 0 !important;
	}
	.fmo-card .fmo-card-title,
	.fmo-card .fmo-section-subtitle {
		padding: 0 20px;
	}
	.fmo-actions {
		margin-left: 20px;
		margin-right: 20px;
	}
	</style>
	<div class="wrap fmo-admin">
		<div class="fmo-header">
			<h1 class="fmo-title"><?php esc_html_e( 'General Functions', 'flexible-minimum-order' ); ?></h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Enable or disable features. Only enabled features will appear in the menu.', 'flexible-minimum-order' ); ?></p>
		</div>
		
		<div class="fmo-settings-container">
			<form method="post" action="" class="fmo-form">
				<?php wp_nonce_field( 'flexmior_save_general_functions', 'flexmior_general_functions_nonce' ); ?>
				
				<div class="fmo-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Available Functions', 'flexible-minimum-order' ); ?></h2>
					<p class="fmo-section-subtitle"><?php esc_html_e( 'Toggle features on or off. Disabled features will be hidden from the menu.', 'flexible-minimum-order' ); ?></p>
					
					<div class="fmo-feature-grid">
						<!-- Available Functions (with toggle) -->
						
						<!-- Minimum Order Function -->
						<div class="fmo-feature-card-square <?php echo $minimum_order_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Minimum Order', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Set custom minimum order amounts for your WooCommerce store. Increase average order value by preventing orders below a specified threshold.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_minimum_order_enabled" value="1" <?php checked( $minimum_order_enabled, 1 ); ?> />
										<span class="fmo-toggle-slider"></span>
									</label>
									<span class="fmo-status-badge <?php echo $minimum_order_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $minimum_order_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
								</div>
							</div>
						</div>
						
						<!-- Product Links Function -->
						<div class="fmo-feature-card-square <?php echo $product_links_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Product Links', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Generate direct checkout links for products. Share links that automatically add products to cart and redirect to checkout.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_product_links_enabled" value="1" <?php checked( $product_links_enabled, 1 ); ?> />
										<span class="fmo-toggle-slider"></span>
									</label>
									<span class="fmo-status-badge <?php echo $product_links_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $product_links_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
								</div>
							</div>
						</div>
						
						<!-- Auto Add Product Function -->
						<div class="fmo-feature-card-square <?php echo $auto_add_product_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Auto Add Product', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Automatically add products to cart when customers reach a certain amount. Configure discounts and thresholds for multiple products.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_auto_add_product_enabled" value="1" <?php checked( $auto_add_product_enabled, 1 ); ?> />
										<span class="fmo-toggle-slider"></span>
									</label>
									<span class="fmo-status-badge <?php echo $auto_add_product_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $auto_add_product_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
								</div>
							</div>
						</div>
						
						<!-- URL Transliteration Function -->
						<div class="fmo-feature-card-square <?php echo $url_transliteration_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'URL Transliteration', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Automatically convert Bulgarian Cyrillic characters in URLs to Latin characters. Scan and transliterate all links or selected links only. Customize character mapping.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_url_transliteration_enabled" value="1" <?php checked( $url_transliteration_enabled, 1 ); ?> />
										<span class="fmo-toggle-slider"></span>
									</label>
									<span class="fmo-status-badge <?php echo $url_transliteration_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $url_transliteration_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
								</div>
							</div>
						</div>
						
						<!-- Redirect Function -->
						<div class="fmo-feature-card-square <?php echo $redirect_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Redirect', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Easily redirect pages and products to new URLs. Manage 301, 302, and 410 redirects, handle broken links, and improve SEO by maintaining link equity when moving content.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_redirect_enabled" value="1" <?php checked( $redirect_enabled, 1 ); ?> />
										<span class="fmo-toggle-slider"></span>
									</label>
									<span class="fmo-status-badge <?php echo $redirect_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $redirect_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
								</div>
							</div>
						</div>
						
						<!-- Checkout Field Editor Function -->
						<div class="fmo-feature-card-square <?php echo $checkout_field_editor_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Checkout Field Editor', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Customize checkout fields easily. Add, remove, reorder, and modify checkout form fields without coding. Create custom fields for specific business needs.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_checkout_field_editor_enabled" value="1" <?php checked( $checkout_field_editor_enabled, 1 ); ?> />
										<span class="fmo-toggle-slider"></span>
									</label>
									<span class="fmo-status-badge <?php echo $checkout_field_editor_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $checkout_field_editor_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
								</div>
							</div>
						</div>
						
						<!-- Price Variation -->
						<div class="fmo-feature-card-square <?php echo $price_variation_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Price Variation', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Display price variations for variable products in a clean, organized way. Show all available options with their prices in a single view to help customers choose.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $price_variation_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $price_variation_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_price_variation_enabled" value="1" <?php checked( $price_variation_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>
						
						<!-- Size Chart -->
						<div class="fmo-feature-card-square <?php echo $size_chart_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Size Chart', 'flexible-minimum-order' ); ?> <span class="fmo-status-badge beta"><?php esc_html_e( 'Beta', 'flexible-minimum-order' ); ?></span></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Display size guide tables for products. Show size charts in product tabs, via shortcode, or as popup. Perfect for clothing, shoes, and accessories.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $size_chart_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $size_chart_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_size_chart_enabled" value="1" <?php checked( $size_chart_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>
						
						<!-- Product Generator -->
						<div class="fmo-feature-card-square <?php echo $product_generator_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Product Generator', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Generate test products for your store. Create multiple products with categories, tags, prices, and descriptions. Perfect for testing and development.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $product_generator_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $product_generator_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_product_generator_enabled" value="1" <?php checked( $product_generator_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>
						
						<!-- Bulk Edit Products -->
						<div class="fmo-feature-card-square <?php echo $bulk_edit_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Bulk Edit Products', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Easily change prices, stock, and apply bulk promotions to products. View all products in a table with search and category filter.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $bulk_edit_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $bulk_edit_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_bulk_edit_enabled" value="1" <?php checked( $bulk_edit_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>

						<!-- Mass Discount -->
						<div class="fmo-feature-card-square <?php echo $mass_discount_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Mass Discount', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Apply a percentage discount to multiple products at once. Original prices are saved automatically and can be restored at any time.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $mass_discount_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $mass_discount_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_mass_discount_enabled" value="1" <?php checked( $mass_discount_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>

						<!-- Quick Order -->
						<div class="fmo-feature-card-square <?php echo $quick_order_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Quick Order', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Show a customizable quick-order form under Add to Cart (or via shortcode / modal). Captures name, phone, custom fields. Submissions are stored in the plugin and can be converted to real WooCommerce orders.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $quick_order_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $quick_order_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_quick_order_enabled" value="1" <?php checked( $quick_order_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>

						<!-- Conditional Free Shipping -->
						<div class="fmo-feature-card-square <?php echo $conditional_free_shipping_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Conditional Free Shipping', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Set free shipping for selected products when customer chooses specific shipping methods (for example delivery to store).', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $conditional_free_shipping_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $conditional_free_shipping_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_conditional_free_shipping_enabled" value="1" <?php checked( $conditional_free_shipping_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>
						
						<!-- Secondary Currency Prices -->
						<div class="fmo-feature-card-square <?php echo $bgn_eur_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Secondary Currency', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Show one or more secondary currencies next to every price — product pages, cart, orders, and emails. Set your own rate per currency; BGN↔EUR uses the fixed legal rate (1.95583).', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $bgn_eur_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $bgn_eur_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_bgn_eur_enabled" value="1" <?php checked( $bgn_eur_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>

						<!-- Buy X Get Y Free -->
						<div class="fmo-feature-card-square <?php echo $bogo_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Buy X Get Y Free', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Reward quantity: every N units of the same product add M free units to the cart (e.g. buy 4 → the 5th is free). Target whole categories, individual products, or both. Free items appear as a 0.00 gift line.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $bogo_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $bogo_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_bogo_enabled" value="1" <?php checked( $bogo_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>

						<!-- Price Tracking -->
						<div class="fmo-feature-card-square <?php echo $price_tracking_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Price Tracking', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Record price changes and show a history chart on the product page (tab + shortcode), an EU Omnibus "lowest price in 30 days" badge, and a price-drop email alert for customers.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $price_tracking_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $price_tracking_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_price_tracking_enabled" value="1" <?php checked( $price_tracking_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>

						<!-- Advent Calendar - Coming Soon -->
						<div class="fmo-feature-card-square coming-soon">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Advent Calendar', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'A countdown calendar of daily surprises, shown with the [flexmior_advent_calendar] shortcode. One door unlocks per day from your start date — put a coupon, a featured product or a message behind each one. Missed days stay open.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<div class="fmo-coming-soon-icon">🚧</div>
									<span class="fmo-status-badge coming-soon">
										<?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
									</span>
								</div>
							</div>
						</div>

						<!-- Email Capture -->
						<div class="fmo-feature-card-square <?php echo $email_capture_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Email Capture', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Collect email addresses with the [flexmior_subscribe] form, from price-drop alerts, Quick Order and the Advent Calendar — and send them straight to Mailchimp, Brevo, MailerLite or Klaviyo. Addresses are stored locally first, so nothing is lost if the service is down.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $email_capture_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $email_capture_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_email_capture_enabled" value="1" <?php checked( $email_capture_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>

						<!-- Health & Load Guard -->
						<div class="fmo-feature-card-square <?php echo $perf_monitor_enabled ? 'active' : ''; ?>">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Health & Load Guard', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'See what loads your server: time, memory, database and external calls per request, and which plugin is responsible. Get a warning before a slow-down becomes a crash — and, if you allow it, have a culprit plugin disabled and quarantined automatically, with a recovery guard that keeps a crashing plugin from loading again.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<span class="fmo-status-badge <?php echo $perf_monitor_enabled ? 'enabled' : 'disabled'; ?>">
										<?php echo $perf_monitor_enabled ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?>
									</span>
									<label class="fmo-toggle-switch">
										<input type="checkbox" name="flexmior_feature_perf_monitor_enabled" value="1" <?php checked( $perf_monitor_enabled, 1 ); ?>>
										<span class="fmo-toggle-slider"></span>
									</label>
								</div>
							</div>
						</div>

						<!-- Coming Soon Functions -->


						<!-- Free Shipping Progress Bar - Coming Soon -->
						<div class="fmo-feature-card-square coming-soon">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Free Shipping Progress Bar', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Show a progress bar that encourages customers to add more items to qualify for free shipping. Increase average order value with visual incentives.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<div class="fmo-coming-soon-icon">🚧</div>
									<span class="fmo-status-badge coming-soon">
										<?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
									</span>
								</div>
							</div>
						</div>
						
						<!-- Abandoned Cart - Coming Soon -->
						<div class="fmo-feature-card-square coming-soon">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Abandoned Cart', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Recover abandoned carts with automated email reminders. Track cart abandonment rates and send personalized recovery emails to increase conversions.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<div class="fmo-coming-soon-icon">🚧</div>
									<span class="fmo-status-badge coming-soon">
										<?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
									</span>
								</div>
							</div>
						</div>
						
						<!-- Order Cloud Sync - Coming Soon -->
						<div class="fmo-feature-card-square coming-soon">
							<div class="fmo-feature-header">
								<div class="fmo-feature-content">
									<h3 class="fmo-feature-title"><?php esc_html_e( 'Order Cloud Sync', 'flexible-minimum-order' ); ?></h3>
									<p class="fmo-feature-description"><?php esc_html_e( 'Sync your WooCommerce orders to cloud storage services. Automatically backup and sync order data to ensure data safety and enable multi-store management.', 'flexible-minimum-order' ); ?></p>
								</div>
								<div class="fmo-feature-status">
									<div class="fmo-coming-soon-icon">🚧</div>
									<span class="fmo-status-badge coming-soon">
										<?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?>
									</span>
								</div>
							</div>
						</div>
					</div>
					
					<div class="fmo-uninstall-note" style="margin-top: 30px; padding: 18px 20px; background: #fff; border: 1px solid #e5e7eb; border-left: 4px solid #dc3545; border-radius: 8px;">
						<label style="display: flex; align-items: flex-start; gap: 10px; cursor: pointer; margin: 0;">
							<input type="checkbox" name="flexmior_remove_data_on_uninstall" value="1" style="margin-top: 3px; flex-shrink: 0;" <?php checked( (bool) get_option( 'flexmior_remove_data_on_uninstall', 0 ) ); ?>>
							<span>
								<strong style="display: block; font-size: 13.5px; color: #111827;"><?php esc_html_e( 'Delete all ShopBoost data when the plugin is deleted', 'flexible-minimum-order' ); ?></strong>
								<em style="display: block; font-style: normal; font-size: 12px; color: #6b7280; line-height: 1.55; margin-top: 3px;"><?php esc_html_e( 'Off by default: deleting the plugin keeps your settings, redirects, checkout fields, size charts, quick orders and collected addresses, so reinstalling restores everything. Tick this only if you want it all removed permanently on deletion — it cannot be undone. Scheduled jobs and the recovery guard are always cleaned up either way.', 'flexible-minimum-order' ); ?></em>
							</span>
						</label>
					</div>

					<div class="fmo-actions" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
						<button type="submit" name="flexmior_save_general_functions" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Changes', 'flexible-minimum-order' ); ?></button>
					</div>
				</div>
			</form>
		</div>
	</div>
	<script>
	jQuery(document).ready(function($) {
		// Обновяване на визуалното състояние на картичките при промяна на toggle.
		$('.fmo-toggle-switch input[type="checkbox"]').on('change', function() {
			var $card = $(this).closest('.fmo-feature-card-square');
			var $badge = $card.find('.fmo-status-badge');
			var isChecked = $(this).is(':checked');
			
			if (isChecked) {
				$card.addClass('active');
				$badge.removeClass('disabled').addClass('enabled').text('<?php echo esc_js( __( 'Enabled', 'flexible-minimum-order' ) ); ?>');
			} else {
				$card.removeClass('active');
				$badge.removeClass('enabled').addClass('disabled').text('<?php echo esc_js( __( 'Disabled', 'flexible-minimum-order' ) ); ?>');
			}
		});
	});
	</script>
	<?php
