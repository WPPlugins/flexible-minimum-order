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

	// Запазваме езика на административния интерфейс на плъгина (отделна малка форма).
if ( isset( $_POST['flexmior_save_admin_locale'] ) ) {
	if ( isset( $_POST['flexmior_admin_locale_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_admin_locale_nonce'] ) ), 'flexmior_save_admin_locale' ) ) {
		$fmo_locale  = isset( $_POST['flexmior_admin_locale'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_admin_locale'] ) ) : '';
		$fmo_allowed = array_keys( FLEXMIOR_Settings_Page::admin_locale_choices() );
		if ( in_array( $fmo_locale, $fmo_allowed, true ) ) {
			update_option( 'flexmior_admin_locale', $fmo_locale );
			// Reload our text domain so the rest of THIS page already renders in the
			// chosen language. The second argument is essential: without it WordPress
			// records the domain in $l10n_unloaded and _load_textdomain_just_in_time()
			// refuses to load it again for the rest of the request, so the page that
			// confirms the new language is the one page still showing the old one.
			unload_textdomain( 'flexible-minimum-order', true );
		}
	}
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
		$withdrawal_enabled                = isset( $_POST['flexmior_feature_withdrawal_enabled'] ) && $_POST['flexmior_feature_withdrawal_enabled'] === '1' ? 1 : 0;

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

		update_option( 'flexmior_feature_withdrawal_enabled', $withdrawal_enabled );
		// Create the withdrawal requests table the first time it is switched on.
		if ( $withdrawal_enabled && class_exists( 'Flexmior_Feature_Withdrawal' ) ) {
			Flexmior_Feature_Withdrawal::install_table();
		}

		// Whether deleting the plugin should also remove everything it stored.
		update_option( 'flexmior_remove_data_on_uninstall', isset( $_POST['flexmior_remove_data_on_uninstall'] ) ? 1 : 0 );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully! Please refresh the page to see the updated menu.', 'flexible-minimum-order' ) . '</p></div>';

		// Презареждаме страницата за да се обновят менютата.
		echo '<script>setTimeout(function(){ window.location.reload(); }, 1000);</script>';
	}
}

	// Feature enabled-states are read per card in the grid loop below.
