<?php
/**
 * View: bogo_page_html — Buy X Get Y Free.
 *
 * Rendered inside Flexmior_Settings_Page::bogo_page_html().
 *
 * Targeting is additive: a product qualifies if it is individually selected OR it
 * belongs to one of the selected categories.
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
	echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'WooCommerce is required for Buy X Get Y Free.', 'flexible-minimum-order' ) . '</p></div></div>';
	return;
}

if ( ! defined( 'FLEXMIOR_BOGO_PRODUCT_LIMIT' ) ) {
	define( 'FLEXMIOR_BOGO_PRODUCT_LIMIT', 500 );
}

// ── Save ──────────────────────────────────────────────────────────────────────
if ( isset( $_POST['flexmior_save_bogo'] ) ) {
	if ( isset( $_POST['flexmior_bogo_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_bogo_nonce'] ) ), 'flexmior_save_bogo' ) ) {

		$buy  = isset( $_POST['flexmior_bogo_buy'] ) ? max( 1, absint( wp_unslash( $_POST['flexmior_bogo_buy'] ) ) ) : 4;
		$free = isset( $_POST['flexmior_bogo_get'] ) ? max( 1, absint( wp_unslash( $_POST['flexmior_bogo_get'] ) ) ) : 1;

		$cats = array();
		if ( isset( $_POST['flexmior_bogo_category_ids'] ) && is_array( $_POST['flexmior_bogo_category_ids'] ) ) {
			$cats = array_values( array_filter( array_unique( array_map( 'absint', wp_unslash( $_POST['flexmior_bogo_category_ids'] ) ) ) ) );
		}

		$prods = array();
		if ( isset( $_POST['flexmior_bogo_product_ids'] ) && is_array( $_POST['flexmior_bogo_product_ids'] ) ) {
			$prods = array_values( array_filter( array_unique( array_map( 'absint', wp_unslash( $_POST['flexmior_bogo_product_ids'] ) ) ) ) );
		}

		update_option( 'flexmior_bogo_buy', $buy );
		update_option( 'flexmior_bogo_get', $free );
		update_option( 'flexmior_bogo_category_ids', $cats );
		update_option( 'flexmior_bogo_product_ids', $prods );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'flexible-minimum-order' ) . '</p></div>';
	}
}

// ── Read current values ───────────────────────────────────────────────────────
$buy           = max( 1, (int) get_option( 'flexmior_bogo_buy', 4 ) );
$free          = max( 1, (int) get_option( 'flexmior_bogo_get', 1 ) );
$selected_cats = get_option( 'flexmior_bogo_category_ids', array() );
$selected_cats = is_array( $selected_cats ) ? array_map( 'absint', $selected_cats ) : array();
$selected_prods = get_option( 'flexmior_bogo_product_ids', array() );
$selected_prods = is_array( $selected_prods ) ? array_map( 'absint', $selected_prods ) : array();

$product_cats = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'hide_empty' => false,
		'orderby'    => 'name',
	)
);
if ( is_wp_error( $product_cats ) ) {
	$product_cats = array();
}

// Product list (capped). Already-selected products outside the cap are fetched
// explicitly and merged in, otherwise their checkbox would not render and saving
// the form would silently drop them.
$products = wc_get_products(
	array(
		'limit'   => FLEXMIOR_BOGO_PRODUCT_LIMIT,
		'orderby' => 'title',
		'order'   => 'ASC',
		'status'  => 'publish',
		'return'  => 'objects',
	)
);

$listed_ids = array_map(
	static function ( $p ) {
		return $p->get_id();
	},
	$products
);

$missing = array_values( array_diff( $selected_prods, $listed_ids ) );
if ( ! empty( $missing ) ) {
	$extra = wc_get_products(
		array(
			'include' => $missing,
			'limit'   => -1,
			'return'  => 'objects',
		)
	);
	if ( ! empty( $extra ) ) {
		$products = array_merge( $products, $extra );
		usort(
			$products,
			static function ( $a, $b ) {
				return strcasecmp( $a->get_name(), $b->get_name() );
			}
		);
	}
}

$published_total = (int) wp_count_posts( 'product' )->publish;
$capped          = $published_total > FLEXMIOR_BOGO_PRODUCT_LIMIT;
?>

<style>
.fmo-bogo-row { display: flex; gap: 24px; align-items: flex-start; margin-top: 24px; }
.fmo-bogo-left  { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 20px; }
.fmo-bogo-right { flex: 1.15; min-width: 0; display: flex; flex-direction: column; gap: 20px; }
@media (max-width: 900px) { .fmo-bogo-row { flex-direction: column; } }

.fmo-bogo-ratio { display: flex; gap: 16px; align-items: flex-end; flex-wrap: wrap; }
.fmo-bogo-ratio .fmo-field { margin: 0; }
.fmo-bogo-ratio input[type="number"] { width: 90px; font-size: 18px; font-weight: 600; text-align: center; }
.fmo-bogo-ratio .fmo-ratio-x { font-size: 22px; color: #646970; padding-bottom: 6px; }

.fmo-bogo-list { max-height: 260px; overflow-y: auto; border: 1px solid #e5e7eb; border-radius: 8px; padding: 10px 14px; }
.fmo-bogo-list label { display: flex; align-items: center; gap: 8px; padding: 5px 0; font-size: 13px; }
.fmo-bogo-list label.is-hidden { display: none; }
.fmo-bogo-search { width: 100%; margin-bottom: 8px; }
.fmo-bogo-count { font-size: 12px; color: #646970; margin: 6px 0 0; }

.fmo-bogo-preview {
	background: #f0f6fc; border: 1px solid #c3d9f0; border-radius: 8px;
	padding: 14px 16px; font-size: 14px; line-height: 1.6; color: #1d2327;
}
.fmo-bogo-preview strong { color: #2271b1; }
.fmo-bogo-note { font-size: 12px; color: #646970; margin-top: 10px; line-height: 1.5; }
</style>

<div class="wrap fmo-admin">
	<div class="fmo-header">
		<h1 class="fmo-title"><?php esc_html_e( 'Buy X Get Y Free', 'flexible-minimum-order' ); ?></h1>
		<p class="fmo-subtitle"><?php esc_html_e( 'Reward quantity: every N units of the same product add M free units to the cart. Target whole categories, individual products, or both.', 'flexible-minimum-order' ); ?></p>
	</div>

	<form method="post" action="">
		<?php wp_nonce_field( 'flexmior_save_bogo', 'flexmior_bogo_nonce' ); ?>

		<div class="fmo-settings-container">
			<div class="fmo-bogo-row">

				<!-- LEFT: ratio + preview -->
				<div class="fmo-bogo-left">
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Promotion Ratio', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<div class="fmo-bogo-ratio">
								<div class="fmo-field">
									<label class="fmo-field-label"><?php esc_html_e( 'Buy (N)', 'flexible-minimum-order' ); ?></label>
									<input type="number" min="1" step="1" id="fmo-bogo-buy" name="flexmior_bogo_buy" value="<?php echo esc_attr( $buy ); ?>">
								</div>
								<span class="fmo-ratio-x">→</span>
								<div class="fmo-field">
									<label class="fmo-field-label"><?php esc_html_e( 'Get free (M)', 'flexible-minimum-order' ); ?></label>
									<input type="number" min="1" step="1" id="fmo-bogo-get" name="flexmior_bogo_get" value="<?php echo esc_attr( $free ); ?>">
								</div>
							</div>

							<div class="fmo-bogo-preview" id="fmo-bogo-preview" style="margin-top:18px;"></div>

							<p class="fmo-bogo-note">
								<?php esc_html_e( 'Counting is per product line: only identical units of the same product count towards the same promotion.', 'flexible-minimum-order' ); ?>
							</p>
							<p class="fmo-bogo-note">
								<strong><?php esc_html_e( 'Targeting:', 'flexible-minimum-order' ); ?></strong>
								<?php esc_html_e( 'A product qualifies if it is selected individually OR it belongs to a selected category. Leave both empty to disable the promotion.', 'flexible-minimum-order' ); ?>
							</p>
						</div>
					</div>
				</div>

				<!-- RIGHT: categories + individual products -->
				<div class="fmo-bogo-right">

					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Eligible Categories', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<?php if ( empty( $product_cats ) ) : ?>
								<p><?php esc_html_e( 'No product categories found.', 'flexible-minimum-order' ); ?></p>
							<?php else : ?>
								<input type="text" class="fmo-bogo-search" id="fmo-bogo-cat-search"
									placeholder="<?php esc_attr_e( 'Filter categories…', 'flexible-minimum-order' ); ?>">
								<div class="fmo-bogo-list" id="fmo-bogo-cat-list">
									<?php foreach ( $product_cats as $cat ) : ?>
										<label>
											<input type="checkbox" name="flexmior_bogo_category_ids[]" value="<?php echo esc_attr( $cat->term_id ); ?>"
												<?php checked( in_array( (int) $cat->term_id, $selected_cats, true ) ); ?>>
											<span><?php echo esc_html( $cat->name ); ?> <small style="color:#646970;">(<?php echo (int) $cat->count; ?>)</small></span>
										</label>
									<?php endforeach; ?>
								</div>
								<p class="fmo-bogo-count" id="fmo-bogo-cat-count"></p>
							<?php endif; ?>
						</div>
					</div>

					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Eligible Products', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<p class="fmo-section-subtitle" style="margin-top:0;">
								<?php esc_html_e( 'Pick individual products. Useful when the promotion should apply to a few items rather than a whole category.', 'flexible-minimum-order' ); ?>
							</p>

							<?php if ( empty( $products ) ) : ?>
								<p><?php esc_html_e( 'No published products found.', 'flexible-minimum-order' ); ?></p>
							<?php else : ?>
								<input type="text" class="fmo-bogo-search" id="fmo-bogo-prod-search"
									placeholder="<?php esc_attr_e( 'Filter products…', 'flexible-minimum-order' ); ?>">
								<div class="fmo-bogo-list" id="fmo-bogo-prod-list">
									<?php foreach ( $products as $p ) : ?>
										<label>
											<input type="checkbox" name="flexmior_bogo_product_ids[]" value="<?php echo esc_attr( $p->get_id() ); ?>"
												<?php checked( in_array( (int) $p->get_id(), $selected_prods, true ) ); ?>>
											<span><?php echo esc_html( $p->get_name() ); ?> <small style="color:#646970;">#<?php echo (int) $p->get_id(); ?></small></span>
										</label>
									<?php endforeach; ?>
								</div>
								<p class="fmo-bogo-count" id="fmo-bogo-prod-count"></p>

								<?php if ( $capped ) : ?>
									<p class="fmo-bogo-note">
										<?php
										printf(
											/* translators: 1: number of products listed, 2: total published products */
											esc_html__( 'Showing the first %1$d of %2$d published products (alphabetical). Already-selected products are always shown, even outside this list. Use the filter to find a product.', 'flexible-minimum-order' ),
											(int) FLEXMIOR_BOGO_PRODUCT_LIMIT,
											(int) $published_total
										);
										?>
									</p>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>

				</div><!-- .fmo-bogo-right -->

			</div><!-- .fmo-bogo-row -->

			<div class="fmo-actions" style="margin-top: 8px;">
				<button type="submit" name="flexmior_save_bogo" class="fmo-btn fmo-btn-primary">
					<?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?>
				</button>
			</div>
		</div><!-- .fmo-settings-container -->
	</form>
