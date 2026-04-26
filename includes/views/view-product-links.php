<?php
/**
 * View: product_links_page_html
 *
 * Rendered inside Flexmior_Settings_Page::product_links_page_html().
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
if ( isset( $_POST['flexmior_save_product_links'] ) ) {
	if ( isset( $_POST['flexmior_product_links_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_product_links_nonce'] ) ), 'flexmior_save_product_links' ) ) {
		$product_links_enabled = isset( $_POST['flexmior_product_links_enabled'] ) && $_POST['flexmior_product_links_enabled'] === '1' ? 1 : 0;
		update_option( 'flexmior_product_links_enabled', $product_links_enabled );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved successfully!', 'flexible-minimum-order' ) . '</p></div>';
	}
}

	// Вземаме текущата настройка.
	$product_links_enabled = get_option( 'flexmior_product_links_enabled', 1 );

	// Вземаме всички продукти.
	$products = wc_get_products(
		array(
			'limit'  => -1,
			'status' => 'publish',
		)
	);

	// Генерираме линк ако е избран продукт.
	$generated_link        = '';
	$selected_product_id   = 0;
	$selected_variation_id = 0;
	$selected_product      = null;
	$variations            = array();

	// GET parameters are used for displaying data only, not for form processing.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
	if ( isset( $_GET['product_id'] ) && ! empty( $_GET['product_id'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
		$selected_product_id = intval( wp_unslash( $_GET['product_id'] ) );
		$selected_product    = wc_get_product( $selected_product_id );

		if ( $selected_product ) {
			// Проверяваме дали е variable продукт.
			if ( $selected_product->is_type( 'variable' ) ) {
				// Вземаме всички вариации.
				$variation_ids = $selected_product->get_children();
				foreach ( $variation_ids as $variation_id ) {
					$variation = wc_get_product( $variation_id );
					if ( $variation && $variation->is_purchasable() ) {
						$variations[ $variation_id ] = $variation;
					}
				}

				// Ако е избрана вариация, генерираме линк.
                    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
				if ( isset( $_GET['variation_id'] ) && ! empty( $_GET['variation_id'] ) ) {
                        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display-only GET parameters, no form submission
					$selected_variation_id = intval( wp_unslash( $_GET['variation_id'] ) );
					if ( function_exists( 'flexmior' ) ) {
						$generated_link = flexmior()->generate_direct_checkout_link( $selected_product_id, $selected_variation_id );
					}
				}
			} else {
				// Обикновен продукт.
				if ( function_exists( 'flexmior' ) ) {
					$generated_link = flexmior()->generate_direct_checkout_link( $selected_product_id );
				}
			}
		}
	}
	?>
	<div class="wrap fmo-admin">
		<div class="fmo-header">
			<h1 class="fmo-title">Product Links</h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Generate direct checkout links for your products', 'flexible-minimum-order' ); ?></p>
		</div>

		<div class="fmo-settings-container">
			<div class="fmo-card">
				<h2 class="fmo-card-title"><?php esc_html_e( 'Settings', 'flexible-minimum-order' ); ?></h2>
				<p class="fmo-section-subtitle"><?php esc_html_e( 'Enable or disable direct checkout links feature', 'flexible-minimum-order' ); ?></p>

				<form method="post" action="" class="fmo-form">
					<?php wp_nonce_field( 'flexmior_save_product_links', 'flexmior_product_links_nonce' ); ?>
					
					<div class="fmo-field">
						<div class="fmo-field-label">
							<label for="flexmior_product_links_enabled"><?php esc_html_e( 'Direct Checkout Links', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<label class="fmo-checkbox-label">
								<input type="checkbox" id="flexmior_product_links_enabled" name="flexmior_product_links_enabled" value="1" <?php checked( $product_links_enabled, 1 ); ?> />
								<span class="fmo-checkbox-text"><?php esc_html_e( 'Enable direct checkout links', 'flexible-minimum-order' ); ?></span>
							</label>
							<p class="fmo-field-description"><?php esc_html_e( 'Enable the ability to generate direct checkout links for products.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>

					<div class="fmo-actions">
						<button type="submit" name="flexmior_save_product_links" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
					</div>
				</form>
			</div>

			<div class="fmo-card">
				<h2 class="fmo-card-title"><?php esc_html_e( 'Generate Direct Checkout Link', 'flexible-minimum-order' ); ?></h2>
				<p class="fmo-section-subtitle"><?php esc_html_e( 'Select a product to generate a link that adds it to cart and redirects directly to checkout', 'flexible-minimum-order' ); ?></p>

				<?php if ( ! $product_links_enabled ) : ?>
					<div class="notice notice-warning inline" style="margin: 15px 0;">
						<p><?php esc_html_e( 'Direct checkout links feature is disabled. Please enable it above to generate links.', 'flexible-minimum-order' ); ?></p>
					</div>
				<?php endif; ?>

				<form method="get" action="" class="fmo-form" <?php echo $product_links_enabled ? '' : 'style="opacity: 0.5; pointer-events: none;"'; ?>>
					<input type="hidden" name="page" value="flexmior-product-links" />
					
					<div class="fmo-field">
						<div class="fmo-field-label">
							<label for="product_id"><?php esc_html_e( 'Select Product', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<select id="product_id" name="product_id" class="fmo-select">
								<option value=""><?php esc_html_e( '-- Select a product --', 'flexible-minimum-order' ); ?></option>
								<?php foreach ( $products as $product ) : ?>
									<?php
									$product_price   = $product->get_price();
									$formatted_price = $product_price > 0 ? wc_price( $product_price, array( 'decimals' => 2 ) ) : esc_html__( 'Free', 'flexible-minimum-order' );
									// Премахваме HTML таговете от цената за dropdown.
									$clean_price = wp_strip_all_tags( $formatted_price );
									?>
									<option value="<?php echo esc_attr( $product->get_id() ); ?>" <?php selected( $selected_product_id, $product->get_id() ); ?>>
										<?php echo esc_html( $product->get_name() ); ?> - <?php echo esc_html( $clean_price ); ?>
									</option>
								<?php endforeach; ?>
							</select>
							<p class="fmo-field-description"><?php esc_html_e( 'Choose a product to generate a direct checkout link.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>

					<?php if ( $selected_product && $selected_product->is_type( 'variable' ) && ! empty( $variations ) ) : ?>
						<div class="fmo-field" id="fmo-variation-field">
							<div class="fmo-field-label">
								<label for="variation_id"><?php esc_html_e( 'Select Variation', 'flexible-minimum-order' ); ?></label>
							</div>
							<div class="fmo-field-input">
								<select id="variation_id" name="variation_id" class="fmo-select">
									<option value=""><?php esc_html_e( '-- Select a variation --', 'flexible-minimum-order' ); ?></option>
									<?php foreach ( $variations as $variation_id => $variation ) : ?>
										<?php
										$variation_name            = $variation->get_name();
										$variation_price           = $variation->get_price();
										$variation_attributes      = wc_get_formatted_variation( $variation, true );
										$formatted_variation_price = $variation_price > 0 ? wc_price( $variation_price, array( 'decimals' => 2 ) ) : esc_html__( 'Free', 'flexible-minimum-order' );
										$clean_variation_price     = wp_strip_all_tags( $formatted_variation_price );
										?>
										<option value="<?php echo esc_attr( $variation_id ); ?>" <?php selected( $selected_variation_id, $variation_id ); ?>>
											<?php echo esc_html( $variation_name ); ?> - <?php echo esc_html( $clean_variation_price ); ?>
											<?php if ( $variation_attributes ) : ?>
												(<?php echo esc_html( $variation_attributes ); ?>)
											<?php endif; ?>
										</option>
									<?php endforeach; ?>
								</select>
								<p class="fmo-field-description"><?php esc_html_e( 'Choose a variation for variable products.', 'flexible-minimum-order' ); ?></p>
							</div>
						</div>
					<?php endif; ?>

					<div class="fmo-actions">
						<button type="submit" class="fmo-btn fmo-btn-primary" id="fmo-generate-btn"><?php esc_html_e( 'Generate Link', 'flexible-minimum-order' ); ?></button>
					</div>
				</form>

				<?php if ( ! empty( $generated_link ) ) : ?>
					<div class="fmo-field">
						<div class="fmo-field-label">
							<label for="generated_link"><?php esc_html_e( 'Generated Link', 'flexible-minimum-order' ); ?></label>
						</div>
						<div class="fmo-field-input">
							<div class="fmo-link-input-group">
								<input type="text" id="generated_link" value="<?php echo esc_url( $generated_link ); ?>" readonly class="fmo-input fmo-link-input" />
								<button type="button" class="fmo-btn fmo-btn-secondary fmo-copy-btn" onclick="flexmiorCopyToClipboard()"><?php esc_html_e( 'Copy', 'flexible-minimum-order' ); ?></button>
							</div>
							<p class="fmo-field-description"><?php esc_html_e( 'This link will add the product to cart and redirect to checkout page.', 'flexible-minimum-order' ); ?></p>
						</div>
					</div>
				<?php endif; ?>
			</div>

			<div class="fmo-card">
				<h2 class="fmo-card-title"><?php esc_html_e( 'How It Works', 'flexible-minimum-order' ); ?></h2>
				<p class="fmo-section-subtitle"><?php esc_html_e( 'Learn how to use direct checkout links effectively', 'flexible-minimum-order' ); ?></p>
				<ul class="fmo-instructions-list">
					<li><?php esc_html_e( 'Select a product from the dropdown above', 'flexible-minimum-order' ); ?></li>
					<li><?php esc_html_e( 'Click "Generate Link" to create a direct checkout link', 'flexible-minimum-order' ); ?></li>
					<li><?php esc_html_e( 'Copy the generated link and use it anywhere (emails, social media, etc.)', 'flexible-minimum-order' ); ?></li>
					<li><?php esc_html_e( 'When customers click the link, the product will be added to cart and they will be redirected to checkout', 'flexible-minimum-order' ); ?></li>
					<li><?php esc_html_e( 'If the cart already has items, they will be preserved', 'flexible-minimum-order' ); ?></li>
				</ul>
			</div>
		</div>
	</div>

	<script>
	jQuery(document).ready(function($) {
		// Проверяваме дали има variable продукт избран.
		var selectedProductId = $('#product_id').val();
		var variationField = $('#fmo-variation-field');
		var generateBtn = $('#fmo-generate-btn');
		
		// Функция за проверка дали продуктът е variable.
		function checkIfVariableProduct() {
			var productId = $('#product_id').val();
			if (!productId) {
				variationField.hide();
				return;
			}
			
			// Проверяваме дали вече има вариации за този продукт.
			var hasVariations = variationField.length > 0 && variationField.find('select option').length > 1;
			
			if (hasVariations) {
				variationField.show();
				// Изискваме избор на вариация.
				generateBtn.prop('disabled', !$('#variation_id').val());
			} else {
				variationField.hide();
				generateBtn.prop('disabled', false);
			}
		}
		
		// При промяна на продукта, презареждаме страницата за да заредим вариациите.
		$('#product_id').on('change', function() {
			var productId = $(this).val();
			if (productId) {
				// Презареждаме страницата с избрания продукт.
				var url = new URL(window.location.href);
				url.searchParams.set('product_id', productId);
				url.searchParams.delete('variation_id');
				window.location.href = url.toString();
			} else {
				// Премахваме параметрите.
				var url = new URL(window.location.href);
				url.searchParams.delete('product_id');
				url.searchParams.delete('variation_id');
				window.location.href = url.toString();
			}
		});
		
		// При промяна на вариацията, активираме бутона.
		$('#variation_id').on('change', function() {
			if ($(this).val()) {
				generateBtn.prop('disabled', false);
			} else {
				generateBtn.prop('disabled', true);
			}
		});
		
		// Инициализация.
		checkIfVariableProduct();
		
		// Copy to clipboard функция.
		window.flexmiorCopyToClipboard = function() {
			var copyText = document.getElementById('generated_link');
			if ( ! copyText ) {
				return;
			}
			copyText.select();
			copyText.setSelectionRange(0, 99999);
			try {
				document.execCommand('copy');
				var btn = document.querySelector('.fmo-copy-btn');
				if ( btn ) {
					var originalText = btn.textContent;
					btn.textContent = '<?php echo esc_js( __( 'Copied!', 'flexible-minimum-order' ) ); ?>';
					setTimeout(function() {
						btn.textContent = originalText;
					}, 2000);
				}
			} catch (err) {
				alert('<?php echo esc_js( __( 'Failed to copy link. Please copy manually.', 'flexible-minimum-order' ) ); ?>');
			}
		};
	});
	</script>
	<?php
