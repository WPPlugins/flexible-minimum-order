<?php
/**
 * View: conditional_free_shipping_page_html
 *
 * Rendered inside Flexmior_Settings_Page::conditional_free_shipping_page_html().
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
	echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'WooCommerce is required for Conditional Free Shipping.', 'flexible-minimum-order' ) . '</p></div></div>';
	return;
}

if ( isset( $_POST['flexmior_save_conditional_free_shipping'] ) ) {
	if ( isset( $_POST['flexmior_conditional_free_shipping_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_conditional_free_shipping_nonce'] ) ), 'flexmior_save_conditional_free_shipping' ) ) {
		$product_ids = array();
		if ( isset( $_POST['flexmior_cfs_products'] ) && is_array( $_POST['flexmior_cfs_products'] ) ) {
			$product_ids = array_values( array_filter( array_map( 'absint', wp_unslash( $_POST['flexmior_cfs_products'] ) ) ) );
		}

		$methods = array();
		if ( isset( $_POST['flexmior_cfs_methods'] ) && is_array( $_POST['flexmior_cfs_methods'] ) ) {
			$raw_methods = array_map( 'sanitize_text_field', wp_unslash( $_POST['flexmior_cfs_methods'] ) );
			foreach ( $raw_methods as $m ) {
				if ( '' !== $m ) {
					$methods[] = $m;
				}
			}
		}
		$methods = array_values( array_unique( $methods ) );

		$mode                = isset( $_POST['flexmior_cfs_mode'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_cfs_mode'] ) ) : 'any';
		$mode                = in_array( $mode, array( 'any', 'all' ), true ) ? $mode : 'any';
		$not_calculated_text = isset( $_POST['flexmior_cfs_not_calculated_text'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_cfs_not_calculated_text'] ) ) : '';

		update_option( 'flexmior_cfs_product_ids', $product_ids );
		update_option( 'flexmior_cfs_method_ids', $methods );
		update_option( 'flexmior_cfs_mode', $mode );
		update_option( 'flexmior_cfs_not_calculated_text', $not_calculated_text );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Conditional Free Shipping settings saved.', 'flexible-minimum-order' ) . '</p></div>';
	}
}

	$selected_products = get_option( 'flexmior_cfs_product_ids', array() );
if ( ! is_array( $selected_products ) ) {
	$selected_products = array();
}
	$selected_methods = get_option( 'flexmior_cfs_method_ids', array() );
if ( ! is_array( $selected_methods ) ) {
	$selected_methods = array();
}
	$mode                = get_option( 'flexmior_cfs_mode', 'any' );
	$mode                = in_array( $mode, array( 'any', 'all' ), true ) ? $mode : 'any';
	$not_calculated_text = get_option( 'flexmior_cfs_not_calculated_text', '' );
	$not_calculated_text = is_string( $not_calculated_text ) ? $not_calculated_text : '';

	$products = wc_get_products(
		array(
			'limit'   => 500,
			'orderby' => 'title',
			'order'   => 'ASC',
			'status'  => 'publish',
			'return'  => 'objects',
		)
	);

	$method_options = array();
	if ( class_exists( 'WC_Shipping_Zones' ) ) {
		$zones = WC_Shipping_Zones::get_zones();
		foreach ( $zones as $zone_data ) {
			$zone_label = isset( $zone_data['zone_name'] ) ? $zone_data['zone_name'] : __( 'Zone', 'flexible-minimum-order' );
			if ( empty( $zone_data['shipping_methods'] ) || ! is_array( $zone_data['shipping_methods'] ) ) {
				continue;
			}
			foreach ( $zone_data['shipping_methods'] as $method ) {
				if ( ! $method ) {
					continue;
				}
				$value                    = $method->id . ':' . absint( $method->instance_id );
				$label                    = $zone_label . ' - ' . $method->get_title() . ' (' . $value . ')';
				$method_options[ $value ] = $label;
				if ( ! isset( $method_options[ $method->id ] ) ) {
					$method_options[ $method->id ] = $method->id . ' (' . __( 'all instances', 'flexible-minimum-order' ) . ')';
				}
			}
		}

		$rest_of_world_zone = new WC_Shipping_Zone( 0 );
		$rest_methods       = $rest_of_world_zone->get_shipping_methods( true );
		if ( is_array( $rest_methods ) ) {
			foreach ( $rest_methods as $method ) {
				if ( ! $method ) {
					continue;
				}
				$value                    = $method->id . ':' . absint( $method->instance_id );
				$label                    = __( 'Rest of the world', 'flexible-minimum-order' ) . ' - ' . $method->get_title() . ' (' . $value . ')';
				$method_options[ $value ] = $label;
				if ( ! isset( $method_options[ $method->id ] ) ) {
					$method_options[ $method->id ] = $method->id . ' (' . __( 'all instances', 'flexible-minimum-order' ) . ')';
				}
			}
		}
	}
	?>
	<style>
	.flexmior-cfs-intro { margin-bottom: 16px; padding: 14px 16px; border: 1px solid #d9e2ec; border-left: 4px solid #2271b1; background: #f8fbff; border-radius: 10px; color: #1f2937; font-size: 13px; }
	.flexmior-cfs-layout { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
	@media (max-width: 1100px) { .flexmior-cfs-layout { grid-template-columns: 1fr; } }
	.flexmior-cfs-panel { border: 1px solid #e5e7eb; border-radius: 12px; background: #fff; padding: 16px; box-shadow: 0 2px 10px rgba(16, 24, 40, 0.06); }
	.flexmior-cfs-label-row { display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px; }
	.flexmior-cfs-label-row label { font-size: 14px; font-weight: 600; color: #111827; }
	.flexmior-cfs-count { font-size: 12px; color: #1d4e89; background: #e9f3ff; border: 1px solid #bfdbfe; border-radius: 999px; padding: 2px 9px; }
	.flexmior-cfs-subtitle { margin: 0 0 10px; color: #6b7280; font-size: 12px; }
	.flexmior-cfs-search { width: 100%; margin-bottom: 8px; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; outline: none; }
	.flexmior-cfs-search:focus { border-color: #2271b1; box-shadow: 0 0 0 3px rgba(34,113,177,0.15); }
	.flexmior-cfs-tools { display: flex; gap: 8px; margin-bottom: 10px; flex-wrap: wrap; }
	.flexmior-cfs-chips { display: flex; flex-wrap: wrap; gap: 6px; margin: 0 0 10px; min-height: 24px; }
	.flexmior-cfs-chip { display: inline-flex; align-items: center; max-width: 100%; font-size: 12px; line-height: 1.2; padding: 4px 9px; border-radius: 999px; background: #eef5ff; border: 1px solid #c7dff8; color: #1d3f72; white-space: normal; overflow: hidden; word-break: break-word; }
	.flexmior-cfs-empty-chip { color: #8b9198; font-size: 12px; }
	.flexmior-cfs-list { border: 1px solid #d1d5db; border-radius: 10px; max-height: 290px; overflow: auto; background: #fff; }
	.flexmior-cfs-item { display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; cursor: pointer; border-bottom: 1px solid #f3f4f6; transition: background-color .15s ease, border-color .15s ease; }
	.flexmior-cfs-item:last-child { border-bottom: 0; }
	.flexmior-cfs-item:hover { background: #f8fbff; }
	.flexmior-cfs-item.is-selected { background: #eef6ff; box-shadow: inset 3px 0 0 #2271b1; }
	.flexmior-cfs-item input[type="checkbox"] { margin-top: 2px; }
	.flexmior-cfs-item-label { font-size: 13px; color: #111827; line-height: 1.35; }
	.flexmior-cfs-item.hidden-by-filter { display: none; }
	.flexmior-cfs-no-results { padding: 16px 12px; font-size: 12px; color: #6b7280; text-align: center; }
	.flexmior-cfs-footer { margin-top: 20px; display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
	.flexmior-cfs-mode { min-width: 320px; padding: 8px 10px; border: 1px solid #d1d5db; border-radius: 8px; }
	.flexmior-cfs-rule-box { margin-top: 14px; padding: 10px 12px; border: 1px dashed #c7d2da; border-radius: 8px; background: #fcfdff; font-size: 12px; color: #374151; }
	.flexmior-cfs-hidden-select { position: absolute !important; left: -9999px !important; width: 1px !important; height: 1px !important; opacity: 0 !important; pointer-events: none !important; }
	.flexmior-cfs-bottom-panel { margin-top: 16px; border: 1px solid #e5e7eb; border-radius: 12px; background: #fff; padding: 16px; box-shadow: 0 2px 10px rgba(16, 24, 40, 0.04); }
	.flexmior-cfs-text-input { width: 100%; max-width: 640px; padding: 9px 11px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 13px; }
	.flexmior-cfs-save-row { margin-top: 18px; display: flex; justify-content: flex-end; }
	</style>

	<div class="wrap fmo-admin">
		<div class="fmo-header">
			<h1 class="fmo-title"><?php esc_html_e( 'Conditional Free Shipping', 'flexible-minimum-order' ); ?></h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Set free shipping for selected products only when customer chooses selected shipping methods (for example delivery to store).', 'flexible-minimum-order' ); ?></p>
		</div>

		<div class="fmo-settings-container">
			<div class="fmo-card">
				<form method="post" action="">
					<?php wp_nonce_field( 'flexmior_save_conditional_free_shipping', 'flexmior_conditional_free_shipping_nonce' ); ?>
					<div class="flexmior-cfs-intro">
						<strong><?php esc_html_e( 'How this works:', 'flexible-minimum-order' ); ?></strong>
						<?php esc_html_e( 'choose products, then choose shipping methods that should become free. If cart condition is met, those selected methods are set to 0 at checkout.', 'flexible-minimum-order' ); ?>
					</div>

					<div class="flexmior-cfs-layout">
						<div class="flexmior-cfs-panel">
							<div class="flexmior-cfs-label-row">
								<label for="flexmior_cfs_products" style="font-weight:600;"><span class="flexmior-cfs-step">1</span><?php esc_html_e( 'Choose Products', 'flexible-minimum-order' ); ?></label>
								<span class="flexmior-cfs-count" id="flexmior-cfs-products-count">0</span>
							</div>
							<p class="flexmior-cfs-subtitle"><?php esc_html_e( 'Select the products that trigger free shipping.', 'flexible-minimum-order' ); ?></p>
							<input type="text" id="flexmior-cfs-products-search" class="flexmior-cfs-search" placeholder="<?php esc_attr_e( 'Search products by name or ID...', 'flexible-minimum-order' ); ?>">
							<div class="flexmior-cfs-tools">
								<button type="button" class="button button-small" id="flexmior-cfs-products-select-all"><?php esc_html_e( 'Select all', 'flexible-minimum-order' ); ?></button>
								<button type="button" class="button button-small" id="flexmior-cfs-products-clear"><?php esc_html_e( 'Clear', 'flexible-minimum-order' ); ?></button>
							</div>
							<div id="flexmior-cfs-products-chips" class="flexmior-cfs-chips"></div>
							<div id="flexmior-cfs-products-list" class="flexmior-cfs-list"></div>
							<select id="flexmior_cfs_products" class="flexmior-cfs-hidden-select" name="flexmior_cfs_products[]" multiple size="12">
								<?php foreach ( $products as $p ) : ?>
									<option value="<?php echo esc_attr( $p->get_id() ); ?>" <?php selected( in_array( $p->get_id(), $selected_products, true ), true ); ?>>
										<?php echo esc_html( $p->get_name() . ' (#' . $p->get_id() . ')' ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Type to filter, then click items to select multiple products.', 'flexible-minimum-order' ); ?></p>
						</div>

						<div class="flexmior-cfs-panel">
							<div class="flexmior-cfs-label-row">
								<label for="flexmior_cfs_methods" style="font-weight:600;"><span class="flexmior-cfs-step">2</span><?php esc_html_e( 'Choose Shipping Methods', 'flexible-minimum-order' ); ?></label>
								<span class="flexmior-cfs-count" id="flexmior-cfs-methods-count">0</span>
							</div>
							<p class="flexmior-cfs-subtitle"><?php esc_html_e( 'Only these methods become free when condition is satisfied.', 'flexible-minimum-order' ); ?></p>
							<input type="text" id="flexmior-cfs-methods-search" class="flexmior-cfs-search" placeholder="<?php esc_attr_e( 'Search by zone, title or method code...', 'flexible-minimum-order' ); ?>">
							<div class="flexmior-cfs-tools">
								<button type="button" class="button button-small" id="flexmior-cfs-methods-select-all"><?php esc_html_e( 'Select all', 'flexible-minimum-order' ); ?></button>
								<button type="button" class="button button-small" id="flexmior-cfs-methods-clear"><?php esc_html_e( 'Clear', 'flexible-minimum-order' ); ?></button>
							</div>
							<div id="flexmior-cfs-methods-chips" class="flexmior-cfs-chips"></div>
							<div id="flexmior-cfs-methods-list" class="flexmior-cfs-list"></div>
							<select id="flexmior_cfs_methods" class="flexmior-cfs-hidden-select" name="flexmior_cfs_methods[]" multiple size="12">
								<?php foreach ( $method_options as $value => $label ) : ?>
									<option value="<?php echo esc_attr( $value ); ?>" <?php selected( in_array( $value, $selected_methods, true ), true ); ?>>
										<?php echo esc_html( $label ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="description"><?php esc_html_e( 'Supports exact method instance (example local_pickup:3) and method ID (example local_pickup for all instances).', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>

					<div class="flexmior-cfs-footer">
						<div>
							<label for="flexmior_cfs_mode" style="display:block; margin-bottom:6px; font-weight:600;"><?php esc_html_e( 'Condition mode', 'flexible-minimum-order' ); ?></label>
							<select id="flexmior_cfs_mode" name="flexmior_cfs_mode" class="flexmior-cfs-mode">
								<option value="any" <?php selected( 'any', $mode ); ?>><?php esc_html_e( 'Any selected product is in cart', 'flexible-minimum-order' ); ?></option>
								<option value="all" <?php selected( 'all', $mode ); ?>><?php esc_html_e( 'All selected products are in cart', 'flexible-minimum-order' ); ?></option>
							</select>
							<div class="flexmior-cfs-rule-box" id="flexmior-cfs-rule-preview"></div>
						</div>
					</div>

					<div class="flexmior-cfs-bottom-panel">
						<label for="flexmior_cfs_not_calculated_text" style="display:block; margin-bottom:6px; font-weight:600;"><?php esc_html_e( 'Checkout text for uncalculated shipping', 'flexible-minimum-order' ); ?></label>
						<input
							type="text"
							id="flexmior_cfs_not_calculated_text"
							name="flexmior_cfs_not_calculated_text"
							class="flexmior-cfs-text-input"
							value="<?php echo esc_attr( $not_calculated_text ); ?>"
							placeholder="<?php esc_attr_e( 'Example: Shipping is calculated after selecting courier office.', 'flexible-minimum-order' ); ?>"
						>
						<p class="description"><?php esc_html_e( 'This text replaces default checkout labels like "Not calculated / Not yet calculated". Leave empty to keep default text.', 'flexible-minimum-order' ); ?></p>
					</div>

					<div class="flexmior-cfs-save-row">
						<button type="submit" name="flexmior_save_conditional_free_shipping" class="button button-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
					</div>
				</form>
			</div>
		</div>
	</div>
	<script>
	jQuery(document).ready(function($) {
		function updateCount($select, $count) {
			var selected = $select.find('option:selected').length;
			$count.text(selected + ' <?php echo esc_js( __( 'selected', 'flexible-minimum-order' ) ); ?>');
		}
		function renderChips($select, $target) {
			var selected = $select.find('option:selected');
			if (!selected.length) {
				$target.html('<span class="flexmior-cfs-empty-chip"><?php echo esc_js( __( 'No items selected yet.', 'flexible-minimum-order' ) ); ?></span>');
				return;
			}
			var html = '';
			selected.each(function() {
				html += '<span class="flexmior-cfs-chip" title="' + String($(this).text()).replace(/"/g, '&quot;') + '">' + ($(this).text() || '') + '</span>';
			});
			$target.html(html);
		}
		function selectAll($select) {
			$select.find('option').prop('selected', true);
			$select.trigger('change');
		}
		function clearSelect($select) {
			$select.find('option').prop('selected', false);
			$select.trigger('change');
		}
		function debounce(fn, wait) {
			var t;
			return function() {
				var ctx = this;
				var args = arguments;
				clearTimeout(t);
				t = setTimeout(function() { fn.apply(ctx, args); }, wait || 80);
			};
		}
		function initModernPicker(cfg) {
			var $select = $(cfg.select);
			var $list = $(cfg.list);
			var $search = $(cfg.search);
			var $chips = $(cfg.chips);
			var $count = $(cfg.count);
			var $selectAll = $(cfg.selectAll);
			var $clear = $(cfg.clear);

			function buildList() {
				var html = '';
				$select.find('option').each(function() {
					var v = $(this).val();
					var label = $(this).text();
					var checked = $(this).is(':selected') ? ' checked' : '';
					var selectedClass = $(this).is(':selected') ? ' is-selected' : '';
					html += '<label class="flexmior-cfs-item' + selectedClass + '" data-value="' + String(v).replace(/"/g, '&quot;') + '" data-label="' + String(label).toLowerCase().replace(/"/g, '&quot;') + '">';
					html += '<input type="checkbox"' + checked + '>';
					html += '<span class="flexmior-cfs-item-label">' + label + '</span>';
					html += '</label>';
				});
				if (!html) {
					html = '<div class="flexmior-cfs-no-results"><?php echo esc_js( __( 'No items found.', 'flexible-minimum-order' ) ); ?></div>';
				}
				$list.html(html);
			}
			function syncSelectFromUI() {
				var selectedMap = {};
				$list.find('.flexmior-cfs-item').each(function() {
					var v = $(this).attr('data-value');
					selectedMap[v] = $(this).find('input[type="checkbox"]').is(':checked');
					$(this).toggleClass('is-selected', !!selectedMap[v]);
				});
				$select.find('option').each(function() {
					var v = $(this).val();
					$(this).prop('selected', !!selectedMap[v]);
				});
				updateCount($select, $count);
				renderChips($select, $chips);
				updateRulePreview();
			}
			function syncUIFromSelect() {
				var selectedMap = {};
				$select.find('option:selected').each(function() { selectedMap[$(this).val()] = true; });
				$list.find('.flexmior-cfs-item').each(function() {
					var v = $(this).attr('data-value');
					var on = !!selectedMap[v];
					$(this).find('input[type="checkbox"]').prop('checked', on);
					$(this).toggleClass('is-selected', on);
				});
				updateCount($select, $count);
				renderChips($select, $chips);
				updateRulePreview();
			}
			function applyFilter() {
				var term = ($search.val() || '').toLowerCase().trim();
				var visible = 0;
				$list.find('.flexmior-cfs-item').each(function() {
					var hay = $(this).attr('data-label') || '';
					var show = (term === '' || hay.indexOf(term) !== -1);
					$(this).toggleClass('hidden-by-filter', !show);
					if (show) visible++;
				});
				$list.find('.flexmior-cfs-no-results').remove();
				if (visible === 0) {
					$list.append('<div class="flexmior-cfs-no-results"><?php echo esc_js( __( 'No matching items.', 'flexible-minimum-order' ) ); ?></div>');
				}
			}

			buildList();
			syncUIFromSelect();
			applyFilter();

			$list.on('click', '.flexmior-cfs-item', function(e) {
				if (e.target && e.target.tagName && e.target.tagName.toLowerCase() === 'input') {
					syncSelectFromUI();
					return;
				}
				var $cb = $(this).find('input[type="checkbox"]');
				$cb.prop('checked', !$cb.prop('checked'));
				syncSelectFromUI();
			});
			$search.on('input', debounce(applyFilter, 90));
			$selectAll.on('click', function() {
				$select.find('option').prop('selected', true);
				syncUIFromSelect();
			});
			$clear.on('click', function() {
				$select.find('option').prop('selected', false);
				syncUIFromSelect();
			});
		}

		var $productsSelect = $('#flexmior_cfs_products');
		var $methodsSelect = $('#flexmior_cfs_methods');
		var $mode = $('#flexmior_cfs_mode');
		var $rulePreview = $('#flexmior-cfs-rule-preview');

		function updateRulePreview() {
			var pCount = $productsSelect.find('option:selected').length;
			var mCount = $methodsSelect.find('option:selected').length;
			var modeText = $mode.val() === 'all'
				? '<?php echo esc_js( __( 'ALL selected products', 'flexible-minimum-order' ) ); ?>'
				: '<?php echo esc_js( __( 'ANY selected product', 'flexible-minimum-order' ) ); ?>';
			$rulePreview.html(
				'<strong><?php echo esc_js( __( 'Rule preview:', 'flexible-minimum-order' ) ); ?></strong> ' +
				modeText + ' <?php echo esc_js( __( 'in cart', 'flexible-minimum-order' ) ); ?> → ' +
				mCount + ' <?php echo esc_js( __( 'shipping method(s) become free for', 'flexible-minimum-order' ) ); ?> ' +
				pCount + ' <?php echo esc_js( __( 'product trigger(s).', 'flexible-minimum-order' ) ); ?>'
			);
		}

		$mode.on('change', updateRulePreview);

		initModernPicker({
			select: '#flexmior_cfs_products',
			list: '#flexmior-cfs-products-list',
			search: '#flexmior-cfs-products-search',
			chips: '#flexmior-cfs-products-chips',
			count: '#flexmior-cfs-products-count',
			selectAll: '#flexmior-cfs-products-select-all',
			clear: '#flexmior-cfs-products-clear'
		});
		initModernPicker({
			select: '#flexmior_cfs_methods',
			list: '#flexmior-cfs-methods-list',
			search: '#flexmior-cfs-methods-search',
			chips: '#flexmior-cfs-methods-chips',
			count: '#flexmior-cfs-methods-count',
			selectAll: '#flexmior-cfs-methods-select-all',
			clear: '#flexmior-cfs-methods-clear'
		});
		updateRulePreview();
	});
	</script>
	<?php