</div>

<script>
(function($){
	function fmt(tpl, map){ return tpl.replace(/\{(\w+)\}/g, function(_, k){ return map[k]; }); }

	var TPL_LINE1 = <?php echo wp_json_encode( __( 'Add {buy} → get {get} free (you receive {total}).', 'flexible-minimum-order' ) ); ?>;
	var TPL_LINE2 = <?php echo wp_json_encode( __( 'Add {buy2} → get {get2} free. Every group of {buy} counts again.', 'flexible-minimum-order' ) ); ?>;
	var TPL_COUNT = <?php echo wp_json_encode( __( '{n} selected', 'flexible-minimum-order' ) ); ?>;

	function updatePreview(){
		var buy = Math.max(1, parseInt($('#fmo-bogo-buy').val(), 10) || 1);
		var get = Math.max(1, parseInt($('#fmo-bogo-get').val(), 10) || 1);
		var l1 = fmt(TPL_LINE1, { buy: buy, get: get, total: buy + get });
		var l2 = fmt(TPL_LINE2, { buy2: buy * 2, get2: get * 2, buy: buy });
		$('#fmo-bogo-preview').html('<strong>' + l1 + '</strong><br>' + l2);
	}
	$('#fmo-bogo-buy, #fmo-bogo-get').on('input', updatePreview);

	// Client-side filter for a checkbox list.
	function wireFilter(searchSel, listSel){
		$(searchSel).on('input', function(){
			var q = $(this).val().toLowerCase().trim();
			$(listSel).find('label').each(function(){
				var $l = $(this);
				$l.toggleClass('is-hidden', q !== '' && $l.text().toLowerCase().indexOf(q) === -1);
			});
		});
	}
	wireFilter('#fmo-bogo-cat-search', '#fmo-bogo-cat-list');
	wireFilter('#fmo-bogo-prod-search', '#fmo-bogo-prod-list');

	// Selected counters.
	function wireCount(listSel, countSel){
		var $list = $(listSel), $out = $(countSel);
		if (!$list.length) return;
		function render(){
			$out.text(fmt(TPL_COUNT, { n: $list.find('input:checked').length }));
		}
		$list.on('change', 'input', render);
		render();
	}
	wireCount('#fmo-bogo-cat-list', '#fmo-bogo-cat-count');
	wireCount('#fmo-bogo-prod-list', '#fmo-bogo-prod-count');

	updatePreview();
}(jQuery));
</script>
