<?php
/**
 * View: product_generator_page_html
 *
 * Rendered inside Flexmior_Settings_Page::product_generator_page_html().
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

	// Обработваме генерирането.
if ( isset( $_POST['flexmior_generate_products'] ) ) {
	if ( isset( $_POST['flexmior_product_generator_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_product_generator_nonce'] ) ), 'flexmior_generate_products' ) ) {
		$product_count_simple   = isset( $_POST['flexmior_product_count_simple'] ) ? absint( $_POST['flexmior_product_count_simple'] ) : 0;
		$product_count_variable = isset( $_POST['flexmior_product_count_variable'] ) ? absint( $_POST['flexmior_product_count_variable'] ) : 0;
		$product_count_grouped  = isset( $_POST['flexmior_product_count_grouped'] ) ? absint( $_POST['flexmior_product_count_grouped'] ) : 0;
		$category_ids           = isset( $_POST['flexmior_product_categories'] ) ? array_map( 'absint', wp_unslash( $_POST['flexmior_product_categories'] ) ) : array();
		$tag_names              = isset( $_POST['flexmior_product_tags'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_product_tags'] ) ) : '';
		$min_price              = isset( $_POST['flexmior_min_price'] ) ? floatval( wp_unslash( $_POST['flexmior_min_price'] ) ) : 10;
		$max_price              = isset( $_POST['flexmior_max_price'] ) ? floatval( wp_unslash( $_POST['flexmior_max_price'] ) ) : 100;
		$generate_images        = isset( $_POST['flexmior_generate_images'] ) && $_POST['flexmior_generate_images'] === '1' ? 1 : 0;
		$generate_categories    = isset( $_POST['flexmior_generate_categories'] ) && $_POST['flexmior_generate_categories'] === '1' ? 1 : 0;

		$total_count = $product_count_simple + $product_count_variable + $product_count_grouped;

		if ( $total_count === 0 ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Please specify at least one product to generate.', 'flexible-minimum-order' ) . '</p></div>';
		} else {
			// AJAX генериране с прогрес бар.
			?>
				<div id="flexmior-generation-progress" style="display: none; margin: 20px 0;">
					<div style="background: #f0f0f0; border-radius: 4px; padding: 3px; margin-bottom: 10px;">
						<div id="flexmior-progress-bar" style="background: #2271b1; height: 30px; border-radius: 4px; width: 0%; transition: width 0.3s; display: flex; align-items: center; justify-content: center; color: #fff; font-weight: bold;">
							0%
						</div>
					</div>
					<p id="flexmior-progress-text" style="margin: 0; color: #646970;"><?php esc_html_e( 'Initializing...', 'flexible-minimum-order' ); ?></p>
				</div>
				<script>
				jQuery(document).ready(function($) {
					$('#flexmior-generation-progress').show();
					
					var data = {
						action: 'flexmior_generate_products_ajax',
						nonce: '<?php echo esc_js( wp_create_nonce( 'flexmior_generate_products_ajax' ) ); ?>',
						simple_count: <?php echo absint( $product_count_simple ); ?>,
						variable_count: <?php echo absint( $product_count_variable ); ?>,
						grouped_count: <?php echo absint( $product_count_grouped ); ?>,
						category_ids: <?php echo wp_json_encode( $category_ids ); ?>,
						tag_names: '<?php echo esc_js( $tag_names ); ?>',
						min_price: <?php echo wp_json_encode( (float) $min_price ); ?>,
						max_price: <?php echo wp_json_encode( (float) $max_price ); ?>,
						generate_images: <?php echo absint( $generate_images ); ?>,
						generate_categories: <?php echo absint( $generate_categories ); ?>
					};
					
					$.post(ajaxurl, data, function(response) {
						if (response.success) {
							$('#flexmior-progress-bar').css('width', '100%').text('100%');
							$('#flexmior-progress-text').html('<strong style="color: #46b450;">' + response.data.message + '</strong>');
							setTimeout(function() {
								location.reload();
							}, 2000);
						} else {
							$('#flexmior-progress-bar').css('background', '#dc3232');
							$('#flexmior-progress-text').html('<strong style="color: #dc3232;">' + response.data.message + '</strong>');
						}
					}).fail(function() {
						$('#flexmior-progress-bar').css('background', '#dc3232');
						$('#flexmior-progress-text').html('<strong style="color: #dc3232;"><?php echo esc_js( __( 'Error generating products. Please try again.', 'flexible-minimum-order' ) ); ?></strong>');
					});
					
					// Симулация на прогрес (защото AJAX е синхронен)
					var progress = 0;
					var interval = setInterval(function() {
						progress += 5;
						if (progress <= 95) {
							$('#flexmior-progress-bar').css('width', progress + '%').text(progress + '%');
							$('#flexmior-progress-text').text('<?php echo esc_js( __( 'Generating products...', 'flexible-minimum-order' ) ); ?> ' + progress + '%');
						} else {
							clearInterval(interval);
						}
					}, 200);
				});
				</script>
				<?php
		}
	}
}

	// Вземаме категориите.
	$categories = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	);
	?>
	<div class="wrap fmo-admin">
		<div class="fmo-header">
			<h1 class="fmo-title"><?php esc_html_e( 'Product Generator', 'flexible-minimum-order' ); ?></h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Generate test products for your WooCommerce store. Perfect for testing and development.', 'flexible-minimum-order' ); ?></p>
		</div>
		
		<form method="post" action="">
			<?php wp_nonce_field( 'flexmior_generate_products', 'flexmior_product_generator_nonce' ); ?>
			
			<div class="fmo-settings-container">
				<div class="fmo-card" style="margin-bottom: 30px;">
					<h2 class="fmo-card-title"><?php esc_html_e( 'Product Settings', 'flexible-minimum-order' ); ?></h2>
					
					<div style="display: grid; gap: 20px; margin-top: 20px;">
						<div>
							<label style="display: block; margin-bottom: 8px; font-weight: 500;">
								<?php esc_html_e( 'Product Types to Generate', 'flexible-minimum-order' ); ?>
							</label>
							<div style="display: grid; gap: 10px; margin-top: 10px;">
								<div style="display: flex; align-items: center; gap: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
									<label style="display: flex; align-items: center; gap: 10px; flex: 1;">
										<span style="min-width: 150px;"><?php esc_html_e( 'Simple Products:', 'flexible-minimum-order' ); ?></span>
										<input type="number" name="flexmior_product_count_simple" id="flexmior_product_count_simple" value="10" min="0" max="100" style="width: 80px; padding: 6px; border: 1px solid #ddd; border-radius: 4px;">
									</label>
								</div>
								<div style="display: flex; align-items: center; gap: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
									<label style="display: flex; align-items: center; gap: 10px; flex: 1;">
										<span style="min-width: 150px;"><?php esc_html_e( 'Variable Products:', 'flexible-minimum-order' ); ?></span>
										<input type="number" name="flexmior_product_count_variable" id="flexmior_product_count_variable" value="0" min="0" max="100" style="width: 80px; padding: 6px; border: 1px solid #ddd; border-radius: 4px;">
									</label>
								</div>
								<div style="display: flex; align-items: center; gap: 10px; padding: 10px; border: 1px solid #ddd; border-radius: 4px;">
									<label style="display: flex; align-items: center; gap: 10px; flex: 1;">
										<span style="min-width: 150px;"><?php esc_html_e( 'Grouped Products:', 'flexible-minimum-order' ); ?></span>
										<input type="number" name="flexmior_product_count_grouped" id="flexmior_product_count_grouped" value="0" min="0" max="100" style="width: 80px; padding: 6px; border: 1px solid #ddd; border-radius: 4px;">
									</label>
								</div>
							</div>
							<p style="font-size: 13px; color: #646970; margin-top: 5px;"><?php esc_html_e( 'Set the number of products for each type. You can generate multiple types at once.', 'flexible-minimum-order' ); ?></p>
						</div>
						
						<div>
							<label style="display: flex; align-items: center; gap: 10px;">
								<input type="checkbox" name="flexmior_generate_categories" value="1">
								<span><?php esc_html_e( 'Auto-generate categories if needed', 'flexible-minimum-order' ); ?></span>
							</label>
							<p style="font-size: 13px; color: #646970; margin-top: 5px; margin-left: 28px;"><?php esc_html_e( 'If enabled, categories will be created based on product image names.', 'flexible-minimum-order' ); ?></p>
						</div>
						
						<div>
							<label style="display: block; margin-bottom: 8px; font-weight: 500;">
								<?php esc_html_e( 'Categories', 'flexible-minimum-order' ); ?>
							</label>
							<div style="max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 10px;">
								<?php if ( ! empty( $categories ) ) : ?>
									<?php foreach ( $categories as $category ) : ?>
										<label style="display: block; margin-bottom: 8px;">
											<input type="checkbox" name="flexmior_product_categories[]" value="<?php echo esc_attr( $category->term_id ); ?>">
											<?php echo esc_html( $category->name ); ?> (<?php echo esc_html( $category->count ); ?>)
										</label>
									<?php endforeach; ?>
								<?php else : ?>
									<p style="color: #646970; font-size: 13px;"><?php esc_html_e( 'No categories found. Products will be created without categories.', 'flexible-minimum-order' ); ?></p>
								<?php endif; ?>
							</div>
						</div>
						
						<div>
							<label for="flexmior_product_tags" style="display: block; margin-bottom: 8px; font-weight: 500;">
								<?php esc_html_e( 'Tags (comma-separated)', 'flexible-minimum-order' ); ?>
							</label>
							<input type="text" name="flexmior_product_tags" id="flexmior_product_tags" placeholder="<?php esc_attr_e( 'test, sample, demo', 'flexible-minimum-order' ); ?>" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;">
							<p style="font-size: 13px; color: #646970; margin-top: 5px;"><?php esc_html_e( 'Enter tags separated by commas. If empty, random tags will be generated.', 'flexible-minimum-order' ); ?></p>
						</div>
						
						<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
							<div>
								<label for="flexmior_min_price" style="display: block; margin-bottom: 8px; font-weight: 500;">
									<?php esc_html_e( 'Min Price', 'flexible-minimum-order' ); ?>
								</label>
								<input type="number" name="flexmior_min_price" id="flexmior_min_price" value="10" min="0" step="0.01" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;">
							</div>
							
							<div>
								<label for="flexmior_max_price" style="display: block; margin-bottom: 8px; font-weight: 500;">
									<?php esc_html_e( 'Max Price', 'flexible-minimum-order' ); ?>
								</label>
								<input type="number" name="flexmior_max_price" id="flexmior_max_price" value="100" min="0" step="0.01" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;">
							</div>
						</div>
						
						<div>
							<label style="display: flex; align-items: center; gap: 10px;">
								<input type="checkbox" name="flexmior_generate_images" value="1" checked>
								<span><?php esc_html_e( 'Generate product images', 'flexible-minimum-order' ); ?></span>
							</label>
							<p style="font-size: 13px; color: #646970; margin-top: 5px; margin-left: 28px;">
								<?php
								$images_dir   = FLEXMIOR_PLUGIN_DIR . 'assets/product-images/';
								$images_count = 0;
								if ( is_dir( $images_dir ) ) {
									$files        = glob( $images_dir . '*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE );
									$images_count = $files ? count( $files ) : 0;
								}
								if ( $images_count > 0 ) {
									printf(
										/* translators: %d: Number of local product images found. */
										esc_html__( 'Found %d images in the assets/product-images/ folder. These will be used randomly. If none are found, a generic placeholder image is used instead.', 'flexible-minimum-order' ),
										absint( $images_count )
									);
								} else {
									echo esc_html__( 'No images found in the assets/product-images/ folder, so a generic placeholder image is used instead. To use your own, upload them to: wp-content/plugins/flexible-minimum-order/assets/product-images/', 'flexible-minimum-order' );
								}
								?>
							</p>
						</div>
					</div>
				</div>
				
				<div style="margin-top: 30px;">
					<button type="submit" name="flexmior_generate_products" class="fmo-btn fmo-btn-primary" style="padding: 12px 30px; font-size: 16px;">
						<?php esc_html_e( 'Generate Products', 'flexible-minimum-order' ); ?>
					</button>
				</div>
			</div>
		</form>
	</div>
	<?php
