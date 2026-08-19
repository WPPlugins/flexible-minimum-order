<?php
/**
 * View: price_tracking_page_html — Price Tracking settings.
 *
 * Rendered inside Flexmior_Settings_Page::price_tracking_page_html().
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
	echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'WooCommerce is required for Price Tracking.', 'flexible-minimum-order' ) . '</p></div></div>';
	return;
}

if ( ! defined( 'FLEXMIOR_PT_PRODUCT_LIMIT' ) ) {
	define( 'FLEXMIOR_PT_PRODUCT_LIMIT', 500 );
}

// ── Save ──────────────────────────────────────────────────────────────────────
if ( isset( $_POST['flexmior_save_pt'] ) ) {
	if ( isset( $_POST['flexmior_pt_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_pt_nonce'] ) ), 'flexmior_save_pt' ) ) {

		update_option( 'flexmior_pt_show_tab', isset( $_POST['flexmior_pt_show_tab'] ) ? 1 : 0 );
		update_option( 'flexmior_pt_omnibus', isset( $_POST['flexmior_pt_omnibus'] ) ? 1 : 0 );
		$pt_notify = isset( $_POST['flexmior_pt_notify'] ) ? 1 : 0;
		update_option( 'flexmior_pt_notify', $pt_notify );
		// Stop the daily notification cron when alerts are turned off.
		if ( ! $pt_notify ) {
			wp_clear_scheduled_hook( 'flexmior_price_tracking_cron' );
		}

		update_option( 'flexmior_pt_tab_title', sanitize_text_field( wp_unslash( $_POST['flexmior_pt_tab_title'] ?? '' ) ) );
		update_option( 'flexmior_pt_omnibus_text', sanitize_text_field( wp_unslash( $_POST['flexmior_pt_omnibus_text'] ?? '' ) ) );

		$range = absint( wp_unslash( $_POST['flexmior_pt_default_range'] ?? 90 ) );
		update_option( 'flexmior_pt_default_range', in_array( $range, array( 30, 90, 365 ), true ) ? $range : 90 );

		$accent = sanitize_hex_color( wp_unslash( $_POST['flexmior_pt_accent'] ?? '' ) );
		update_option( 'flexmior_pt_accent', $accent ? $accent : '#2271b1' );

		$cats = array();
		if ( isset( $_POST['flexmior_pt_category_ids'] ) && is_array( $_POST['flexmior_pt_category_ids'] ) ) {
			$cats = array_values( array_filter( array_unique( array_map( 'absint', wp_unslash( $_POST['flexmior_pt_category_ids'] ) ) ) ) );
		}
		$prods = array();
		if ( isset( $_POST['flexmior_pt_product_ids'] ) && is_array( $_POST['flexmior_pt_product_ids'] ) ) {
			$prods = array_values( array_filter( array_unique( array_map( 'absint', wp_unslash( $_POST['flexmior_pt_product_ids'] ) ) ) ) );
		}
		update_option( 'flexmior_pt_category_ids', $cats );
		update_option( 'flexmior_pt_product_ids', $prods );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'flexible-minimum-order' ) . '</p></div>';
	}
}

// ── Read ──────────────────────────────────────────────────────────────────────
$show_tab      = (int) get_option( 'flexmior_pt_show_tab', 1 );
$omnibus       = (int) get_option( 'flexmior_pt_omnibus', 1 );
$notify        = (int) get_option( 'flexmior_pt_notify', 1 );
$tab_title     = (string) get_option( 'flexmior_pt_tab_title', '' );
$omnibus_text  = (string) get_option( 'flexmior_pt_omnibus_text', '' );
$default_range = (int) get_option( 'flexmior_pt_default_range', 90 );
$accent        = get_option( 'flexmior_pt_accent', '#2271b1' );
$accent        = sanitize_hex_color( $accent ) ? $accent : '#2271b1';
$sel_cats      = array_map( 'absint', (array) get_option( 'flexmior_pt_category_ids', array() ) );
$sel_prods     = array_map( 'absint', (array) get_option( 'flexmior_pt_product_ids', array() ) );

$product_cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false, 'orderby' => 'name' ) );
if ( is_wp_error( $product_cats ) ) {
	$product_cats = array();
}

$products = wc_get_products( array( 'limit' => FLEXMIOR_PT_PRODUCT_LIMIT, 'orderby' => 'title', 'order' => 'ASC', 'status' => 'publish', 'return' => 'objects' ) );
$listed   = array_map( static function ( $p ) { return $p->get_id(); }, $products );
$missing  = array_values( array_diff( $sel_prods, $listed ) );
if ( ! empty( $missing ) ) {
	$extra = wc_get_products( array( 'include' => $missing, 'limit' => -1, 'return' => 'objects' ) );
	if ( ! empty( $extra ) ) {
		$products = array_merge( $products, $extra );
	}
}
?>

<style>
.fmo-pt-admin-row { display: flex; gap: 24px; align-items: flex-start; margin-top: 24px; }
.fmo-pt-admin-col { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 20px; }
@media (max-width: 900px) { .fmo-pt-admin-row { flex-direction: column; } }
.fmo-pt-list { max-height: 220px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px 14px; }
.fmo-pt-list label { display: flex; align-items: center; gap: 8px; padding: 5px 0; font-size: 13px; }
.fmo-pt-list label.is-hidden { display: none; }
.fmo-pt-search { width: 100%; margin-bottom: 8px; }
.fmo-pt-note { font-size: 12px; color: #646970; margin-top: 8px; line-height: 1.5; }
</style>

<div class="wrap fmo-admin">
	<div class="fmo-header">
		<h1 class="fmo-title"><?php esc_html_e( 'Price Tracking', 'flexible-minimum-order' ); ?></h1>
		<p class="fmo-subtitle"><?php esc_html_e( 'Record price changes and show a history chart on the product page, an EU Omnibus 30-day lowest-price badge, and a price-drop email alert.', 'flexible-minimum-order' ); ?></p>
	</div>

	<form method="post" action="">
		<?php wp_nonce_field( 'flexmior_save_pt', 'flexmior_pt_nonce' ); ?>

		<div class="fmo-settings-container">
			<div class="fmo-pt-admin-row">

				<div class="fmo-pt-admin-col">
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Display', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<label class="fmo-checkbox-label">
								<input type="checkbox" name="flexmior_pt_show_tab" value="1" <?php checked( $show_tab, 1 ); ?>>
								<span class="fmo-checkbox-text"><strong><?php esc_html_e( 'Show as a product tab', 'flexible-minimum-order' ); ?></strong>
								<small><?php esc_html_e( 'Adds a "Price history" tab. The [flexmior_price_history] shortcode works regardless.', 'flexible-minimum-order' ); ?></small></span>
							</label>

							<div class="fmo-field" style="margin-top:12px;">
								<label class="fmo-field-label"><?php esc_html_e( 'Tab title', 'flexible-minimum-order' ); ?></label>
								<input type="text" name="flexmior_pt_tab_title" value="<?php echo esc_attr( $tab_title ); ?>" placeholder="<?php esc_attr_e( 'Price history', 'flexible-minimum-order' ); ?>" class="regular-text">
							</div>

							<div class="fmo-field" style="margin-top:12px;">
								<label class="fmo-field-label"><?php esc_html_e( 'Default range', 'flexible-minimum-order' ); ?></label>
								<select name="flexmior_pt_default_range">
									<option value="30" <?php selected( $default_range, 30 ); ?>><?php esc_html_e( '30 days', 'flexible-minimum-order' ); ?></option>
									<option value="90" <?php selected( $default_range, 90 ); ?>><?php esc_html_e( '90 days', 'flexible-minimum-order' ); ?></option>
									<option value="365" <?php selected( $default_range, 365 ); ?>><?php esc_html_e( '1 year', 'flexible-minimum-order' ); ?></option>
								</select>
							</div>

							<div class="fmo-field" style="margin-top:12px;">
								<label class="fmo-field-label"><?php esc_html_e( 'Chart accent color', 'flexible-minimum-order' ); ?></label>
								<input type="color" name="flexmior_pt_accent" value="<?php echo esc_attr( $accent ); ?>">
							</div>
						</div>
					</div>

					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Compliance & alerts', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<label class="fmo-checkbox-label">
								<input type="checkbox" name="flexmior_pt_omnibus" value="1" <?php checked( $omnibus, 1 ); ?>>
								<span class="fmo-checkbox-text"><strong><?php esc_html_e( 'EU Omnibus badge', 'flexible-minimum-order' ); ?></strong>
								<small><?php esc_html_e( 'Shows "lowest price in the last 30 days" next to the price when a product is on sale — required by EU law.', 'flexible-minimum-order' ); ?></small></span>
							</label>

							<div class="fmo-field" style="margin:10px 0 4px;">
								<label class="fmo-field-label"><?php esc_html_e( 'Badge text', 'flexible-minimum-order' ); ?></label>
								<input type="text" name="flexmior_pt_omnibus_text" value="<?php echo esc_attr( $omnibus_text ); ?>" placeholder="<?php esc_attr_e( 'Lowest price in the last 30 days: {price}', 'flexible-minimum-order' ); ?>" class="large-text">
								<p class="fmo-pt-note"><?php esc_html_e( 'Use {price} where the amount should appear.', 'flexible-minimum-order' ); ?></p>
							</div>

							<label class="fmo-checkbox-label" style="margin-top:8px;">
								<input type="checkbox" name="flexmior_pt_notify" value="1" <?php checked( $notify, 1 ); ?>>
								<span class="fmo-checkbox-text"><strong><?php esc_html_e( 'Price-drop email alerts', 'flexible-minimum-order' ); ?></strong>
								<small><?php esc_html_e( 'Customers can subscribe; a daily check emails them when the price drops below what it was at sign-up.', 'flexible-minimum-order' ); ?></small></span>
							</label>
						</div>
					</div>
				</div>

				<div class="fmo-pt-admin-col">
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Where to show it', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<p class="fmo-section-subtitle" style="margin-top:0;">
								<?php esc_html_e( 'Leave both lists empty to show on all products. Otherwise a product qualifies if it is selected individually OR belongs to a selected category.', 'flexible-minimum-order' ); ?>
							</p>

							<label class="fmo-field-label" style="margin-top:6px;display:block;"><?php esc_html_e( 'Categories', 'flexible-minimum-order' ); ?></label>
							<?php if ( empty( $product_cats ) ) : ?>
								<p><?php esc_html_e( 'No product categories found.', 'flexible-minimum-order' ); ?></p>
							<?php else : ?>
								<input type="text" class="fmo-pt-search" id="fmo-pt-cat-search" placeholder="<?php esc_attr_e( 'Filter categories…', 'flexible-minimum-order' ); ?>">
								<div class="fmo-pt-list" id="fmo-pt-cat-list">
									<?php foreach ( $product_cats as $cat ) : ?>
										<label>
											<input type="checkbox" name="flexmior_pt_category_ids[]" value="<?php echo esc_attr( $cat->term_id ); ?>" <?php checked( in_array( (int) $cat->term_id, $sel_cats, true ) ); ?>>
											<span><?php echo esc_html( $cat->name ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>

							<label class="fmo-field-label" style="margin-top:16px;display:block;"><?php esc_html_e( 'Individual products', 'flexible-minimum-order' ); ?></label>
							<?php if ( empty( $products ) ) : ?>
								<p><?php esc_html_e( 'No published products found.', 'flexible-minimum-order' ); ?></p>
							<?php else : ?>
								<input type="text" class="fmo-pt-search" id="fmo-pt-prod-search" placeholder="<?php esc_attr_e( 'Filter products…', 'flexible-minimum-order' ); ?>">
								<div class="fmo-pt-list" id="fmo-pt-prod-list">
									<?php foreach ( $products as $p ) : ?>
										<label>
											<input type="checkbox" name="flexmior_pt_product_ids[]" value="<?php echo esc_attr( $p->get_id() ); ?>" <?php checked( in_array( (int) $p->get_id(), $sel_prods, true ) ); ?>>
											<span><?php echo esc_html( $p->get_name() ); ?> <small style="color:#646970;">#<?php echo (int) $p->get_id(); ?></small></span>
										</label>
									<?php endforeach; ?>
								</div>
							<?php endif; ?>
						</div>
					</div>
				</div>

			</div>

			<div class="fmo-actions" style="margin-top: 8px;">
				<button type="submit" name="flexmior_save_pt" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
			</div>
		</div>
	</form>
</div>

<script>
(function($){
	function wireFilter(s,l){ $(s).on('input',function(){ var q=$(this).val().toLowerCase().trim();
		$(l).find('label').each(function(){ var $x=$(this); $x.toggleClass('is-hidden', q!=='' && $x.text().toLowerCase().indexOf(q)===-1); }); }); }
	wireFilter('#fmo-pt-cat-search','#fmo-pt-cat-list');
	wireFilter('#fmo-pt-prod-search','#fmo-pt-prod-list');
}(jQuery));
</script>
