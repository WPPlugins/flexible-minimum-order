<?php
/**
 * View: auto_add_product_page_html
 *
 * Rendered inside Flexmior_Settings_Page::auto_add_product_page_html().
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

	// Проверяваме дали WooCommerce е активен.
if ( ! class_exists( 'WooCommerce' ) ) {
	echo '<div class="notice notice-error"><p>';
	esc_html_e( 'WooCommerce must be active to use this feature!', 'flexible-minimum-order' );
	echo '</p></div>';
	return;
}

	// Обработваме запазването на настройките.
if ( isset( $_POST['flexmior_save_auto_add'] ) ) {
	if ( isset( $_POST['flexmior_auto_add_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_auto_add_nonce'] ) ), 'flexmior_save_auto_add' ) ) {
		$auto_add_enabled      = isset( $_POST['flexmior_auto_add_enabled'] ) && $_POST['flexmior_auto_add_enabled'] === '1' ? 1 : 0;
		$auto_add_remove_below = isset( $_POST['flexmior_auto_add_remove_below'] ) && $_POST['flexmior_auto_add_remove_below'] === '1' ? 1 : 0;
		$auto_add_hide_product = isset( $_POST['flexmior_auto_add_hide_product'] ) && $_POST['flexmior_auto_add_hide_product'] === '1' ? 1 : 0;

		// Обработваме множество продукти.
		$auto_add_products = array();
		if ( isset( $_POST['flexmior_auto_add_products'] ) && is_array( $_POST['flexmior_auto_add_products'] ) ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- We sanitize each element in the loop
			$unslashed_products = wp_unslash( $_POST['flexmior_auto_add_products'] );
			foreach ( $unslashed_products as $product_data ) {
				$product_id = isset( $product_data['product_id'] ) ? intval( $product_data['product_id'] ) : 0;

				// Ако product_id е 0 или -1, това е "Discount Only" (без продукт)
				// Ако product_id > 0, това е нормален продукт.
				// Пропускаме само ако няма threshold или discount_value.
				$threshold      = isset( $product_data['threshold'] ) && $product_data['threshold'] !== '' ? (float) sanitize_text_field( $product_data['threshold'] ) : 0;
				$discount_type  = isset( $product_data['discount_type'] ) ? sanitize_text_field( $product_data['discount_type'] ) : 'percent';
				$discount_value = isset( $product_data['discount_value'] ) && $product_data['discount_value'] !== '' ? (float) sanitize_text_field( $product_data['discount_value'] ) : 0;

				// За "Discount Only" (product_id = 0), трябва да има threshold и discount_value.
				if ( $product_id === 0 && ( $threshold <= 0 || $discount_value <= 0 ) ) {
					continue;
				}

				// За нормални продукти, трябва да има product_id и threshold.
				if ( $product_id > 0 && $threshold <= 0 ) {
					continue;
				}

				// Валидираме discount_type.
				if ( ! in_array( $discount_type, array( 'percent', 'fixed', 'price' ), true ) ) {
					$discount_type = 'percent';
				}

				$auto_add_products[] = array(
					'product_id'     => $product_id, // 0 = Discount Only, >0 = Product ID
					'threshold'      => $threshold,
					'discount_type'  => $discount_type,
					'discount_value' => $discount_value,
				);
			}
		}

		update_option( 'flexmior_auto_add_enabled', $auto_add_enabled );
		update_option( 'flexmior_auto_add_remove_below', $auto_add_remove_below );
		update_option( 'flexmior_auto_add_hide_product', $auto_add_hide_product );
		update_option( 'flexmior_auto_add_products', $auto_add_products );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
	}
}

	// Вземаме текущите настройки.
	$auto_add_enabled      = get_option( 'flexmior_auto_add_enabled', 0 );
	$auto_add_remove_below = get_option( 'flexmior_auto_add_remove_below', 0 );
	$auto_add_hide_product = get_option( 'flexmior_auto_add_hide_product', 0 );
	$auto_add_products     = get_option( 'flexmior_auto_add_products', array() );

	// Миграция от стари настройки (за обратна съвместимост)
if ( empty( $auto_add_products ) ) {
	$old_product_id     = get_option( 'flexmior_auto_add_product_id', 0 );
	$old_threshold      = get_option( 'flexmior_auto_add_threshold', 0 );
	$old_discount_type  = get_option( 'flexmior_auto_add_discount_type', 'percent' );
	$old_discount_value = get_option( 'flexmior_auto_add_discount_value', 0 );

	if ( $old_product_id > 0 && $old_threshold > 0 ) {
		$auto_add_products = array(
			array(
				'product_id'     => $old_product_id,
				'threshold'      => $old_threshold,
				'discount_type'  => $old_discount_type,
				'discount_value' => $old_discount_value,
			),
		);
		update_option( 'flexmior_auto_add_products', $auto_add_products );
	}
}

	// Вземаме всички продукти.
	$products = wc_get_products(
		array(
			'limit'   => -1,
			'status'  => 'publish',
			'orderby' => 'title',
			'order'   => 'ASC',
		)
	);
	?>
	<div class="wrap fmo-admin">
		<div class="fmo-header">
			<h1 class="fmo-title"><?php esc_html_e( 'Auto Add Product to Cart', 'flexible-minimum-order' ); ?></h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Automatically add a product to cart when customers reach a certain amount', 'flexible-minimum-order' ); ?></p>
		</div>

		<div class="fmo-settings-container">
			<div class="fmo-card">
				<h2 class="fmo-card-title"><?php esc_html_e( 'Settings', 'flexible-minimum-order' ); ?></h2>
				<p class="fmo-section-subtitle"><?php esc_html_e( 'Configure automatic product addition to cart', 'flexible-minimum-order' ); ?></p>

				<form method="post" action="" class="fmo-form">
					<?php wp_nonce_field( 'flexmior_save_auto_add', 'flexmior_auto_add_nonce' ); ?>

					<div class="fmo-field">
						<div class="fmo-field-label">
							<label for="flexmior_auto_add_enabled"><?php esc_html_e( 'Enable Auto Add Product', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<label class="fmo-checkbox-label">
								<input type="checkbox" id="flexmior_auto_add_enabled" name="flexmior_auto_add_enabled" value="1" <?php checked( $auto_add_enabled, 1 ); ?> class="fmo-checkbox" />
								<span class="fmo-checkbox-text"><?php esc_html_e( 'Enable automatic product addition', 'flexible-minimum-order' ); ?></span>
							</label>
							<p class="fmo-field-description"><?php esc_html_e( 'Automatically add a product to cart when a certain amount is reached.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>

					<div class="fmo-field" id="fmo-auto-add-hide-field" style="<?php echo $auto_add_enabled ? '' : 'display: none;'; ?>">
						<div class="fmo-field-label">
							<label for="flexmior_auto_add_hide_product"><?php esc_html_e( 'Hide Products from Shop', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<label class="fmo-checkbox-label">
								<input type="checkbox" id="flexmior_auto_add_hide_product" name="flexmior_auto_add_hide_product" value="1" <?php checked( $auto_add_hide_product, 1 ); ?> />
								<span class="fmo-checkbox-text"><?php esc_html_e( 'Hide products from shop pages', 'flexible-minimum-order' ); ?></span>
							</label>
							<p class="fmo-field-description"><?php esc_html_e( 'Hide selected products from shop, category, and search pages. They will only be visible in cart when automatically added.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>

					<div class="fmo-field" id="fmo-auto-add-remove-field" style="<?php echo $auto_add_enabled ? '' : 'display: none;'; ?>">
						<div class="fmo-field-label">
							<label for="flexmior_auto_add_remove_below"><?php esc_html_e( 'Remove Products When Below Threshold', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<label class="fmo-checkbox-label">
								<input type="checkbox" id="flexmior_auto_add_remove_below" name="flexmior_auto_add_remove_below" value="1" <?php checked( $auto_add_remove_below, 1 ); ?> />
								<span class="fmo-checkbox-text"><?php esc_html_e( 'Remove products from cart if amount falls below threshold', 'flexible-minimum-order' ); ?></span>
							</label>
							<p class="fmo-field-description"><?php esc_html_e( 'If enabled, products will be automatically removed from cart when the cart total falls below their threshold amount.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>

					<div class="fmo-field" id="fmo-auto-add-products-field" style="<?php echo $auto_add_enabled ? '' : 'display: none;'; ?>">
						<div class="fmo-field-label">
							<label><?php esc_html_e( 'Products Configuration', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<table id="fmo-auto-add-products-table" class="wp-list-table widefat fixed striped">
								<thead>
									<tr>
										<th class="fmo-col-product"><?php esc_html_e( 'Product', 'flexible-minimum-order' ); ?></th>
										<th class="fmo-col-threshold"><?php esc_html_e( 'Add at Amount', 'flexible-minimum-order' ); ?></th>
										<th class="fmo-col-discount-type"><?php esc_html_e( 'Discount Type', 'flexible-minimum-order' ); ?></th>
										<th class="fmo-col-discount-value"><?php esc_html_e( 'Discount Value', 'flexible-minimum-order' ); ?></th>
										<th class="fmo-col-actions"><?php esc_html_e( 'Actions', 'flexible-minimum-order' ); ?></th>
									</tr>
								</thead>
								<tbody id="fmo-auto-add-products-tbody">
									<?php if ( ! empty( $auto_add_products ) ) : ?>
										<?php foreach ( $auto_add_products as $index => $product_data ) : ?>
											<tr class="fmo-product-row" data-index="<?php echo esc_attr( $index ); ?>">
												<td>
													<select name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][product_id]" class="fmo-select fmo-product-select" required>
														<option value="0" <?php selected( $product_data['product_id'], 0 ); ?>><?php esc_html_e( '-- Discount Only (No Product) --', 'flexible-minimum-order' ); ?></option>
														<?php
														foreach ( $products as $product ) {
                                                                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- selected() already returns escaped HTML
															$selected = selected( $product_data['product_id'], $product->get_id(), false );
                                                                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $selected already escaped by selected() function
															echo '<option value="' . esc_attr( $product->get_id() ) . '" ' . $selected . '>' . esc_html( $product->get_name() ) . ' (ID: ' . esc_html( $product->get_id() ) . ')</option>';
														}
														?>
													</select>
												</td>
												<td>
													<input type="number" name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][threshold]" value="<?php echo esc_attr( $product_data['threshold'] ); ?>" min="0" step="0.01" class="fmo-input fmo-threshold-input" placeholder="50.00" required />
												</td>
												<td>
													<select name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][discount_type]" class="fmo-select fmo-discount-type-select">
														<option value="percent" <?php selected( $product_data['discount_type'], 'percent' ); ?>><?php esc_html_e( 'Percentage (%)', 'flexible-minimum-order' ); ?></option>
														<option value="fixed" <?php selected( $product_data['discount_type'], 'fixed' ); ?>><?php esc_html_e( 'Fixed Amount', 'flexible-minimum-order' ); ?></option>
														<option value="price" <?php selected( $product_data['discount_type'], 'price' ); ?>><?php esc_html_e( 'Set Price', 'flexible-minimum-order' ); ?></option>
													</select>
												</td>
												<td>
													<input type="number" name="flexmior_auto_add_products[<?php echo esc_attr( $index ); ?>][discount_value]" value="<?php echo esc_attr( $product_data['discount_value'] ); ?>" min="0" step="0.01" class="fmo-input fmo-discount-value-input" placeholder="0.00" />
												</td>
												<td>
													<button type="button" class="button fmo-remove-product-row"><?php esc_html_e( 'Remove', 'flexible-minimum-order' ); ?></button>
												</td>
											</tr>
										<?php endforeach; ?>
									<?php else : ?>
										<tr class="fmo-product-row" data-index="0">
											<td>
												<select name="flexmior_auto_add_products[0][product_id]" class="fmo-select fmo-product-select" required>
													<option value="0"><?php esc_html_e( '-- Discount Only (No Product) --', 'flexible-minimum-order' ); ?></option>
													<?php
													foreach ( $products as $product ) {
														echo '<option value="' . esc_attr( $product->get_id() ) . '">' . esc_html( $product->get_name() ) . ' (ID: ' . esc_html( $product->get_id() ) . ')</option>';
													}
													?>
												</select>
											</td>
											<td>
												<input type="number" name="flexmior_auto_add_products[0][threshold]" value="" min="0" step="0.01" class="fmo-input fmo-threshold-input" placeholder="50.00" required />
											</td>
											<td>
												<select name="flexmior_auto_add_products[0][discount_type]" class="fmo-select fmo-discount-type-select">
													<option value="percent"><?php esc_html_e( 'Percentage (%)', 'flexible-minimum-order' ); ?></option>
													<option value="fixed"><?php esc_html_e( 'Fixed Amount', 'flexible-minimum-order' ); ?></option>
													<option value="price"><?php esc_html_e( 'Set Price', 'flexible-minimum-order' ); ?></option>
												</select>
											</td>
											<td>
												<input type="number" name="flexmior_auto_add_products[0][discount_value]" value="" min="0" step="0.01" class="fmo-input fmo-discount-value-input" placeholder="0.00" />
											</td>
											<td>
												<button type="button" class="button fmo-remove-product-row"><?php esc_html_e( 'Remove', 'flexible-minimum-order' ); ?></button>
											</td>
										</tr>
									<?php endif; ?>
								</tbody>
							</table>
							<button type="button" id="fmo-add-product-row" class="button button-secondary" style="margin-top: 10px;"><?php esc_html_e( '+ Add Product', 'flexible-minimum-order' ); ?></button>
							<p class="fmo-field-description" style="margin-top: 10px;">
								<?php esc_html_e( 'Configure multiple products to be automatically added at different cart amounts, or apply discounts only without adding products. Each row can have its own threshold and discount settings.', 'flexible-minimum-order' ); ?><br>
								<strong><?php esc_html_e( 'Product Options:', 'flexible-minimum-order' ); ?></strong><br>
								• <?php esc_html_e( 'Discount Only (No Product): Apply a discount to the entire cart when threshold is reached, without adding any product.', 'flexible-minimum-order' ); ?><br>
								• <?php esc_html_e( 'Select Product: Automatically add a specific product to cart when threshold is reached.', 'flexible-minimum-order' ); ?><br>
								<strong><?php esc_html_e( 'Discount Types:', 'flexible-minimum-order' ); ?></strong><br>
								• <?php esc_html_e( 'Percentage: Apply a percentage discount (e.g., 10 for 10%)', 'flexible-minimum-order' ); ?><br>
								• <?php esc_html_e( 'Fixed Amount: Apply a fixed discount amount (e.g., 5.00)', 'flexible-minimum-order' ); ?><br>
								• <?php esc_html_e( 'Set Price: Set a specific price for the product (e.g., 20.00) - Only for products, not for Discount Only', 'flexible-minimum-order' ); ?><br>
								<strong><?php esc_html_e( 'Note:', 'flexible-minimum-order' ); ?></strong> <?php esc_html_e( 'You can remove all rows if you want to disable automatic additions temporarily while keeping the feature enabled.', 'flexible-minimum-order' ); ?>
							</p>
						</div>
					</div>

					<div class="fmo-actions">
						<button type="submit" name="flexmior_save_auto_add" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
					</div>
				</form>
			</div>

			<div class="fmo-card">
				<h2 class="fmo-card-title"><?php esc_html_e( 'How It Works', 'flexible-minimum-order' ); ?></h2>
				<div class="fmo-instructions-list">
					<ol>
						<li><?php esc_html_e( 'Enable the feature by checking the "Enable Auto Add Product" checkbox.', 'flexible-minimum-order' ); ?></li>
						<li><?php esc_html_e( 'Add products to the table using the "+ Add Product" button.', 'flexible-minimum-order' ); ?></li>
						<li><?php esc_html_e( 'For each product, set the cart amount threshold when it should be added (e.g., 50.00).', 'flexible-minimum-order' ); ?></li>
						<li><?php esc_html_e( 'Configure discount type and value for each product (Percentage, Fixed Amount, or Set Price).', 'flexible-minimum-order' ); ?></li>
						<li><?php esc_html_e( 'Optionally, hide products from shop pages so they only appear in cart when automatically added.', 'flexible-minimum-order' ); ?></li>
						<li><?php esc_html_e( 'When a customer\'s cart total reaches or exceeds a product\'s threshold, that product will be automatically added with the configured discount.', 'flexible-minimum-order' ); ?></li>
					</ol>
				</div>
			</div>
		</div>
	</div>
	<?php
