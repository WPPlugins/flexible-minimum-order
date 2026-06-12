<?php
/**
 * View: url_transliteration_page_html
 *
 * Rendered inside Flexmior_Settings_Page::url_transliteration_page_html().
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

	// Обработваме ръчната транслитерация.
if ( isset( $_POST['flexmior_apply_transliteration'] ) ) {
	if ( isset( $_POST['flexmior_transliteration_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_transliteration_nonce'] ) ), 'flexmior_apply_transliteration' ) ) {
		$selected_urls_to_transliterate = isset( $_POST['flexmior_urls_to_transliterate'] ) ? array_map( 'esc_url_raw', wp_unslash( $_POST['flexmior_urls_to_transliterate'] ) ) : array();

		if ( ! empty( $selected_urls_to_transliterate ) ) {
			$transliterated_count = Flexmior_Url_Transliterator::instance()->apply_manual_transliteration( $selected_urls_to_transliterate );
			echo '<div class="notice notice-success is-dismissible"><p>' . sprintf(
				/* translators: %d: Number of URLs that were transliterated. */
				esc_html__( 'Successfully transliterated %d URLs!', 'flexible-minimum-order' ),
				absint( $transliterated_count )
			) . '</p></div>';
		} else {
			echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__( 'Please select at least one URL to transliterate.', 'flexible-minimum-order' ) . '</p></div>';
		}
	}
}

	// Обработваме запазването на настройките.
