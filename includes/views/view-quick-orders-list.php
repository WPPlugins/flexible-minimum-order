<?php
/**
 * View: Quick Orders — Submissions list.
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
?>
<div class="wrap fmo-qo-list">
	<h1><?php esc_html_e( 'Quick Orders', 'flexible-minimum-order' ); ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=flexmior-quick-order' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Settings', 'flexible-minimum-order' ); ?></a>
	</h1>

	<style>
		.fmo-qo-list .tablenav { margin: 14px 0; }
		.fmo-qo-list table.fmo-qo-tbl { width: 100%; border-collapse: collapse; background: #fff; box-shadow: 0 1px 2px rgba(0,0,0,0.05); }
		.fmo-qo-list table.fmo-qo-tbl th, .fmo-qo-list table.fmo-qo-tbl td { padding: 10px 12px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: middle; }
		.fmo-qo-list table.fmo-qo-tbl th { background: #f3f4f6; font-weight: 600; }
		.fmo-qo-list .status-badge { display: inline-block; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 600; }
		.fmo-qo-list .status-new { background: #dbeafe; color: #1e40af; }
		.fmo-qo-list .status-processing { background: #fef3c7; color: #92400e; }
		.fmo-qo-list .status-done { background: #d1fae5; color: #065f46; }
		.fmo-qo-list .status-rejected { background: #fee2e2; color: #991b1b; }
		.fmo-qo-list .row-actions a { margin-right: 8px; }
		.fmo-qo-modal-bg { position: fixed; inset: 0; background: rgba(0,0,0,.55); z-index: 99999; display: flex; align-items: center; justify-content: center; }
		.fmo-qo-modal-box { background: #fff; max-width: 640px; width: 92%; max-height: 88vh; overflow-y: auto; border-radius: 8px; padding: 22px; position: relative; }
		.fmo-qo-modal-close { position: absolute; top: 6px; right: 12px; background: none; border: none; font-size: 26px; cursor: pointer; color: #6b7280; }
		.fmo-qo-detail-row { padding: 6px 0; border-bottom: 1px solid #f3f4f6; display: flex; gap: 12px; }
		.fmo-qo-detail-row strong { min-width: 140px; color: #374151; }
		.fmo-qo-empty { padding: 30px; text-align: center; color: #6b7280; }
	</style>

	<div class="tablenav">
		<select id="fmo-qo-filter-status">
			<option value=""><?php esc_html_e( 'All statuses', 'flexible-minimum-order' ); ?></option>
			<option value="new"><?php esc_html_e( 'New', 'flexible-minimum-order' ); ?></option>
			<option value="processing"><?php esc_html_e( 'Processing', 'flexible-minimum-order' ); ?></option>
			<option value="done"><?php esc_html_e( 'Done', 'flexible-minimum-order' ); ?></option>
			<option value="rejected"><?php esc_html_e( 'Rejected', 'flexible-minimum-order' ); ?></option>
		</select>
		<input type="search" id="fmo-qo-filter-search" placeholder="<?php esc_attr_e( 'Search name / phone / email / #id', 'flexible-minimum-order' ); ?>" style="margin-left: 8px; width: 280px;">
		<button type="button" class="button" id="fmo-qo-filter-apply"><?php esc_html_e( 'Apply', 'flexible-minimum-order' ); ?></button>
		<button type="button" class="button" id="fmo-qo-refresh" style="margin-left: 4px;"><?php esc_html_e( 'Refresh', 'flexible-minimum-order' ); ?></button>
	</div>

	<table class="fmo-qo-tbl">
		<thead>
			<tr>
				<th>#</th>
				<th><?php esc_html_e( 'Date', 'flexible-minimum-order' ); ?></th>
				<th><?php esc_html_e( 'Product', 'flexible-minimum-order' ); ?></th>
				<th><?php esc_html_e( 'Qty', 'flexible-minimum-order' ); ?></th>
				<th><?php esc_html_e( 'Customer', 'flexible-minimum-order' ); ?></th>
				<th><?php esc_html_e( 'Phone', 'flexible-minimum-order' ); ?></th>
				<th><?php esc_html_e( 'Email', 'flexible-minimum-order' ); ?></th>
				<th><?php esc_html_e( 'Status', 'flexible-minimum-order' ); ?></th>
				<th><?php esc_html_e( 'WC Order', 'flexible-minimum-order' ); ?></th>
				<th><?php esc_html_e( 'Actions', 'flexible-minimum-order' ); ?></th>
			</tr>
		</thead>
		<tbody id="fmo-qo-body">
			<tr><td colspan="10" class="fmo-qo-empty"><?php esc_html_e( 'Loading...', 'flexible-minimum-order' ); ?></td></tr>
		</tbody>
	</table>

	<div class="tablenav" id="fmo-qo-pagination" style="margin-top: 14px;"></div>
</div>

<div id="fmo-qo-detail" style="display:none;"></div>

<script>
jQuery(function($){
	var state = { page: 1, perPage: 20, status: '', search: '' };

	function statusBadge(s){
		var label = { new: '<?php echo esc_js( __( 'New', 'flexible-minimum-order' ) ); ?>',
					  processing: '<?php echo esc_js( __( 'Processing', 'flexible-minimum-order' ) ); ?>',
					  done: '<?php echo esc_js( __( 'Done', 'flexible-minimum-order' ) ); ?>',
					  rejected: '<?php echo esc_js( __( 'Rejected', 'flexible-minimum-order' ) ); ?>' };
		return '<span class="status-badge status-'+s+'">'+(label[s]||s)+'</span>';
	}

	function escapeHtml(s){
		return $('<div>').text(s == null ? '' : String(s)).html();
	}

	function load(){
		$('#fmo-qo-body').html('<tr><td colspan="10" class="fmo-qo-empty"><?php echo esc_js( __( 'Loading...', 'flexible-minimum-order' ) ); ?></td></tr>');
		$.post(flexmiorAdmin.ajaxUrl, {
			action: 'flexmior_quick_order_list',
			nonce:  flexmiorAdmin.nonce,
			page:   state.page,
			per_page: state.perPage,
			status: state.status,
			search: state.search
		}).done(function(res){
			if (!res || !res.success){ $('#fmo-qo-body').html('<tr><td colspan="10" class="fmo-qo-empty">Error loading.</td></tr>'); return; }
			renderRows(res.data.items);
			renderPagination(res.data);
		});
	}

	function renderRows(items){
		if (!items.length){
			$('#fmo-qo-body').html('<tr><td colspan="10" class="fmo-qo-empty"><?php echo esc_js( __( 'No quick orders yet.', 'flexible-minimum-order' ) ); ?></td></tr>');
			return;
		}
		var html = '';
		items.forEach(function(i){
			html += '<tr data-id="'+i.id+'">';
			html += '<td>#'+i.id+'</td>';
			html += '<td>'+escapeHtml(i.created_at)+'</td>';
			html += '<td>'+(i.product_link ? '<a href="'+i.product_link+'" target="_blank">'+escapeHtml(i.product_name)+'</a>' : escapeHtml(i.product_name))+'</td>';
			html += '<td>'+i.qty+'</td>';
			html += '<td>'+escapeHtml(i.customer_name)+'</td>';
			html += '<td>'+escapeHtml(i.customer_phone)+'</td>';
			html += '<td>'+escapeHtml(i.customer_email)+'</td>';
			html += '<td>'+statusBadge(i.status)+'</td>';
			html += '<td>'+(i.wc_order_id ? '<a href="'+i.wc_order_link+'" target="_blank">#'+i.wc_order_id+'</a>' : '—')+'</td>';
			html += '<td class="row-actions">'
				+ '<a href="#" class="fmo-qo-view"><?php echo esc_js( __( 'View', 'flexible-minimum-order' ) ); ?></a>'
				+ (i.wc_order_id ? '' : '<a href="#" class="fmo-qo-convert"><?php echo esc_js( __( 'Convert to Order', 'flexible-minimum-order' ) ); ?></a>')
				+ '<a href="#" class="fmo-qo-delete" style="color:#dc2626;"><?php echo esc_js( __( 'Delete', 'flexible-minimum-order' ) ); ?></a>'
				+ '</td>';
			html += '</tr>';
		});
		$('#fmo-qo-body').html(html);
	}

	function renderPagination(data){
		var $p = $('#fmo-qo-pagination').empty();
		if (data.total_pages <= 1) return;
		var html = '<span><?php echo esc_js( __( 'Total:', 'flexible-minimum-order' ) ); ?> '+data.total+' | <?php echo esc_js( __( 'Page', 'flexible-minimum-order' ) ); ?> '+data.page+'/'+data.total_pages+'</span> ';
		if (data.page > 1) html += '<button type="button" class="button" data-page="'+(data.page-1)+'">&laquo; <?php echo esc_js( __( 'Prev', 'flexible-minimum-order' ) ); ?></button> ';
		if (data.page < data.total_pages) html += '<button type="button" class="button" data-page="'+(data.page+1)+'"><?php echo esc_js( __( 'Next', 'flexible-minimum-order' ) ); ?> &raquo;</button>';
		$p.html(html);
		$p.find('button').on('click', function(){ state.page = parseInt($(this).data('page'),10); load(); });
	}

	$('#fmo-qo-filter-apply').on('click', function(){
		state.status = $('#fmo-qo-filter-status').val();
		state.search = $('#fmo-qo-filter-search').val();
		state.page = 1;
		load();
	});
	$('#fmo-qo-filter-search').on('keypress', function(e){ if (e.which === 13){ $('#fmo-qo-filter-apply').click(); }});
	$('#fmo-qo-refresh').on('click', load);

	$('#fmo-qo-body').on('click', '.fmo-qo-delete', function(e){
		e.preventDefault();
		if (!confirm('<?php echo esc_js( __( 'Delete this submission?', 'flexible-minimum-order' ) ); ?>')) return;
		var id = $(this).closest('tr').data('id');
		$.post(flexmiorAdmin.ajaxUrl, { action: 'flexmior_quick_order_delete', nonce: flexmiorAdmin.nonce, id: id })
			.done(load);
	});

	$('#fmo-qo-body').on('click', '.fmo-qo-convert', function(e){
		e.preventDefault();
		if (!confirm('<?php echo esc_js( __( 'Create a real WooCommerce order from this submission?', 'flexible-minimum-order' ) ); ?>')) return;
		var id = $(this).closest('tr').data('id');
		$.post(flexmiorAdmin.ajaxUrl, { action: 'flexmior_quick_order_convert', nonce: flexmiorAdmin.nonce, id: id })
			.done(function(res){
				if (res && res.success){
					alert('<?php echo esc_js( __( 'Order created:', 'flexible-minimum-order' ) ); ?> #' + res.data.wc_order_id);
					load();
				} else {
					alert(res && res.data && res.data.message ? res.data.message : 'Conversion failed.');
				}
			});
	});

	$('#fmo-qo-body').on('click', '.fmo-qo-view', function(e){
		e.preventDefault();
		var id = $(this).closest('tr').data('id');
		$.post(flexmiorAdmin.ajaxUrl, { action: 'flexmior_quick_order_get', nonce: flexmiorAdmin.nonce, id: id })
			.done(function(res){
				if (!res || !res.success) return;
				openDetail(res.data);
			});
	});

	function openDetail(d){
		var html = '<div class="fmo-qo-modal-bg"><div class="fmo-qo-modal-box">'
			+ '<button class="fmo-qo-modal-close" type="button">&times;</button>'
			+ '<h2>Quick Order #'+d.id+' '+statusBadge(d.status)+'</h2>'
			+ '<div class="fmo-qo-detail-row"><strong><?php echo esc_js( __( 'Product', 'flexible-minimum-order' ) ); ?>:</strong><span>'+escapeHtml(d.product_name)+(d.product_link?' (<a href="'+d.product_link+'" target="_blank">edit</a>)':'')+'</span></div>'
			+ '<div class="fmo-qo-detail-row"><strong><?php echo esc_js( __( 'Quantity', 'flexible-minimum-order' ) ); ?>:</strong><span>'+d.qty+'</span></div>'
			+ '<div class="fmo-qo-detail-row"><strong><?php echo esc_js( __( 'Date', 'flexible-minimum-order' ) ); ?>:</strong><span>'+escapeHtml(d.created_at)+'</span></div>'
			+ '<div class="fmo-qo-detail-row"><strong><?php echo esc_js( __( 'IP', 'flexible-minimum-order' ) ); ?>:</strong><span>'+escapeHtml(d.ip)+'</span></div>';
		if (d.wc_order_id){
			html += '<div class="fmo-qo-detail-row"><strong><?php echo esc_js( __( 'WC Order', 'flexible-minimum-order' ) ); ?>:</strong><span><a href="'+d.wc_order_link+'" target="_blank">#'+d.wc_order_id+'</a></span></div>';
		}
		html += '<h3 style="margin-top:18px;"><?php echo esc_js( __( 'Submitted fields', 'flexible-minimum-order' ) ); ?></h3>';
		var cfg = {};
		(d.fields_config || []).forEach(function(f){ cfg[f.key] = f; });
		Object.keys(d.fields || {}).forEach(function(k){
			var label = cfg[k] ? cfg[k].label : k;
			var val   = d.fields[k];
			if (val && typeof val === 'object'){ val = JSON.stringify(val); }
			html += '<div class="fmo-qo-detail-row"><strong>'+escapeHtml(label)+':</strong><span>'+escapeHtml(val)+'</span></div>';
		});
		html += '<h3 style="margin-top:18px;"><?php echo esc_js( __( 'Status', 'flexible-minimum-order' ) ); ?></h3>'
			+ '<select id="fmo-qo-set-status">'
			+ ['new','processing','done','rejected'].map(function(s){return '<option value="'+s+'"'+(s===d.status?' selected':'')+'>'+s+'</option>';}).join('')
			+ '</select> '
			+ '<button class="button button-primary" id="fmo-qo-update-status" data-id="'+d.id+'"><?php echo esc_js( __( 'Update', 'flexible-minimum-order' ) ); ?></button>'
			+ '</div></div>';
		$('#fmo-qo-detail').html(html).show();
	}

	$('#fmo-qo-detail').on('click', '.fmo-qo-modal-bg, .fmo-qo-modal-close', function(e){
		if ($(e.target).hasClass('fmo-qo-modal-bg') || $(e.target).hasClass('fmo-qo-modal-close')){
			$('#fmo-qo-detail').hide().empty();
		}
	});

	$('#fmo-qo-detail').on('click', '#fmo-qo-update-status', function(){
		var id = $(this).data('id');
		var st = $('#fmo-qo-set-status').val();
		$.post(flexmiorAdmin.ajaxUrl, { action: 'flexmior_quick_order_update_status', nonce: flexmiorAdmin.nonce, id: id, status: st })
			.done(function(res){
				if (res && res.success){
					$('#fmo-qo-detail').hide().empty();
					load();
				}
			});
	});

	load();
});
</script>
