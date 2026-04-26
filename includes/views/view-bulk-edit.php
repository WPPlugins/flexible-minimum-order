<?php
/**
 * View: bulk_edit_page_html
 *
 * Rendered inside Flexmior_Settings_Page::bulk_edit_page_html().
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
	echo '<div class="wrap"><div class="notice notice-error"><p>' . esc_html__( 'WooCommerce is required for Bulk Edit Products.', 'flexible-minimum-order' ) . '</p></div></div>';
	return;
}

	$categories    = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	);
	$nonce    = wp_create_nonce( 'flexmior_bulk_edit' );
	$all_cats = is_wp_error( $categories ) ? array() : array_map(
		function ( $c ) {
			return array(
				'id'   => (int) $c->term_id,
				'name' => $c->name,
			);
		},
		$categories
	);
	?>
	<div class="wrap fmo-admin">
		<div class="fmo-header">
			<h1 class="fmo-title"><?php esc_html_e( 'Bulk Edit Products', 'flexible-minimum-order' ); ?></h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Easily change prices, stock, and apply bulk promotions. Search and filter by category. For variable products, bulk actions apply to all variations; the table shows min–max price ranges; use bulk actions or the product editor to change prices and stock per variation.', 'flexible-minimum-order' ); ?></p>
		</div>
		
		<div class="fmo-settings-container">
			<div class="fmo-card" style="margin-bottom: 20px;">
				<div class="flexmior-bulk-edit-filters" style="display: flex; flex-wrap: wrap; gap: 15px; align-items: flex-end; margin-bottom: 20px;">
					<div>
						<label style="display: block; margin-bottom: 5px; font-weight: 500;"><?php esc_html_e( 'Search product', 'flexible-minimum-order' ); ?></label>
						<input type="text" id="flexmior-bulk-search" placeholder="<?php esc_attr_e( 'Product name, SKU...', 'flexible-minimum-order' ); ?>" style="width: 220px; padding: 8px 12px; border: 1px solid #8c8f94; border-radius: 4px;">
					</div>
					<div>
						<label style="display: block; margin-bottom: 5px; font-weight: 500;"><?php esc_html_e( 'Category', 'flexible-minimum-order' ); ?></label>
						<select id="flexmior-bulk-category" style="width: 200px; padding: 8px 12px; border: 1px solid #8c8f94; border-radius: 4px;">
							<option value=""><?php esc_html_e( 'All categories', 'flexible-minimum-order' ); ?></option>
							<?php
							if ( ! is_wp_error( $categories ) ) {
								foreach ( $categories as $cat ) {
									echo '<option value="' . esc_attr( $cat->term_id ) . '">' . esc_html( $cat->name ) . '</option>';
								}
							}
							?>
						</select>
					</div>
					<div>
						<label style="display: block; margin-bottom: 5px; font-weight: 500;"><?php esc_html_e( 'Products per page', 'flexible-minimum-order' ); ?></label>
						<select id="flexmior-bulk-per-page" style="width: 120px; padding: 8px 12px; border: 1px solid #8c8f94; border-radius: 4px;">
							<option value="10">10</option>
							<option value="20" selected>20</option>
							<option value="50">50</option>
							<option value="100">100</option>
						</select>
					</div>
					<div>
						<button type="button" id="flexmior-bulk-apply-filters" class="button button-primary"><?php esc_html_e( 'Apply', 'flexible-minimum-order' ); ?></button>
						<button type="button" id="flexmior-bulk-reset-filters" class="button"><?php esc_html_e( 'Reset', 'flexible-minimum-order' ); ?></button>
					</div>
				</div>
				
				<div class="flexmior-bulk-actions-bar" style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-bottom: 15px; padding: 12px; background: #f0f0f1; border-radius: 4px;">
					<strong style="margin-right: 10px;"><?php esc_html_e( 'Bulk actions:', 'flexible-minimum-order' ); ?></strong>
					<select id="flexmior-bulk-action-type" style="padding: 6px 10px;">
						<option value=""><?php esc_html_e( '— Select action —', 'flexible-minimum-order' ); ?></option>
						<option value="set_price"><?php esc_html_e( 'Set price', 'flexible-minimum-order' ); ?></option>
						<option value="increase_price"><?php esc_html_e( 'Increase price by %', 'flexible-minimum-order' ); ?></option>
						<option value="decrease_price"><?php esc_html_e( 'Decrease price by %', 'flexible-minimum-order' ); ?></option>
						<option value="set_stock"><?php esc_html_e( 'Set stock', 'flexible-minimum-order' ); ?></option>
						<option value="add_sale"><?php esc_html_e( 'Add sale (set sale price)', 'flexible-minimum-order' ); ?></option>
						<option value="remove_sale"><?php esc_html_e( 'Remove sale', 'flexible-minimum-order' ); ?></option>
						<option value="sale_percent"><?php esc_html_e( 'Sale: X% off', 'flexible-minimum-order' ); ?></option>
						<option value="restore_bulk_discount"><?php esc_html_e( 'Restore saved prices (undo bulk discount)', 'flexible-minimum-order' ); ?></option>
					</select>
					<input type="text" id="flexmior-bulk-action-value" placeholder="<?php esc_attr_e( 'Value', 'flexible-minimum-order' ); ?>" style="width: 100px; padding: 6px 10px; display: none;">
					<button type="button" id="flexmior-bulk-apply-action" class="button button-primary" disabled><?php esc_html_e( 'Apply to selected', 'flexible-minimum-order' ); ?></button>
				</div>
				
				<div class="fmo-card" style="margin-bottom: 20px; padding: 16px; border: 1px solid #c3d9ed; border-radius: 6px; background: #f6fafe;">
					<h3 style="margin: 0 0 8px 0; font-size: 14px;"><?php esc_html_e( 'Mass discount with restore', 'flexible-minimum-order' ); ?></h3>
					<p style="margin: 0 0 12px 0; font-size: 13px; color: #50575e;">
						<?php esc_html_e( 'When you apply a mass discount (decrease price %, sale % off, or add sale price), the original regular and sale prices are saved automatically. You can restore them later for the selected products.', 'flexible-minimum-order' ); ?>
					</p>
					<div style="display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end;">
						<div>
							<label style="display: block; margin-bottom: 5px; font-weight: 500;"><?php esc_html_e( 'Discount % (sale from regular)', 'flexible-minimum-order' ); ?></label>
							<input type="number" id="flexmior-bulk-mass-discount-pct" min="0" max="100" step="0.01" placeholder="<?php esc_attr_e( 'e.g. 15', 'flexible-minimum-order' ); ?>" style="width: 120px; padding: 8px 12px; border: 1px solid #8c8f94; border-radius: 4px;">
						</div>
						<button type="button" id="flexmior-bulk-apply-mass-discount" class="button button-primary" disabled><?php esc_html_e( 'Apply discount to selected', 'flexible-minimum-order' ); ?></button>
						<button type="button" id="flexmior-bulk-restore-prices" class="button" disabled><?php esc_html_e( 'Remove discount & restore saved prices', 'flexible-minimum-order' ); ?></button>
					</div>
				</div>
				
				<style>
				.flexmior-bulk-editable { cursor: pointer; padding: 4px 8px !important; min-height: 28px; }
				.flexmior-bulk-editable:hover { background: #f0f6fc !important; outline: 1px solid #2271b1; }
				.flexmior-bulk-editing { padding: 2px !important; }
				.flexmior-bulk-editing input, .flexmior-bulk-editing select { width: 100%; min-width: 60px; padding: 4px 6px; }
				.flexmior-bulk-editing select[multiple] { min-height: 80px; }
				</style>
				<div id="flexmior-bulk-table-wrap" style="overflow-x: auto;">
					<table class="wp-list-table widefat fixed striped" id="flexmior-bulk-products-table">
						<thead>
							<tr>
								<th class="check-column"><input type="checkbox" id="flexmior-bulk-select-all"></th>
								<th><?php esc_html_e( 'Image', 'flexible-minimum-order' ); ?></th>
								<th><?php esc_html_e( 'ID', 'flexible-minimum-order' ); ?></th>
								<th><?php esc_html_e( 'Product', 'flexible-minimum-order' ); ?></th>
								<th><?php esc_html_e( 'SKU', 'flexible-minimum-order' ); ?></th>
								<th><?php esc_html_e( 'Price', 'flexible-minimum-order' ); ?></th>
								<th><?php esc_html_e( 'Sale price', 'flexible-minimum-order' ); ?></th>
								<th><?php esc_html_e( 'Stock', 'flexible-minimum-order' ); ?></th>
								<th><?php esc_html_e( 'Category', 'flexible-minimum-order' ); ?></th>
							</tr>
						</thead>
						<tbody id="flexmior-bulk-products-tbody">
							<tr><td colspan="9" style="text-align: center; padding: 30px;"><?php esc_html_e( 'Loading...', 'flexible-minimum-order' ); ?></td></tr>
						</tbody>
					</table>
				</div>
				
				<div class="flexmior-bulk-pagination" style="margin-top: 15px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
					<span id="flexmior-bulk-pagination-info"></span>
					<div id="flexmior-bulk-pagination-buttons"></div>
				</div>
			</div>
		</div>
	</div>
	
	<script>
	jQuery(document).ready(function($) {
		var currentPage = 1;
		var perPage = 20;
		// wp_json_encode outputs a valid JS array literal — no JSON.parse / esc_js (which breaks apostrophes, &, etc.).
		var allCategories = <?php echo wp_json_encode( $all_cats ); ?>;
		var nonce         = <?php echo wp_json_encode( $nonce ); ?>;
		var flexmiorBulkBackupTitle = <?php echo wp_json_encode( __( 'Saved prices before bulk discount — use restore to undo', 'flexible-minimum-order' ) ); ?>;
		var flexmiorBulkBackupLabel = <?php echo wp_json_encode( __( 'Saved', 'flexible-minimum-order' ) ); ?>;
		var flexmiorBulkVarLabel = <?php echo wp_json_encode( __( 'Variations', 'flexible-minimum-order' ) ); ?>;
		
		function loadProducts() {
			var search = $('#flexmior-bulk-search').val();
			var category = $('#flexmior-bulk-category').val();
			perPage = parseInt($('#flexmior-bulk-per-page').val(), 10) || 20;
			$('#flexmior-bulk-products-tbody').html('<tr><td colspan="9" style="text-align: center; padding: 30px;"><?php echo esc_js( __( 'Loading...', 'flexible-minimum-order' ) ); ?></td></tr>');
			
			$.post(ajaxurl, {
				action: 'flexmior_bulk_edit_get_products',
				nonce: nonce,
				page: currentPage,
				per_page: perPage,
				search: search,
				category: category
			}, function(res) {
				if (!res.success) {
					$('#flexmior-bulk-products-tbody').html('<tr><td colspan="9" style="text-align: center; padding: 30px; color: #d63638;">' + (res.data && res.data.message ? res.data.message : '<?php echo esc_js( __( 'Error loading products.', 'flexible-minimum-order' ) ); ?>') + '</td></tr>');
					return;
				}
				var d = res.data;
				var html = '';
				if (d.products && d.products.length) {
					d.products.forEach(function(p) {
						var isVar = p.is_variable === true || p.is_variable === 1;
						var salePrice = p.sale_price ? p.sale_price : '—';
						var saleRaw = p.sale_price_raw !== undefined && p.sale_price_raw !== '' ? p.sale_price_raw : '';
						var stock = p.manage_stock ? (p.stock_quantity !== null && p.stock_quantity !== '' ? p.stock_quantity : '—') : (p.stock_status || '—');
						var stockRaw = p.manage_stock && p.stock_quantity !== null && p.stock_quantity !== '' ? p.stock_quantity : '';
						var priceRaw = p.price_raw !== undefined && p.price_raw !== '' ? p.price_raw : '';
						var catIds = (p.category_ids || []).join(',');
						var imgHtml = (p.image_url) ? '<img src="' + p.image_url + '" alt="" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px; vertical-align: middle;">' : '<span style="display:inline-block;width:40px;height:40px;background:#f0f0f1;border-radius:4px;vertical-align:middle;line-height:40px;text-align:center;font-size:10px;color:#8c8f94;">—</span>';
						html += '<tr data-id="' + p.id + '"' + (isVar ? ' data-variable="1"' : '') + '>';
						html += '<th class="check-column"><input type="checkbox" class="flexmior-bulk-row-check" value="' + p.id + '"></th>';
						html += '<td>' + imgHtml + '</td>';
						html += '<td>' + p.id + '</td>';
						var varBadge = isVar ? ' <span class="flexmior-var-badge" style="display:inline-block;font-size:10px;background:#f0f0f1;color:#50575e;padding:2px 6px;border-radius:3px;vertical-align:middle;">' + flexmiorBulkVarLabel + ' (' + (p.variation_count || 0) + ')</span>' : '';
						var backupBadge = p.has_backup ? ' <span class="flexmior-backup-badge" title="' + String(flexmiorBulkBackupTitle).replace(/"/g, '&quot;') + '" style="display:inline-block;font-size:10px;background:#e3f2fd;color:#1565c0;padding:2px 6px;border-radius:3px;vertical-align:middle;">' + flexmiorBulkBackupLabel + '</span>' : '';
						html += '<td><a href="' + p.edit_link + '" target="_blank">' + (p.name || '') + '</a>' + varBadge + backupBadge + '</td>';
						html += '<td>' + (p.sku || '—') + '</td>';
						if (isVar) {
							html += '<td class="flexmior-bulk-var-readonly" style="color:#50575e;">' + (p.price || '—') + '</td>';
							html += '<td class="flexmior-bulk-var-readonly" style="color:#50575e;">' + salePrice + '</td>';
							html += '<td class="flexmior-bulk-var-readonly" style="color:#50575e;" title="<?php echo esc_attr__( 'Stock is per variation — use bulk actions', 'flexible-minimum-order' ); ?>">' + flexmiorBulkVarLabel + ' (' + (p.variation_count || 0) + ')</td>';
						} else {
							html += '<td class="flexmior-bulk-editable" data-field="price" data-value="' + priceRaw + '" data-id="' + p.id + '">' + (p.price || '—') + '</td>';
							html += '<td class="flexmior-bulk-editable" data-field="sale_price" data-value="' + saleRaw + '" data-id="' + p.id + '">' + salePrice + '</td>';
							html += '<td class="flexmior-bulk-editable" data-field="stock" data-value="' + stockRaw + '" data-id="' + p.id + '">' + stock + '</td>';
						}
						html += '<td class="flexmior-bulk-editable" data-field="categories" data-value="' + catIds + '" data-id="' + p.id + '">' + (p.categories || '—') + '</td>';
						html += '</tr>';
					});
				} else {
					html = '<tr><td colspan="9" style="text-align: center; padding: 30px;"><?php echo esc_js( __( 'No products found.', 'flexible-minimum-order' ) ); ?></td></tr>';
				}
				$('#flexmior-bulk-products-tbody').html(html);
				
				if (d.total_pages) {
					$('#flexmior-bulk-pagination-info').text('<?php echo esc_js( __( 'Page', 'flexible-minimum-order' ) ); ?> ' + d.page + ' <?php echo esc_js( __( 'of', 'flexible-minimum-order' ) ); ?> ' + d.total_pages + ' (' + d.total + ' <?php echo esc_js( __( 'products', 'flexible-minimum-order' ) ); ?>)');
					var btns = '';
					if (d.page > 1) btns += '<button type="button" class="button flexmior-bulk-pag" data-page="' + (d.page - 1) + '">&laquo; <?php echo esc_js( __( 'Previous', 'flexible-minimum-order' ) ); ?></button> ';
					btns += '<button type="button" class="button flexmior-bulk-pag" data-page="' + d.page + '" disabled>' + d.page + '</button> ';
					if (d.page < d.total_pages) btns += '<button type="button" class="button flexmior-bulk-pag" data-page="' + (d.page + 1) + '"><?php echo esc_js( __( 'Next', 'flexible-minimum-order' ) ); ?> &raquo;</button>';
					$('#flexmior-bulk-pagination-buttons').html(btns);
				} else {
					$('#flexmior-bulk-pagination-info').text('');
					$('#flexmior-bulk-pagination-buttons').html('');
				}
				
				updateApplyButton();
			}).fail(function() {
				$('#flexmior-bulk-products-tbody').html('<tr><td colspan="9" style="text-align: center; padding: 30px; color: #d63638;"><?php echo esc_js( __( 'Error loading products.', 'flexible-minimum-order' ) ); ?></td></tr>');
			});
		}
		
		function saveInlineEdit($cell, productId, field, value) {
			var displayBefore = $cell.data('display-before') || '';
			$cell.addClass('flexmior-loading').html('<span style="color:#646970;"><?php echo esc_js( __( 'Saving...', 'flexible-minimum-order' ) ); ?></span>');
			var payload = { action: 'flexmior_bulk_edit_save_single', nonce: nonce, product_id: productId, field: field, value: value };
			$.post(ajaxurl, payload, function(res) {
				$cell.removeClass('flexmior-bulk-editing flexmior-loading');
				if (res.success && res.data && res.data.display !== undefined) {
					var newVal = (Array.isArray(value) ? value.join(',') : value).toString();
					$cell.attr('data-value', newVal).data('display-before', res.data.display).html(res.data.display).addClass('flexmior-bulk-editable');
				} else {
					$cell.attr('data-value', $cell.data('value')).html(res.data && res.data.message ? res.data.message : displayBefore || '—').addClass('flexmior-bulk-editable');
				}
			}).fail(function() {
				$cell.removeClass('flexmior-bulk-editing flexmior-loading').html(displayBefore || '<?php echo esc_js( __( 'Error', 'flexible-minimum-order' ) ); ?>').addClass('flexmior-bulk-editable');
			});
		}
		
		$(document).on('click', '.flexmior-bulk-editable', function() {
			var $cell = $(this);
			if ($cell.hasClass('flexmior-bulk-editing')) return;
			var field = $cell.data('field');
			var val = $cell.data('value') || '';
			var pid = $cell.data('id');
			var displayBefore = $cell.html();
			$cell.data('display-before', displayBefore).removeClass('flexmior-bulk-editable').addClass('flexmior-bulk-editing');
			var $input;
			if (field === 'categories') {
				var sel = $('<select multiple style="min-width:140px;min-height:90px;">');
				allCategories.forEach(function(c) {
					var selected = (val + '').split(',').filter(Boolean).indexOf('' + c.id) >= 0;
					sel.append($('<option>').val(c.id).text(c.name).prop('selected', selected));
				});
				$input = sel;
			} else {
				$input = $('<input type="' + (field === 'stock' ? 'number' : 'text') + '">').val(val).attr('placeholder', field === 'stock' ? '0' : '');
			}
			$cell.empty().append($input);
			$input.focus();
			$input.on('blur', function() {
				var newVal = field === 'categories' ? ($input.val() || []) : $input.val();
				if (field === 'categories' && !Array.isArray(newVal)) newVal = newVal ? [].concat(newVal) : [];
				saveInlineEdit($cell, pid, field, newVal);
			});
			$input.on('keydown', function(e) {
				if (e.which === 13) { e.preventDefault(); $input.blur(); }
				if (e.which === 27) {
					e.preventDefault();
					$cell.removeClass('flexmior-bulk-editing').html(displayBefore).addClass('flexmior-bulk-editable');
					$input.off();
				}
			});
		});
		
		function getSelectedIds() {
			return $('.flexmior-bulk-row-check:checked').map(function() { return $(this).val(); }).get();
		}
		
		function updateApplyButton() {
			var ids = getSelectedIds();
			$('#flexmior-bulk-apply-action').prop('disabled', ids.length === 0 || !$('#flexmior-bulk-action-type').val());
			$('#flexmior-bulk-apply-mass-discount').prop('disabled', ids.length === 0);
			$('#flexmior-bulk-restore-prices').prop('disabled', ids.length === 0);
		}
		
		$('#flexmior-bulk-select-all').on('change', function() {
			$('.flexmior-bulk-row-check').prop('checked', $(this).is(':checked'));
			updateApplyButton();
		});
		
		$(document).on('change', '.flexmior-bulk-row-check', updateApplyButton);
		
		$('#flexmior-bulk-action-type').on('change', function() {
			var v = $(this).val();
			var show = ['set_price','increase_price','decrease_price','set_stock','add_sale','sale_percent'].indexOf(v) >= 0;
			$('#flexmior-bulk-action-value').toggle(show);
			updateApplyButton();
		});
		
		$('#flexmior-bulk-apply-mass-discount').on('click', function() {
			var pct = parseFloat($('#flexmior-bulk-mass-discount-pct').val());
			var ids = getSelectedIds();
			if (!ids.length) return;
			if (isNaN(pct) || pct <= 0 || pct > 100) {
				alert('<?php echo esc_js( __( 'Enter a discount between 0 and 100%.', 'flexible-minimum-order' ) ); ?>');
				return;
			}
			var $btn = $(this).prop('disabled', true).text('<?php echo esc_js( __( 'Saving...', 'flexible-minimum-order' ) ); ?>');
			$.post(ajaxurl, {
				action: 'flexmior_bulk_edit_save',
				nonce: nonce,
				product_ids: ids,
				action_type: 'sale_percent',
				value: String(pct)
			}, function(res) {
				$btn.prop('disabled', false).text('<?php echo esc_js( __( 'Apply discount to selected', 'flexible-minimum-order' ) ); ?>');
				updateApplyButton();
				if (res.success) {
					loadProducts();
					if (res.data && res.data.message) {
						$('<div class="notice notice-success is-dismissible"><p>' + res.data.message + '</p></div>').insertAfter('.fmo-header').delay(4000).fadeOut();
					}
				} else {
					alert(res.data && res.data.message ? res.data.message : '<?php echo esc_js( __( 'Error saving.', 'flexible-minimum-order' ) ); ?>');
				}
			}).fail(function() {
				$btn.prop('disabled', false).text('<?php echo esc_js( __( 'Apply discount to selected', 'flexible-minimum-order' ) ); ?>');
				updateApplyButton();
				alert('<?php echo esc_js( __( 'Error saving.', 'flexible-minimum-order' ) ); ?>');
			});
		});
		
		$('#flexmior-bulk-restore-prices').on('click', function() {
			var ids = getSelectedIds();
			if (!ids.length) return;
			if (!confirm('<?php echo esc_js( __( 'Restore original regular and sale prices for selected products? Products without a saved backup will be skipped.', 'flexible-minimum-order' ) ); ?>')) {
				return;
			}
			var $btn = $(this).prop('disabled', true).text('<?php echo esc_js( __( 'Restoring...', 'flexible-minimum-order' ) ); ?>');
			$.post(ajaxurl, {
				action: 'flexmior_bulk_edit_save',
				nonce: nonce,
				product_ids: ids,
				action_type: 'restore_bulk_discount',
				value: ''
			}, function(res) {
				$btn.prop('disabled', false).text('<?php echo esc_js( __( 'Remove discount & restore saved prices', 'flexible-minimum-order' ) ); ?>');
				updateApplyButton();
				if (res.success) {
					loadProducts();
					if (res.data && res.data.message) {
						$('<div class="notice notice-success is-dismissible"><p>' + res.data.message + '</p></div>').insertAfter('.fmo-header').delay(4000).fadeOut();
					}
				} else {
					alert(res.data && res.data.message ? res.data.message : '<?php echo esc_js( __( 'Error.', 'flexible-minimum-order' ) ); ?>');
				}
			}).fail(function() {
				$btn.prop('disabled', false).text('<?php echo esc_js( __( 'Remove discount & restore saved prices', 'flexible-minimum-order' ) ); ?>');
				updateApplyButton();
				alert('<?php echo esc_js( __( 'Error.', 'flexible-minimum-order' ) ); ?>');
			});
		});
		
		$('#flexmior-bulk-apply-filters').on('click', function() { currentPage = 1; loadProducts(); });
		$('#flexmior-bulk-per-page').on('change', function() { currentPage = 1; loadProducts(); });
		$('#flexmior-bulk-reset-filters').on('click', function() {
			$('#flexmior-bulk-search').val('');
			$('#flexmior-bulk-category').val('');
			$('#flexmior-bulk-per-page').val('20');
			currentPage = 1;
			loadProducts();
		});
		
		$(document).on('keypress', '#flexmior-bulk-search', function(e) {
			if (e.which === 13) { e.preventDefault(); currentPage = 1; loadProducts(); }
		});
		
		$(document).on('click', '.flexmior-bulk-pag', function() {
			currentPage = parseInt($(this).data('page'), 10);
			loadProducts();
		});
		
		$('#flexmior-bulk-apply-action').on('click', function() {
			var ids = getSelectedIds();
			var actionType = $('#flexmior-bulk-action-type').val();
			var value = $('#flexmior-bulk-action-value').val();
			if (!ids.length || !actionType) return;
			if (['set_price','increase_price','decrease_price','set_stock','add_sale','sale_percent'].indexOf(actionType) >= 0 && !value) {
				alert('<?php echo esc_js( __( 'Please enter a value.', 'flexible-minimum-order' ) ); ?>');
				return;
			}
			$(this).prop('disabled', true).text('<?php echo esc_js( __( 'Saving...', 'flexible-minimum-order' ) ); ?>');
			$.post(ajaxurl, {
				action: 'flexmior_bulk_edit_save',
				nonce: '<?php echo esc_js( $nonce ); ?>',
				product_ids: ids,
				action_type: actionType,
				value: value
			}, function(res) {
				$('#flexmior-bulk-apply-action').prop('disabled', false).text('<?php echo esc_js( __( 'Apply to selected', 'flexible-minimum-order' ) ); ?>');
				if (res.success) {
					loadProducts();
					if (res.data && res.data.message) {
						$('<div class="notice notice-success is-dismissible"><p>' + res.data.message + '</p></div>').insertAfter('.fmo-header').delay(3000).fadeOut();
					}
				} else {
					alert(res.data && res.data.message ? res.data.message : '<?php echo esc_js( __( 'Error saving.', 'flexible-minimum-order' ) ); ?>');
				}
			}).fail(function() {
				$('#flexmior-bulk-apply-action').prop('disabled', false).text('<?php echo esc_js( __( 'Apply to selected', 'flexible-minimum-order' ) ); ?>');
				alert('<?php echo esc_js( __( 'Error saving.', 'flexible-minimum-order' ) ); ?>');
			});
		});
		
		loadProducts();
	});
	</script>
	<?php
