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
	<div class="wrap fmo-admin fmo-bulk">
		<div class="fmo-header">
			<h1 class="fmo-title"><?php esc_html_e( 'Bulk Edit Products', 'flexible-minimum-order' ); ?></h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Change prices, stock, weight and categories without opening each product. Click a cell to edit it. On variable products the bulk actions reach every variation, and the table shows the min–max range.', 'flexible-minimum-order' ); ?></p>
		</div>

		<div class="fmo-settings-container">
			<div class="fmo-bulk-panel">

				<div class="flexmior-bulk-edit-filters fmo-bulk-toolbar">
					<div class="fmo-bulk-field fmo-bulk-field--search">
						<label for="flexmior-bulk-search"><?php esc_html_e( 'Search product', 'flexible-minimum-order' ); ?></label>
						<span class="fmo-bulk-search-wrap">
							<span class="fmo-bulk-search-icon" aria-hidden="true"></span>
							<input type="search" id="flexmior-bulk-search" placeholder="<?php esc_attr_e( 'Product name, SKU...', 'flexible-minimum-order' ); ?>">
						</span>
					</div>
					<div class="fmo-bulk-field fmo-bulk-field--w-lg">
						<label for="flexmior-bulk-category"><?php esc_html_e( 'Category', 'flexible-minimum-order' ); ?></label>
						<select id="flexmior-bulk-category">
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
					<div class="fmo-bulk-field fmo-bulk-field--w-md">
						<label for="flexmior-bulk-promotion-filter"><?php esc_html_e( 'Promotion', 'flexible-minimum-order' ); ?></label>
						<select id="flexmior-bulk-promotion-filter">
							<option value=""><?php esc_html_e( 'All products', 'flexible-minimum-order' ); ?></option>
							<option value="active"><?php esc_html_e( 'With active promotion', 'flexible-minimum-order' ); ?></option>
							<option value="none"><?php esc_html_e( 'Without promotion', 'flexible-minimum-order' ); ?></option>
						</select>
					</div>
					<div class="fmo-bulk-field fmo-bulk-field--w-sm">
						<label for="flexmior-bulk-per-page"><?php esc_html_e( 'Per page', 'flexible-minimum-order' ); ?></label>
						<select id="flexmior-bulk-per-page">
							<option value="10">10</option>
							<option value="20" selected>20</option>
							<option value="50">50</option>
							<option value="100">100</option>
						</select>
					</div>
					<div class="fmo-bulk-toolbar-actions">
						<button type="button" id="flexmior-bulk-apply-filters" class="button button-primary"><?php esc_html_e( 'Apply', 'flexible-minimum-order' ); ?></button>
						<button type="button" id="flexmior-bulk-reset-filters" class="button"><?php esc_html_e( 'Reset', 'flexible-minimum-order' ); ?></button>
					</div>
				</div>

				<div class="flexmior-bulk-actions-bar fmo-bulk-actions">
					<div class="fmo-bulk-actions-left">
						<span class="fmo-bulk-actions-label"><?php esc_html_e( 'Bulk actions:', 'flexible-minimum-order' ); ?></span>
						<select id="flexmior-bulk-action-type" aria-label="<?php esc_attr_e( 'Bulk action', 'flexible-minimum-order' ); ?>">
							<option value=""><?php esc_html_e( '— Select action —', 'flexible-minimum-order' ); ?></option>
							<option value="set_price"><?php esc_html_e( 'Set regular price', 'flexible-minimum-order' ); ?></option>
							<option value="increase_price"><?php esc_html_e( 'Increase regular price by %', 'flexible-minimum-order' ); ?></option>
							<option value="decrease_price"><?php esc_html_e( 'Decrease regular price by %', 'flexible-minimum-order' ); ?></option>
							<option value="set_stock"><?php esc_html_e( 'Set stock', 'flexible-minimum-order' ); ?></option>
							<option value="set_weight"><?php esc_html_e( 'Set weight', 'flexible-minimum-order' ); ?></option>
							<option value="set_length"><?php esc_html_e( 'Set length', 'flexible-minimum-order' ); ?></option>
							<option value="set_width"><?php esc_html_e( 'Set width', 'flexible-minimum-order' ); ?></option>
							<option value="set_height"><?php esc_html_e( 'Set height', 'flexible-minimum-order' ); ?></option>
						</select>
						<input type="text" id="flexmior-bulk-action-value" placeholder="<?php esc_attr_e( 'Value', 'flexible-minimum-order' ); ?>" aria-label="<?php esc_attr_e( 'Value', 'flexible-minimum-order' ); ?>" style="display: none;">
						<button type="button" id="flexmior-bulk-apply-action" class="button button-primary" disabled><?php esc_html_e( 'Apply to selected', 'flexible-minimum-order' ); ?></button>
						<span id="flexmior-bulk-selected-count" class="fmo-bulk-selected-count"></span>
					</div>

					<div class="fmo-bulk-columns">
						<button type="button" id="flexmior-bulk-columns-toggle" class="button" aria-expanded="false" aria-controls="flexmior-bulk-columns-menu">
							<?php esc_html_e( 'Columns', 'flexible-minimum-order' ); ?>
							<span class="fmo-bulk-caret" aria-hidden="true"></span>
						</button>
						<div id="flexmior-bulk-columns-menu" class="fmo-bulk-columns-menu" hidden>
							<p class="fmo-bulk-columns-title"><?php esc_html_e( 'Show columns', 'flexible-minimum-order' ); ?></p>
							<?php
							$fmo_bulk_columns = array(
								'image'      => __( 'Image', 'flexible-minimum-order' ),
								'id'         => __( 'ID', 'flexible-minimum-order' ),
								'slug'       => __( 'Slug', 'flexible-minimum-order' ),
								'sku'        => __( 'SKU', 'flexible-minimum-order' ),
								'price'      => __( 'Price', 'flexible-minimum-order' ),
								'sale_price' => __( 'Sale price', 'flexible-minimum-order' ),
								'stock'      => __( 'Stock', 'flexible-minimum-order' ),
								'weight'     => __( 'Weight', 'flexible-minimum-order' ),
								'length'     => __( 'Length', 'flexible-minimum-order' ),
								'width'      => __( 'Width', 'flexible-minimum-order' ),
								'height'     => __( 'Height', 'flexible-minimum-order' ),
								'categories' => __( 'Category', 'flexible-minimum-order' ),
							);
							foreach ( $fmo_bulk_columns as $fmo_col_key => $fmo_col_label ) :
								?>
								<label class="fmo-bulk-columns-item">
									<input type="checkbox" class="flexmior-bulk-col-toggle" value="<?php echo esc_attr( $fmo_col_key ); ?>" checked>
									<span><?php echo esc_html( $fmo_col_label ); ?></span>
								</label>
							<?php endforeach; ?>
							<p class="fmo-bulk-columns-note"><?php esc_html_e( 'The product name always stays visible.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>
				</div>

				<p class="fmo-bulk-hint">
					<span><?php esc_html_e( 'These change the catalogue price permanently — no sale badge.', 'flexible-minimum-order' ); ?></span>
					<?php if ( get_option( 'flexmior_feature_mass_discount_enabled', 0 ) ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=flexible-minimum-order-mass-discount' ) ); ?>"><?php esc_html_e( 'Running a promotion? Use Mass Discount →', 'flexible-minimum-order' ); ?></a>
					<?php else : ?>
						<span><?php esc_html_e( 'For promotions with a sale badge and dates, enable the Mass Discount feature.', 'flexible-minimum-order' ); ?></span>
					<?php endif; ?>
				</p>

				<div id="flexmior-bulk-table-wrap" class="fmo-bulk-table-wrap">
					<table class="fmo-bulk-table" id="flexmior-bulk-products-table">
						<thead>
							<tr>
								<th class="check-column"><input type="checkbox" id="flexmior-bulk-select-all" aria-label="<?php esc_attr_e( 'Select all', 'flexible-minimum-order' ); ?>"></th>
								<th data-col="image" class="fmo-bulk-col-img"><span class="screen-reader-text"><?php esc_html_e( 'Image', 'flexible-minimum-order' ); ?></span></th>
								<th data-col="id" class="fmo-bulk-col-id"><?php esc_html_e( 'ID', 'flexible-minimum-order' ); ?></th>
								<th data-col="name"><?php esc_html_e( 'Name', 'flexible-minimum-order' ); ?></th>
								<th data-col="slug"><?php esc_html_e( 'Slug', 'flexible-minimum-order' ); ?></th>
								<th data-col="sku"><?php esc_html_e( 'SKU', 'flexible-minimum-order' ); ?></th>
								<th data-col="price" class="fmo-bulk-col-num"><?php esc_html_e( 'Price', 'flexible-minimum-order' ); ?></th>
								<th data-col="sale_price" class="fmo-bulk-col-num"><?php esc_html_e( 'Sale price', 'flexible-minimum-order' ); ?></th>
								<th data-col="stock" class="fmo-bulk-col-stock"><?php esc_html_e( 'Stock', 'flexible-minimum-order' ); ?></th>
								<th data-col="weight" class="fmo-bulk-col-num"><?php esc_html_e( 'Weight', 'flexible-minimum-order' ); ?></th>
								<th data-col="length" class="fmo-bulk-col-num"><?php esc_html_e( 'Length', 'flexible-minimum-order' ); ?></th>
								<th data-col="width" class="fmo-bulk-col-num"><?php esc_html_e( 'Width', 'flexible-minimum-order' ); ?></th>
								<th data-col="height" class="fmo-bulk-col-num"><?php esc_html_e( 'Height', 'flexible-minimum-order' ); ?></th>
								<th data-col="categories"><?php esc_html_e( 'Category', 'flexible-minimum-order' ); ?></th>
							</tr>
						</thead>
						<tbody id="flexmior-bulk-products-tbody">
							<tr><td colspan="14" class="fmo-bulk-loading"><?php esc_html_e( 'Loading...', 'flexible-minimum-order' ); ?></td></tr>
						</tbody>
					</table>
				</div>

				<div class="flexmior-bulk-pagination fmo-bulk-pagination">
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
			var promotionFilter = $('#flexmior-bulk-promotion-filter').val();
			perPage = parseInt($('#flexmior-bulk-per-page').val(), 10) || 20;
			$('#flexmior-bulk-products-tbody').html('<tr><td colspan="14" class="fmo-bulk-loading"><?php echo esc_js( __( 'Loading...', 'flexible-minimum-order' ) ); ?></td></tr>');

			$.post(ajaxurl, {
				action: 'flexmior_bulk_edit_get_products',
				nonce: nonce,
				page: currentPage,
				per_page: perPage,
				search: search,
				category: category,
				promotion_filter: promotionFilter
			}, function(res) {
				if (!res.success) {
					$('#flexmior-bulk-products-tbody').html('<tr><td colspan="14" class="fmo-bulk-empty fmo-bulk-error">' + (res.data && res.data.message ? res.data.message : '<?php echo esc_js( __( 'Error loading products.', 'flexible-minimum-order' ) ); ?>') + '</td></tr>');
					return;
				}
				var d = res.data;
				var html = '';
				if (d.products && d.products.length) {
					d.products.forEach(function(p) {
						var isVar     = p.is_variable === true || p.is_variable === 1;
						var salePrice = p.sale_price ? p.sale_price : '—';
						var saleRaw   = p.sale_price_raw !== undefined && p.sale_price_raw !== '' ? p.sale_price_raw : '';
						var stock     = p.manage_stock ? (p.stock_quantity !== null && p.stock_quantity !== '' ? p.stock_quantity : '—') : (p.stock_status || '—');
						var stockRaw  = p.manage_stock && p.stock_quantity !== null && p.stock_quantity !== '' ? p.stock_quantity : '';
						var priceRaw  = p.price_raw !== undefined && p.price_raw !== '' ? p.price_raw : '';
						var catIds    = (p.category_ids || []).join(',');
						var shipCols  = ['weight', 'length', 'width', 'height'];
						var imgHtml   = (p.image_url) ? '<img class="fmo-bulk-thumb" src="' + p.image_url + '" alt="">' : '<span class="fmo-bulk-thumb fmo-bulk-thumb--empty">—</span>';

						var varBadge    = isVar ? ' <span class="flexmior-var-badge">' + flexmiorBulkVarLabel + ' (' + (p.variation_count || 0) + ')</span>' : '';
						var backupBadge = p.has_backup ? ' <span class="flexmior-backup-badge" title="' + String(flexmiorBulkBackupTitle).replace(/"/g, '&quot;') + '">' + flexmiorBulkBackupLabel + '</span>' : '';

						/* Safe HTML-escaped versions */
						var safeName     = $('<div>').text(p.name || '').html();
						var safeSlug     = $('<div>').text(p.slug || '').html();
						var safeNameAttr = (p.name || '').replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');

						html += '<tr data-id="' + p.id + '"' + (isVar ? ' data-variable="1"' : '') + '>';
						html += '<th class="check-column"><input type="checkbox" class="flexmior-bulk-row-check" value="' + p.id + '"></th>';
						html += '<td data-col="image" class="fmo-bulk-col-img">' + imgHtml + '</td>';
						html += '<td data-col="id" class="fmo-bulk-col-id">' + p.id + '</td>';

						/* Name column — inline editable; stores edit_link for post-save link reconstruction */
						html += '<td data-col="name" class="flexmior-bulk-editable" data-field="name" data-value="' + safeNameAttr + '" data-id="' + p.id + '" data-edit-link="' + p.edit_link + '">'
							+ '<a href="' + p.edit_link + '" target="_blank">' + safeName + '</a>'
							+ varBadge + backupBadge
							+ '</td>';

						/* Slug column — inline editable */
						html += '<td data-col="slug" class="flexmior-bulk-editable" data-field="slug" data-value="' + safeSlug + '" data-id="' + p.id + '">' + (safeSlug || '—') + '</td>';

						html += '<td data-col="sku" class="flexmior-bulk-editable" data-field="sku" data-value="' + (p.sku || '') + '" data-id="' + p.id + '">' + (p.sku || '—') + '</td>';
						if (isVar) {
							html += '<td data-col="price" class="flexmior-bulk-var-readonly fmo-bulk-col-num">' + (p.price || '—') + '</td>';
							html += '<td data-col="sale_price" class="flexmior-bulk-var-readonly fmo-bulk-col-num">' + salePrice + '</td>';
							html += '<td data-col="stock" class="flexmior-bulk-var-readonly fmo-bulk-col-stock" title="<?php echo esc_attr__( 'Stock is per variation — use bulk actions', 'flexible-minimum-order' ); ?>">' + flexmiorBulkVarLabel + ' (' + (p.variation_count || 0) + ')</td>';
						} else {
							html += '<td data-col="price" class="flexmior-bulk-editable fmo-bulk-col-num" data-field="price" data-value="' + priceRaw + '" data-id="' + p.id + '">' + (p.price || '—') + '</td>';
							html += '<td data-col="sale_price" class="flexmior-bulk-editable fmo-bulk-col-num" data-field="sale_price" data-value="' + saleRaw + '" data-id="' + p.id + '">' + salePrice + '</td>';
							html += '<td data-col="stock" class="flexmior-bulk-editable fmo-bulk-col-stock" data-field="stock" data-value="' + stockRaw + '" data-id="' + p.id + '">' + stock + '</td>';
						}
						/* Weight and dimensions are parent-level fields even on variable
						 * products: variations that set their own keep them, the rest
						 * inherit these values. */
						shipCols.forEach(function(field) {
							var raw  = (p[field + '_raw'] !== undefined && p[field + '_raw'] !== '') ? p[field + '_raw'] : '';
							var disp = p[field] ? p[field] : '—';
							html += '<td data-col="' + field + '" class="flexmior-bulk-editable fmo-bulk-col-num" data-field="' + field + '" data-value="' + raw + '" data-id="' + p.id + '">' + disp + '</td>';
						});
						html += '<td data-col="categories" class="flexmior-bulk-editable" data-field="categories" data-value="' + catIds + '" data-id="' + p.id + '">' + (p.categories || '—') + '</td>';
						html += '</tr>';
					});
				} else {
					html = '<tr><td colspan="14" class="fmo-bulk-empty"><?php echo esc_js( __( 'No products found.', 'flexible-minimum-order' ) ); ?></td></tr>';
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
				
				applyColumnVisibility();
				updateApplyButton();
			}).fail(function() {
				$('#flexmior-bulk-products-tbody').html('<tr><td colspan="14" class="fmo-bulk-empty fmo-bulk-error"><?php echo esc_js( __( 'Error loading products.', 'flexible-minimum-order' ) ); ?></td></tr>');
			});
		}
		
		function saveInlineEdit($cell, productId, field, value) {
			var displayBefore = $cell.data('display-before') || '';
			$cell.addClass('flexmior-loading').html('<span class="fmo-bulk-saving"><?php echo esc_js( __( 'Saving...', 'flexible-minimum-order' ) ); ?></span>');
			var payload = { action: 'flexmior_bulk_edit_save_single', nonce: nonce, product_id: productId, field: field, value: value };
			$.post(ajaxurl, payload, function(res) {
				$cell.removeClass('flexmior-bulk-editing flexmior-loading');
				if (res.success && res.data && res.data.display !== undefined) {
					/* Prefer the normalised value WooCommerce stored over the typed text. */
					var newVal = (res.data.raw !== undefined && res.data.raw !== null)
						? String(res.data.raw)
						: (Array.isArray(value) ? value.join(',') : value).toString();
					if (field === 'name') {
						/* Reconstruct: link + any badges that were in the cell before editing */
						var editLink  = $cell.data('editLink') || $cell.attr('data-edit-link') || '#';
						var safeTxt   = $('<div>').text(res.data.display).html();
						var $prev     = $('<div>').html(displayBefore);
						var badgesHtml = $prev.find('span').map(function(){ return this.outerHTML; }).get().join('');
						$cell.attr('data-value', res.data.display)
							.attr('data-edit-link', editLink)
							.html('<a href="' + editLink + '" target="_blank">' + safeTxt + '</a>' + badgesHtml)
							.addClass('flexmior-bulk-editable');
					} else {
						$cell.attr('data-value', newVal).data('display-before', res.data.display).html(res.data.display).addClass('flexmior-bulk-editable');
					}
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
				/* Skip save if value is unchanged — prevents accidental saves on blur */
				var newStr = Array.isArray(newVal) ? newVal.sort().join(',') : String(newVal);
				var oldStr = field === 'categories'
					? String(val).split(',').filter(Boolean).sort().join(',')
					: String(val);
				if (newStr === oldStr) {
					$cell.removeClass('flexmior-bulk-editing').html(displayBefore).addClass('flexmior-bulk-editable');
					return;
				}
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
		
		/* ---------------------------------------------------------- Columns */

		var COLS_KEY = 'flexmiorBulkHiddenCols';

		function readHiddenCols() {
			/* Per-browser preference; storage can throw in private windows. */
			try {
				var raw = window.localStorage.getItem(COLS_KEY);
				var arr = raw ? JSON.parse(raw) : [];
				return Array.isArray(arr) ? arr : [];
			} catch (e) {
				return [];
			}
		}

		function writeHiddenCols(cols) {
			try {
				window.localStorage.setItem(COLS_KEY, JSON.stringify(cols));
			} catch (e) {
				/* Preference simply does not persist. */
			}
		}

		function applyColumnVisibility() {
			var hidden = readHiddenCols();
			$('#flexmior-bulk-products-table [data-col]').each(function() {
				var col = $(this).attr('data-col');
				$(this).toggle(hidden.indexOf(col) < 0);
			});
			$('.flexmior-bulk-col-toggle').each(function() {
				$(this).prop('checked', hidden.indexOf($(this).val()) < 0);
			});
			/* The placeholder rows span every column, hidden ones included. */
			$('#flexmior-bulk-products-tbody td[colspan]').attr('colspan', 14);
		}

		$('.flexmior-bulk-col-toggle').on('change', function() {
			var hidden = readHiddenCols();
			var col    = $(this).val();
			var at     = hidden.indexOf(col);
			if ($(this).is(':checked')) {
				if (at >= 0) { hidden.splice(at, 1); }
			} else if (at < 0) {
				hidden.push(col);
			}
			writeHiddenCols(hidden);
			applyColumnVisibility();
		});

		$('#flexmior-bulk-columns-toggle').on('click', function(e) {
			e.stopPropagation();
			var $menu = $('#flexmior-bulk-columns-menu');
			var open  = $menu.is(':visible');
			$menu.prop('hidden', open);
			$(this).attr('aria-expanded', open ? 'false' : 'true');
		});

		$(document).on('click', function(e) {
			if (!$(e.target).closest('.fmo-bulk-columns').length) {
				$('#flexmior-bulk-columns-menu').prop('hidden', true);
				$('#flexmior-bulk-columns-toggle').attr('aria-expanded', 'false');
			}
		});

		$(document).on('keydown', function(e) {
			if (e.key === 'Escape') {
				$('#flexmior-bulk-columns-menu').prop('hidden', true);
				$('#flexmior-bulk-columns-toggle').attr('aria-expanded', 'false');
			}
		});

		applyColumnVisibility();

		function updateApplyButton() {
			var ids   = getSelectedIds();
			var total = $('.flexmior-bulk-row-check').length;
			$('#flexmior-bulk-apply-action').prop('disabled', ids.length === 0 || !$('#flexmior-bulk-action-type').val());
			$('#flexmior-bulk-selected-count').text(
				ids.length ? ids.length + ' <?php echo esc_js( __( 'selected', 'flexible-minimum-order' ) ); ?>' : ''
			);
			$('#flexmior-bulk-select-all')
				.prop('checked', total > 0 && ids.length === total)
				.prop('indeterminate', ids.length > 0 && ids.length < total);
		}
		
		$('#flexmior-bulk-select-all').on('change', function() {
			$('.flexmior-bulk-row-check').prop('checked', $(this).is(':checked'));
			updateApplyButton();
		});
		
		$(document).on('change', '.flexmior-bulk-row-check', updateApplyButton);
		
		$('#flexmior-bulk-action-type').on('change', function() {
			var v = $(this).val();
			var show = ['set_price','increase_price','decrease_price','set_stock','set_weight','set_length','set_width','set_height'].indexOf(v) >= 0;
			$('#flexmior-bulk-action-value').toggle(show);
			updateApplyButton();
		});
		
		$('#flexmior-bulk-apply-filters').on('click', function() { currentPage = 1; loadProducts(); });
		$('#flexmior-bulk-per-page').on('change', function() { currentPage = 1; loadProducts(); });
		$('#flexmior-bulk-reset-filters').on('click', function() {
			$('#flexmior-bulk-search').val('');
			$('#flexmior-bulk-category').val('');
			$('#flexmior-bulk-promotion-filter').val('');
			$('#flexmior-bulk-per-page').val('20');
			currentPage = 1;
			loadProducts();
		});

		$('#flexmior-bulk-promotion-filter').on('change', function() { currentPage = 1; loadProducts(); });
		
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
			if (['set_price','increase_price','decrease_price','set_stock','set_weight','set_length','set_width','set_height'].indexOf(actionType) >= 0 && !value) {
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
