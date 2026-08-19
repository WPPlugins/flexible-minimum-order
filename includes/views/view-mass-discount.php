<?php
/**
 * View: mass_discount_page_html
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
	echo '<div class="wrap"><div class="notice notice-error"><p>'
		. esc_html__( 'WooCommerce is required for Mass Discount.', 'flexible-minimum-order' )
		. '</p></div></div>';
	return;
}

$categories = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => false ) );
$nonce      = wp_create_nonce( 'flexmior_bulk_edit' );
$all_cats   = is_wp_error( $categories ) ? array() : array_map(
	function ( $c ) {
		return array( 'id' => (int) $c->term_id, 'name' => $c->name );
	},
	$categories
);
?>
<style>
/* ── Layout ── */
.fmo-md-grid { display: grid; grid-template-columns: 280px 1fr; gap: 20px; align-items: start; margin-bottom: 20px; }
@media (max-width: 900px) { .fmo-md-grid { grid-template-columns: 1fr; } }

/* ── Promotions panel ── */
.fmo-md-promo-panel { background: #fff; border: 1px solid #e2e4e7; border-radius: 8px; overflow: hidden; }
.fmo-md-promo-panel-head { padding: 14px 16px; border-bottom: 1px solid #e2e4e7; background: #f9f9f9; }
.fmo-md-promo-panel-head h3 { margin: 0; font-size: 13px; font-weight: 600; color: #1d2327; }
.fmo-md-promo-list { padding: 6px 0; max-height: 380px; overflow-y: auto; }

.fmo-md-promo-item {
	display: flex; align-items: center; gap: 10px;
	padding: 10px 16px; cursor: pointer;
	border-left: 3px solid transparent;
	transition: background .12s, border-color .12s;
}
.fmo-md-promo-item:hover { background: #f0f6fc; }
.fmo-md-promo-item.is-active { background: #e8f0fe; border-left-color: #2271b1; }
.fmo-md-promo-item.is-all  { border-bottom: 1px solid #e2e4e7; margin-bottom: 4px; }

.fmo-md-promo-icon {
	flex-shrink: 0; width: 34px; height: 34px; border-radius: 50%;
	background: #f0f0f1; display: flex; align-items: center; justify-content: center;
	font-size: 15px;
}
.fmo-md-promo-icon.has-color { background: #e8f4fd; }

.fmo-md-promo-body { flex: 1; min-width: 0; }
.fmo-md-promo-label { font-size: 13px; font-weight: 500; color: #1d2327; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; }
.fmo-md-promo-meta  { font-size: 11px; color: #646970; margin-top: 1px; }

.fmo-md-pct-badge {
	flex-shrink: 0; font-size: 11px; font-weight: 600;
	background: #2271b1; color: #fff;
	padding: 2px 7px; border-radius: 10px;
}
.fmo-md-pct-badge.is-all { background: #646970; }

.fmo-md-status-badge {
	flex-shrink: 0; font-size: 10px; font-weight: 600;
	padding: 1px 6px; border-radius: 8px; margin-left: 4px;
}
.fmo-md-status-badge.active    { background: #d4edda; color: #155724; }
.fmo-md-status-badge.scheduled { background: #fff3cd; color: #856404; }
.fmo-md-status-badge.expired   { background: #f8d7da; color: #721c24; }

.fmo-md-promo-dates { font-size: 11px; color: #2271b1; margin-top: 2px; }

.fmo-md-empty { padding: 24px 16px; text-align: center; color: #646970; font-size: 13px; }

/* ── Apply panel ── */
.fmo-md-apply-panel { background: #fff; border: 1px solid #e2e4e7; border-radius: 8px; padding: 20px; }
.fmo-md-apply-panel h3 { margin: 0 0 16px; font-size: 13px; font-weight: 600; color: #1d2327; }
.fmo-md-saletools { margin-top: 14px; padding-top: 14px; border-top: 1px solid #e2e4e7; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.fmo-md-saletools-title { font-size: 12px; font-weight: 600; color: #1d2327; margin-right: 4px; }
.fmo-md-saletools input { width: 110px; }
.fmo-md-saletools-hint { flex-basis: 100%; font-size: 11px; color: #646970; }

.fmo-md-context-bar {
	display: flex; align-items: center; gap: 8px;
	background: #e8f0fe; border: 1px solid #b8d0f5; border-radius: 6px;
	padding: 8px 12px; margin-bottom: 14px; font-size: 12px; color: #1a4a8a;
}
.fmo-md-context-bar.hidden { display: none; }

.fmo-md-fields { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; margin-bottom: 16px; }
.fmo-md-field { display: flex; flex-direction: column; gap: 4px; }
.fmo-md-field label { font-size: 12px; font-weight: 500; color: #3c434a; }
.fmo-md-field input[type="text"],
.fmo-md-field input[type="number"] {
	padding: 7px 10px; border: 1px solid #8c8f94; border-radius: 4px; font-size: 13px;
}
.fmo-md-field input[type="text"]:focus,
.fmo-md-field input[type="number"]:focus { border-color: #2271b1; box-shadow: 0 0 0 1px #2271b1; outline: none; }

.fmo-md-sel-info { font-size: 12px; color: #646970; margin-bottom: 12px; }
.fmo-md-sel-info strong { color: #1d2327; }

.fmo-md-replace { display: flex; align-items: flex-start; gap: 8px; margin: 0 0 12px; font-size: 12px; color: #3c434a; }
.fmo-md-replace input { margin-top: 2px; flex-shrink: 0; }
.fmo-md-replace small { display: block; color: #646970; font-size: 11px; line-height: 1.5; margin-top: 2px; }

.fmo-md-actions { display: flex; gap: 8px; flex-wrap: wrap; }
.fmo-md-btn-danger { border-color: #d63638 !important; color: #d63638 !important; }
.fmo-md-btn-danger:hover:not(:disabled) { background: #d63638 !important; color: #fff !important; }
.fmo-md-btn-danger:disabled { border-color: #dcdcde !important; color: #a7aaad !important; background: #f6f7f7 !important; }
.fmo-md-restore-all-hint { margin: 8px 0 0; font-size: 11px; color: #646970; }

/* ── Table section ── */
.fmo-md-table-section { background: #fff; border: 1px solid #e2e4e7; border-radius: 8px; overflow: hidden; }
.fmo-md-filters { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; padding: 16px 16px 0; }
.fmo-md-filter { display: flex; flex-direction: column; gap: 4px; }
.fmo-md-filter label { font-size: 12px; font-weight: 500; color: #3c434a; }
.fmo-md-filter input[type="text"],
.fmo-md-filter select { padding: 7px 10px; border: 1px solid #8c8f94; border-radius: 4px; font-size: 13px; }
.fmo-md-filter-actions { display: flex; gap: 6px; align-items: flex-end; padding-bottom: 0; }

.fmo-md-active-filter-row {
	padding: 8px 16px; background: #f0f6fc;
	border-bottom: 1px solid #e2e4e7;
	font-size: 12px; color: #2271b1; display: flex; align-items: center; gap: 8px;
}
.fmo-md-active-filter-row.hidden { display: none; }
.fmo-md-clear-filter { cursor: pointer; font-weight: 600; color: #d63638; margin-left: auto; }
.fmo-md-clear-filter:hover { text-decoration: underline; }

.fmo-md-table-wrap { overflow-x: auto; padding: 0 0 4px; }
#fmo-md-table { width: 100%; border-collapse: collapse; }
#fmo-md-table th, #fmo-md-table td { padding: 10px 12px; text-align: left; border-bottom: 1px solid #f0f0f1; font-size: 13px; }
#fmo-md-table thead th { background: #f9f9f9; font-weight: 600; color: #3c434a; font-size: 12px; text-transform: uppercase; letter-spacing: .03em; }
#fmo-md-table tbody tr:hover { background: #f8f8f8; }
#fmo-md-table tbody tr:last-child td { border-bottom: none; }

.fmo-md-promo-tag {
	display: inline-block; font-size: 10px; font-weight: 600;
	padding: 2px 6px; border-radius: 3px;
	background: #e8f4fd; color: #1565c0; vertical-align: middle; margin-left: 4px;
}
.fmo-md-pagination { display: flex; justify-content: space-between; align-items: center; padding: 12px 16px; font-size: 13px; color: #646970; flex-wrap: wrap; gap: 8px; }
</style>

<div class="wrap fmo-admin">
	<div class="fmo-header">
		<h1 class="fmo-title"><?php esc_html_e( 'Mass Discount', 'flexible-minimum-order' ); ?></h1>
		<p class="fmo-subtitle"><?php esc_html_e( 'Create named promotions, apply percentage discounts to selected products, and restore original prices at any time. Click a promotion to filter and manage its products.', 'flexible-minimum-order' ); ?></p>
	</div>

	<div class="fmo-settings-container">

		<!-- Top grid: promotions panel + apply form -->
		<div class="fmo-md-grid">

			<!-- LEFT: promotions panel -->
			<div class="fmo-md-promo-panel">
				<div class="fmo-md-promo-panel-head">
					<h3><?php esc_html_e( 'Active Promotions', 'flexible-minimum-order' ); ?></h3>
				</div>
				<div class="fmo-md-promo-list" id="fmo-md-promo-list">
					<div class="fmo-md-empty"><?php esc_html_e( 'Loading…', 'flexible-minimum-order' ); ?></div>
				</div>
			</div>

			<!-- RIGHT: apply form -->
			<div class="fmo-md-apply-panel">
				<h3><?php esc_html_e( 'Apply Discount', 'flexible-minimum-order' ); ?></h3>

				<!-- Context bar: shown when a named promotion is selected -->
				<div class="fmo-md-context-bar hidden" id="fmo-md-context-bar">
					<span>📌</span>
					<span id="fmo-md-context-text"></span>
					<span style="margin-left:auto; cursor:pointer; color:#d63638;" id="fmo-md-context-clear" title="<?php esc_attr_e( 'Clear selection', 'flexible-minimum-order' ); ?>">✕</span>
				</div>

				<input type="hidden" id="fmo-md-promo-id" value="">

				<div class="fmo-md-fields">
					<div class="fmo-md-field">
						<label for="fmo-md-label"><?php esc_html_e( 'Promotion name', 'flexible-minimum-order' ); ?></label>
						<input type="text" id="fmo-md-label" placeholder="<?php esc_attr_e( 'e.g. Summer Sale', 'flexible-minimum-order' ); ?>" style="width: 200px;">
					</div>
					<div class="fmo-md-field">
						<label for="fmo-md-pct"><?php esc_html_e( 'Discount %', 'flexible-minimum-order' ); ?></label>
						<input type="number" id="fmo-md-pct" min="0" max="100" step="0.01" placeholder="15" style="width: 90px;">
					</div>
					<div class="fmo-md-field">
						<label for="fmo-md-date-from"><?php esc_html_e( 'From date', 'flexible-minimum-order' ); ?> <span style="font-weight:400;color:#646970;"><?php esc_html_e( '(optional)', 'flexible-minimum-order' ); ?></span></label>
						<input type="date" id="fmo-md-date-from" style="width: 150px;">
					</div>
					<div class="fmo-md-field">
						<label for="fmo-md-date-to"><?php esc_html_e( 'To date', 'flexible-minimum-order' ); ?> <span style="font-weight:400;color:#646970;"><?php esc_html_e( '(optional)', 'flexible-minimum-order' ); ?></span></label>
						<input type="date" id="fmo-md-date-to" style="width: 150px;">
					</div>
				</div>

				<p class="fmo-md-sel-info" id="fmo-md-sel-info">
					<strong id="fmo-md-sel-count">0</strong> <?php esc_html_e( 'products selected', 'flexible-minimum-order' ); ?>
				</p>

				<label class="fmo-md-replace">
					<input type="checkbox" id="fmo-md-replace-existing">
					<span>
						<?php esc_html_e( 'Replace existing promotions', 'flexible-minimum-order' ); ?>
						<small><?php esc_html_e( 'Off: products already in another promotion are skipped, so a 10% promotion is never quietly overwritten by a later 5% one.', 'flexible-minimum-order' ); ?></small>
					</span>
				</label>

				<div class="fmo-md-actions">
					<button type="button" id="fmo-md-apply" class="button button-primary" disabled>
						<?php esc_html_e( 'Apply discount to selected', 'flexible-minimum-order' ); ?>
					</button>
					<button type="button" id="fmo-md-restore" class="button" disabled>
						<?php esc_html_e( 'Remove discount & restore prices', 'flexible-minimum-order' ); ?>
					</button>
					<button type="button" id="fmo-md-restore-all" class="button fmo-md-btn-danger" disabled>
						<?php esc_html_e( 'Remove whole set', 'flexible-minimum-order' ); ?>
					</button>
				</div>
				<p class="fmo-md-restore-all-hint" id="fmo-md-restore-all-hint"></p>

				<div class="fmo-md-saletools">
					<span class="fmo-md-saletools-title"><?php esc_html_e( 'Sale price tools', 'flexible-minimum-order' ); ?></span>
					<input type="number" id="fmo-md-fixed-sale" min="0" step="0.01" placeholder="<?php esc_attr_e( 'e.g. 9.99', 'flexible-minimum-order' ); ?>">
					<button type="button" id="fmo-md-set-sale" class="button" disabled>
						<?php esc_html_e( 'Set this sale price', 'flexible-minimum-order' ); ?>
					</button>
					<button type="button" id="fmo-md-clear-sale" class="button" disabled>
						<?php esc_html_e( 'Clear sale prices', 'flexible-minimum-order' ); ?>
					</button>
					<span class="fmo-md-saletools-hint"><?php esc_html_e( 'Applies the same sale price to every selected product, or clears their sale prices.', 'flexible-minimum-order' ); ?></span>
				</div>
			</div>
		</div>

		<!-- Bottom: product table -->
		<div class="fmo-md-table-section">

			<!-- Filters -->
			<div class="fmo-md-filters">
				<div class="fmo-md-filter">
					<label><?php esc_html_e( 'Search', 'flexible-minimum-order' ); ?></label>
					<input type="text" id="fmo-md-search" placeholder="<?php esc_attr_e( 'Product name, SKU…', 'flexible-minimum-order' ); ?>" style="width: 200px;">
				</div>
				<div class="fmo-md-filter">
					<label><?php esc_html_e( 'Category', 'flexible-minimum-order' ); ?></label>
					<select id="fmo-md-category" style="width: 180px;">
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
				<div class="fmo-md-filter">
					<label><?php esc_html_e( 'Per page', 'flexible-minimum-order' ); ?></label>
					<select id="fmo-md-per-page" style="width: 80px;">
						<option value="10">10</option>
						<option value="20" selected>20</option>
						<option value="50">50</option>
						<option value="100">100</option>
					</select>
				</div>
				<div class="fmo-md-filter-actions">
					<button type="button" id="fmo-md-apply-filters" class="button button-primary"><?php esc_html_e( 'Apply', 'flexible-minimum-order' ); ?></button>
					<button type="button" id="fmo-md-reset-filters" class="button"><?php esc_html_e( 'Reset', 'flexible-minimum-order' ); ?></button>
				</div>
			</div>

			<!-- Active filter indicator -->
			<div class="fmo-md-active-filter-row hidden" id="fmo-md-filter-row">
				<span>🔍</span>
				<span id="fmo-md-filter-label"></span>
				<span class="fmo-md-clear-filter" id="fmo-md-filter-clear"><?php esc_html_e( 'Show all products', 'flexible-minimum-order' ); ?></span>
			</div>

			<!-- Table -->
			<div class="fmo-md-table-wrap">
				<table id="fmo-md-table">
					<thead>
						<tr>
							<th class="check-column"><input type="checkbox" id="fmo-md-select-all"></th>
							<th><?php esc_html_e( 'Image', 'flexible-minimum-order' ); ?></th>
							<th><?php esc_html_e( 'Product', 'flexible-minimum-order' ); ?></th>
							<th><?php esc_html_e( 'Price', 'flexible-minimum-order' ); ?></th>
							<th><?php esc_html_e( 'Sale price', 'flexible-minimum-order' ); ?></th>
							<th><?php esc_html_e( 'Stock', 'flexible-minimum-order' ); ?></th>
							<th><?php esc_html_e( 'Category', 'flexible-minimum-order' ); ?></th>
						</tr>
					</thead>
					<tbody id="fmo-md-tbody">
						<tr><td colspan="7" style="text-align:center;padding:30px;"><?php esc_html_e( 'Loading…', 'flexible-minimum-order' ); ?></td></tr>
					</tbody>
				</table>
			</div>

			<!-- Pagination -->
			<div class="fmo-md-pagination">
				<span id="fmo-md-pag-info"></span>
				<div id="fmo-md-pag-btns"></div>
			</div>

		</div><!-- /table-section -->
	</div><!-- /settings-container -->
</div><!-- /wrap -->

<script>
jQuery(document).ready(function($) {

	/* ── State ── */
	var nonce        = <?php echo wp_json_encode( $nonce ); ?>;
	var allPromotions = [];          // cached promotions list
	var activePromoId = '';          // currently selected promotion ('' = none, '__all__' = all active)
	var currentPage   = 1;
	var perPage       = 20;

	var txtSaving    = <?php echo wp_json_encode( __( 'Saving…',    'flexible-minimum-order' ) ); ?>;
	var txtRestoring = <?php echo wp_json_encode( __( 'Restoring…', 'flexible-minimum-order' ) ); ?>;
	var txtApply     = <?php echo wp_json_encode( __( 'Apply discount to selected',         'flexible-minimum-order' ) ); ?>;
	var txtRestore   = <?php echo wp_json_encode( __( 'Remove discount & restore prices',   'flexible-minimum-order' ) ); ?>;
	var txtVarLabel  = <?php echo wp_json_encode( __( 'Variations', 'flexible-minimum-order' ) ); ?>;
	var txtSaved     = <?php echo wp_json_encode( __( 'Saved',      'flexible-minimum-order' ) ); ?>;
	var txtSavedTitle= <?php echo wp_json_encode( __( 'Prices saved — discount applied',    'flexible-minimum-order' ) ); ?>;

	/* ── Date helpers ── */
	function fmtDate(str) {
		if (!str) return '';
		var d = new Date(str + 'T00:00:00');
		if (isNaN(d)) return str;
		return d.toLocaleDateString(undefined, {day:'numeric', month:'short', year:'numeric'});
	}
	function promoStatus(dateFrom, dateTo) {
		var now  = new Date(); now.setHours(0,0,0,0);
		var from = dateFrom ? new Date(dateFrom + 'T00:00:00') : null;
		var to   = dateTo   ? new Date(dateTo   + 'T00:00:00') : null;
		if (to   && now > to)   return 'expired';
		if (from && now < from) return 'scheduled';
		return 'active';
	}
	function statusLabel(s) {
		var map = {
			active:    <?php echo wp_json_encode( __( 'Active',    'flexible-minimum-order' ) ); ?>,
			scheduled: <?php echo wp_json_encode( __( 'Scheduled', 'flexible-minimum-order' ) ); ?>,
			expired:   <?php echo wp_json_encode( __( 'Expired',   'flexible-minimum-order' ) ); ?>,
		};
		return map[s] || s;
	}

	/* ── Promotions panel ── */
	function loadPromotions() {
		$.post(ajaxurl, { action: 'flexmior_md_get_promotions', nonce: nonce }, function(res) {
			if (!res.success) return;
			allPromotions = res.data.promotions;
			renderPromotions(res.data);
		});
	}

	function renderPromotions(data) {
		var html = '';

		/* "All with discount" row */
		if (data.total_active > 0) {
			html += '<div class="fmo-md-promo-item is-all' + (activePromoId === '__all__' ? ' is-active' : '') + '" data-id="__all__">'
				+ '<div class="fmo-md-promo-icon">🏷️</div>'
				+ '<div class="fmo-md-promo-body">'
				+ '<span class="fmo-md-promo-label">' + <?php echo wp_json_encode( __( 'All with active discount', 'flexible-minimum-order' ) ); ?> + '</span>'
				+ '<span class="fmo-md-promo-meta">' + data.total_active + ' ' + <?php echo wp_json_encode( __( 'products', 'flexible-minimum-order' ) ); ?> + '</span>'
				+ '</div>'
				+ '<span class="fmo-md-pct-badge is-all">%</span>'
				+ '</div>';
		}

		if (data.promotions.length === 0 && data.total_active === 0) {
			html += '<div class="fmo-md-empty">' + <?php echo wp_json_encode( __( 'No active promotions yet.', 'flexible-minimum-order' ) ); ?> + '</div>';
		}

		data.promotions.forEach(function(p) {
			var isActive  = activePromoId === p.id;
			var status    = (p.date_from || p.date_to) ? promoStatus(p.date_from, p.date_to) : '';
			var dateRange = '';
			if (p.date_from || p.date_to) {
				if (p.date_from && p.date_to) {
					dateRange = '📅 ' + fmtDate(p.date_from) + ' – ' + fmtDate(p.date_to);
				} else if (p.date_from) {
					dateRange = '📅 ' + <?php echo wp_json_encode( __( 'From', 'flexible-minimum-order' ) ); ?> + ' ' + fmtDate(p.date_from);
				} else {
					dateRange = '📅 ' + <?php echo wp_json_encode( __( 'Until', 'flexible-minimum-order' ) ); ?> + ' ' + fmtDate(p.date_to);
				}
			}
			var statusBadge = status
				? '<span class="fmo-md-status-badge ' + status + '">' + statusLabel(status) + '</span>'
				: '';

			html += '<div class="fmo-md-promo-item' + (isActive ? ' is-active' : '') + '" '
				+ 'data-id="' + p.id + '" '
				+ 'data-label="' + $('<div>').text(p.label).html() + '" '
				+ 'data-pct="' + p.pct + '" '
				+ 'data-date-from="' + (p.date_from || '') + '" '
				+ 'data-date-to="' + (p.date_to || '') + '">'
				+ '<div class="fmo-md-promo-icon has-color">🎯</div>'
				+ '<div class="fmo-md-promo-body">'
				+ '<span class="fmo-md-promo-label">' + $('<div>').text(p.label).html() + '</span>'
				+ '<span class="fmo-md-promo-meta">' + p.count + ' ' + <?php echo wp_json_encode( __( 'products', 'flexible-minimum-order' ) ); ?> + '</span>'
				+ (dateRange ? '<span class="fmo-md-promo-dates">' + dateRange + '</span>' : '')
				+ '</div>'
				+ '<div style="display:flex;flex-direction:column;align-items:flex-end;gap:3px;">'
				+ '<span class="fmo-md-pct-badge">' + p.pct + '%</span>'
				+ statusBadge
				+ '</div>'
				+ '</div>';
		});

		$('#fmo-md-promo-list').html(html || '<div class="fmo-md-empty">' + <?php echo wp_json_encode( __( 'No promotions yet.', 'flexible-minimum-order' ) ); ?> + '</div>');
	}

	/* Click on promotion item */
	$(document).on('click', '.fmo-md-promo-item', function() {
		var $el  = $(this);
		var id   = $el.data('id');

		if (activePromoId === id) {
			/* deselect */
			clearPromoSelection();
			return;
		}

		activePromoId = id;
		$('.fmo-md-promo-item').removeClass('is-active');
		$el.addClass('is-active');

		if (id === '__all__') {
			/* All with discount — no form pre-fill */
			showContextBar(<?php echo wp_json_encode( __( 'Showing: all products with active discount', 'flexible-minimum-order' ) ); ?>);
			showFilterRow(<?php echo wp_json_encode( __( 'Filtered: all with active discount', 'flexible-minimum-order' ) ); ?>);
			$('#fmo-md-promo-id').val('');
			$('#fmo-md-date-from').val('');
			$('#fmo-md-date-to').val('');
		} else {
			var label    = $el.data('label');
			var pct      = $el.data('pct');
			var dateFrom = $el.data('dateFrom') || '';
			var dateTo   = $el.data('dateTo')   || '';
			showContextBar(<?php echo wp_json_encode( __( 'Adding to:', 'flexible-minimum-order' ) ); ?> + ' <strong>' + label + '</strong> (' + pct + '%)');
			showFilterRow(<?php echo wp_json_encode( __( 'Filtered by promotion:', 'flexible-minimum-order' ) ); ?> + ' ' + label);
			$('#fmo-md-promo-id').val(id);
			$('#fmo-md-label').val(label);
			$('#fmo-md-pct').val(pct);
			$('#fmo-md-date-from').val(dateFrom);
			$('#fmo-md-date-to').val(dateTo);
		}

		currentPage = 1;
		loadProducts();
	});

	function clearPromoSelection() {
		activePromoId = '';
		$('.fmo-md-promo-item').removeClass('is-active');
		$('#fmo-md-promo-id').val('');
		$('#fmo-md-date-from').val('');
		$('#fmo-md-date-to').val('');
		$('#fmo-md-context-bar').addClass('hidden');
		$('#fmo-md-filter-row').addClass('hidden');
		currentPage = 1;
		loadProducts();
	}

	function showContextBar(html) {
		$('#fmo-md-context-text').html(html);
		$('#fmo-md-context-bar').removeClass('hidden');
	}

	function showFilterRow(text) {
		$('#fmo-md-filter-label').text(text);
		$('#fmo-md-filter-row').removeClass('hidden');
	}

	$('#fmo-md-context-clear').on('click', clearPromoSelection);
	$('#fmo-md-filter-clear').on('click',  clearPromoSelection);

	/* ── Product table ── */
	function loadProducts() {
		var search   = $('#fmo-md-search').val();
		var category = $('#fmo-md-category').val();
		perPage      = parseInt($('#fmo-md-per-page').val(), 10) || 20;

		var payload = {
			action:   'flexmior_bulk_edit_get_products',
			nonce:    nonce,
			page:     currentPage,
			per_page: perPage,
			search:   search,
			category: category,
		};

		if (activePromoId === '__all__') {
			payload.promotion_filter = 'active';
		} else if (activePromoId) {
			payload.promotion_id = activePromoId;
		}

		appliedFilter = { search: search, category: category };
		if (activePromoId === '__all__') {
			appliedFilter.promotion_filter = 'active';
		} else if (activePromoId) {
			appliedFilter.filter_promotion_id = activePromoId;
		}

		$('#fmo-md-tbody').html('<tr><td colspan="7" style="text-align:center;padding:30px;">' + <?php echo wp_json_encode( __( 'Loading…', 'flexible-minimum-order' ) ); ?> + '</td></tr>');

		$.post(ajaxurl, payload, function(res) {
			if (!res.success) {
				$('#fmo-md-tbody').html('<tr><td colspan="7" style="text-align:center;padding:30px;color:#d63638;">' + (res.data && res.data.message ? res.data.message : <?php echo wp_json_encode( __( 'Error loading products.', 'flexible-minimum-order' ) ); ?>) + '</td></tr>');
				return;
			}
			var d    = res.data;
			var html = '';
			if (d.products && d.products.length) {
				d.products.forEach(function(p) {
					var isVar     = p.is_variable === true || p.is_variable === 1;
					var salePrice = p.sale_price ? p.sale_price : '—';
					var stock     = p.manage_stock ? (p.stock_quantity !== null && p.stock_quantity !== '' ? p.stock_quantity : '—') : (p.stock_status || '—');
					var imgHtml   = p.image_url
						? '<img src="' + p.image_url + '" style="width:36px;height:36px;object-fit:cover;border-radius:4px;vertical-align:middle;">'
						: '<span style="display:inline-block;width:36px;height:36px;background:#f0f0f1;border-radius:4px;vertical-align:middle;"></span>';
					var varBadge  = isVar ? ' <span style="font-size:10px;background:#f0f0f1;color:#50575e;padding:2px 5px;border-radius:3px;">' + txtVarLabel + ' (' + (p.variation_count||0) + ')</span>' : '';
					var savBadge  = p.has_backup ? ' <span class="fmo-md-promo-tag" title="' + txtSavedTitle + '">' + txtSaved + '</span>' : '';

					/* Show which promotion this product belongs to */
					var promoBadge = '';
					if (p.promotion_id) {
						var promoObj = allPromotions.find(function(x){ return x.id === p.promotion_id; });
						var promoLabel = promoObj ? promoObj.label : p.promotion_id;
						promoBadge = ' <span class="fmo-md-promo-tag" style="background:#fce8d2;color:#8a4000;">' + $('<div>').text(promoLabel).html() + '</span>';
					}

					html += '<tr data-id="' + p.id + '">';
					html += '<th class="check-column"><input type="checkbox" class="fmo-md-check" value="' + p.id + '"></th>';
					html += '<td>' + imgHtml + '</td>';
					html += '<td><a href="' + p.edit_link + '" target="_blank">' + $('<div>').text(p.name||'').html() + '</a>' + varBadge + savBadge + promoBadge + '</td>';
					html += '<td>' + (p.price||'—') + '</td>';
					html += '<td>' + salePrice + '</td>';
					html += '<td>' + stock + '</td>';
					html += '<td>' + (p.categories||'—') + '</td>';
					html += '</tr>';
				});
			} else {
				html = '<tr><td colspan="7" style="text-align:center;padding:30px;">' + <?php echo wp_json_encode( __( 'No products found.', 'flexible-minimum-order' ) ); ?> + '</td></tr>';
			}
			$('#fmo-md-tbody').html(html);

			totalMatching = parseInt(d.total, 10) || 0;
			updateRestoreAll();

			/* Pagination */
			if (d.total_pages) {
				$('#fmo-md-pag-info').text(<?php echo wp_json_encode( __( 'Page', 'flexible-minimum-order' ) ); ?> + ' ' + d.page + ' ' + <?php echo wp_json_encode( __( 'of', 'flexible-minimum-order' ) ); ?> + ' ' + d.total_pages + ' (' + d.total + ' ' + <?php echo wp_json_encode( __( 'products', 'flexible-minimum-order' ) ); ?> + ')');
				var btns = '';
				if (d.page > 1) btns += '<button type="button" class="button fmo-md-pag" data-page="' + (d.page-1) + '">&laquo; ' + <?php echo wp_json_encode( __( 'Prev', 'flexible-minimum-order' ) ); ?> + '</button> ';
				btns += '<button type="button" class="button" disabled>' + d.page + '</button> ';
				if (d.page < d.total_pages) btns += '<button type="button" class="button fmo-md-pag" data-page="' + (d.page+1) + '">' + <?php echo wp_json_encode( __( 'Next', 'flexible-minimum-order' ) ); ?> + ' &raquo;</button>';
				$('#fmo-md-pag-btns').html(btns);
			} else {
				$('#fmo-md-pag-info').text('');
				$('#fmo-md-pag-btns').html('');
			}

			updateButtons();
		}).fail(function(){
			$('#fmo-md-tbody').html('<tr><td colspan="7" style="text-align:center;padding:30px;color:#d63638;">' + <?php echo wp_json_encode( __( 'Error loading products.', 'flexible-minimum-order' ) ); ?> + '</td></tr>');
		});
	}

	/* ── Selection ── */
	function getSelected() {
		return $('.fmo-md-check:checked').map(function(){ return $(this).val(); }).get();
	}
	var totalMatching = 0;

	/* The filter that produced the rows currently on screen. Snapshotted by
	   loadProducts() rather than read live, so the "(N)" on the button and the set
	   the button acts on can never drift apart when an input is changed without
	   pressing Apply. */
	var appliedFilter = {};
	function currentFilter() {
		return $.extend({}, appliedFilter);
	}

	function hasFilter() {
		var f = currentFilter();
		return !!(f.search || f.category || f.promotion_filter || f.filter_promotion_id);
	}

	/* Name the exact scope, so "remove everything discounted" can never be mistaken
	   for "remove this one promotion". */
	function scopeLabel() {
		var f = appliedFilter;
		if (f.promotion_filter === 'active') {
			return <?php echo wp_json_encode( __( 'every discounted product', 'flexible-minimum-order' ) ); ?>;
		}
		if (f.filter_promotion_id) {
			var $it = $('.fmo-md-promo-item[data-id="' + f.filter_promotion_id + '"]');
			var lbl = $it.data('label');
			return <?php echo wp_json_encode( __( 'promotion', 'flexible-minimum-order' ) ); ?> + ' “' + (lbl || f.filter_promotion_id) + '”';
		}
		if (f.category) {
			return <?php echo wp_json_encode( __( 'category', 'flexible-minimum-order' ) ); ?> + ' “' + $('#fmo-md-category option:selected').text() + '”';
		}
		if (f.search) {
			return <?php echo wp_json_encode( __( 'search results for', 'flexible-minimum-order' ) ); ?> + ' “' + f.search + '”';
		}
		return '';
	}

	/* Label the "all filtered" button with what it will actually touch. */
	function updateRestoreAll() {
		var on    = hasFilter() && totalMatching > 0;
		var scope = scopeLabel();
		var $btn  = $('#fmo-md-restore-all').prop('disabled', !on);

		if (on && appliedFilter.promotion_filter === 'active') {
			$btn.text(<?php echo wp_json_encode( __( 'Remove ALL discounts', 'flexible-minimum-order' ) ); ?> + ' (' + totalMatching + ')');
		} else if (on) {
			$btn.text(<?php echo wp_json_encode( __( 'Remove whole set', 'flexible-minimum-order' ) ); ?> + ' (' + totalMatching + ')');
		} else {
			$btn.text(<?php echo wp_json_encode( __( 'Remove whole set', 'flexible-minimum-order' ) ); ?>);
		}

		$('#fmo-md-restore-all-hint').text(on
			? <?php echo wp_json_encode( __( 'Restores original prices for', 'flexible-minimum-order' ) ); ?> + ' ' + scope + ' (' + totalMatching + ') — ' + <?php echo wp_json_encode( __( 'no need to tick them one by one.', 'flexible-minimum-order' ) ); ?>
			: <?php echo wp_json_encode( __( 'Pick a promotion or a category first to enable removing the whole set at once.', 'flexible-minimum-order' ) ); ?>);
	}

	$('#fmo-md-restore-all').on('click', function(){
		if (!hasFilter() || !totalMatching) return;
		if (!confirm(<?php echo wp_json_encode( __( 'Remove the discount and restore original prices for:', 'flexible-minimum-order' ) ); ?> + '\n\n' + scopeLabel() + '\n' + totalMatching + ' ' + <?php echo wp_json_encode( __( 'products', 'flexible-minimum-order' ) ); ?>)) return;

		var $btn = $(this).prop('disabled', true).text(txtRestoring);
		var payload = $.extend({
			action:              'flexmior_bulk_edit_save',
			nonce:               nonce,
			action_type:         'restore_bulk_discount',
			value:               '',
			select_all_matching: 1
		}, currentFilter());

		$.post(ajaxurl, payload, function(res){
			if (res.success) {
				/* clearPromoSelection() already reloads the table — calling loadProducts()
				   again here fired a second, concurrent request whose response could land
				   out of order and leave a stale count on the button. */
				loadPromotions();
				clearPromoSelection();
				showNotice(res.data && res.data.message ? res.data.message : '', 'success');
			} else {
				alert(res.data && res.data.message ? res.data.message : <?php echo wp_json_encode( __( 'Error.', 'flexible-minimum-order' ) ); ?>);
			}
			updateRestoreAll();
		}).fail(function(){
			alert(<?php echo wp_json_encode( __( 'Server error.', 'flexible-minimum-order' ) ); ?>);
			updateRestoreAll();
		});
	});

	function updateButtons() {
		var has = getSelected().length > 0;
		$('#fmo-md-sel-count').text(getSelected().length);
		$('#fmo-md-apply').prop('disabled', !has);
		$('#fmo-md-restore').prop('disabled', !has);
		$('#fmo-md-set-sale').prop('disabled', !has);
		$('#fmo-md-clear-sale').prop('disabled', !has);
	}

	/* ── Sale price tools (fixed sale price / clear sale) ── */
	function runSaleTool(actionType, value, $btn) {
		var ids = getSelected();
		if (!ids.length) return;
		var original = $btn.text();
		$btn.prop('disabled', true).text(txtSaving);
		$.post(ajaxurl, {
			action:      'flexmior_bulk_edit_save',
			nonce:       nonce,
			product_ids: ids,
			action_type: actionType,
			value:       value
		}, function(res){
			$btn.text(original);
			updateButtons();
			if (res.success) {
				loadPromotions();
				loadProducts();
				showNotice(res.data && res.data.message ? res.data.message : '', 'success');
			} else {
				alert(res.data && res.data.message ? res.data.message : <?php echo wp_json_encode( __( 'Error saving.', 'flexible-minimum-order' ) ); ?>);
			}
		}).fail(function(){
			$btn.text(original);
			updateButtons();
		});
	}

	$('#fmo-md-set-sale').on('click', function(){
		var price = parseFloat($('#fmo-md-fixed-sale').val());
		if (isNaN(price) || price < 0) {
			alert(<?php echo wp_json_encode( __( 'Enter a valid sale price.', 'flexible-minimum-order' ) ); ?>);
			return;
		}
		runSaleTool('add_sale', String(price), $(this));
	});

	$('#fmo-md-clear-sale').on('click', function(){
		if (!window.confirm(<?php echo wp_json_encode( __( 'Clear the sale price of every selected product?', 'flexible-minimum-order' ) ); ?>)) {
			return;
		}
		runSaleTool('remove_sale', '', $(this));
	});

	$('#fmo-md-select-all').on('change', function(){
		$('.fmo-md-check').prop('checked', $(this).is(':checked'));
		updateButtons();
	});
	$(document).on('change', '.fmo-md-check', updateButtons);

	/* ── Apply discount ── */
	$('#fmo-md-apply').on('click', function(){
		var pct   = parseFloat($('#fmo-md-pct').val());
		var ids   = getSelected();
		var label = $.trim($('#fmo-md-label').val());
		var promoId = $('#fmo-md-promo-id').val();

		if (!ids.length) return;
		if (isNaN(pct) || pct <= 0 || pct > 100) {
			alert(<?php echo wp_json_encode( __( 'Enter a discount between 0 and 100%.', 'flexible-minimum-order' ) ); ?>);
			return;
		}

		var $btn = $(this).prop('disabled', true).text(txtSaving);
		$.post(ajaxurl, {
			action:           'flexmior_bulk_edit_save',
			nonce:            nonce,
			product_ids:      ids,
			action_type:      'sale_percent',
			value:            String(pct),
			promotion_id:     promoId,
			promotion_label:  label || (pct + '% off'),
			date_from:        $('#fmo-md-date-from').val(),
			date_to:          $('#fmo-md-date-to').val(),
			replace_existing: $('#fmo-md-replace-existing').is(':checked') ? 1 : 0,
		}, function(res){
			$btn.prop('disabled', false).text(txtApply);
			updateButtons();
			if (res.success) {
				if (!promoId) {
					/* A brand-new promotion was just created. Reset the form so the next
					   apply starts a new promotion instead of silently joining this one
					   (which used to rename it and absorb its products). */
					$('#fmo-md-promo-id').val('');
					$('#fmo-md-label').val('');
				}
				loadPromotions();
				loadProducts();
				showNotice(res.data && res.data.message ? res.data.message : '', 'success');
			} else {
				alert(res.data && res.data.message ? res.data.message : <?php echo wp_json_encode( __( 'Error saving.', 'flexible-minimum-order' ) ); ?>);
			}
		}).fail(function(){
			$btn.prop('disabled', false).text(txtApply);
			alert(<?php echo wp_json_encode( __( 'Server error.', 'flexible-minimum-order' ) ); ?>);
		});
	});

	/* ── Restore ── */
	$('#fmo-md-restore').on('click', function(){
		var ids = getSelected();
		if (!ids.length) return;
		if (!confirm(<?php echo wp_json_encode( __( 'Restore original prices for selected products? Products without a saved backup will be skipped.', 'flexible-minimum-order' ) ); ?>)) return;

		var $btn = $(this).prop('disabled', true).text(txtRestoring);
		$.post(ajaxurl, {
			action:      'flexmior_bulk_edit_save',
			nonce:       nonce,
			product_ids: ids,
			action_type: 'restore_bulk_discount',
			value:       '',
		}, function(res){
			$btn.prop('disabled', false).text(txtRestore);
			updateButtons();
			if (res.success) {
				loadPromotions();
				loadProducts();
				showNotice(res.data && res.data.message ? res.data.message : '', 'success');
			} else {
				alert(res.data && res.data.message ? res.data.message : <?php echo wp_json_encode( __( 'Error.', 'flexible-minimum-order' ) ); ?>);
			}
		}).fail(function(){
			$btn.prop('disabled', false).text(txtRestore);
			alert(<?php echo wp_json_encode( __( 'Server error.', 'flexible-minimum-order' ) ); ?>);
		});
	});

	/* ── Filters ── */
	$('#fmo-md-apply-filters').on('click', function(){ currentPage = 1; loadProducts(); });
	$('#fmo-md-per-page').on('change', function(){ currentPage = 1; loadProducts(); });
	$('#fmo-md-category').on('change', function(){ currentPage = 1; loadProducts(); });
	$(document).on('keypress', '#fmo-md-search', function(e){
		if (e.which === 13) { e.preventDefault(); currentPage = 1; loadProducts(); }
	});
	$('#fmo-md-reset-filters').on('click', function(){
		$('#fmo-md-search').val('');
		$('#fmo-md-category').val('');
		$('#fmo-md-per-page').val('20');
		currentPage = 1;
		loadProducts();
	});
	$(document).on('click', '.fmo-md-pag', function(){
		currentPage = parseInt($(this).data('page'), 10);
		loadProducts();
	});

	/* ── Notice helper ── */
	function showNotice(msg, type) {
		if (!msg) return;
		var $n = $('<div class="notice notice-' + type + ' is-dismissible" style="margin:12px 0 0;"><p>' + msg + '</p></div>');
		$('.fmo-header').after($n);
		setTimeout(function(){ $n.fadeOut(400, function(){ $n.remove(); }); }, 4000);
	}

	/* ── Init ── */
	loadPromotions();
	loadProducts();
});
</script>
