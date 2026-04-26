<?php
/**
 * View: redirect_page_html
 *
 * Rendered inside Flexmior_Settings_Page::redirect_page_html().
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
?>
	<div class="wrap fmo-admin">
		<div class="fmo-header">
			<h1 class="fmo-title"><?php esc_html_e( 'Redirect', 'flexible-minimum-order' ); ?></h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Manage redirects for pages and products. Redirect old URLs to new ones and maintain SEO value.', 'flexible-minimum-order' ); ?></p>
		</div>
		
		<div class="fmo-settings-container">
			<!-- Redirect Management Interface -->
			<div class="fmo-card" style="margin-bottom: 30px;">
				<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
					<h2 class="fmo-card-title" style="margin: 0;"><?php esc_html_e( 'Manage Redirects', 'flexible-minimum-order' ); ?></h2>
					<button type="button" id="flexmior-add-redirect" class="fmo-btn fmo-btn-primary"><?php esc_html_e( '+ Add Redirect', 'flexible-minimum-order' ); ?></button>
				</div>
				
				<div id="flexmior-redirects-list" style="margin-top: 20px;">
					<div style="text-align: center; padding: 40px; color: #999;">
						<p><?php esc_html_e( 'Loading redirects...', 'flexible-minimum-order' ); ?></p>
					</div>
				</div>
			</div>

			<!-- Redirect Form Modal -->
			<div id="flexmior-redirect-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center; overflow-y: auto; padding: 20px;">
				<div style="background: #fff; padding: 30px; border-radius: 8px; max-width: 600px; width: 100%; max-height: 90vh; margin: 0 auto; box-shadow: 0 4px 20px rgba(0,0,0,0.15); position: relative; overflow-y: auto;">
					<button type="button" id="flexmior-close-redirect-modal" style="position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 28px; color: #666; cursor: pointer; padding: 0; width: 30px; height: 30px; line-height: 28px; text-align: center; border-radius: 50%; transition: all 0.2s;">&times;</button>
					<h2 id="redirect-modal-title" style="margin: 0 0 25px 0; font-size: 22px; color: #333; font-weight: 600;"><?php esc_html_e( 'Add New Redirect', 'flexible-minimum-order' ); ?></h2>
					
					<form id="flexmior-redirect-form" style="margin: 0;">
						<input type="hidden" id="redirect-id" name="id" value="0">
						
						<div style="background: #f8f9fa; padding: 20px; border-radius: 6px; margin-bottom: 20px;">
							<div style="margin-bottom: 15px;">
								<label for="redirect-source-url" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
									<?php esc_html_e( 'Source URL (Old URL)', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
								</label>
								<input type="text" id="redirect-source-url" name="source_url" placeholder="<?php esc_attr_e( 'e.g., /old-product/ or /old-page/', 'flexible-minimum-order' ); ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
								<p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'The URL that visitors will access', 'flexible-minimum-order' ); ?></p>
							</div>
							
							<div style="margin-bottom: 15px;">
								<label for="redirect-target-url" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
									<?php esc_html_e( 'Target URL (New URL)', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
								</label>
								<input type="text" id="redirect-target-url" name="target_url" placeholder="<?php esc_attr_e( 'e.g., /new-product/ or https://example.com/page', 'flexible-minimum-order' ); ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
								<p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Where visitors should be redirected (relative or absolute URL)', 'flexible-minimum-order' ); ?></p>
							</div>
							
							<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
								<div>
									<label for="redirect-type" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
										<?php esc_html_e( 'Redirect Type', 'flexible-minimum-order' ); ?>
									</label>
									<select id="redirect-type" name="redirect_type" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #fff;">
										<option value="301"><?php esc_html_e( '301 - Permanent', 'flexible-minimum-order' ); ?></option>
										<option value="302"><?php esc_html_e( '302 - Temporary', 'flexible-minimum-order' ); ?></option>
										<option value="410"><?php esc_html_e( '410 - Gone', 'flexible-minimum-order' ); ?></option>
									</select>
								</div>
								
								<div style="display: flex; align-items: flex-end;">
									<label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd; width: 100%; height: 42px;">
										<input type="checkbox" id="redirect-enabled" name="enabled" value="1" checked style="margin: 0;">
										<span style="font-weight: 500;"><?php esc_html_e( 'Enabled', 'flexible-minimum-order' ); ?></span>
									</label>
								</div>
							</div>
						</div>
						
						<div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e0e0e0;">
							<button type="button" id="flexmior-cancel-redirect" style="padding: 10px 20px; background: #f0f0f0; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; font-weight: 500; color: #555;"><?php esc_html_e( 'Cancel', 'flexible-minimum-order' ); ?></button>
							<button type="submit" style="padding: 10px 25px; background: #2271b1; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; font-size: 14px;"><?php esc_html_e( 'Save Redirect', 'flexible-minimum-order' ); ?></button>
						</div>
					</form>
				</div>
			</div>
			
			<style>
			#flexmior-close-redirect-modal:hover {
				background: #f0f0f0 !important;
				color: #333 !important;
			}
			#flexmior-redirect-modal input[type="text"],
			#flexmior-redirect-modal select {
				transition: border-color 0.2s;
			}
			#flexmior-redirect-modal input[type="text"]:focus,
			#flexmior-redirect-modal select:focus {
				outline: none;
				border-color: #2271b1;
				box-shadow: 0 0 0 2px rgba(34, 113, 177, 0.1);
			}
			#flexmior-redirect-modal button[type="submit"]:hover {
				background: #135e96 !important;
			}
			#flexmior-redirect-modal button[type="button"]:hover {
				background: #e0e0e0 !important;
			}
			</style>

			<!-- Information Section - Compact -->
			<div class="fmo-card" style="margin-top: 20px;">
				<div style="background: #fff; padding: 25px; border-radius: 8px;">
					<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px; margin-bottom: 25px;">
						<div style="background: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 3px solid #0073aa;">
							<h4 style="font-size: 15px; color: #0073aa; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '🔍 SEO Benefits', 'flexible-minimum-order' ); ?></h4>
							<p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Preserve rankings and link equity when moving content.', 'flexible-minimum-order' ); ?></p>
						</div>
						<div style="background: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 3px solid #28a745;">
							<h4 style="font-size: 15px; color: #28a745; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '🔗 Fix Broken Links', 'flexible-minimum-order' ); ?></h4>
							<p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Prevent 404 errors and improve user experience.', 'flexible-minimum-order' ); ?></p>
						</div>
						<div style="background: #f8f9fa; padding: 15px; border-radius: 6px; border-left: 3px solid #ffc107;">
							<h4 style="font-size: 15px; color: #d39e00; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '📦 Product Management', 'flexible-minimum-order' ); ?></h4>
							<p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Redirect old product URLs when updating slugs.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>
					
					<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 15px;">
						<div style="background: #fff3cd; padding: 15px; border-radius: 6px; border: 1px solid #ffc107;">
							<h4 style="font-size: 15px; color: #856404; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '301 - Permanent', 'flexible-minimum-order' ); ?></h4>
							<p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Content permanently moved. SEO value transferred.', 'flexible-minimum-order' ); ?></p>
						</div>
						<div style="background: #d1ecf1; padding: 15px; border-radius: 6px; border: 1px solid #17a2b8;">
							<h4 style="font-size: 15px; color: #0c5460; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '302 - Temporary', 'flexible-minimum-order' ); ?></h4>
							<p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Temporary move. Original URL stays indexed.', 'flexible-minimum-order' ); ?></p>
						</div>
						<div style="background: #f8d7da; padding: 15px; border-radius: 6px; border: 1px solid #dc3545;">
							<h4 style="font-size: 15px; color: #721c24; margin: 0 0 8px 0; font-weight: 600;"><?php esc_html_e( '410 - Gone', 'flexible-minimum-order' ); ?></h4>
							<p style="font-size: 13px; line-height: 1.6; color: #555; margin: 0;"><?php esc_html_e( 'Content permanently deleted. Remove from index.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	
	<script>
	jQuery(document).ready(function($) {
		var redirectNonce = '<?php echo esc_js( wp_create_nonce( 'flexmior_redirects_nonce' ) ); ?>';
		
		// Зареждане на редиректи.
		function loadRedirects() {
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'flexmior_get_redirects',
					nonce: redirectNonce
				},
				success: function(response) {
					if (response.success && response.data.redirects) {
						displayRedirects(response.data.redirects);
					} else {
						$('#flexmior-redirects-list').html('<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No redirects found.', 'flexible-minimum-order' ) ); ?></p></div>');
					}
				},
				error: function() {
					$('#flexmior-redirects-list').html('<div style="text-align: center; padding: 40px; color: #dc3545;"><p><?php echo esc_js( __( 'Error loading redirects.', 'flexible-minimum-order' ) ); ?></p></div>');
				}
			});
		}
		
		// Показване на редиректи.
		function displayRedirects(redirects) {
			if (redirects.length === 0) {
				$('#flexmior-redirects-list').html('<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No redirects found. Click "Add Redirect" to create one.', 'flexible-minimum-order' ) ); ?></p></div>');
				return;
			}
			
			var html = '<table class="wp-list-table widefat fixed striped" style="margin-top: 0;"><thead><tr>';
			html += '<th style="width: 25%;"><?php echo esc_js( __( 'Source URL', 'flexible-minimum-order' ) ); ?></th>';
			html += '<th style="width: 25%;"><?php echo esc_js( __( 'Target URL', 'flexible-minimum-order' ) ); ?></th>';
			html += '<th style="width: 8%;"><?php echo esc_js( __( 'Type', 'flexible-minimum-order' ) ); ?></th>';
			html += '<th style="width: 8%;"><?php echo esc_js( __( 'Hits', 'flexible-minimum-order' ) ); ?></th>';
			html += '<th style="width: 8%;"><?php echo esc_js( __( 'Status', 'flexible-minimum-order' ) ); ?></th>';
			html += '<th style="width: 26%;"><?php echo esc_js( __( 'Actions', 'flexible-minimum-order' ) ); ?></th>';
			html += '</tr></thead><tbody>';
			
			redirects.forEach(function(redirect) {
				var statusClass = redirect.enabled == 1 ? 'enabled' : 'disabled';
				var statusText = redirect.enabled == 1 ? '<?php echo esc_js( __( 'Enabled', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Disabled', 'flexible-minimum-order' ) ); ?>';
				var typeLabel = redirect.redirect_type == '301' ? '301' : (redirect.redirect_type == '302' ? '302' : '410');
				
				html += '<tr>';
				html += '<td><code style="font-size: 12px; word-break: break-all;">' + escapeHtml(redirect.source_url) + '</code></td>';
				html += '<td><code style="font-size: 12px; word-break: break-all;">' + escapeHtml(redirect.target_url) + '</code></td>';
				var typeColor = redirect.redirect_type == '301' ? '#ffc107' : (redirect.redirect_type == '302' ? '#17a2b8' : '#dc3545');
				html += '<td><span class="fmo-status-badge" style="background: ' + typeColor + '; color: #fff; padding: 3px 8px; border-radius: 3px; font-size: 11px; font-weight: 600;">' + typeLabel + '</span></td>';
				html += '<td style="text-align: center;"><strong>' + redirect.hit_count + '</strong></td>';
				html += '<td><span class="fmo-status-badge ' + statusClass + '">' + statusText + '</span></td>';
				html += '<td style="white-space: nowrap;">';
				html += '<button type="button" class="button button-small edit-redirect" data-id="' + redirect.id + '" style="margin-right: 5px; margin-bottom: 5px;"><?php echo esc_js( __( 'Edit', 'flexible-minimum-order' ) ); ?></button>';
				html += '<button type="button" class="button button-small toggle-redirect" data-id="' + redirect.id + '" data-enabled="' + redirect.enabled + '" style="margin-right: 5px; margin-bottom: 5px;">' + (redirect.enabled == 1 ? '<?php echo esc_js( __( 'Disable', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Enable', 'flexible-minimum-order' ) ); ?>') + '</button>';
				html += '<button type="button" class="button button-small delete-redirect" data-id="' + redirect.id + '" style="color: #dc3545; margin-bottom: 5px;"><?php echo esc_js( __( 'Delete', 'flexible-minimum-order' ) ); ?></button>';
				html += '</td>';
				html += '</tr>';
			});
			
			html += '</tbody></table>';
			$('#flexmior-redirects-list').html(html);
		}
		
		// Escape HTML.
		function escapeHtml(text) {
			var map = {
				'&': '&amp;',
				'<': '&lt;',
				'>': '&gt;',
				'"': '&quot;',
				"'": '&#039;'
			};
			return text.replace(/[&<>"']/g, function(m) { return map[m]; });
		}
		
		// Отваряне на модал за добавяне.
		$('#flexmior-add-redirect').on('click', function() {
			$('#redirect-id').val('0');
			$('#redirect-source-url').val('');
			$('#redirect-target-url').val('');
			$('#redirect-type').val('301');
			$('#redirect-enabled').prop('checked', true);
			$('#redirect-modal-title').text('<?php echo esc_js( __( 'Add New Redirect', 'flexible-minimum-order' ) ); ?>');
			$('#flexmior-redirect-modal').css('display', 'flex');
		});
		
		// Затваряне на модал.
		$('#flexmior-cancel-redirect, #flexmior-close-redirect-modal, #flexmior-redirect-modal').on('click', function(e) {
			if (e.target === this || $(e.target).is('#flexmior-close-redirect-modal, #flexmior-cancel-redirect')) {
				$('#flexmior-redirect-modal').css('display', 'none');
			}
		});
		
		// Запазване на редирект.
		$('#flexmior-redirect-form').on('submit', function(e) {
			e.preventDefault();
			
			var data = {
				action: 'flexmior_save_redirect',
				nonce: redirectNonce,
				id: $('#redirect-id').val(),
				source_url: $('#redirect-source-url').val(),
				target_url: $('#redirect-target-url').val(),
				redirect_type: $('#redirect-type').val(),
				enabled: $('#redirect-enabled').is(':checked') ? 1 : 0
			};
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: data,
				success: function(response) {
					if (response.success) {
						$('#flexmior-redirect-modal').css('display', 'none');
						loadRedirects();
						alert(response.data.message || '<?php echo esc_js( __( 'Redirect saved successfully.', 'flexible-minimum-order' ) ); ?>');
					} else {
						alert(response.data.message || '<?php echo esc_js( __( 'Error saving redirect.', 'flexible-minimum-order' ) ); ?>');
					}
				},
				error: function() {
					alert('<?php echo esc_js( __( 'Error saving redirect.', 'flexible-minimum-order' ) ); ?>');
				}
			});
		});
		
		// Редактиране на редирект.
		$(document).on('click', '.edit-redirect', function() {
			var id = $(this).data('id');
			var row = $(this).closest('tr');
			var sourceUrl = row.find('td:eq(0) code').text();
			var targetUrl = row.find('td:eq(1) code').text();
			var type = row.find('td:eq(2) .fmo-status-badge').text().trim();
			
			$('#redirect-modal-title').text('<?php echo esc_js( __( 'Edit Redirect', 'flexible-minimum-order' ) ); ?>');
			$('#redirect-id').val(id);
			$('#redirect-source-url').val(sourceUrl);
			$('#redirect-target-url').val(targetUrl);
			$('#redirect-type').val(type);
			$('#redirect-enabled').prop('checked', row.find('.toggle-redirect').data('enabled') == 1);
			$('#flexmior-redirect-modal').css('display', 'flex');
		});
		
		// Превключване на редирект.
		$(document).on('click', '.toggle-redirect', function() {
			var id = $(this).data('id');
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'flexmior_toggle_redirect',
					nonce: redirectNonce,
					id: id
				},
				success: function(response) {
					if (response.success) {
						loadRedirects();
					} else {
						alert(response.data.message || '<?php echo esc_js( __( 'Error toggling redirect.', 'flexible-minimum-order' ) ); ?>');
					}
				},
				error: function() {
					alert('<?php echo esc_js( __( 'Error toggling redirect.', 'flexible-minimum-order' ) ); ?>');
				}
			});
		});
		
		// Изтриване на редирект.
		$(document).on('click', '.delete-redirect', function() {
			if (!confirm('<?php echo esc_js( __( 'Are you sure you want to delete this redirect?', 'flexible-minimum-order' ) ); ?>')) {
				return;
			}
			
			var id = $(this).data('id');
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'flexmior_delete_redirect',
					nonce: redirectNonce,
					id: id
				},
				success: function(response) {
					if (response.success) {
						loadRedirects();
						alert(response.data.message || '<?php echo esc_js( __( 'Redirect deleted successfully.', 'flexible-minimum-order' ) ); ?>');
					} else {
						alert(response.data.message || '<?php echo esc_js( __( 'Error deleting redirect.', 'flexible-minimum-order' ) ); ?>');
					}
				},
				error: function() {
					alert('<?php echo esc_js( __( 'Error deleting redirect.', 'flexible-minimum-order' ) ); ?>');
				}
			});
		});
		
		// Зареждане на редиректи при зареждане на страницата.
		loadRedirects();
	});
	</script>
	<?php