if ( isset( $_POST['flexmior_save_url_transliteration'] ) ) {
	if ( isset( $_POST['flexmior_url_transliteration_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_url_transliteration_nonce'] ) ), 'flexmior_save_url_transliteration' ) ) {
		$url_transliteration_enabled = isset( $_POST['flexmior_url_transliteration_enabled'] ) && $_POST['flexmior_url_transliteration_enabled'] === '1' ? 1 : 0;

		// Запазваме персонализираните мапвания на буквите.
		$custom_mappings = array();
		if ( isset( $_POST['flexmior_custom_mappings'] ) && is_array( $_POST['flexmior_custom_mappings'] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw array is iterated below and each key/value is sanitized individually.
			$raw_mappings = wp_unslash( $_POST['flexmior_custom_mappings'] );
			foreach ( $raw_mappings as $bg_char => $lat_char ) {
				$bg_char  = sanitize_text_field( $bg_char );
				$lat_char = sanitize_text_field( $lat_char );
				if ( ! empty( $bg_char ) && ! empty( $lat_char ) ) {
					$custom_mappings[ $bg_char ] = $lat_char;
				}
			}
		}

		$auto_scan_enabled  = isset( $_POST['flexmior_auto_scan_enabled'] ) && $_POST['flexmior_auto_scan_enabled'] === '1' ? 1 : 0;
		$auto_scan_interval = isset( $_POST['flexmior_auto_scan_interval'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_auto_scan_interval'] ) ) : '1hour';

		update_option( 'flexmior_url_transliteration_enabled', $url_transliteration_enabled );
		update_option( 'flexmior_auto_scan_enabled', $auto_scan_enabled );
		update_option( 'flexmior_auto_scan_interval', $auto_scan_interval );
		update_option( 'flexmior_custom_mappings', $custom_mappings );

		// Manage the scheduled event via the transliterator service.
		Flexmior_Url_Transliterator::instance()->manage_auto_scan_schedule( $auto_scan_enabled, $auto_scan_interval );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
	}
}

	// Вземаме текущите настройки.
	$url_transliteration_enabled = get_option( 'flexmior_url_transliteration_enabled', 0 );
	$auto_scan_enabled           = get_option( 'flexmior_auto_scan_enabled', 0 );
	$auto_scan_interval          = get_option( 'flexmior_auto_scan_interval', '1hour' );
	$custom_mappings             = get_option( 'flexmior_custom_mappings', array() );

	// Стандартни мапвания на български букви.
	$default_mappings = array(
		'А' => 'A',
		'а' => 'a',
		'Б' => 'B',
		'б' => 'b',
		'В' => 'V',
		'в' => 'v',
		'Г' => 'G',
		'г' => 'g',
		'Д' => 'D',
		'д' => 'd',
		'Е' => 'E',
		'е' => 'e',
		'Ж' => 'Zh',
		'ж' => 'zh',
		'З' => 'Z',
		'з' => 'z',
		'И' => 'I',
		'и' => 'i',
		'Й' => 'Y',
		'й' => 'y',
		'К' => 'K',
		'к' => 'k',
		'Л' => 'L',
		'л' => 'l',
		'М' => 'M',
		'м' => 'm',
		'Н' => 'N',
		'н' => 'n',
		'О' => 'O',
		'о' => 'o',
		'П' => 'P',
		'п' => 'p',
		'Р' => 'R',
		'р' => 'r',
		'С' => 'S',
		'с' => 's',
		'Т' => 'T',
		'т' => 't',
		'У' => 'U',
		'у' => 'u',
		'Ф' => 'F',
		'ф' => 'f',
		'Х' => 'H',
		'х' => 'h',
		'Ц' => 'Ts',
		'ц' => 'ts',
		'Ч' => 'Ch',
		'ч' => 'ch',
		'Ш' => 'Sh',
		'ш' => 'sh',
		'Щ' => 'Sht',
		'щ' => 'sht',
		'Ъ' => 'A',
		'ъ' => 'a',
		'Ь' => 'Y',
		'ь' => 'y',
		'Ю' => 'Yu',
		'ю' => 'yu',
		'Я' => 'Ya',
		'я' => 'ya',
	);

	// Обединяваме стандартните с персонализираните.
	$all_mappings = array_merge( $default_mappings, $custom_mappings );
	?>
	<div class="wrap fmo-admin">
		<div class="fmo-header">
			<h1 class="fmo-title"><?php esc_html_e( 'URL Transliteration', 'flexible-minimum-order' ); ?></h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Convert Bulgarian Cyrillic characters in URLs to Latin characters. Scan and transliterate all links or selected links only.', 'flexible-minimum-order' ); ?></p>
		</div>

		<div class="fmo-settings-container">

		<!-- ═══ URL HEALTH STATUS (auto-loaded) ═══ -->
		<div class="fmo-card" id="flexmior-health-card" style="margin-bottom: 30px; border-left: 4px solid #ddd;">
			<h2 class="fmo-card-title" style="display: flex; align-items: center; gap: 10px;">
				<span id="flexmior-health-icon" style="font-size: 20px;">&#9679;</span>
				<?php esc_html_e( 'URL Health Status', 'flexible-minimum-order' ); ?>
				<span id="flexmior-health-badge" style="display:none; font-size: 12px; padding: 2px 10px; border-radius: 10px; font-weight: 600;"></span>
			</h2>

			<div id="flexmior-health-loading" style="text-align: center; padding: 20px;">
				<span class="spinner is-active" style="float: none; margin: 0 auto;"></span>
				<p style="color:#666;"><?php esc_html_e( 'Scanning for untransliterated URLs...', 'flexible-minimum-order' ); ?></p>
			</div>

			<div id="flexmior-health-ok" style="display: none; padding: 10px 0;">
				<p style="color: #00a32a; font-weight: 500;">
					&#10003; <?php esc_html_e( 'All URLs are transliterated. No issues found.', 'flexible-minimum-order' ); ?>
				</p>
			</div>

			<div id="flexmior-health-issues" style="display: none;">
				<p id="flexmior-health-summary" style="margin-bottom: 15px; color: #d63638; font-weight: 500;"></p>

				<!-- Posts / Pages / Terms -->
				<div id="flexmior-health-posts-section" style="display: none; margin-bottom: 20px;">
					<h3 style="font-size: 14px; margin: 0 0 10px;"><?php esc_html_e( 'Posts, Pages & Categories', 'flexible-minimum-order' ); ?></h3>
					<div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px;">
						<table class="wp-list-table widefat fixed striped" style="margin:0;">
							<thead>
								<tr>
									<th style="width:80px;"><?php esc_html_e( 'Type', 'flexible-minimum-order' ); ?></th>
									<th><?php esc_html_e( 'Current URL (Cyrillic)', 'flexible-minimum-order' ); ?></th>
									<th><?php esc_html_e( 'Transliterated URL', 'flexible-minimum-order' ); ?></th>
									<th style="width:70px;"><?php esc_html_e( 'Status', 'flexible-minimum-order' ); ?></th>
								</tr>
							</thead>
							<tbody id="flexmior-health-posts-body"></tbody>
						</table>
					</div>
					<p class="description" style="margin-top:8px;">
						<?php esc_html_e( 'Use the Manual Transliteration section below to fix these — select and apply.', 'flexible-minimum-order' ); ?>
					</p>
				</div>

				<!-- Menu Items -->
				<div id="flexmior-health-menus-section" style="display: none; margin-bottom: 20px;">
					<h3 style="font-size: 14px; margin: 0 0 10px;"><?php esc_html_e( 'Menu Custom Links', 'flexible-minimum-order' ); ?></h3>
					<div style="max-height: 300px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px;">
						<table class="wp-list-table widefat fixed striped" style="margin:0;">
							<thead>
								<tr>
									<th style="width:40px;"><input type="checkbox" id="flexmior-health-menu-select-all" /></th>
									<th style="width:120px;"><?php esc_html_e( 'Menu / Label', 'flexible-minimum-order' ); ?></th>
									<th><?php esc_html_e( 'Current URL (Cyrillic)', 'flexible-minimum-order' ); ?></th>
									<th><?php esc_html_e( 'Transliterated URL', 'flexible-minimum-order' ); ?></th>
								</tr>
							</thead>
							<tbody id="flexmior-health-menus-body"></tbody>
						</table>
					</div>
					<div style="margin-top: 12px;">
						<button type="button" id="flexmior-fix-menu-urls" class="fmo-btn fmo-btn-primary" style="margin:0;">
							<?php esc_html_e( 'Fix Selected Menu Links', 'flexible-minimum-order' ); ?>
						</button>
						<span id="flexmior-fix-menu-result" style="margin-left: 12px; font-weight: 500;"></span>
					</div>
				</div>
			</div>

			<div style="margin-top: 10px; display: flex; gap: 10px; align-items: center;">
				<button type="button" id="flexmior-health-rescan" class="fmo-btn fmo-btn-secondary" style="margin:0;">
					<?php esc_html_e( 'Rescan', 'flexible-minimum-order' ); ?>
				</button>
				<button type="button" id="flexmior-health-fix-all" class="fmo-btn fmo-btn-primary" style="margin:0; display:none;">
					<?php esc_html_e( 'Transliterate All', 'flexible-minimum-order' ); ?>
				</button>
				<span id="flexmior-health-fix-all-result" style="font-weight: 500;"></span>
			</div>
		</div>
		<!-- ═══ END URL HEALTH STATUS ═══ -->

		<!-- ═══ SETTINGS FORM (Basic Settings + Character Mapping) ═══ -->
		<form method="post" action="" class="fmo-form">
			<?php wp_nonce_field( 'flexmior_save_url_transliteration', 'flexmior_url_transliteration_nonce' ); ?>

			<div class="fmo-card">
				<h2 class="fmo-card-title"><?php esc_html_e( 'Basic Settings', 'flexible-minimum-order' ); ?></h2>
				<p class="fmo-section-subtitle"><?php esc_html_e( 'Configure URL transliteration functionality', 'flexible-minimum-order' ); ?></p>

				<div class="fmo-field">
					<div class="fmo-field-label">
						<label for="flexmior_url_transliteration_enabled"><?php esc_html_e( 'Enable URL Transliteration', 'flexible-minimum-order' ); ?></label>
					</div>
					<div class="fmo-field-input">
						<label class="fmo-toggle-switch">
							<input type="checkbox" id="flexmior_url_transliteration_enabled" name="flexmior_url_transliteration_enabled" value="1" <?php checked( $url_transliteration_enabled, 1 ); ?> />
							<span class="fmo-toggle-slider"></span>
						</label>
						<p class="fmo-field-description"><?php esc_html_e( 'Enable or disable URL transliteration functionality.', 'flexible-minimum-order' ); ?></p>
					</div>
				</div>

				<div class="fmo-field">
					<div class="fmo-field-label">
						<label for="flexmior_auto_scan_enabled"><?php esc_html_e( 'Automatic Scanning', 'flexible-minimum-order' ); ?></label>
					</div>
					<div class="fmo-field-input">
						<label class="fmo-toggle-switch">
							<input type="checkbox" id="flexmior_auto_scan_enabled" name="flexmior_auto_scan_enabled" value="1" <?php checked( $auto_scan_enabled, 1 ); ?> />
							<span class="fmo-toggle-slider"></span>
						</label>
						<p class="fmo-field-description"><?php esc_html_e( 'If enabled, the site will automatically scan and transliterate URLs with Bulgarian characters at specified intervals.', 'flexible-minimum-order' ); ?></p>
					</div>
				</div>

				<div class="fmo-field" id="auto-scan-settings" style="<?php echo $auto_scan_enabled ? '' : 'display: none;'; ?>">
					<div class="fmo-field-label">
						<label for="flexmior_auto_scan_interval"><?php esc_html_e( 'Scan Interval', 'flexible-minimum-order' ); ?></label>
					</div>
					<div class="fmo-field-input">
						<div style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
							<select id="flexmior_auto_scan_interval" name="flexmior_auto_scan_interval" class="fmo-select" style="width: 200px;">
								<option value="1hour" <?php selected( $auto_scan_interval, '1hour' ); ?>><?php esc_html_e( 'Every 1 Hour', 'flexible-minimum-order' ); ?></option>
								<option value="1day" <?php selected( $auto_scan_interval, '1day' ); ?>><?php esc_html_e( 'Every 1 Day', 'flexible-minimum-order' ); ?></option>
								<option value="7days" <?php selected( $auto_scan_interval, '7days' ); ?>><?php esc_html_e( 'Every 7 Days', 'flexible-minimum-order' ); ?></option>
								<option value="15days" <?php selected( $auto_scan_interval, '15days' ); ?>><?php esc_html_e( 'Every 15 Days', 'flexible-minimum-order' ); ?></option>
							</select>
							<button type="button" id="flexmior-run-scan-now" class="fmo-btn fmo-btn-secondary" style="margin: 0;"><?php esc_html_e( 'Run Scan Now', 'flexible-minimum-order' ); ?></button>
						</div>
						<p class="fmo-field-description" style="margin-top: 10px;"><?php esc_html_e( 'How often to automatically scan and transliterate URLs with Bulgarian characters.', 'flexible-minimum-order' ); ?></p>
						<p class="fmo-field-description" style="margin-top: 5px;"><?php esc_html_e( 'Click "Run Scan Now" to manually trigger a scan and transliteration of all URLs with Bulgarian characters.', 'flexible-minimum-order' ); ?></p>
					</div>
				</div>
			</div>

			<div class="fmo-card" style="width: 100%; max-width: 100%; box-sizing: border-box; margin-top: 30px;">
				<h2 class="fmo-card-title"><?php esc_html_e( 'Character Mapping', 'flexible-minimum-order' ); ?></h2>
				<p class="fmo-section-subtitle"><?php esc_html_e( 'Customize how Bulgarian Cyrillic characters are transliterated to Latin characters', 'flexible-minimum-order' ); ?></p>

				<div class="fmo-field" style="width: 100%; max-width: 100%; box-sizing: border-box;">
					<div class="fmo-field-label">
						<label><?php esc_html_e( 'Default Character Mappings', 'flexible-minimum-order' ); ?></label>
					</div>
					<div class="fmo-field-input" style="width: 100%; max-width: 100%; box-sizing: border-box;">
						<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 20px; width: 100%; max-width: 100%; box-sizing: border-box;">
							<?php
							foreach ( $default_mappings as $bg_char => $lat_char ) {
								$custom_value = isset( $custom_mappings[ $bg_char ] ) ? $custom_mappings[ $bg_char ] : '';
								?>
								<div style="display: flex; align-items: center; gap: 8px; padding: 8px; background: #f8f9fa; border-radius: 4px; width: 100%;">
									<span style="font-weight: bold; min-width: 25px; text-align: center; font-size: 14px; flex-shrink: 0;"><?php echo esc_html( $bg_char ); ?></span>
									<span style="color: #666; flex-shrink: 0;">→</span>
									<input type="text"
											name="flexmior_custom_mappings[<?php echo esc_attr( $bg_char ); ?>]"
											value="<?php echo esc_attr( $custom_value ? $custom_value : $lat_char ); ?>"
											maxlength="10"
											style="flex: 1; min-width: 0; padding: 4px; border: 1px solid #ddd; border-radius: 3px; font-size: 13px;"
											placeholder="<?php echo esc_attr( $lat_char ); ?>" />
								</div>
								<?php
							}
							?>
						</div>
						<p class="fmo-field-description"><?php esc_html_e( 'Modify the transliteration mapping for any Bulgarian character. Leave empty to use the default mapping. Changes will apply to all future transliterations.', 'flexible-minimum-order' ); ?></p>
					</div>
				</div>
			</div>

			<div class="fmo-actions" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
				<button type="submit" name="flexmior_save_url_transliteration" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
			</div>
		</form>
		<!-- ═══ END SETTINGS FORM ═══ -->

		<!-- ═══ MANUAL TRANSLITERATION (separate standalone form — no nesting) ═══ -->
		<div class="fmo-card" style="margin-top: 30px;">
			<h2 class="fmo-card-title"><?php esc_html_e( 'Manual Transliteration', 'flexible-minimum-order' ); ?></h2>
			<p class="fmo-section-subtitle"><?php esc_html_e( 'Scan your site for URLs with Bulgarian characters and manually select which ones to transliterate', 'flexible-minimum-order' ); ?></p>

			<div class="fmo-field" style="margin-bottom: 20px;">
				<button type="button" id="flexmior-scan-urls" class="fmo-btn fmo-btn-secondary"><?php esc_html_e( 'Scan Site for URLs', 'flexible-minimum-order' ); ?></button>
				<p class="fmo-field-description"><?php esc_html_e( 'Click to scan your site for all URLs containing Bulgarian Cyrillic characters.', 'flexible-minimum-order' ); ?></p>
			</div>

			<div id="flexmior-scan-loading" style="display: none; text-align: center; padding: 20px;">
				<span class="spinner is-active" style="float: none; margin: 0 auto;"></span>
				<p><?php esc_html_e( 'Scanning site for URLs...', 'flexible-minimum-order' ); ?></p>
			</div>

			<div id="flexmior-urls-list" style="display: none;">
				<form method="post" action="" id="flexmior-transliteration-form">
					<?php wp_nonce_field( 'flexmior_apply_transliteration', 'flexmior_transliteration_nonce' ); ?>

					<div style="margin-bottom: 15px;">
						<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
							<input type="checkbox" id="flexmior-select-all-urls" />
							<strong><?php esc_html_e( 'Select All', 'flexible-minimum-order' ); ?></strong>
						</label>
					</div>

					<div id="flexmior-urls-table-container" style="max-height: 500px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 10px;">
						<table class="wp-list-table widefat fixed striped" id="flexmior-urls-table">
							<thead>
								<tr>
									<th style="width: 40px;">
										<input type="checkbox" id="flexmior-select-all-checkbox" />
									</th>
									<th><?php esc_html_e( 'Original URL', 'flexible-minimum-order' ); ?></th>
									<th><?php esc_html_e( 'Transliterated URL', 'flexible-minimum-order' ); ?></th>
								</tr>
							</thead>
							<tbody id="flexmior-urls-table-body">
								<!-- URLs will be loaded here via JavaScript -->
							</tbody>
						</table>
					</div>

					<div class="fmo-actions" style="margin-top: 20px; padding: 20px; background: #f8f9fa; border-radius: 8px;">
						<button type="submit" name="flexmior_apply_transliteration" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Apply Transliteration to Selected URLs', 'flexible-minimum-order' ); ?></button>
					</div>
				</form>
			</div>
		</div>
		<!-- ═══ END MANUAL TRANSLITERATION ═══ -->

	</div>
	</div>
	<script>
	jQuery(document).ready(function($) {
		// Показване/скриване на настройките за автоматично сканиране.
		$('#flexmior_auto_scan_enabled').on('change', function() {
			if ($(this).is(':checked')) {
				$('#auto-scan-settings').slideDown();
			} else {
				$('#auto-scan-settings').slideUp();
			}
		});
		
		// Run Scan Now бутон.
		$('#flexmior-run-scan-now').on('click', function() {
			var $button = $(this);
			var originalText = $button.text();
			
			if (!confirm('<?php echo esc_js( __( 'This will scan all URLs and automatically transliterate them. Continue?', 'flexible-minimum-order' ) ); ?>')) {
				return;
			}
			
			$button.prop('disabled', true).text('<?php echo esc_js( __( 'Running...', 'flexible-minimum-order' ) ); ?>');
			
			$.ajax({
				url: '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
				type: 'POST',
				data: {
					action: 'flexmior_run_scan_now',
					nonce: '<?php echo esc_js( wp_create_nonce( 'flexmior_run_scan_now' ) ); ?>'
				},
				success: function(response) {
					$button.prop('disabled', false).text(originalText);
					if (response.success && response.data) {
						var message = response.data.message || '<?php echo esc_js( __( 'Scan completed successfully!', 'flexible-minimum-order' ) ); ?>';
						alert(message + '\n\n' + 
							'<?php echo esc_js( __( 'Scanned:', 'flexible-minimum-order' ) ); ?> ' + (response.data.scanned || 0) + '\n' +
							'<?php echo esc_js( __( 'Transliterated:', 'flexible-minimum-order' ) ); ?> ' + (response.data.transliterated || 0));
					} else {
						alert('<?php echo esc_js( __( 'Error running scan. Please try again.', 'flexible-minimum-order' ) ); ?>');
					}
				},
				error: function() {
					$button.prop('disabled', false).text(originalText);
					alert('<?php echo esc_js( __( 'Error running scan. Please try again.', 'flexible-minimum-order' ) ); ?>');
				}
			});
		});
		
		// Сканиране на линковете.
		$('#flexmior-scan-urls').on('click', function() {
			var $button = $(this);
			var $loading = $('#flexmior-scan-loading');
			var $urlsList = $('#flexmior-urls-list');
			var $tableBody = $('#flexmior-urls-table-body');
			
			$button.prop('disabled', true);
			$loading.show();
			$urlsList.hide();
			$tableBody.empty();
			
			$.ajax({
				url: '<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>',
				type: 'POST',
				data: {
					action: 'flexmior_scan_urls',
					nonce: '<?php echo esc_js( wp_create_nonce( 'flexmior_scan_urls' ) ); ?>'
				},
				success: function(response) {
					$loading.hide();
					$button.prop('disabled', false);

					if (response.success) {
						if (response.data && Array.isArray(response.data) && response.data.length > 0) {
							var urls = response.data;
							urls.forEach(function(urlData) {
								var statusBadge = '';
								if (urlData.status && urlData.status !== 'publish') {
									var statusLabel = urlData.status.charAt(0).toUpperCase() + urlData.status.slice(1);
									statusBadge = '<span style="background: #f0f0f1; color: #50575e; padding: 2px 8px; border-radius: 3px; font-size: 11px; margin-left: 8px;">' + statusLabel + '</span>';
								}
								var row = '<tr>' +
									'<td><input type="checkbox" name="flexmior_urls_to_transliterate[]" value="' + 
									$('<div>').text(urlData.original).html() + '" class="flexmior-url-checkbox" /></td>' +
									'<td><code style="word-break: break-all;">' + $('<div>').text(urlData.original).html() + '</code>' + statusBadge + '</td>' +
									'<td><code style="word-break: break-all; color: #2271b1;">' + $('<div>').text(urlData.transliterated).html() + '</code></td>' +
									'</tr>';
								$tableBody.append(row);
							});
							$urlsList.show();
						} else {
							alert('<?php echo esc_js( __( 'No URLs with Bulgarian characters found.', 'flexible-minimum-order' ) ); ?>');
						}
					} else {
						var errorMsg = response.data && response.data.message ? response.data.message : '<?php echo esc_js( __( 'Error scanning URLs.', 'flexible-minimum-order' ) ); ?>';
						alert(errorMsg);
					}
				},
				error: function() {
					$loading.hide();
					$button.prop('disabled', false);
					alert('<?php echo esc_js( __( 'Error scanning URLs. Please try again.', 'flexible-minimum-order' ) ); ?>');
				}
			});
		});
		
		// Select All функционалност.
		$('#flexmior-select-all-urls, #flexmior-select-all-checkbox').on('change', function() {
			var isChecked = $(this).is(':checked');
			$('.flexmior-url-checkbox').prop('checked', isChecked);
			$('#flexmior-select-all-urls, #flexmior-select-all-checkbox').prop('checked', isChecked);
		});
		
		// Обновяване на Select All при промяна на отделни checkbox-ове.
		$(document).on('change', '.flexmior-url-checkbox', function() {
			var total = $('.flexmior-url-checkbox').length;
			var checked = $('.flexmior-url-checkbox:checked').length;
			$('#flexmior-select-all-urls, #flexmior-select-all-checkbox').prop('checked', total === checked);
		});

		// ─── URL Health Status ───
		var healthNonce = '<?php echo esc_js( wp_create_nonce( 'flexmior_url_health_check' ) ); ?>';
		var fixMenuNonce = '<?php echo esc_js( wp_create_nonce( 'flexmior_fix_menu_urls' ) ); ?>';

		function esc(text) {
			return $('<span>').text(text).html();
		}

		function typeLabel(type) {
			var map = {
				'product': '<?php echo esc_js( __( 'Product', 'flexible-minimum-order' ) ); ?>',
				'product_variation': '<?php echo esc_js( __( 'Variation', 'flexible-minimum-order' ) ); ?>',
				'page': '<?php echo esc_js( __( 'Page', 'flexible-minimum-order' ) ); ?>',
				'post': '<?php echo esc_js( __( 'Post', 'flexible-minimum-order' ) ); ?>',
				'menu_item': '<?php echo esc_js( __( 'Menu Link', 'flexible-minimum-order' ) ); ?>'
			};
			return map[type] || (type ? type.charAt(0).toUpperCase() + type.slice(1) : '<?php echo esc_js( __( 'Term', 'flexible-minimum-order' ) ); ?>');
		}

		function runHealthCheck() {
			var $card    = $('#flexmior-health-card');
			var $loading = $('#flexmior-health-loading');
			var $ok      = $('#flexmior-health-ok');
			var $issues  = $('#flexmior-health-issues');
			var $badge   = $('#flexmior-health-badge');
			var $icon    = $('#flexmior-health-icon');

			$loading.show();
			$ok.hide();
			$issues.hide();
			$badge.hide();
			$card.css('border-left-color', '#ddd');
			$icon.html('&#9679;').css('color', '#ddd');

			$.post('<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>', {
				action: 'flexmior_url_health_check',
				nonce: healthNonce
			}, function(res) {
				$loading.hide();

				if (!res || !res.success || !res.data) {
					$icon.html('&#10007;').css('color', '#d63638');
					$card.css('border-left-color', '#d63638');
					$ok.hide();
					$issues.show();
					$('#flexmior-health-summary').text('<?php echo esc_js( __( 'Could not complete the scan. Try again.', 'flexible-minimum-order' ) ); ?>');
					return;
				}

				var d     = res.data;
				var total = d.total || 0;

				if (total === 0) {
					$icon.html('&#10003;').css('color', '#00a32a');
					$card.css('border-left-color', '#00a32a');
					$badge.text('<?php echo esc_js( __( 'OK', 'flexible-minimum-order' ) ); ?>').css({background:'#e6ffed',color:'#00a32a'}).show();
					$ok.show();
					$('#flexmior-health-fix-all').hide();
					$('#flexmior-health-fix-all-result').text('');
					return;
				}

				$icon.html('&#9888;').css('color', '#dba617');
				$card.css('border-left-color', '#dba617');
				$badge.text(total).css({background:'#fcf0e3',color:'#996800'}).show();
				$('#flexmior-health-summary').text(
					total === 1
						? '<?php echo esc_js( __( '1 URL still contains Cyrillic characters.', 'flexible-minimum-order' ) ); ?>'
						: '<?php echo esc_js( sprintf( /* translators: %s: placeholder replaced in JS */ __( '%s URLs still contain Cyrillic characters.', 'flexible-minimum-order' ), '{n}' ) ); ?>'.replace('{n}', total)
				);
				$issues.show();
				$('#flexmior-health-fix-all').show();
				$('#flexmior-health-fix-all-result').text('');

				// Posts / terms table
				var $postsSection = $('#flexmior-health-posts-section');
				var $postsBody    = $('#flexmior-health-posts-body').empty();
				if (d.posts && d.posts.length) {
					d.posts.forEach(function(item) {
						var statusBadge = '';
						if (item.status && item.status !== 'publish') {
							statusBadge = '<span style="background:#f0f0f1;color:#50575e;padding:2px 6px;border-radius:3px;font-size:11px;">' + esc(item.status) + '</span>';
						}
						$postsBody.append(
							'<tr>' +
							'<td><span style="font-size:11px;color:#666;">' + esc(typeLabel(item.type)) + '</span></td>' +
							'<td><code style="word-break:break-all;font-size:12px;">' + esc(decodeURIComponent(item.original)) + '</code></td>' +
							'<td><code style="word-break:break-all;font-size:12px;color:#2271b1;">' + esc(item.transliterated) + '</code></td>' +
							'<td>' + statusBadge + '</td>' +
							'</tr>'
						);
					});
					$postsSection.show();
				} else {
					$postsSection.hide();
				}

				// Menu items table
				var $menusSection = $('#flexmior-health-menus-section');
				var $menusBody    = $('#flexmior-health-menus-body').empty();
				if (d.menu_items && d.menu_items.length) {
					d.menu_items.forEach(function(item) {
						$menusBody.append(
							'<tr>' +
							'<td><input type="checkbox" class="flexmior-health-menu-cb" value="' + parseInt(item.menu_item_id, 10) + '" checked /></td>' +
							'<td><span style="font-size:12px;">' + esc(item.menu_name) + '</span><br><span style="font-size:11px;color:#666;">' + esc(item.label) + '</span></td>' +
							'<td><code style="word-break:break-all;font-size:12px;">' + esc(decodeURIComponent(item.original)) + '</code></td>' +
							'<td><code style="word-break:break-all;font-size:12px;color:#2271b1;">' + esc(item.transliterated) + '</code></td>' +
							'</tr>'
						);
					});
					$menusSection.show();
				} else {
					$menusSection.hide();
				}
			});
		}

		// Auto-run on page load.
		runHealthCheck();

		$('#flexmior-health-rescan').on('click', function() {
			runHealthCheck();
		});

		// Menu select-all checkbox.
		$('#flexmior-health-menu-select-all').on('change', function() {
			$('.flexmior-health-menu-cb').prop('checked', $(this).is(':checked'));
		});

		// Fix selected menu links.
		$('#flexmior-fix-menu-urls').on('click', function() {
			var ids = [];
			$('.flexmior-health-menu-cb:checked').each(function() { ids.push($(this).val()); });
			if (!ids.length) {
				alert('<?php echo esc_js( __( 'Please select at least one menu item.', 'flexible-minimum-order' ) ); ?>');
				return;
			}
			var $btn = $(this);
			var $result = $('#flexmior-fix-menu-result');
			$btn.prop('disabled', true).text('<?php echo esc_js( __( 'Fixing...', 'flexible-minimum-order' ) ); ?>');
			$result.text('');

			$.post('<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>', {
				action: 'flexmior_fix_menu_urls',
				nonce: fixMenuNonce,
				menu_item_ids: ids
			}, function(res) {
				$btn.prop('disabled', false).text('<?php echo esc_js( __( 'Fix Selected Menu Links', 'flexible-minimum-order' ) ); ?>');
				if (res && res.success && res.data) {
					$result.css('color', '#00a32a').text(res.data.message);
					setTimeout(function() { runHealthCheck(); }, 800);
				} else {
					var msg = (res && res.data && res.data.message) ? res.data.message : '<?php echo esc_js( __( 'Error fixing menu links.', 'flexible-minimum-order' ) ); ?>';
					$result.css('color', '#d63638').text(msg);
				}
			});
		});

		// Transliterate All button (posts/terms + menu items in one click).
		$('#flexmior-health-fix-all').on('click', function() {
			var $btn = $(this);
			var $result = $('#flexmior-health-fix-all-result');
			$btn.prop('disabled', true).text('<?php echo esc_js( __( 'Transliterating...', 'flexible-minimum-order' ) ); ?>');
			$result.text('');

			$.post('<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>', {
				action: 'flexmior_run_scan_now',
				nonce: '<?php echo esc_js( wp_create_nonce( 'flexmior_run_scan_now' ) ); ?>'
			}, function(res) {
				var postsMsg = '';
				if (res && res.success && res.data) {
					postsMsg = res.data.message || '';
				}

				var menuIds = [];
				$('.flexmior-health-menu-cb').each(function() { menuIds.push($(this).val()); });

				if (menuIds.length) {
					$.post('<?php echo esc_js( admin_url( 'admin-ajax.php' ) ); ?>', {
						action: 'flexmior_fix_menu_urls',
						nonce: fixMenuNonce,
						menu_item_ids: menuIds
					}, function(menuRes) {
						$btn.prop('disabled', false).text('<?php echo esc_js( __( 'Transliterate All', 'flexible-minimum-order' ) ); ?>');
						var menuMsg = (menuRes && menuRes.success && menuRes.data) ? menuRes.data.message : '';
						$result.css('color', '#00a32a').text(postsMsg + (menuMsg ? ' ' + menuMsg : ''));
						setTimeout(function() { runHealthCheck(); }, 800);
					});
				} else {
					$btn.prop('disabled', false).text('<?php echo esc_js( __( 'Transliterate All', 'flexible-minimum-order' ) ); ?>');
					$result.css('color', '#00a32a').text(postsMsg);
					setTimeout(function() { runHealthCheck(); }, 800);
				}
			});
		});
	});
	</script>
	<?php