?>
	<style>
	.fmo-autosave-hint {
		display: flex;
		align-items: center;
		gap: 8px;
		margin: 20px 0 0;
		padding: 14px 20px;
		font-size: 12.5px;
		color: #4b5563;
		background: #f8f9fa;
		border-radius: 8px;
	}
	.fmo-autosave-dot {
		width: 8px;
		height: 8px;
		border-radius: 50%;
		background: #46b450;
		flex-shrink: 0;
	}
	.fmo-autosave-status {
		font-weight: 600;
		color: #46b450;
		opacity: 0;
		transition: opacity .2s ease;
	}
	.fmo-autosave-status.is-visible {
		opacity: 1;
	}
	.fmo-autosave-status.is-error {
		color: #d63638;
	}
	.fmo-feature-card-square.is-saving {
		opacity: .6;
	}
	.fmo-feature-card-square.just-saved {
		box-shadow: 0 0 0 2px #46b450;
		transition: box-shadow .2s ease;
	}
	.fmo-feature-toolbar {
		/* Three tracks centre the search box while the filter pills sit on the
		right; the empty left track balances them. */
		display: grid;
		grid-template-columns: 1fr auto 1fr;
		align-items: center;
		gap: 12px;
		margin: 4px 0 20px;
	}
	.fmo-feature-search {
		position: relative;
		grid-column: 2;
		justify-self: center;
		width: 100%;
		max-width: 420px;
	}
	.fmo-feature-filters {
		grid-column: 3;
		justify-self: end;
	}
	@media (max-width: 782px) {
		.fmo-feature-toolbar {
			grid-template-columns: 1fr;
			justify-items: center;
		}
		.fmo-feature-search {
			grid-column: 1;
		}
		.fmo-feature-filters {
			grid-column: 1;
			justify-self: center;
		}
	}
	.fmo-feature-search-icon {
		position: absolute;
		top: 50%;
		left: 12px;
		transform: translateY(-50%);
		display: flex;
		color: #9ca3af;
		pointer-events: none;
	}
	#fmo-feature-search {
		width: 100%;
		box-sizing: border-box;
		height: 38px;
		margin: 0;
		padding: 0 34px 0 36px;
		border: 1px solid #d1d5db;
		border-radius: 8px;
		font-size: 13px;
		line-height: 38px;
		background: #fff;
	}
	#fmo-feature-search:focus {
		border-color: #2271b1;
		box-shadow: 0 0 0 1px #2271b1;
		outline: none;
	}
	.fmo-feature-filters {
		display: flex;
		flex-wrap: wrap;
		gap: 6px;
	}
	.fmo-feature-filter {
		padding: 7px 14px;
		border: 1px solid #d1d5db;
		border-radius: 999px;
		background: #fff;
		color: #4b5563;
		font-size: 12.5px;
		font-weight: 600;
		cursor: pointer;
		transition: all .15s ease;
	}
	.fmo-feature-filter:hover {
		border-color: #9ca3af;
		color: #1d2327;
	}
	.fmo-feature-filter.is-active {
		border-color: #2271b1;
		background: #2271b1;
		color: #fff;
	}
	.fmo-feature-empty {
		margin: 0 0 20px;
		padding: 24px;
		text-align: center;
		color: #6b7280;
		font-size: 13px;
		background: #f8f9fa;
		border: 1px dashed #d1d5db;
		border-radius: 10px;
	}
	.fmo-feature-card-square[hidden] {
		display: none;
	}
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
		/* Clamp long descriptions to a few lines so two verbose features cannot
		stretch the whole grid; the JS adds a "more" link only where text is cut. */
		display: -webkit-box;
		-webkit-line-clamp: 4;
		-webkit-box-orient: vertical;
		overflow: hidden;
	}
	.fmo-feature-description.is-expanded {
		display: block;
		-webkit-line-clamp: unset;
		overflow: visible;
	}
	.fmo-desc-toggle {
		display: inline-block;
		margin: 6px 0 0;
		padding: 0;
		border: 0;
		background: none;
		color: #2271b1;
		font-size: 12px;
		font-weight: 600;
		cursor: pointer;
	}
	.fmo-desc-toggle:hover {
		color: #135e96;
		text-decoration: underline;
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

	/* Data-on-uninstall: a quiet card while the data is safe; it turns red only
	once the box is ticked. The tint is decoration — the wording stands alone
	where :has() is unsupported. */
	.fmo-uninstall {
		margin: 30px 20px 0;
		border: 1px solid #e5e7eb;
		border-radius: 10px;
		background: #fff;
		transition: border-color .15s ease, background-color .15s ease;
	}
	.fmo-uninstall:has(input:checked) {
		border-color: #f0b4b9;
		background: #fffafa;
	}
	.fmo-uninstall-head {
		display: flex;
		align-items: flex-start;
		gap: 10px;
		margin: 0;
		padding: 16px 20px 0;
		cursor: pointer;
	}
	.fmo-uninstall-head input[type="checkbox"] {
		margin: 2px 0 0;
		flex-shrink: 0;
	}
	.fmo-uninstall-head strong {
		font-size: 13.5px;
		font-weight: 600;
		color: #111827;
	}
	.fmo-uninstall-body {
		max-width: 860px;
		padding: 2px 20px 18px 44px;
	}
	.fmo-uninstall-body p {
		margin: 8px 0 0;
		font-size: 12px;
		line-height: 1.6;
		color: #6b7280;
	}
	.fmo-uninstall-list {
		display: flex;
		flex-wrap: wrap;
		gap: 5px 6px;
		margin: 10px 0 0;
		padding: 0;
		list-style: none;
	}
	.fmo-uninstall-list li {
		margin: 0;
		padding: 3px 10px;
		font-size: 11.5px;
		color: #4b5563;
		background: #f3f4f6;
		border-radius: 999px;
	}
	.fmo-uninstall:has(input:checked) .fmo-uninstall-list li {
		color: #a02834;
		background: #fdeaec;
	}
	.fmo-uninstall:has(input:checked) .fmo-uninstall-warn {
		color: #b02a37;
		font-weight: 600;
	}
	.fmo-uninstall-always {
		font-size: 11.5px !important;
		color: #9ca3af !important;
	}
	.fmo-locale-form { margin: 0; }
	.fmo-feature-langpick { grid-column: 1; justify-self: start; margin-left: 10px; position: relative; display: inline-flex; align-items: center; }
	.fmo-feature-langpick .fmo-langpick-icon { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); display: flex; width: 16px; height: 16px; color: #9ca3af; pointer-events: none; z-index: 1; }
	.fmo-admin .fmo-locale-select {
		-webkit-appearance: none; -moz-appearance: none; appearance: none;
		box-sizing: border-box;
		height: 38px; min-width: 170px; max-width: 220px;
		margin: 0; padding: 0 36px 0 38px;
		border: 1px solid #d1d5db; border-radius: 8px;
		background-color: #fff;
		background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 20 20' fill='none'%3E%3Cpath d='M5 8l5 5 5-5' stroke='%236b7280' stroke-width='1.7' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E");
		background-repeat: no-repeat; background-position: right 12px center; background-size: 12px;
		font-size: 13px; line-height: 36px; color: #111827; cursor: pointer;
		transition: border-color .15s ease, box-shadow .15s ease;
	}
	.fmo-admin .fmo-locale-select:hover { border-color: #9ca3af; }
	.fmo-admin .fmo-locale-select:focus { border-color: #2271b1; box-shadow: 0 0 0 1px #2271b1; outline: none; }
	.fmo-feature-langpick:focus-within .fmo-langpick-icon { color: #2271b1; }
	@media (max-width: 782px) {
		.fmo-feature-langpick { grid-column: 1; justify-self: center; margin-left: 0; }
	}
	</style>
	<div class="wrap fmo-admin">
		<div class="fmo-header">
			<h1 class="fmo-title"><?php esc_html_e( 'General Functions', 'flexible-minimum-order' ); ?></h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Enable or disable features. Only enabled features will appear in the menu.', 'flexible-minimum-order' ); ?></p>
		</div>
		
		<div class="fmo-settings-container">
			<?php
			$fmo_current_locale = get_option( 'flexmior_admin_locale', '' );
			$fmo_locale_choices = FLEXMIOR_Settings_Page::admin_locale_choices();
			?>
			<?php // Hidden companion form for the language picker in the toolbar below (an input can't live inside the main feature form and submit separately, so it targets this one by id). ?>
			<form method="post" action="" id="fmo-locale-form" class="fmo-locale-form">
				<?php wp_nonce_field( 'flexmior_save_admin_locale', 'flexmior_admin_locale_nonce' ); ?>
				<input type="hidden" name="flexmior_save_admin_locale" value="1">
			</form>
			<form method="post" action="" class="fmo-form">
				<?php wp_nonce_field( 'flexmior_save_general_functions', 'flexmior_general_functions_nonce' ); ?>
				
				<div class="fmo-card">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Available Functions', 'flexible-minimum-order' ); ?></h2>
					<p class="fmo-section-subtitle"><?php esc_html_e( 'Toggle features on or off. Disabled features will be hidden from the menu.', 'flexible-minimum-order' ); ?></p>

					<div class="fmo-feature-toolbar">
						<div class="fmo-feature-langpick">
							<span class="fmo-langpick-icon" aria-hidden="true">
								<svg width="15" height="15" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="1.5"/><path d="M2.5 10h15M10 2.5c2 2.2 2 13.3 0 15M10 2.5c-2 2.2-2 13.3 0 15" stroke="currentColor" stroke-width="1.5"/></svg>
							</span>
							<label class="screen-reader-text" for="flexmior_admin_locale"><?php esc_html_e( 'Plugin admin language', 'flexible-minimum-order' ); ?></label>
							<select form="fmo-locale-form" name="flexmior_admin_locale" id="flexmior_admin_locale" class="fmo-locale-select" onchange="this.form.submit()" title="<?php esc_attr_e( 'Plugin admin language', 'flexible-minimum-order' ); ?>">
								<?php foreach ( $fmo_locale_choices as $fmo_loc => $fmo_label ) : ?>
									<option value="<?php echo esc_attr( $fmo_loc ); ?>" <?php selected( $fmo_current_locale, $fmo_loc ); ?>><?php echo esc_html( $fmo_label ); ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="fmo-feature-search">
							<span class="fmo-feature-search-icon" aria-hidden="true">
								<svg width="16" height="16" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><circle cx="9" cy="9" r="6" stroke="currentColor" stroke-width="2"/><line x1="14" y1="14" x2="18" y2="18" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
							</span>
							<input type="search" id="fmo-feature-search" placeholder="<?php esc_attr_e( 'Search features…', 'flexible-minimum-order' ); ?>" autocomplete="off">
						</div>
						<div class="fmo-feature-filters" role="tablist">
							<button type="button" class="fmo-feature-filter is-active" data-filter="all"><?php esc_html_e( 'All', 'flexible-minimum-order' ); ?></button>
							<button type="button" class="fmo-feature-filter" data-filter="enabled"><?php esc_html_e( 'Enabled', 'flexible-minimum-order' ); ?></button>
							<button type="button" class="fmo-feature-filter" data-filter="disabled"><?php esc_html_e( 'Disabled', 'flexible-minimum-order' ); ?></button>
							<button type="button" class="fmo-feature-filter" data-filter="coming"><?php esc_html_e( 'Coming soon', 'flexible-minimum-order' ); ?></button>
						</div>
					</div>
					<p class="fmo-feature-empty" hidden><?php esc_html_e( 'No features match your search.', 'flexible-minimum-order' ); ?></p>

					<?php
					// Feature cards, in display order. "badge" is '', 'beta' or 'coming'.
					$fmo_cards = array(
						array(
							'id'    => 'minimum_order',
							'title' => __( 'Minimum Order', 'flexible-minimum-order' ),
							'desc'  => __( 'Set custom minimum order amounts for your WooCommerce store. Increase average order value by preventing orders below a specified threshold.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'product_links',
							'title' => __( 'Product Links', 'flexible-minimum-order' ),
							'desc'  => __( 'Generate direct checkout links for products. Share links that automatically add products to cart and redirect to checkout.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'auto_add_product',
							'title' => __( 'Auto Add Product', 'flexible-minimum-order' ),
							'desc'  => __( 'Automatically add products to cart when customers reach a certain amount. Configure discounts and thresholds for multiple products.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'url_transliteration',
							'title' => __( 'URL Transliteration', 'flexible-minimum-order' ),
							'desc'  => __( 'Automatically convert Bulgarian Cyrillic characters in URLs to Latin characters. Scan and transliterate all links or selected links only. Customize character mapping.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'header_footer',
							'title' => __( 'Header & Footer Scripts', 'flexible-minimum-order' ),
							'desc'  => __( 'Paste analytics and advertising code — Google Analytics, Tag Manager, the Meta pixel, a verification tag — into the head, the start of the body or the footer of every storefront page. No theme file editing, and it survives a theme update.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'redirect',
							'title' => __( 'Redirect', 'flexible-minimum-order' ),
							'desc'  => __( 'Easily redirect pages and products to new URLs. Manage 301, 302, and 410 redirects, handle broken links, and improve SEO by maintaining link equity when moving content.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'checkout_field_editor',
							'title' => __( 'Checkout Field Editor', 'flexible-minimum-order' ),
							'desc'  => __( 'Customize checkout fields easily. Add, remove, reorder, and modify checkout form fields without coding. Create custom fields for specific business needs.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'price_variation',
							'title' => __( 'Price Variation', 'flexible-minimum-order' ),
							'desc'  => __( 'Display price variations for variable products in a clean, organized way. Show all available options with their prices in a single view to help customers choose.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'size_chart',
							'title' => __( 'Size Chart', 'flexible-minimum-order' ),
							'desc'  => __( 'Display size guide tables for products. Show size charts in product tabs, via shortcode, or as popup. Perfect for clothing, shoes, and accessories.', 'flexible-minimum-order' ),
							'badge' => 'beta',
						),
						array(
							'id'    => 'product_generator',
							'title' => __( 'Product Generator', 'flexible-minimum-order' ),
							'desc'  => __( 'Generate test products for your store. Create multiple products with categories, tags, prices, and descriptions. Perfect for testing and development.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'bulk_edit',
							'title' => __( 'Bulk Edit Products', 'flexible-minimum-order' ),
							'desc'  => __( 'Easily change prices, stock, and apply bulk promotions to products. View all products in a table with search and category filter.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'mass_discount',
							'title' => __( 'Mass Discount', 'flexible-minimum-order' ),
							'desc'  => __( 'Apply a percentage discount to multiple products at once. Original prices are saved automatically and can be restored at any time.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'quick_order',
							'title' => __( 'Quick Order', 'flexible-minimum-order' ),
							'desc'  => __( 'Show a customizable quick-order form under Add to Cart (or via shortcode / modal). Captures name, phone, custom fields. Submissions are stored in the plugin and can be converted to real WooCommerce orders.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'conditional_free_shipping',
							'title' => __( 'Conditional Free Shipping', 'flexible-minimum-order' ),
							'desc'  => __( 'Set free shipping for selected products when customer chooses specific shipping methods (for example delivery to store).', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'bgn_eur',
							'title' => __( 'Secondary Currency', 'flexible-minimum-order' ),
							'desc'  => __( 'Show one or more secondary currencies next to every price — product pages, cart, orders, and emails. Set your own rate per currency; BGN↔EUR uses the fixed legal rate (1.95583).', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'bogo',
							'title' => __( 'Buy X Get Y Free', 'flexible-minimum-order' ),
							'desc'  => __( 'Reward quantity: every N units of the same product add M free units to the cart (e.g. buy 4 → the 5th is free). Target whole categories, individual products, or both. Free items appear as a 0.00 gift line.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'price_tracking',
							'title' => __( 'Price Tracking', 'flexible-minimum-order' ),
							'desc'  => __( 'Record price changes and show a history chart on the product page (tab + shortcode), an EU Omnibus "lowest price in 30 days" badge, and a price-drop email alert for customers.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'advent_calendar',
							'title' => __( 'Advent Calendar', 'flexible-minimum-order' ),
							'desc'  => __( 'A countdown calendar of daily surprises, shown with the [flexmior_advent_calendar] shortcode. One door unlocks per day from your start date — put a coupon, a featured product or a message behind each one. Missed days stay open.', 'flexible-minimum-order' ),
							'badge' => 'beta',
						),
						array(
							'id'    => 'email_capture',
							'title' => __( 'Email Capture', 'flexible-minimum-order' ),
							'desc'  => __( 'Collect email addresses with the [flexmior_subscribe] form, from price-drop alerts, Quick Order and the Advent Calendar — and send them straight to Mailchimp, Brevo, MailerLite or Klaviyo. Addresses are stored locally first, so nothing is lost if the service is down.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'withdrawal',
							'title' => _x( 'Withdrawal from contract', 'feature grid card title', 'flexible-minimum-order' ),
							'desc'  => __( 'Lets customers formally withdraw from a distance purchase — the 14-day right EU and Bulgarian consumer law gives online buyers. Shown with the [flexmior_withdrawal] shortcode, plus an optional button in My Account and a link in order emails. The order is identified by its number and the email used at checkout, so it works for guests with no account. The customer picks which items they are returning and confirms in a separate step; the request is recorded on the order and you are notified. No money moves on its own.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'product_photo',
							'title' => __( 'Product Photo Upload', 'flexible-minimum-order' ),
							'desc'  => __( 'Let customers attach a photo to a product for printing, engraving or photo gifts. Turn it on per product; the image is saved with the order with a download link, and shown in the order email.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => 'perf_monitor',
							'title' => __( 'Health & Load Guard', 'flexible-minimum-order' ),
							'desc'  => __( 'See what loads your server: time, memory, database and external calls per request, and which plugin is responsible. Get a warning before a slow-down becomes a crash — and, if you allow it, have a culprit plugin disabled and quarantined automatically, with a recovery guard that keeps a crashing plugin from loading again.', 'flexible-minimum-order' ),
							'badge' => '',
						),
						array(
							'id'    => '',
							'title' => __( 'Free Shipping Progress Bar', 'flexible-minimum-order' ),
							'desc'  => __( 'Show a progress bar that encourages customers to add more items to qualify for free shipping. Increase average order value with visual incentives.', 'flexible-minimum-order' ),
							'badge' => 'coming',
						),
						array(
							'id'    => '',
							'title' => __( 'Abandoned Cart', 'flexible-minimum-order' ),
							'desc'  => __( 'Recover abandoned carts with automated email reminders. Track cart abandonment rates and send personalized recovery emails to increase conversions.', 'flexible-minimum-order' ),
							'badge' => 'coming',
						),
						array(
							'id'    => '',
							'title' => __( 'Order Cloud Sync', 'flexible-minimum-order' ),
							'desc'  => __( 'Sync your WooCommerce orders to cloud storage services. Automatically backup and sync order data to ensure data safety and enable multi-store management.', 'flexible-minimum-order' ),
							'badge' => 'coming',
						),
					);
					?>
					<div class="fmo-feature-grid">
						<?php foreach ( $fmo_cards as $fmo_card ) : ?>
							<?php
							$fmo_coming = ( 'coming' === $fmo_card['badge'] );
							$fmo_on     = ! $fmo_coming && (bool) get_option( 'flexmior_feature_' . $fmo_card['id'] . '_enabled', 0 );
							$fmo_cls    = $fmo_coming ? 'coming-soon' : ( $fmo_on ? 'active' : '' );
							?>
							<div class="fmo-feature-card-square <?php echo esc_attr( $fmo_cls ); ?>">
								<div class="fmo-feature-header">
									<div class="fmo-feature-content">
										<h3 class="fmo-feature-title"><?php echo esc_html( $fmo_card['title'] ); ?>
										<?php
										if ( 'beta' === $fmo_card['badge'] ) :
											?>
											<span class="fmo-status-badge beta"><?php esc_html_e( 'Beta', 'flexible-minimum-order' ); ?></span><?php endif; ?></h3>
										<p class="fmo-feature-description"><?php echo esc_html( $fmo_card['desc'] ); ?></p>
									</div>
									<div class="fmo-feature-status">
										<?php if ( $fmo_coming ) : ?>
											<div class="fmo-coming-soon-icon">&#x1F6A7;</div>
											<span class="fmo-status-badge coming-soon"><?php esc_html_e( 'Coming Soon', 'flexible-minimum-order' ); ?></span>
										<?php else : ?>
											<span class="fmo-status-badge <?php echo $fmo_on ? 'enabled' : 'disabled'; ?>"><?php echo $fmo_on ? esc_html__( 'Enabled', 'flexible-minimum-order' ) : esc_html__( 'Disabled', 'flexible-minimum-order' ); ?></span>
											<label class="fmo-toggle-switch">
												<input type="checkbox" name="<?php echo esc_attr( 'flexmior_feature_' . $fmo_card['id'] . '_enabled' ); ?>" value="1" <?php checked( $fmo_on, 1 ); ?>>
												<span class="fmo-toggle-slider"></span>
											</label>
										<?php endif; ?>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
					
					<?php
					// What an opt-in uninstall actually drops, in the merchant's words.
					$fmo_wipe_items = array(
						__( 'Settings', 'flexible-minimum-order' ),
						__( 'Redirects', 'flexible-minimum-order' ),
						__( 'Checkout fields', 'flexible-minimum-order' ),
						__( 'Size charts', 'flexible-minimum-order' ),
						__( 'Quick orders', 'flexible-minimum-order' ),
						__( 'Collected addresses', 'flexible-minimum-order' ),
						__( 'Price history and alerts', 'flexible-minimum-order' ),
						__( 'Withdrawal requests', 'flexible-minimum-order' ),
						__( 'Load history', 'flexible-minimum-order' ),
					);
					?>
					<div class="fmo-uninstall">
						<label class="fmo-uninstall-head">
							<input type="checkbox" name="flexmior_remove_data_on_uninstall" value="1" <?php checked( (bool) get_option( 'flexmior_remove_data_on_uninstall', 0 ) ); ?>>
							<strong><?php esc_html_e( 'Delete all ShopBoost data when the plugin is deleted', 'flexible-minimum-order' ); ?></strong>
						</label>
						<div class="fmo-uninstall-body">
							<p><?php esc_html_e( 'Off by default, nothing is lost: deleting the plugin leaves your data in the database, so reinstalling brings it all back.', 'flexible-minimum-order' ); ?></p>
							<ul class="fmo-uninstall-list">
								<?php foreach ( $fmo_wipe_items as $fmo_wipe_item ) : ?>
									<li><?php echo esc_html( $fmo_wipe_item ); ?></li>
								<?php endforeach; ?>
							</ul>
							<p class="fmo-uninstall-warn"><?php esc_html_e( 'Tick the box to erase all of the above the moment the plugin is deleted. There is no undo, so take a database backup first if you are unsure.', 'flexible-minimum-order' ); ?></p>
							<p class="fmo-uninstall-always"><?php esc_html_e( 'Scheduled jobs, the recovery guard and temporary caches are removed either way.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>

					<input type="hidden" id="fmo-feature-toggle-nonce" value="<?php echo esc_attr( wp_create_nonce( 'flexmior_toggle_feature' ) ); ?>">
					<p class="fmo-autosave-hint">
						<span class="fmo-autosave-dot" aria-hidden="true"></span>
						<?php esc_html_e( 'Changes are saved automatically.', 'flexible-minimum-order' ); ?>
						<span class="fmo-autosave-status" role="status" aria-live="polite"></span>
					</p>
				</div>
			</form>
		</div>
	</div>
	<script>
	jQuery(document).ready(function($) {
		// Обновяване на визуалното състояние на картичките при промяна на toggle.
		// Show a "more" link only where the description is actually clipped.
		var fmoMore = '<?php echo esc_js( __( 'Show more', 'flexible-minimum-order' ) ); ?>';
		var fmoLess = '<?php echo esc_js( __( 'Show less', 'flexible-minimum-order' ) ); ?>';
		$('.fmo-feature-description').each(function() {
			var el = this;
			if ( el.scrollHeight - el.clientHeight < 3 ) {
				return;
			}
			var $btn = $('<button type="button" class="fmo-desc-toggle"></button>').text(fmoMore);
			$(el).after($btn);
			$btn.on('click', function() {
				var open = $(el).toggleClass('is-expanded').hasClass('is-expanded');
				$btn.text(open ? fmoLess : fmoMore);
			});
		});

		// ── Auto-save: persist each switch the moment it is flipped ───────────
		var fmoNonce   = $('#fmo-feature-toggle-nonce').val();
		var fmoLabelOn = '<?php echo esc_js( __( 'Enabled', 'flexible-minimum-order' ) ); ?>';
		var fmoLabelOff= '<?php echo esc_js( __( 'Disabled', 'flexible-minimum-order' ) ); ?>';
		var fmoSaved   = '<?php echo esc_js( __( 'Saved', 'flexible-minimum-order' ) ); ?>';
		var fmoFailed  = '<?php echo esc_js( __( 'Could not save — please try again.', 'flexible-minimum-order' ) ); ?>';
		var $status    = $('.fmo-autosave-status');
		var fmoReload;

		function fmoFlash( ok ) {
			$status.text( ok ? fmoSaved : fmoFailed )
				.toggleClass( 'is-error', ! ok )
				.addClass( 'is-visible' );
			clearTimeout( $status.data( 't' ) );
			$status.data( 't', setTimeout( function() { $status.removeClass( 'is-visible' ); }, 2000 ) );
		}

		// The menu (sub-pages) is built server-side from these options, so after
		// the dust settles reload once to bring it in sync — debounced so a burst
		// of toggles triggers a single reload, not one per click.
		function fmoScheduleReload() {
			clearTimeout( fmoReload );
			fmoReload = setTimeout( function() { window.location.reload(); }, 1800 );
		}

		function fmoSave( key, enabled, $card, revert, needsReload ) {
			if ( $card ) { $card.addClass( 'is-saving' ); }
			$.post( ajaxurl, {
				action:  'flexmior_toggle_feature',
				nonce:   fmoNonce,
				feature: key,
				enabled: enabled ? 1 : 0
			} ).done( function( res ) {
				if ( res && res.success ) {
					fmoFlash( true );
					if ( $card ) {
						$card.addClass( 'just-saved' );
						setTimeout( function() { $card.removeClass( 'just-saved' ); }, 1200 );
					}
					// Only a feature toggle changes the admin menu; the uninstall
					// preference does not, so it must not yank the page out.
					if ( needsReload ) {
						fmoScheduleReload();
					}
				} else {
					fmoFlash( false );
					if ( revert ) { revert(); }
				}
			} ).fail( function() {
				fmoFlash( false );
				if ( revert ) { revert(); }
			} ).always( function() {
				if ( $card ) { $card.removeClass( 'is-saving' ); }
			} );
		}

		$('.fmo-toggle-switch input[type="checkbox"]').on('change', function() {
			var $input = $(this);
			var $card = $input.closest('.fmo-feature-card-square');
			var $badge = $card.find('.fmo-status-badge');
			var isChecked = $input.is(':checked');

			if (isChecked) {
				$card.addClass('active');
				$badge.removeClass('disabled').addClass('enabled').text(fmoLabelOn);
			} else {
				$card.removeClass('active');
				$badge.removeClass('enabled').addClass('disabled').text(fmoLabelOff);
			}
			fmoApplyFeatureFilter();

			// Derive the feature key from flexmior_feature_<key>_enabled.
			var key = ( $input.attr('name') || '' ).replace(/^flexmior_feature_/, '').replace(/_enabled$/, '');
			fmoSave( key, isChecked, $card, function() {
				// Roll the UI back if the server rejected the change — update the
				// visuals directly rather than re-triggering change (which would
				// attempt another save and could loop).
				$input.prop('checked', !isChecked);
				if ( !isChecked ) {
					$card.addClass('active');
					$badge.removeClass('disabled').addClass('enabled').text(fmoLabelOn);
				} else {
					$card.removeClass('active');
					$badge.removeClass('enabled').addClass('disabled').text(fmoLabelOff);
				}
				fmoApplyFeatureFilter();
			}, true );
		});

		// The "delete data on uninstall" checkbox auto-saves too.
		$('input[name="flexmior_remove_data_on_uninstall"]').on('change', function() {
			var on = $(this).is(':checked');
			fmoSave( 'remove_data_on_uninstall', on, null, null, false );
		});

		// Without a submit button, pressing Enter in the search must not post the
		// form (which would reload and look like a crash).
		$('.fmo-form').on('submit', function( e ) { e.preventDefault(); });

		// ── Search + status filter for the feature grid ───────────────────────
		var fmoFilter = 'all';
		function fmoCardState( card ) {
			if ( card.classList.contains( 'coming-soon' ) ) {
				return 'coming';
			}
			return card.classList.contains( 'active' ) ? 'enabled' : 'disabled';
		}
		function fmoApplyFeatureFilter() {
			var term = ( $( '#fmo-feature-search' ).val() || '' ).trim().toLowerCase();
			var shown = 0;
			$( '.fmo-feature-card-square' ).each( function() {
				var title = ( $( this ).find( '.fmo-feature-title' ).text() || '' ).toLowerCase();
				var desc  = ( $( this ).find( '.fmo-feature-description' ).text() || '' ).toLowerCase();
				var matchText   = ! term || title.indexOf( term ) !== -1 || desc.indexOf( term ) !== -1;
				var matchFilter = 'all' === fmoFilter || fmoCardState( this ) === fmoFilter;
				var show = matchText && matchFilter;
				this.hidden = ! show;
				if ( show ) {
					shown++;
				}
			} );
			$( '.fmo-feature-empty' ).prop( 'hidden', shown > 0 );
		}
		$( '#fmo-feature-search' ).on( 'input', fmoApplyFeatureFilter );
		$( '.fmo-feature-filter' ).on( 'click', function() {
			fmoFilter = $( this ).data( 'filter' );
			$( '.fmo-feature-filter' ).removeClass( 'is-active' );
			$( this ).addClass( 'is-active' );
			fmoApplyFeatureFilter();
		} );
	});
	</script>
	<?php
