<?php
/**
 * View: checkout_field_editor_page_html
 *
 * Rendered inside Flexmior_Settings_Page::checkout_field_editor_page_html().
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
	<style>
		/* Drag & drop styling for sortable fields. */
		.fmo-drag-handle { cursor: move; }
		.fmo-field-card:hover .fmo-drag-handle { opacity: 1 !important; }
		.fmo-fields-group .ui-sortable-helper { box-shadow: 0 6px 24px rgba(0,0,0,0.15) !important; transform: rotate(1deg); }
		.fmo-fields-group .ui-sortable-placeholder {
			visibility: visible !important;
			background: #f0f6ff !important;
			border: 2px dashed #2271b1 !important;
			box-shadow: none !important;
		}
		#fields-sortable tbody tr.ui-sortable-helper { display: table-row !important; background: #fff; box-shadow: 0 4px 12px rgba(0,0,0,0.12); }
		#fields-sortable tbody tr.ui-sortable-placeholder { background: #f0f6ff; border: 2px dashed #2271b1; height: 60px; }
	</style>
	<div class="wrap fmo-admin">
		<div class="fmo-header">
			<h1 class="fmo-title"><?php esc_html_e( 'Checkout Field Editor', 'flexible-minimum-order' ); ?></h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Customize checkout fields. Add, remove, reorder, and modify checkout form fields without coding.', 'flexible-minimum-order' ); ?></p>
		</div>
		
		<div class="fmo-settings-container">
			<!-- Field Management Interface -->
			<div class="fmo-card" style="margin-bottom: 30px;">
				<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
					<h2 class="fmo-card-title" style="margin: 0;"><?php esc_html_e( 'Manage Checkout Fields', 'flexible-minimum-order' ); ?></h2>
					<button type="button" id="flexmior-add-checkout-field" class="fmo-btn fmo-btn-primary"><?php esc_html_e( '+ Add Field', 'flexible-minimum-order' ); ?></button>
				</div>
				
				<div id="flexmior-fields-list" style="margin-top: 20px;">
					<div style="text-align: center; padding: 40px; color: #999;">
						<p><?php esc_html_e( 'Loading fields...', 'flexible-minimum-order' ); ?></p>
					</div>
				</div>
			</div>

			<!-- Field Form Modal -->
			<div id="flexmior-field-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center; overflow-y: auto; padding: 20px;">
				<div style="background: #fff; padding: 30px; border-radius: 8px; max-width: 700px; width: 100%; max-height: 90vh; margin: 0 auto; box-shadow: 0 4px 20px rgba(0,0,0,0.15); position: relative; overflow-y: auto;">
					<button type="button" id="flexmior-close-field-modal" style="position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 28px; color: #666; cursor: pointer; padding: 0; width: 30px; height: 30px; line-height: 28px; text-align: center; border-radius: 50%; transition: all 0.2s;">&times;</button>
					<h2 style="margin: 0 0 25px 0; font-size: 22px; color: #333; font-weight: 600;"><?php esc_html_e( 'Add New Field', 'flexible-minimum-order' ); ?></h2>
					
					<form id="flexmior-field-form" style="margin: 0;">
						<input type="hidden" id="field-id" name="id" value="0">
						
						<!-- Основни настройки -->
						<div style="background: #f8f9fa; padding: 20px; border-radius: 6px; margin-bottom: 20px;">
							<h3 style="margin: 0 0 15px 0; font-size: 16px; color: #333; font-weight: 600;"><?php esc_html_e( 'Basic Settings', 'flexible-minimum-order' ); ?></h3>
							
							<div style="margin-bottom: 15px;">
								<label for="field-label" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
									<?php esc_html_e( 'Field Label', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
								</label>
								<input type="text" id="field-label" name="field_label" placeholder="<?php esc_attr_e( 'e.g., Company Name', 'flexible-minimum-order' ); ?>" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
							</div>
							
							<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
								<div>
									<label for="field-type" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
										<?php esc_html_e( 'Field Type', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
									</label>
									<select id="field-type" name="field_type" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #fff;">
										<option value="text"><?php esc_html_e( 'Text', 'flexible-minimum-order' ); ?></option>
										<option value="textarea"><?php esc_html_e( 'Textarea', 'flexible-minimum-order' ); ?></option>
										<option value="email"><?php esc_html_e( 'Email', 'flexible-minimum-order' ); ?></option>
										<option value="tel"><?php esc_html_e( 'Phone', 'flexible-minimum-order' ); ?></option>
										<option value="number"><?php esc_html_e( 'Number', 'flexible-minimum-order' ); ?></option>
										<option value="select"><?php esc_html_e( 'Select Dropdown', 'flexible-minimum-order' ); ?></option>
										<option value="radio"><?php esc_html_e( 'Radio Buttons', 'flexible-minimum-order' ); ?></option>
										<option value="checkbox"><?php esc_html_e( 'Checkbox', 'flexible-minimum-order' ); ?></option>
										<option value="date"><?php esc_html_e( 'Date', 'flexible-minimum-order' ); ?></option>
									</select>
								</div>
								
								<div>
									<label for="field-position" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
										<?php esc_html_e( 'Position', 'flexible-minimum-order' ); ?>
									</label>
									<select id="field-position" name="field_position" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; background: #fff;">
										<option value="billing"><?php esc_html_e( 'Billing', 'flexible-minimum-order' ); ?></option>
										<option value="shipping"><?php esc_html_e( 'Shipping', 'flexible-minimum-order' ); ?></option>
										<option value="order"><?php esc_html_e( 'Order Notes', 'flexible-minimum-order' ); ?></option>
									</select>
								</div>
							</div>
							
							<div id="field-options-container" style="margin-bottom: 15px; display: none;">
								<label for="field-options" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
									<?php esc_html_e( 'Options', 'flexible-minimum-order' ); ?>
								</label>
								<textarea id="field-options" name="field_options" rows="4" placeholder="<?php esc_attr_e( 'One option per line&#10;Example:&#10;Option 1&#10;Option 2', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
								<p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'One option per line. For key:value format, use: key:Value', 'flexible-minimum-order' ); ?></p>
							</div>
							
							<div>
								<label for="field-placeholder" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
									<?php esc_html_e( 'Placeholder Text', 'flexible-minimum-order' ); ?>
								</label>
								<input type="text" id="field-placeholder" name="field_placeholder" placeholder="<?php esc_attr_e( 'e.g., Enter your company name', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
							</div>
						</div>
						
						<!-- Опции -->
						<div style="background: #f8f9fa; padding: 20px; border-radius: 6px; margin-bottom: 20px;">
							<h3 style="margin: 0 0 15px 0; font-size: 16px; color: #333; font-weight: 600;"><?php esc_html_e( 'Options', 'flexible-minimum-order' ); ?></h3>
							
							<div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
								<label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
									<input type="checkbox" id="field-required" name="field_required" value="1" style="margin: 0;">
									<span style="font-weight: 500;"><?php esc_html_e( 'Required Field', 'flexible-minimum-order' ); ?></span>
								</label>
								
								<label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
									<input type="checkbox" id="field-enabled" name="field_enabled" value="1" checked style="margin: 0;">
									<span style="font-weight: 500;"><?php esc_html_e( 'Enabled', 'flexible-minimum-order' ); ?></span>
								</label>
								
								<label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
									<input type="checkbox" id="field-show-in-email" name="field_show_in_email" value="1" checked style="margin: 0;">
									<span style="font-weight: 500;"><?php esc_html_e( 'Show in Email', 'flexible-minimum-order' ); ?></span>
								</label>
								
								<label style="display: flex; align-items: center; gap: 10px; cursor: pointer; padding: 8px; background: #fff; border-radius: 4px; border: 1px solid #ddd;">
									<input type="checkbox" id="field-show-in-order" name="field_show_in_order" value="1" checked style="margin: 0;">
									<span style="font-weight: 500;"><?php esc_html_e( 'Show in Order', 'flexible-minimum-order' ); ?></span>
								</label>
							</div>
						</div>
						
						<!-- Разширени настройки (скрити по подразбиране) -->
						<div style="margin-bottom: 20px;">
							<button type="button" id="toggle-advanced-settings" style="width: 100%; padding: 12px; background: #f0f0f0; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; font-weight: 500; color: #555; text-align: left; display: flex; justify-content: space-between; align-items: center;">
								<span><?php esc_html_e( 'Advanced Settings', 'flexible-minimum-order' ); ?></span>
								<span id="advanced-toggle-icon" style="font-size: 18px;">▼</span>
							</button>
							
							<div id="advanced-settings" style="display: none; background: #f8f9fa; padding: 20px; border-radius: 6px; margin-top: 10px; border: 1px solid #e0e0e0;">
								<div style="margin-bottom: 15px;">
									<label for="field-key" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
										<?php esc_html_e( 'Field Key', 'flexible-minimum-order' ); ?>
									</label>
									<input type="text" id="field-key" name="field_key" placeholder="<?php esc_attr_e( 'Auto-generated if empty', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
									<p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Unique identifier. Leave empty to auto-generate from label.', 'flexible-minimum-order' ); ?></p>
								</div>
								
								<div style="margin-bottom: 15px;">
									<label for="field-description" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
										<?php esc_html_e( 'Help Text', 'flexible-minimum-order' ); ?>
									</label>
									<textarea id="field-description" name="field_description" rows="2" placeholder="<?php esc_attr_e( 'Help text shown below the field', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
								</div>
								
								<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
									<div>
										<label for="field-default-value" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
											<?php esc_html_e( 'Default Value', 'flexible-minimum-order' ); ?>
										</label>
										<input type="text" id="field-default-value" name="field_default_value" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
									</div>
									
									<div>
										<label for="field-priority" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
											<?php esc_html_e( 'Priority', 'flexible-minimum-order' ); ?>
										</label>
										<input type="number" id="field-priority" name="field_priority" value="100" min="1" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
										<p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Use drag & drop to reorder', 'flexible-minimum-order' ); ?></p>
									</div>
								</div>
								
								<div style="margin-top: 15px;">
									<label for="field-validation" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
										<?php esc_html_e( 'Validation', 'flexible-minimum-order' ); ?>
									</label>
									<select id="field-validation" name="field_validation" multiple style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; min-height: 80px;">
										<option value="email"><?php esc_html_e( 'Email', 'flexible-minimum-order' ); ?></option>
										<option value="phone"><?php esc_html_e( 'Phone', 'flexible-minimum-order' ); ?></option>
										<option value="numeric"><?php esc_html_e( 'Numeric', 'flexible-minimum-order' ); ?></option>
									</select>
									<p style="margin: 5px 0 0 0; font-size: 12px; color: #666;"><?php esc_html_e( 'Hold Ctrl/Cmd to select multiple', 'flexible-minimum-order' ); ?></p>
								</div>
								
								<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
									<div>
										<label for="field-css-class" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
											<?php esc_html_e( 'CSS Class', 'flexible-minimum-order' ); ?>
										</label>
										<input type="text" id="field-css-class" name="field_css_class" placeholder="form-row-wide" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
									</div>
									
									<div>
										<label for="field-wrapper-class" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
											<?php esc_html_e( 'Wrapper CSS Class', 'flexible-minimum-order' ); ?>
										</label>
										<input type="text" id="field-wrapper-class" name="field_wrapper_class" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
									</div>
								</div>
							</div>
						</div>
						
						<!-- Бутони -->
						<div style="display: flex; gap: 10px; justify-content: flex-end; padding-top: 15px; border-top: 1px solid #e0e0e0;">
							<button type="button" id="flexmior-cancel-field" style="padding: 10px 20px; background: #f0f0f0; border: 1px solid #ddd; border-radius: 4px; cursor: pointer; font-weight: 500; color: #555;"><?php esc_html_e( 'Cancel', 'flexible-minimum-order' ); ?></button>
							<button type="submit" style="padding: 10px 25px; background: #2271b1; color: #fff; border: none; border-radius: 4px; cursor: pointer; font-weight: 500; font-size: 14px;"><?php esc_html_e( 'Save Field', 'flexible-minimum-order' ); ?></button>
						</div>
					</form>
				</div>
			</div>
			
			<style>
			#flexmior-close-field-modal:hover {
				background: #f0f0f0 !important;
				color: #333 !important;
			}
			#flexmior-field-modal input[type="text"],
			#flexmior-field-modal input[type="number"],
			#flexmior-field-modal textarea,
			#flexmior-field-modal select {
				transition: border-color 0.2s;
			}
			#flexmior-field-modal input[type="text"]:focus,
			#flexmior-field-modal input[type="number"]:focus,
			#flexmior-field-modal textarea:focus,
			#flexmior-field-modal select:focus {
				outline: none;
				border-color: #2271b1;
				box-shadow: 0 0 0 2px rgba(34, 113, 177, 0.1);
			}
			#flexmior-field-modal button[type="submit"]:hover {
				background: #135e96 !important;
			}
			#flexmior-field-modal button[type="button"]:hover {
				background: #e0e0e0 !important;
			}
			</style>
		</div>
	</div>
	
	<script>
	jQuery(document).ready(function($) {
		var fieldsNonce = '<?php echo esc_js( wp_create_nonce( 'flexmior_checkout_fields_nonce' ) ); ?>';
		
		// Показване/скриване на опциите според типа на полето.
		$('#field-type').on('change', function() {
			var type = $(this).val();
			if (['select', 'radio', 'checkbox'].indexOf(type) !== -1) {
				$('#field-options-container').slideDown();
			} else {
				$('#field-options-container').slideUp();
			}
		});
		
		// Toggle за разширени настройки.
		$('#toggle-advanced-settings').on('click', function() {
			var $advanced = $('#advanced-settings');
			var $icon = $('#advanced-toggle-icon');
			if ($advanced.is(':visible')) {
				$advanced.slideUp();
				$icon.text('▼');
			} else {
				$advanced.slideDown();
				$icon.text('▲');
			}
		});
		
		// Автоматично генериране на field key от label.
		$('#field-label').on('blur', function() {
			var $keyField = $('#field-key');
			if (!$keyField.val() || $keyField.data('auto-generated')) {
				var label = $(this).val();
				if (label) {
					var key = label.toLowerCase()
						.replace(/[^a-z0-9]+/g, '_')
						.replace(/^_+|_+$/g, '');
					if (key) {
						$keyField.val('custom_' + key);
						$keyField.data('auto-generated', true);
					}
				}
			}
		});
		
		// Премахваме auto-generated флага когато потребителят редактира key ръчно.
		$('#field-key').on('input', function() {
			$(this).data('auto-generated', false);
		});
		
		// Зареждане на полета.
		function loadFields() {
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'flexmior_get_checkout_fields',
					nonce: fieldsNonce
				},
				success: function(response) {
					if (response.success) {
						displayFields(
							response.data.fields || [],
							response.data.default_fields || [],
							response.data.hidden_default_fields || [],
							response.data.default_fields_required || {},
							response.data.default_fields_priority || {},
							response.data.default_fields_custom || {}
						);
					} else {
						$('#flexmior-fields-list').html('<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No fields found.', 'flexible-minimum-order' ) ); ?></p></div>');
					}
				},
				error: function() {
					$('#flexmior-fields-list').html('<div style="text-align: center; padding: 40px; color: #dc3545;"><p><?php echo esc_js( __( 'Error loading fields.', 'flexible-minimum-order' ) ); ?></p></div>');
				}
			});
		}
		
		// Показване на полета.
		function displayFields(customFields, defaultFields, hiddenDefaultFields, defaultFieldsRequired, defaultFieldsPriority, defaultFieldsCustom) {
			var html = '';
			defaultFieldsCustom = defaultFieldsCustom || {};
			
			// Показваме стандартните полета.
			if (defaultFields && defaultFields.length > 0) {
				// Сортираме полетата според priority настройките.
				defaultFields.sort(function(a, b) {
					var priorityA = defaultFieldsPriority[a.field_key] !== undefined ? defaultFieldsPriority[a.field_key] : a.field_priority;
					var priorityB = defaultFieldsPriority[b.field_key] !== undefined ? defaultFieldsPriority[b.field_key] : b.field_priority;
					return priorityA - priorityB;
				});
				
				// Групираме полетата по позиция.
				var fieldsByPosition = {
					'billing': [],
					'shipping': [],
					'order': []
				};
				
				defaultFields.forEach(function(field) {
					if (fieldsByPosition[field.field_position]) {
						fieldsByPosition[field.field_position].push(field);
					}
				});
				
				html += '<div class="fmo-card" style="margin-bottom: 20px; background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">';
				html += '<div style="background: #2271b1; padding: 14px 20px; border-bottom: 1px solid #e5e7eb;">';
				html += '<div style="display: flex; align-items: center; justify-content: space-between;">';
				html += '<h3 style="margin: 0; font-size: 15px; font-weight: 600; color: #fff; display: flex; align-items: center; gap: 10px;">';
				html += '<span class="dashicons dashicons-admin-settings" style="font-size: 18px; width: 18px; height: 18px;"></span>';
				html += '<?php echo esc_js( __( 'Default WooCommerce Fields', 'flexible-minimum-order' ) ); ?>';
				html += '</h3>';
				html += '<span style="font-size: 13px; font-weight: 500; color: rgba(255,255,255,0.9); background: rgba(255,255,255,0.15); padding: 4px 10px; border-radius: 12px;">' + defaultFields.length + ' <?php echo esc_js( __( 'fields', 'flexible-minimum-order' ) ); ?></span>';
				html += '</div>';
				html += '</div>';
				
				// Показваме всяка позиция отделно.
				var positionLabels = {
					'billing': { label: '<?php echo esc_js( __( 'Billing Fields', 'flexible-minimum-order' ) ); ?>', icon: 'dashicons-admin-users', color: '#1976d2', bg: '#e3f2fd' },
					'shipping': { label: '<?php echo esc_js( __( 'Shipping Fields', 'flexible-minimum-order' ) ); ?>', icon: 'dashicons-cart', color: '#388e3c', bg: '#e8f5e9' },
					'order': { label: '<?php echo esc_js( __( 'Order Fields', 'flexible-minimum-order' ) ); ?>', icon: 'dashicons-clipboard', color: '#f57c00', bg: '#fff3e0' }
				};
				
				Object.keys(fieldsByPosition).forEach(function(position) {
					var positionFields = fieldsByPosition[position];
					if (positionFields.length === 0) return;
					
					var posInfo = positionLabels[position] || { label: position, icon: 'dashicons-admin-generic', color: '#757575', bg: '#f5f5f5' };
					
					html += '<div style="margin-bottom: 30px; padding: 0 20px 20px 20px;">';
					html += '<div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 2px solid ' + posInfo.color + ';">';
					html += '<span class="dashicons ' + posInfo.icon + '" style="font-size: 20px; width: 20px; height: 20px; color: ' + posInfo.color + ';"></span>';
					html += '<h4 style="margin: 0; font-size: 14px; font-weight: 600; color: #1d2327;">' + posInfo.label + '</h4>';
					html += '<span style="margin-left: auto; font-size: 12px; color: #646970; background: ' + posInfo.bg + '; padding: 2px 8px; border-radius: 10px;">' + positionFields.length + '</span>';
					html += '</div>';
					// Flexbox (not CSS grid) — jQuery UI sortable cannot compute positions correctly in a grid container.
					html += '<div class="fmo-fields-group fmo-fields-group-' + position + '" data-position="' + position + '" style="display: flex; flex-wrap: wrap; gap: 16px;">';
					
					positionFields.forEach(function(field, index) {
					var isHidden = hiddenDefaultFields.indexOf(field.field_key) !== -1;
					var statusClass = isHidden ? 'disabled' : 'enabled';
					var statusText = isHidden ? '<?php echo esc_js( __( 'Hidden', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Visible', 'flexible-minimum-order' ) ); ?>';
					
					// Проверяваме required статуса (ако е променен, използваме новата стойност)
					var isRequired = defaultFieldsRequired[field.field_key] !== undefined ? defaultFieldsRequired[field.field_key] == 1 : field.field_required == 1;
					
					// Икони за различните типове.
					var typeIcons = {
						'text': 'dashicons-editor-textcolor',
						'email': 'dashicons-email',
						'tel': 'dashicons-phone',
						'textarea': 'dashicons-editor-paragraph',
						'select': 'dashicons-arrow-down-alt2',
						'radio': 'dashicons-marker',
						'checkbox': 'dashicons-yes-alt',
						'country': 'dashicons-admin-site',
						'state': 'dashicons-location',
						'date': 'dashicons-calendar-alt'
					};
					var typeIcon = typeIcons[field.field_type] || 'dashicons-admin-generic';
					
					// Цветове за позициите.
					var positionColors = {
						'billing': { bg: '#e3f2fd', color: '#1976d2', icon: 'dashicons-admin-users' },
						'shipping': { bg: '#e8f5e9', color: '#388e3c', icon: 'dashicons-cart' },
						'order': { bg: '#fff3e0', color: '#f57c00', icon: 'dashicons-clipboard' }
					};
					var posColor = positionColors[field.field_position] || { bg: '#f5f5f5', color: '#757575', icon: 'dashicons-admin-generic' };
					
					var cardOpacity = isHidden ? '0.7' : '1';
					var cardBorder = isHidden ? '1px dashed #e5e7eb' : '1px solid #e5e7eb';
					var cardBg = isHidden ? '#fafafa' : '#fff';
					
					// flex-basis: 320px matches the previous grid minmax(320px, 1fr) behaviour.
					html += '<div data-field-key="' + escapeHtml(field.field_key) + '" class="fmo-field-card" style="background: ' + cardBg + '; border: ' + cardBorder + '; border-radius: 8px; padding: 16px; transition: all 0.2s ease; position: relative; opacity: ' + cardOpacity + '; box-shadow: 0 1px 3px rgba(0,0,0,0.05); flex: 1 1 320px; min-width: 320px; max-width: calc(50% - 8px); box-sizing: border-box;">';
					
					// Hidden badge.
					if (isHidden) {
						html += '<div style="position: absolute; top: -8px; right: 12px; background: #646970; color: #fff; padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px;"><?php echo esc_js( __( 'Hidden', 'flexible-minimum-order' ) ); ?></div>';
					}
					
					// Drag handle — sortable "handle" selector points at this element so buttons stay clickable.
					html += '<div class="fmo-drag-handle" style="position: absolute; top: 12px; right: 12px; cursor: move; color: #646970; opacity: 0.5; transition: opacity 0.2s; padding: 4px; z-index: 2;">';
					html += '<span class="dashicons dashicons-move" style="font-size: 18px; width: 18px; height: 18px;"></span>';
					html += '</div>';
					
					// Header с label и required badge.
					var displayLabel = (defaultFieldsCustom[field.field_key] && defaultFieldsCustom[field.field_key].label) ? defaultFieldsCustom[field.field_key].label : field.field_label;
					html += '<div style="display: flex; align-items: flex-start; gap: 10px; margin-bottom: 12px; padding-right: 30px;">';
					html += '<div style="flex: 1;">';
					html += '<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 4px;">';
					html += '<span class="dashicons ' + typeIcon + '" style="font-size: 20px; width: 20px; height: 20px; color: #2271b1;"></span>';
					html += '<h4 style="margin: 0; font-size: 14px; font-weight: 600; color: #1d2327; line-height: 1.4;">' + escapeHtml(displayLabel) + '</h4>';
					if (isRequired) {
						html += '<span style="display: inline-flex; align-items: center; justify-content: center; width: 18px; height: 18px; background: #f8d7da; color: #721c24; border-radius: 50%; font-size: 11px; font-weight: 700; flex-shrink: 0;">*</span>';
					}
					html += '</div>';
					html += '<code style="display: block; background: #f8f9fa; padding: 4px 8px; border-radius: 4px; font-size: 11px; color: #646970; font-family: \'Monaco\', \'Menlo\', monospace; border: 1px solid #e5e7eb; margin-top: 6px; word-break: break-all;">' + escapeHtml(field.field_key) + '</code>';
					html += '</div>';
					html += '</div>';
					
					// Meta информация в grid.
					html += '<div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 14px;">';
					
					// Type.
					html += '<div style="display: flex; align-items: center; gap: 6px; padding: 6px 10px; background: #f8f9fa; border-radius: 4px; border: 1px solid #e5e7eb;">';
					html += '<span style="font-size: 11px; color: #646970; font-weight: 500; text-transform: uppercase; letter-spacing: 0.3px;"><?php echo esc_js( __( 'Type', 'flexible-minimum-order' ) ); ?>:</span>';
					html += '<span style="font-size: 12px; color: #1d2327; font-weight: 600; margin-left: auto; text-transform: capitalize;">' + escapeHtml(field.field_type) + '</span>';
					html += '</div>';
					
					// Position.
					html += '<div style="display: flex; align-items: center; gap: 6px; padding: 6px 10px; background: ' + posColor.bg + '; border-radius: 4px; border: 1px solid ' + posColor.color + ';">';
					html += '<span class="dashicons ' + posColor.icon + '" style="font-size: 14px; width: 14px; height: 14px; color: ' + posColor.color + ';"></span>';
					html += '<span style="font-size: 12px; color: ' + posColor.color + '; font-weight: 600; text-transform: capitalize;">' + escapeHtml(field.field_position) + '</span>';
					html += '</div>';
					
					html += '</div>';
					
					// Status и Required в един ред.
					html += '<div style="display: flex; gap: 8px; margin-bottom: 14px;">';
					html += '<div style="flex: 1; display: flex; align-items: center; gap: 6px; padding: 6px 10px; background: #f8f9fa; border-radius: 4px; border: 1px solid #e5e7eb;">';
					html += '<span style="width: 8px; height: 8px; border-radius: 50%; background: ' + (isRequired ? '#46b450' : '#e5e7eb') + ';"></span>';
					html += '<span style="font-size: 11px; color: #646970; font-weight: 500;"><?php echo esc_js( __( 'Required', 'flexible-minimum-order' ) ); ?>:</span>';
					html += '<span style="font-size: 12px; color: #1d2327; font-weight: 600; margin-left: auto;">' + (isRequired ? '<?php echo esc_js( __( 'Yes', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'No', 'flexible-minimum-order' ) ); ?>') + '</span>';
					html += '</div>';
					html += '<div style="flex: 1;">';
					html += '<span class="fmo-status-badge ' + statusClass + '" style="display: inline-block; width: 100%; text-align: center;">' + statusText + '</span>';
					html += '</div>';
					html += '</div>';
					
					// Action buttons.
					var customLabel = (defaultFieldsCustom[field.field_key] && defaultFieldsCustom[field.field_key].label) ? defaultFieldsCustom[field.field_key].label : field.field_label;
					html += '<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px;">';
					html += '<button type="button" class="button button-small edit-default-field" data-field-key="' + escapeHtml(field.field_key) + '" data-field-label="' + escapeHtml(customLabel) + '" data-field-placeholder="' + escapeHtml((defaultFieldsCustom[field.field_key] && defaultFieldsCustom[field.field_key].placeholder) || field.field_placeholder || '') + '" data-field-description="' + escapeHtml((defaultFieldsCustom[field.field_key] && defaultFieldsCustom[field.field_key].description) || field.field_description || '') + '" style="padding: 6px 10px; height: auto; line-height: 1.3; font-size: 11px; border-radius: 4px; border: 1px solid #646970; background: #fff; color: #646970; transition: all 0.2s; font-weight: 500; cursor: pointer;">';
					html += '<span class="dashicons dashicons-edit" style="font-size: 13px; width: 13px; height: 13px; vertical-align: middle; margin-right: 3px;"></span>';
					html += '<?php echo esc_js( __( 'Edit', 'flexible-minimum-order' ) ); ?>';
					html += '</button>';
					html += '<button type="button" class="button button-small toggle-default-field" data-field-key="' + escapeHtml(field.field_key) + '" data-hidden="' + (isHidden ? '1' : '0') + '" style="padding: 6px 10px; height: auto; line-height: 1.3; font-size: 11px; border-radius: 4px; border: 1px solid ' + (isHidden ? '#46b450' : '#2271b1') + '; background: ' + (isHidden ? '#46b450' : '#fff') + '; color: ' + (isHidden ? '#fff' : '#2271b1') + '; transition: all 0.2s; font-weight: 500; cursor: pointer;">';
					html += '<span class="dashicons ' + (isHidden ? 'dashicons-visibility' : 'dashicons-hidden') + '" style="font-size: 13px; width: 13px; height: 13px; vertical-align: middle; margin-right: 3px;"></span>';
					html += (isHidden ? '<?php echo esc_js( __( 'Show', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Hide', 'flexible-minimum-order' ) ); ?>');
					html += '</button>';
					html += '<button type="button" class="button button-small toggle-default-required" data-field-key="' + escapeHtml(field.field_key) + '" data-required="' + (isRequired ? '1' : '0') + '" style="padding: 6px 10px; height: auto; line-height: 1.3; font-size: 11px; border-radius: 4px; border: 1px solid ' + (isRequired ? '#2271b1' : '#46b450') + '; background: ' + (isRequired ? '#fff' : '#46b450') + '; color: ' + (isRequired ? '#2271b1' : '#fff') + '; transition: all 0.2s; font-weight: 500; cursor: pointer;">';
					html += '<span class="dashicons ' + (isRequired ? 'dashicons-dismiss' : 'dashicons-yes-alt') + '" style="font-size: 13px; width: 13px; height: 13px; vertical-align: middle; margin-right: 3px;"></span>';
					html += (isRequired ? '<?php echo esc_js( __( 'Not Req', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Required', 'flexible-minimum-order' ) ); ?>');
					html += '</button>';
					html += '</div>';
					
					html += '</div>';
					});
					
					html += '</div>';
					html += '</div>';
				});
				
				html += '</div>';
			}
			
			// Показваме custom полетата.
			html += '<div>';
			html += '<h3 style="font-size: 18px; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #e5e7eb;"><?php echo esc_js( __( 'Custom Fields', 'flexible-minimum-order' ) ); ?></h3>';
			
			if (customFields.length === 0) {
				html += '<div style="text-align: center; padding: 40px; color: #999;"><p><?php echo esc_js( __( 'No custom fields found. Click "Add Field" to create one.', 'flexible-minimum-order' ) ); ?></p></div>';
			} else {
				html += '<table class="wp-list-table widefat fixed striped" id="fields-sortable" style="margin-top: 0;"><thead><tr>';
				html += '<th style="width: 30px;"><?php echo esc_js( __( 'Order', 'flexible-minimum-order' ) ); ?></th>';
				html += '<th style="width: 20%;"><?php echo esc_js( __( 'Label', 'flexible-minimum-order' ) ); ?></th>';
				html += '<th style="width: 15%;"><?php echo esc_js( __( 'Key', 'flexible-minimum-order' ) ); ?></th>';
				html += '<th style="width: 10%;"><?php echo esc_js( __( 'Type', 'flexible-minimum-order' ) ); ?></th>';
				html += '<th style="width: 10%;"><?php echo esc_js( __( 'Position', 'flexible-minimum-order' ) ); ?></th>';
				html += '<th style="width: 10%;"><?php echo esc_js( __( 'Priority', 'flexible-minimum-order' ) ); ?></th>';
				html += '<th style="width: 10%;"><?php echo esc_js( __( 'Status', 'flexible-minimum-order' ) ); ?></th>';
				html += '<th style="width: 15%;"><?php echo esc_js( __( 'Actions', 'flexible-minimum-order' ) ); ?></th>';
				html += '</tr></thead><tbody>';
				
				customFields.forEach(function(field) {
					var statusClass = field.field_enabled == 1 ? 'enabled' : 'disabled';
					var statusText = field.field_enabled == 1 ? '<?php echo esc_js( __( 'Enabled', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Disabled', 'flexible-minimum-order' ) ); ?>';
					var requiredBadge = field.field_required == 1 ? '<span style="color: #dc3545; margin-left: 5px;">*</span>' : '';
					
					html += '<tr data-id="' + field.id + '">';
					html += '<td style="cursor: move; user-select: none;"><span class="dashicons dashicons-move"></span></td>';
					html += '<td><strong>' + escapeHtml(field.field_label) + requiredBadge + '</strong></td>';
					html += '<td><code>' + escapeHtml(field.field_key) + '</code></td>';
					html += '<td>' + escapeHtml(field.field_type) + '</td>';
					html += '<td>' + escapeHtml(field.field_position) + '</td>';
					html += '<td>' + field.field_priority + '</td>';
					html += '<td><span class="fmo-status-badge ' + statusClass + '">' + statusText + '</span></td>';
					html += '<td>';
					html += '<button type="button" class="button button-small edit-field" data-id="' + field.id + '" style="margin-right: 5px;"><?php echo esc_js( __( 'Edit', 'flexible-minimum-order' ) ); ?></button>';
					html += '<button type="button" class="button button-small toggle-field" data-id="' + field.id + '" data-enabled="' + field.field_enabled + '" style="margin-right: 5px;">' + (field.field_enabled == 1 ? '<?php echo esc_js( __( 'Disable', 'flexible-minimum-order' ) ); ?>' : '<?php echo esc_js( __( 'Enable', 'flexible-minimum-order' ) ); ?>') + '</button>';
					html += '<button type="button" class="button button-small delete-field" data-id="' + field.id + '" style="color: #dc3545;"><?php echo esc_js( __( 'Delete', 'flexible-minimum-order' ) ); ?></button>';
					html += '</td>';
					html += '</tr>';
				});
				
				html += '</tbody></table>';
			}
			
			html += '</div>';
			$('#flexmior-fields-list').html(html);
			
			// Изчакваме малко за да се рендерира DOM-ът.
			setTimeout(function() {
				// Проверяваме дали jQuery UI sortable е зареден.
				if (typeof $.fn.sortable === 'undefined') {
					console.error('jQuery UI sortable не е зареден!');
					// Опитваме се да го заредим ръчно.
					if (typeof $.ui === 'undefined') {
						console.error('jQuery UI не е зареден!');
						return;
					}
				}
				
				// Инициализиране на sortable за стандартните полета (групи)
				$('.fmo-fields-group').each(function() {
					var $group = $(this);
					var position = $group.data('position');
					
					// Премахваме старата инициализация ако съществува.
					if ($group.hasClass('ui-sortable')) {
						$group.sortable('destroy');
					}
					
					$group.sortable({
						items: '> .fmo-field-card',
						handle: '.fmo-drag-handle',
						cancel: 'button, a, input, select, textarea',
						cursor: 'move',
						opacity: 0.7,
						tolerance: 'pointer',
						forcePlaceholderSize: true,
						placeholder: 'fmo-field-card ui-sortable-placeholder',
						connectWith: '.fmo-fields-group',
						update: function( event, ui ) {
							// Събираме всички field keys от всички групи.
							var allFieldKeys = [];
							$('.fmo-fields-group').each(function() {
								$(this).find('.fmo-field-card').each(function() {
									var fieldKey = $(this).data('field-key');
									if (fieldKey) {
										allFieldKeys.push(fieldKey);
									}
								});
							});
							
							if (allFieldKeys.length > 0) {
								$.ajax({
									url: ajaxurl,
									type: 'POST',
									data: {
										action: 'flexmior_reorder_default_fields',
										nonce: fieldsNonce,
										fields: allFieldKeys
									},
									success: function(response) {
										if (response.success) {
											loadFields();
										}
									},
									error: function() {
										alert('<?php echo esc_js( __( 'Error reordering fields.', 'flexible-minimum-order' ) ); ?>');
										loadFields(); // Презареждаме при грешка
									}
								});
							}
						}
					});
				});

				// Инициализиране на sortable за custom полета.
				var $customTable = $('#fields-sortable');
				if ($customTable.length && $.fn.sortable) {
					var $customTbody = $customTable.find('tbody');
					
					// Премахваме старата инициализация ако съществува.
					if ($customTbody.hasClass('ui-sortable')) {
						$customTbody.sortable('destroy');
					}
					
					$customTbody.sortable({
						items: '> tr',
						handle: 'td:first-child',
						cancel: 'button, a, input, select, textarea',
						axis: 'y',
						cursor: 'move',
						opacity: 0.7,
						tolerance: 'pointer',
						forcePlaceholderSize: true,
						placeholder: 'ui-sortable-placeholder',
						helper: function( e, tr ) {
							// Fix cell widths while dragging so the helper row keeps its layout.
							var $originals = tr.children();
							var $helper    = tr.clone();
							$helper.children().each( function ( index ) {
								$( this ).width( $originals.eq( index ).outerWidth() );
							} );
							return $helper;
						},
						update: function( event, ui ) {
							var fieldIds = [];
							$customTbody.find('tr').each(function() {
								var id = $(this).data('id');
								if (id) {
									fieldIds.push(id);
								}
							});
							
							if (fieldIds.length > 0) {
								$.ajax({
									url: ajaxurl,
									type: 'POST',
									data: {
										action: 'flexmior_reorder_checkout_fields',
										nonce: fieldsNonce,
										fields: fieldIds
									},
									success: function(response) {
										if (response.success) {
											loadFields();
										}
									},
									error: function() {
										alert('<?php echo esc_js( __( 'Error reordering fields.', 'flexible-minimum-order' ) ); ?>');
										loadFields(); // Презареждаме при грешка
									}
								});
							}
						}
					});
				}
				// If the custom-fields table isn't in the DOM it means there are no custom fields yet; nothing to sort.
			}, 100);
			
			// Превключване на стандартни полета (Show/Hide)
			$(document).off('click', '.toggle-default-field').on('click', '.toggle-default-field', function(e) {
				e.preventDefault();
				var fieldKey = $(this).data('field-key');
				var button = $(this);
				
				if (!fieldKey) {
					alert('<?php echo esc_js( __( 'Invalid field key.', 'flexible-minimum-order' ) ); ?>');
					return;
				}
				
				// Показваме loading индикатор.
				button.prop('disabled', true).text('<?php echo esc_js( __( 'Loading...', 'flexible-minimum-order' ) ); ?>');
				
				$.ajax({
					url: ajaxurl,
					type: 'POST',
					data: {
						action: 'flexmior_toggle_default_field',
						nonce: fieldsNonce,
						field_key: fieldKey
					},
					success: function(response) {
						if (response.success) {
							// Презареждаме полетата.
							loadFields();
						} else {
							button.prop('disabled', false);
							alert(response.data.message || '<?php echo esc_js( __( 'Error toggling field.', 'flexible-minimum-order' ) ); ?>');
						}
					},
					error: function(xhr, status, error) {
						button.prop('disabled', false);
						console.error('AJAX Error:', error);
						alert('<?php echo esc_js( __( 'Error toggling field. Please try again.', 'flexible-minimum-order' ) ); ?>');
					}
				});
			});
			
			// Превключване на required статуса на стандартни полета.
			$(document).off('click', '.toggle-default-required').on('click', '.toggle-default-required', function() {
				var fieldKey = $(this).data('field-key');
				
				$.ajax({
					url: ajaxurl,
					type: 'POST',
					data: {
						action: 'flexmior_toggle_default_field_required',
						nonce: fieldsNonce,
						field_key: fieldKey
					},
					success: function(response) {
						if (response.success) {
							loadFields();
						} else {
							alert(response.data.message || '<?php echo esc_js( __( 'Error toggling required status.', 'flexible-minimum-order' ) ); ?>');
						}
					},
					error: function() {
						alert('<?php echo esc_js( __( 'Error toggling required status.', 'flexible-minimum-order' ) ); ?>');
					}
				});
			});
		}
		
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
		$('#flexmior-add-checkout-field').on('click', function() {
			resetFieldForm();
			$('#flexmior-field-modal').css('display', 'flex');
		});
		
		// Затваряне на модал.
		$('#flexmior-cancel-field, #flexmior-close-field-modal, #flexmior-field-modal').on('click', function(e) {
			if (e.target === this || $(e.target).is('#flexmior-close-field-modal, #flexmior-cancel-field')) {
				$('#flexmior-field-modal').css('display', 'none');
			}
		});
		
		// Ресет на формата.
		function resetFieldForm() {
			$('#field-id').val('0');
			$('#field-key').val('');
			$('#field-type').val('text');
			$('#field-label').val('');
			$('#field-placeholder').val('');
			$('#field-default-value').val('');
			$('#field-options').val('');
			$('#field-position').val('billing');
			$('#field-priority').val('100');
			$('#field-validation').val([]);
			$('#field-description').val('');
			$('#field-css-class').val('');
			$('#field-wrapper-class').val('');
			$('#field-required').prop('checked', false);
			$('#field-enabled').prop('checked', true);
			$('#field-show-in-email').prop('checked', true);
			$('#field-show-in-order').prop('checked', true);
			$('#field-options-container').hide();
		}
		
		// Запазване на поле.
		$('#flexmior-field-form').on('submit', function(e) {
			e.preventDefault();
			
			var validation = [];
			$('#field-validation option:selected').each(function() {
				validation.push($(this).val());
			});
			
			var data = {
				action: 'flexmior_save_checkout_field',
				nonce: fieldsNonce,
				id: $('#field-id').val(),
				field_key: $('#field-key').val(),
				field_type: $('#field-type').val(),
				field_label: $('#field-label').val(),
				field_placeholder: $('#field-placeholder').val(),
				field_default_value: $('#field-default-value').val(),
				field_options: $('#field-options').val(),
				field_required: $('#field-required').is(':checked') ? 1 : 0,
				field_enabled: $('#field-enabled').is(':checked') ? 1 : 0,
				field_position: $('#field-position').val(),
				field_priority: $('#field-priority').val(),
				field_validation: validation.join(','),
				field_conditional_logic: '',
				field_show_in_email: $('#field-show-in-email').is(':checked') ? 1 : 0,
				field_show_in_order: $('#field-show-in-order').is(':checked') ? 1 : 0,
				field_css_class: $('#field-css-class').val(),
				field_wrapper_class: $('#field-wrapper-class').val(),
				field_description: $('#field-description').val()
			};
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: data,
				success: function(response) {
					if (response.success) {
						$('#flexmior-field-modal').css('display', 'none');
						loadFields();
						alert(response.data.message || '<?php echo esc_js( __( 'Field saved successfully.', 'flexible-minimum-order' ) ); ?>');
					} else {
						alert(response.data.message || '<?php echo esc_js( __( 'Error saving field.', 'flexible-minimum-order' ) ); ?>');
					}
				},
				error: function() {
					alert('<?php echo esc_js( __( 'Error saving field.', 'flexible-minimum-order' ) ); ?>');
				}
			});
		});
		
		// Редактиране на поле.
		$(document).on('click', '.edit-field', function() {
			var id = $(this).data('id');
			var row = $(this).closest('tr');
			
			// Вземаме данните от AJAX.
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'flexmior_get_checkout_fields',
					nonce: fieldsNonce
				},
				success: function(response) {
					if (response.success && response.data.fields) {
						var field = response.data.fields.find(function(f) {
							return f.id == id;
						});
						
						if (field) {
							$('#field-id').val(field.id);
							$('#field-key').val(field.field_key);
							$('#field-type').val(field.field_type);
							$('#field-label').val(field.field_label);
							$('#field-placeholder').val(field.field_placeholder || '');
							$('#field-default-value').val(field.field_default_value || '');
							$('#field-options').val(field.field_options || '');
							$('#field-position').val(field.field_position);
							$('#field-priority').val(field.field_priority);
							$('#field-description').val(field.field_description || '');
							$('#field-css-class').val(field.field_css_class || '');
							$('#field-wrapper-class').val(field.field_wrapper_class || '');
							
							// Валидация.
							if (field.field_validation) {
								var validations = field.field_validation.split(',');
								$('#field-validation').val(validations);
							} else {
								$('#field-validation').val([]);
							}
							
							// Checkboxes.
							$('#field-required').prop('checked', field.field_required == 1);
							$('#field-enabled').prop('checked', field.field_enabled == 1);
							$('#field-show-in-email').prop('checked', field.field_show_in_email == 1);
							$('#field-show-in-order').prop('checked', field.field_show_in_order == 1);
							
							// Показване на опциите ако е необходимо.
							if (['select', 'radio', 'checkbox'].indexOf(field.field_type) !== -1) {
								$('#field-options-container').show();
							} else {
								$('#field-options-container').hide();
							}
							
							$('#flexmior-field-modal').css('display', 'flex');
						}
					}
				}
			});
		});
		
		// Превключване на поле.
		$(document).on('click', '.toggle-field', function() {
			var id = $(this).data('id');
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'flexmior_toggle_checkout_field',
					nonce: fieldsNonce,
					id: id
				},
				success: function(response) {
					if (response.success) {
						loadFields();
					} else {
						alert(response.data.message || '<?php echo esc_js( __( 'Error toggling field.', 'flexible-minimum-order' ) ); ?>');
					}
				},
				error: function() {
					alert('<?php echo esc_js( __( 'Error toggling field.', 'flexible-minimum-order' ) ); ?>');
				}
			});
		});
		
		// Изтриване на поле.
		$(document).on('click', '.delete-field', function() {
			if (!confirm('<?php echo esc_js( __( 'Are you sure you want to delete this field?', 'flexible-minimum-order' ) ); ?>')) {
				return;
			}
			
			var id = $(this).data('id');
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'flexmior_delete_checkout_field',
					nonce: fieldsNonce,
					id: id
				},
				success: function(response) {
					if (response.success) {
						loadFields();
						alert(response.data.message || '<?php echo esc_js( __( 'Field deleted successfully.', 'flexible-minimum-order' ) ); ?>');
					} else {
						alert(response.data.message || '<?php echo esc_js( __( 'Error deleting field.', 'flexible-minimum-order' ) ); ?>');
					}
				},
				error: function() {
					alert('<?php echo esc_js( __( 'Error deleting field.', 'flexible-minimum-order' ) ); ?>');
				}
			});
		});
		
		// Редактиране на default поле.
		$(document).off('click', '.edit-default-field').on('click', '.edit-default-field', function(e) {
			e.preventDefault();
			var fieldKey = $(this).data('field-key');
			var fieldLabel = $(this).data('field-label') || '';
			var fieldPlaceholder = $(this).data('field-placeholder') || '';
			var fieldDescription = $(this).data('field-description') || '';
			
			$('#default-field-modal-title').text('<?php echo esc_js( __( 'Edit Field', 'flexible-minimum-order' ) ); ?>');
			$('#default-field-key').val(fieldKey);
			$('#default-field-label').val(fieldLabel);
			$('#default-field-placeholder').val(fieldPlaceholder);
			$('#default-field-description').val(fieldDescription);
			$('#flexmior-default-field-modal').css('display', 'flex');
		});
		
		// Затваряне на модала за default поле.
		$(document).on('click', '#flexmior-close-default-field-modal, #flexmior-default-field-modal', function(e) {
			if (e.target === this) {
				$('#flexmior-default-field-modal').css('display', 'none');
			}
		});
		
		// Запазване на default поле.
		$(document).on('submit', '#flexmior-default-field-form', function(e) {
			e.preventDefault();
			
			var fieldKey = $('#default-field-key').val();
			var fieldLabel = $('#default-field-label').val();
			var fieldPlaceholder = $('#default-field-placeholder').val();
			var fieldDescription = $('#default-field-description').val();
			
			if (!fieldKey || !fieldLabel) {
				alert('<?php echo esc_js( __( 'Field key and label are required.', 'flexible-minimum-order' ) ); ?>');
				return;
			}
			
			$.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'flexmior_update_default_field',
					nonce: fieldsNonce,
					field_key: fieldKey,
					field_label: fieldLabel,
					field_placeholder: fieldPlaceholder,
					field_description: fieldDescription
				},
				success: function(response) {
					if (response.success) {
						$('#flexmior-default-field-modal').css('display', 'none');
						loadFields();
						alert(response.data.message || '<?php echo esc_js( __( 'Field updated successfully.', 'flexible-minimum-order' ) ); ?>');
					} else {
						alert(response.data.message || '<?php echo esc_js( __( 'Error updating field.', 'flexible-minimum-order' ) ); ?>');
					}
				},
				error: function() {
					alert('<?php echo esc_js( __( 'Error updating field.', 'flexible-minimum-order' ) ); ?>');
				}
			});
		});
		
		// Зареждане на полета при зареждане на страницата.
		loadFields();
	});
	</script>
	
	<!-- Modal за редактиране на default поле -->
	<div id="flexmior-default-field-modal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.5); z-index: 100000; align-items: center; justify-content: center; overflow-y: auto; padding: 20px;">
		<div style="background: #fff; padding: 30px; border-radius: 8px; max-width: 600px; width: 100%; max-height: 90vh; margin: 0 auto; box-shadow: 0 4px 20px rgba(0,0,0,0.15); position: relative; overflow-y: auto;">
			<button type="button" id="flexmior-close-default-field-modal" style="position: absolute; top: 15px; right: 15px; background: none; border: none; font-size: 28px; color: #666; cursor: pointer; padding: 0; width: 30px; height: 30px; line-height: 28px; text-align: center; border-radius: 50%; transition: all 0.2s;">&times;</button>
			<h2 id="default-field-modal-title" style="margin: 0 0 25px 0; font-size: 22px; color: #333; font-weight: 600;"><?php esc_html_e( 'Edit Field', 'flexible-minimum-order' ); ?></h2>
			
			<form id="flexmior-default-field-form" style="margin: 0;">
				<input type="hidden" id="default-field-key" name="field_key" value="">
				
				<div style="margin-bottom: 20px;">
					<label for="default-field-label" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
						<?php esc_html_e( 'Field Label', 'flexible-minimum-order' ); ?> <span style="color: #dc3545;">*</span>
					</label>
					<input type="text" id="default-field-label" name="field_label" required style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
				</div>
				
				<div style="margin-bottom: 20px;">
					<label for="default-field-placeholder" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
						<?php esc_html_e( 'Placeholder Text', 'flexible-minimum-order' ); ?>
					</label>
					<input type="text" id="default-field-placeholder" name="field_placeholder" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px;">
				</div>
				
				<div style="margin-bottom: 20px;">
					<label for="default-field-description" style="display: block; margin-bottom: 6px; font-weight: 500; color: #555;">
						<?php esc_html_e( 'Help Text / Description', 'flexible-minimum-order' ); ?>
					</label>
					<textarea id="default-field-description" name="field_description" rows="3" style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; resize: vertical;"></textarea>
				</div>
				
				<div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 25px;">
					<button type="button" id="flexmior-close-default-field-modal" class="button" style="padding: 10px 20px;"><?php esc_html_e( 'Cancel', 'flexible-minimum-order' ); ?></button>
					<button type="submit" class="button button-primary" style="padding: 10px 20px;"><?php esc_html_e( 'Save Changes', 'flexible-minimum-order' ); ?></button>
				</div>
			</form>
		</div>
	</div>
	
	<?php
