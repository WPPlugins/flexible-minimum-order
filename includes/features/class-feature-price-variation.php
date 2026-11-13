<?php
/**
 * Price Variation Display feature.
 *
 * Renders all variation prices on the product page (table/cards/badges/pills/checkbox
 * templates) and can replace the default variations form. Extracted verbatim.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Price Variation Display feature module.
 */
class Flexmior_Feature_Price_Variation extends Flexmior_Feature {

	/**
	 * Per-request memo for attribute term lookups.
	 *
	 * @var array
	 */
	private static $term_cache = array();

	/**
	 * Attribute term for a slug, resolved once per request via get_term_by().
	 *
	 * The table renders one lookup per attribute per row, so a 60-variation product
	 * with two attributes issued ~120 term queries for maybe a dozen distinct terms.
	 *
	 * @param string $slug     Term slug.
	 * @param string $taxonomy Attribute taxonomy.
	 * @return WP_Term|false
	 */
	private static function cached_term( $slug, $taxonomy ) {
		$key = $taxonomy . '|' . $slug;

		if ( ! array_key_exists( $key, self::$term_cache ) ) {
			self::$term_cache[ $key ] = get_term_by( 'slug', $slug, $taxonomy );
		}

		return self::$term_cache[ $key ];
	}

	/**
	 * Feature id.
	 *
	 * @return string
	 */
	public function id() {
		return 'price_variation';
	}

	/**
	 * Register product-page display hooks, with the same position-based priority and
	 * optional "hide original variations form" behaviour as before.
	 *
	 * @return void
	 */
	public function register_hooks() {
		$position      = get_option( 'flexmior_price_variation_position', 'after' );
		$hook_priority = ( 'before' === $position ) ? 25 : 35;
		add_action( 'woocommerce_single_product_summary', array( $this, 'display_price_variation_table' ), $hook_priority );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_price_variation_styles' ) );

		if ( get_option( 'flexmior_price_variation_hide_original_variations', 0 ) ) {
			remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
			add_action( 'woocommerce_single_product_summary', array( $this, 'replace_variations_form' ), 30 );
			add_action( 'wp_head', array( $this, 'hide_original_variations_form_css' ) );
		}
	}

	/**
	 * Заменя оригиналната WooCommerce вариация форма с нашата
	 */
	public function replace_variations_form() {
		global $product;

		if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->is_type( 'variable' ) ) {
			// Ако не е variable продукт, показваме оригиналния add to cart.
			woocommerce_template_single_add_to_cart();
			return;
		}

		// Показваме само нашата таблица и add to cart бутона.
		// Таблицата вече е показана чрез display_price_variation_table.
		// Тук показваме само бутона за добавяне в количката.
		?>
		<div class="flexmior-custom-add-to-cart" style="margin-top: 20px;">
			<form class="cart" action="<?php echo esc_url( apply_filters( 'woocommerce_add_to_cart_form_action', $product->get_permalink() ) ); ?>" method="post" enctype='multipart/form-data'>
				<?php
				// Quantity field.
				woocommerce_quantity_input(
					array(
						'min_value'   => apply_filters( 'woocommerce_quantity_input_min', $product->get_min_purchase_quantity(), $product ),
						'max_value'   => apply_filters( 'woocommerce_quantity_input_max', $product->get_max_purchase_quantity(), $product ),
						// phpcs:ignore WordPress.Security.NonceVerification.Missing,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Nonce handled by WooCommerce add-to-cart form; wc_stock_amount() casts to a numeric value which is sanitization.
						'input_value' => isset( $_POST['quantity'] ) ? wc_stock_amount( wp_unslash( $_POST['quantity'] ) ) : $product->get_min_purchase_quantity(),
					)
				);

				// Hidden variation ID field - ще се попълва от JavaScript.
				echo '<input type="hidden" name="variation_id" id="flexmior-selected-variation-id" value="">';
				echo '<input type="hidden" name="product_id" value="' . esc_attr( $product->get_id() ) . '">';
				echo '<input type="hidden" name="add-to-cart" value="' . esc_attr( $product->get_id() ) . '">';

				// Add to cart button - използваме оригиналния текст от WooCommerce.
				$button_text = apply_filters( 'woocommerce_product_single_add_to_cart_text', $product->single_add_to_cart_text(), $product );
				echo '<button type="submit" name="add-to-cart" value="' . esc_attr( $product->get_id() ) . '" class="single_add_to_cart_button button alt" style="margin-top: 15px; padding: 12px 30px; font-size: 16px; background: #2271b1; color: #fff; border: none; border-radius: 4px; cursor: pointer;" disabled>';
				echo esc_html( $button_text );
				echo '</button>';
				?>
			</form>
		</div>
		<?php
	}

	/**
	 * Скрива оригиналната WooCommerce вариация форма чрез CSS
	 */
	public function hide_original_variations_form_css() {
		if ( ! is_product() ) {
			return;
		}

		$product_id = get_the_ID();
		$product    = wc_get_product( $product_id );

		if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->is_type( 'variable' ) ) {
			return;
		}

		?>
		<style>
		/* Скриваме оригиналната вариация форма */
		.variations_form,
		.woocommerce-variation-add-to-cart,
		.single_variation_wrap,
		.woocommerce-variation,
		.woocommerce-variation-price,
		.woocommerce-variation-description {
			display: none !important;
		}
		/* Показваме нашата форма */
		.flexmior-custom-add-to-cart {
			display: block !important;
		}
		</style>
		<?php
	}

	/**
	 * Показва таблица с ценови вариации за variable products
	 */
	public function display_price_variation_table() {
		global $product;

		// Вземаме продукта правилно ако не е наличен.
		if ( ! $product ) {
			$product = wc_get_product( get_the_ID() );
		}

		// Проверяваме дали продуктът е variable.
		if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->is_type( 'variable' ) ) {
			return;
		}

		// Вземаме всички вариации.
		$variations = $product->get_available_variations();

		if ( empty( $variations ) ) {
			return;
		}

		// Вземаме атрибутите на продукта.
		$attributes = $product->get_variation_attributes();

		if ( empty( $attributes ) ) {
			return;
		}

		// Групираме вариациите по атрибути.
		$variations_data = array();

		foreach ( $variations as $variation_data ) {
			$variation_id = $variation_data['variation_id'];

			// wc_get_product() resolves from WooCommerce's own object cache here, so this
			// is a lookup rather than a second hydration.
			$variation = wc_get_product( $variation_id );

			if ( ! $variation || ! $variation->is_purchasable() ) {
				continue;
			}

			$variation_attributes = $variation->get_variation_attributes();
			$variation_name       = wc_get_formatted_variation( $variation, true, false );

			$price         = $variation->get_price();
			$regular_price = $variation->get_regular_price();
			$sale_price    = $variation->get_sale_price();

			$variations_data[] = array(
				'id'                   => $variation_id,
				'name'                 => $variation_name,
				'attributes'           => $variation_attributes,
				'attributes_formatted' => $variation_attributes, // За използване в JavaScript
				'price'                => $price,
				'regular_price'        => $regular_price,
				'sale_price'           => $sale_price,
				'in_stock'             => $variation->is_in_stock(),
				'stock_status'         => $variation->get_stock_status(),
				'sku'                  => $variation->get_sku(),
			);
		}

		if ( empty( $variations_data ) ) {
			return;
		}

		// Филтрираме вариациите според настройките.
		$hide_out_of_stock = get_option( 'flexmior_price_variation_hide_out_of_stock', 0 );
		if ( $hide_out_of_stock ) {
			$variations_data = array_filter(
				$variations_data,
				function ( $variation ) {
					return $variation['in_stock'];
				}
			);
		}

		if ( empty( $variations_data ) ) {
			return;
		}

		// Вземаме избрания темплейт.
		$template = get_option( 'flexmior_price_variation_template', 'table' );

		// Вземаме настройките за показване.
		$show_stock      = get_option( 'flexmior_price_variation_show_stock', 1 );
		$show_sale_badge = get_option( 'flexmior_price_variation_show_sale_badge', 1 );
		$show_sku        = get_option( 'flexmior_price_variation_show_sku', 0 );

		// Показваме съответния темплейт.
		switch ( $template ) {
			case 'cards':
				$this->render_price_variation_cards( $variations_data, $attributes, $show_stock, $show_sale_badge, $show_sku );
				break;
			case 'compact':
				$this->render_price_variation_compact( $variations_data, $attributes, $show_stock, $show_sale_badge, $show_sku );
				break;
			case 'grid':
				$this->render_price_variation_grid( $variations_data, $attributes, $show_stock, $show_sale_badge, $show_sku );
				break;
			case 'checkbox':
				$this->render_price_variation_checkbox( $variations_data, $attributes, $show_stock, $show_sale_badge, $show_sku );
				break;
			case 'table':
			default:
				$this->render_price_variation_table( $variations_data, $attributes, $show_stock, $show_sale_badge, $show_sku );
				break;
		}
	}

	/**
	 * Рендира табличен темплейт
	 */
	private function render_price_variation_table( $variations_data, $attributes, $show_stock = true, $show_sale_badge = true, $show_sku = false ) {
		?>
		<div class="<?php echo esc_attr( self::wrapper_classes( 'table' ) ); ?>">
			<div class="flexmior-price-variation-header">
				<h3 class="flexmior-price-variation-title"><?php esc_html_e( 'Available Options & Prices', 'flexible-minimum-order' ); ?></h3>
				<span class="flexmior-variation-hint"><?php esc_html_e( 'Click on a row to select variation', 'flexible-minimum-order' ); ?></span>
			</div>
			<div class="flexmior-price-variation-table-container">
				<table class="flexmior-price-variation-table" style="display: table; width: 100%; border-collapse: collapse;">
					<thead>
						<tr>
							<?php foreach ( $attributes as $attribute_name => $options ) : ?>
								<th><?php echo esc_html( wc_attribute_label( $attribute_name ) ); ?></th>
							<?php endforeach; ?>
							<th class="flexmior-price-column"><?php esc_html_e( 'Price', 'flexible-minimum-order' ); ?></th>
							<?php if ( $show_stock ) : ?>
							<th class="flexmior-stock-column"><?php esc_html_e( 'Stock', 'flexible-minimum-order' ); ?></th>
							<?php endif; ?>
							<?php if ( $show_sku ) : ?>
							<th class="flexmior-sku-column"><?php esc_html_e( 'SKU', 'flexible-minimum-order' ); ?></th>
							<?php endif; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $variations_data as $variation_item ) : ?>
							<tr class="flexmior-variation-row <?php echo $variation_item['in_stock'] ? 'in-stock' : 'out-of-stock'; ?>" 
								data-variation-id="<?php echo esc_attr( $variation_item['id'] ); ?>"
								data-variation-attributes="<?php echo esc_attr( wp_json_encode( $variation_item['attributes'] ) ); ?>"
								<?php
								if ( ! $variation_item['in_stock'] ) :
									?>
									style="cursor: not-allowed;"
									<?php
else :
	?>
									style="cursor: pointer;"<?php endif; ?>>
								<?php foreach ( $attributes as $attribute_name => $options ) : ?>
									<td>
										<?php
										$attr_key = 'attribute_' . sanitize_title( $attribute_name );
										if ( isset( $variation_item['attributes'][ $attr_key ] ) ) {
											$term_slug = $variation_item['attributes'][ $attr_key ];
											$term      = self::cached_term( $term_slug, $attribute_name );
											if ( $term ) {
												echo esc_html( $term->name );
											} else {
												echo esc_html( $term_slug );
											}
										} else {
											echo '—';
										}
										?>
									</td>
								<?php endforeach; ?>
								<td class="flexmior-price-cell">
									<?php
									if ( $variation_item['sale_price'] && $variation_item['sale_price'] < $variation_item['regular_price'] ) {
										echo '<span class="flexmior-price-regular">' . wp_kses_post( wc_price( $variation_item['regular_price'] ) ) . '</span> ';
										echo '<span class="flexmior-price-sale">' . wp_kses_post( wc_price( $variation_item['sale_price'] ) ) . '</span>';
										if ( $show_sale_badge ) {
											echo ' <span class="flexmior-sale-badge">' . esc_html__( 'SALE', 'flexible-minimum-order' ) . '</span>';
										}
									} else {
										echo '<span class="flexmior-price">' . wp_kses_post( wc_price( $variation_item['price'] ) ) . '</span>';
									}
									?>
								</td>
								<?php if ( $show_stock ) : ?>
								<td class="flexmior-stock-cell">
									<?php
									if ( $variation_item['in_stock'] ) {
										echo '<span class="flexmior-stock-badge in-stock">' . esc_html__( 'In Stock', 'flexible-minimum-order' ) . '</span>';
									} else {
										echo '<span class="flexmior-stock-badge out-of-stock">' . esc_html__( 'Out of Stock', 'flexible-minimum-order' ) . '</span>';
									}
									?>
								</td>
								<?php endif; ?>
								<?php if ( $show_sku ) : ?>
								<td class="flexmior-sku-cell">
									<?php echo $variation_item['sku'] ? esc_html( $variation_item['sku'] ) : '—'; ?>
								</td>
								<?php endif; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/**
	 * Рендира cards темплейт
	 */
	private function render_price_variation_cards( $variations_data, $attributes, $show_stock = true, $show_sale_badge = true, $show_sku = false ) {
		?>
		<div class="<?php echo esc_attr( self::wrapper_classes( 'cards' ) ); ?>">
			<div class="flexmior-price-variation-header">
				<h3 class="flexmior-price-variation-title"><?php esc_html_e( 'Available Options & Prices', 'flexible-minimum-order' ); ?></h3>
				<span class="flexmior-variation-hint"><?php esc_html_e( 'Click on a card to select variation', 'flexible-minimum-order' ); ?></span>
			</div>
			<div class="flexmior-price-variation-cards">
				<?php foreach ( $variations_data as $variation_item ) : ?>
					<div class="flexmior-variation-card <?php echo $variation_item['in_stock'] ? 'in-stock' : 'out-of-stock'; ?>" 
						data-variation-id="<?php echo esc_attr( $variation_item['id'] ); ?>"
						data-variation-attributes="<?php echo esc_attr( wp_json_encode( $variation_item['attributes'] ) ); ?>"
						<?php
						if ( ! $variation_item['in_stock'] ) :
							?>
								style="cursor: not-allowed; opacity: 0.6;"
								<?php
else :
	?>
								style="cursor: pointer;"<?php endif; ?>>
						<div class="flexmior-card-header">
							<?php
							$attr_labels = array();
							foreach ( $attributes as $attribute_name => $options ) {
								$attr_key = 'attribute_' . sanitize_title( $attribute_name );
								if ( isset( $variation_item['attributes'][ $attr_key ] ) ) {
									$term_slug = $variation_item['attributes'][ $attr_key ];
									$term      = self::cached_term( $term_slug, $attribute_name );
									if ( $term ) {
										$attr_labels[] = '<span class="flexmior-card-attr">' . esc_html( $term->name ) . '</span>';
									} else {
										$attr_labels[] = '<span class="flexmior-card-attr">' . esc_html( $term_slug ) . '</span>';
									}
								}
							}
							echo wp_kses_post( implode( ' / ', $attr_labels ) );
							?>
						</div>
						<div class="flexmior-card-body">
							<div class="flexmior-card-price">
								<?php
								if ( $variation_item['sale_price'] && $variation_item['sale_price'] < $variation_item['regular_price'] ) {
									echo '<span class="flexmior-price-regular">' . wp_kses_post( wc_price( $variation_item['regular_price'] ) ) . '</span> ';
									echo '<span class="flexmior-price-sale">' . wp_kses_post( wc_price( $variation_item['sale_price'] ) ) . '</span>';
									if ( $show_sale_badge ) {
										echo ' <span class="flexmior-sale-badge">' . esc_html__( 'SALE', 'flexible-minimum-order' ) . '</span>';
									}
								} else {
									echo '<span class="flexmior-price">' . wp_kses_post( wc_price( $variation_item['price'] ) ) . '</span>';
								}
								?>
							</div>
							<?php if ( $show_stock ) : ?>
							<div class="flexmior-card-stock">
								<?php
								if ( $variation_item['in_stock'] ) {
									echo '<span class="flexmior-stock-badge in-stock">' . esc_html__( 'In Stock', 'flexible-minimum-order' ) . '</span>';
								} else {
									echo '<span class="flexmior-stock-badge out-of-stock">' . esc_html__( 'Out of Stock', 'flexible-minimum-order' ) . '</span>';
								}
								?>
							</div>
							<?php endif; ?>
							<?php if ( $show_sku && $variation_item['sku'] ) : ?>
							<div class="flexmior-card-sku" style="margin-top: 8px; font-size: 12px; color: #646970;">
								<?php esc_html_e( 'SKU:', 'flexible-minimum-order' ); ?> <?php echo esc_html( $variation_item['sku'] ); ?>
							</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Рендира compact темплейт
	 */
	private function render_price_variation_compact( $variations_data, $attributes, $show_stock = true, $show_sale_badge = true, $show_sku = false ) {
		?>
		<div class="<?php echo esc_attr( self::wrapper_classes( 'compact' ) ); ?>">
			<div class="flexmior-price-variation-header">
				<h3 class="flexmior-price-variation-title"><?php esc_html_e( 'Available Options & Prices', 'flexible-minimum-order' ); ?></h3>
			</div>
			<div class="flexmior-price-variation-compact-list">
				<?php foreach ( $variations_data as $variation_item ) : ?>
					<div class="flexmior-variation-compact-item <?php echo $variation_item['in_stock'] ? 'in-stock' : 'out-of-stock'; ?>" 
						data-variation-id="<?php echo esc_attr( $variation_item['id'] ); ?>"
						data-variation-attributes="<?php echo esc_attr( wp_json_encode( $variation_item['attributes'] ) ); ?>"
						<?php
						if ( ! $variation_item['in_stock'] ) :
							?>
								style="cursor: not-allowed; opacity: 0.6;"
								<?php
else :
	?>
								style="cursor: pointer;"<?php endif; ?>>
						<div class="flexmior-compact-info">
							<?php
							$attr_labels = array();
							foreach ( $attributes as $attribute_name => $options ) {
								$attr_key = 'attribute_' . sanitize_title( $attribute_name );
								if ( isset( $variation_item['attributes'][ $attr_key ] ) ) {
									$term_slug = $variation_item['attributes'][ $attr_key ];
									$term      = self::cached_term( $term_slug, $attribute_name );
									if ( $term ) {
										$attr_labels[] = esc_html( $term->name );
									} else {
										$attr_labels[] = esc_html( $term_slug );
									}
								}
							}
							echo '<span class="flexmior-compact-attributes">' . esc_html( implode( ' / ', $attr_labels ) ) . '</span>';
							?>
						</div>
						<div class="flexmior-compact-price">
							<?php
							if ( $variation_item['sale_price'] && $variation_item['sale_price'] < $variation_item['regular_price'] ) {
								echo '<span class="flexmior-price-regular">' . wp_kses_post( wc_price( $variation_item['regular_price'] ) ) . '</span> ';
								echo '<span class="flexmior-price-sale">' . wp_kses_post( wc_price( $variation_item['sale_price'] ) ) . '</span>';
								if ( $show_sale_badge ) {
									echo ' <span class="flexmior-sale-badge">' . esc_html__( 'SALE', 'flexible-minimum-order' ) . '</span>';
								}
							} else {
								echo '<span class="flexmior-price">' . wp_kses_post( wc_price( $variation_item['price'] ) ) . '</span>';
							}
							?>
							<?php if ( $show_sku && $variation_item['sku'] ) : ?>
							<span style="margin-left: 12px; font-size: 11px; color: #8c8f94;">SKU: <?php echo esc_html( $variation_item['sku'] ); ?></span>
							<?php endif; ?>
						</div>
						<?php if ( $show_stock ) : ?>
						<div class="flexmior-compact-stock">
							<?php
							if ( $variation_item['in_stock'] ) {
								echo '<span class="flexmior-stock-dot in-stock"></span>';
							} else {
								echo '<span class="flexmior-stock-dot out-of-stock"></span>';
							}
							?>
						</div>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Рендира grid темплейт
	 */
	private function render_price_variation_grid( $variations_data, $attributes, $show_stock = true, $show_sale_badge = true, $show_sku = false ) {
		?>
		<div class="<?php echo esc_attr( self::wrapper_classes( 'grid' ) ); ?>">
			<div class="flexmior-price-variation-header">
				<h3 class="flexmior-price-variation-title"><?php esc_html_e( 'Available Options & Prices', 'flexible-minimum-order' ); ?></h3>
				<span class="flexmior-variation-hint"><?php esc_html_e( 'Select your preferred option', 'flexible-minimum-order' ); ?></span>
			</div>
			<div class="flexmior-price-variation-grid">
				<?php foreach ( $variations_data as $variation_item ) : ?>
					<div class="flexmior-variation-grid-item <?php echo $variation_item['in_stock'] ? 'in-stock' : 'out-of-stock'; ?>" 
						data-variation-id="<?php echo esc_attr( $variation_item['id'] ); ?>"
						data-variation-attributes="<?php echo esc_attr( wp_json_encode( $variation_item['attributes'] ) ); ?>"
						<?php
						if ( ! $variation_item['in_stock'] ) :
							?>
								style="cursor: not-allowed; opacity: 0.6;"
								<?php
else :
	?>
								style="cursor: pointer;"<?php endif; ?>>
						<div class="flexmior-grid-top">
							<?php
							$attr_labels = array();
							foreach ( $attributes as $attribute_name => $options ) {
								$attr_key = 'attribute_' . sanitize_title( $attribute_name );
								if ( isset( $variation_item['attributes'][ $attr_key ] ) ) {
									$term_slug = $variation_item['attributes'][ $attr_key ];
									$term      = self::cached_term( $term_slug, $attribute_name );
									if ( $term ) {
										$attr_labels[] = esc_html( $term->name );
									} else {
										$attr_labels[] = esc_html( $term_slug );
									}
								}
							}
							echo '<div class="flexmior-grid-label">' . esc_html( implode( ' / ', $attr_labels ) ) . '</div>';
							?>
							<?php if ( $show_stock ) : ?>
								<?php if ( $variation_item['in_stock'] ) : ?>
									<div class="flexmior-grid-badge in-stock"><?php esc_html_e( 'Available', 'flexible-minimum-order' ); ?></div>
								<?php else : ?>
									<div class="flexmior-grid-badge out-of-stock"><?php esc_html_e( 'Unavailable', 'flexible-minimum-order' ); ?></div>
								<?php endif; ?>
							<?php endif; ?>
						</div>
						<div class="flexmior-grid-price">
							<?php
							if ( $variation_item['sale_price'] && $variation_item['sale_price'] < $variation_item['regular_price'] ) {
								echo '<div class="flexmior-grid-price-wrapper">';
								echo '<span class="flexmior-price-regular">' . wp_kses_post( wc_price( $variation_item['regular_price'] ) ) . '</span>';
								echo '<span class="flexmior-price-sale">' . wp_kses_post( wc_price( $variation_item['sale_price'] ) ) . '</span>';
								if ( $show_sale_badge ) {
									echo ' <span class="flexmior-sale-badge" style="display: inline-block; margin-left: 8px; padding: 2px 8px; background: #dc2626; color: #fff; border-radius: 3px; font-size: 11px; font-weight: 600;">' . esc_html__( 'SALE', 'flexible-minimum-order' ) . '</span>';
								}
								echo '</div>';
							} else {
								echo '<span class="flexmior-price">' . wp_kses_post( wc_price( $variation_item['price'] ) ) . '</span>';
							}
							?>
							<?php if ( $show_sku && $variation_item['sku'] ) : ?>
							<div style="margin-top: 8px; font-size: 12px; color: #646970;">
								<?php esc_html_e( 'SKU:', 'flexible-minimum-order' ); ?> <?php echo esc_html( $variation_item['sku'] ); ?>
							</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Рендира checkbox темплейт
	 */
	private function render_price_variation_checkbox( $variations_data, $attributes, $show_stock = true, $show_sale_badge = true, $show_sku = false ) {
		?>
		<div class="<?php echo esc_attr( self::wrapper_classes( 'checkbox' ) ); ?>">
			<div class="flexmior-price-variation-header">
				<h3 class="flexmior-price-variation-title"><?php esc_html_e( 'Available Options & Prices', 'flexible-minimum-order' ); ?></h3>
				<span class="flexmior-variation-hint"><?php esc_html_e( 'Click to select your variation', 'flexible-minimum-order' ); ?></span>
			</div>
			<div class="flexmior-price-variation-checkbox-list">
				<?php foreach ( $variations_data as $variation_item ) : ?>
					<div class="flexmior-variation-checkbox-item <?php echo $variation_item['in_stock'] ? 'in-stock' : 'out-of-stock'; ?>"
						data-variation-id="<?php echo esc_attr( $variation_item['id'] ); ?>"
						data-variation-attributes="<?php echo esc_attr( wp_json_encode( $variation_item['attributes'] ) ); ?>">
						<div class="flexmior-checkbox-wrapper">
							<span class="flexmior-checkbox-check" style="display: none;">&#10003;</span>
						</div>
						<div class="flexmior-checkbox-content" style="flex: 1;">
							<div class="flexmior-checkbox-label" style="font-weight: 600; margin-bottom: 4px;">
								<?php
								$attr_labels = array();
								foreach ( $attributes as $attribute_name => $options ) {
									$attr_key = 'attribute_' . sanitize_title( $attribute_name );
									if ( isset( $variation_item['attributes'][ $attr_key ] ) ) {
										$term_slug = $variation_item['attributes'][ $attr_key ];
										$term      = self::cached_term( $term_slug, $attribute_name );
										if ( $term ) {
											$attr_labels[] = esc_html( $term->name );
										} else {
											$attr_labels[] = esc_html( $term_slug );
										}
									}
								}
								echo esc_html( implode( ' / ', $attr_labels ) );
								?>
							</div>
							<div class="flexmior-checkbox-price">
								<?php
								if ( $variation_item['sale_price'] && $variation_item['sale_price'] < $variation_item['regular_price'] ) {
									echo '<span class="flexmior-price-regular">' . wp_kses_post( wc_price( $variation_item['regular_price'] ) ) . '</span> ';
									echo '<span class="flexmior-price-sale">' . wp_kses_post( wc_price( $variation_item['sale_price'] ) ) . '</span>';
									if ( $show_sale_badge ) {
										echo ' <span class="flexmior-sale-badge">' . esc_html__( 'SALE', 'flexible-minimum-order' ) . '</span>';
									}
								} else {
									echo '<span class="flexmior-price">' . wp_kses_post( wc_price( $variation_item['price'] ) ) . '</span>';
								}
								?>
							</div>
							<?php if ( $show_stock ) : ?>
							<div class="flexmior-checkbox-stock" style="margin-top: 4px;">
								<?php if ( $variation_item['in_stock'] ) : ?>
									<span class="flexmior-stock-badge in-stock"><?php esc_html_e( 'In Stock', 'flexible-minimum-order' ); ?></span>
								<?php else : ?>
									<span class="flexmior-stock-badge out-of-stock"><?php esc_html_e( 'Out of Stock', 'flexible-minimum-order' ); ?></span>
								<?php endif; ?>
							</div>
							<?php endif; ?>
							<?php if ( $show_sku && $variation_item['sku'] ) : ?>
							<div class="flexmior-checkbox-sku" style="margin-top: 4px; font-size: 12px; color: #646970;">
								<?php esc_html_e( 'SKU:', 'flexible-minimum-order' ); ?> <?php echo esc_html( $variation_item['sku'] ); ?>
							</div>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Зарежда CSS стилове за price variation table
	 */
	/**
	 * Classes for a template wrapper.
	 *
	 * The "highlight selected" rules live in assets/price-variation.css and are scoped
	 * to .fmo-pv-highlight, so the setting is expressed as a class here rather than by
	 * conditionally concatenating CSS.
	 *
	 * @param string $template Template suffix, e.g. 'table'.
	 * @return string
	 */
	private static function wrapper_classes( $template ) {
		$classes = array( 'flexmior-price-variation-wrapper', 'flexmior-template-' . $template );

		if ( get_option( 'flexmior_price_variation_highlight_selected', 1 ) ) {
			$classes[] = 'fmo-pv-highlight';
		}

		return implode( ' ', $classes );
	}

	/**
	 * A stored colour/size made safe to drop into a CSS declaration.
	 *
	 * @param string $value Raw option value.
	 * @return string
	 */
	private static function css_value( $value ) {
		return preg_replace( '/[^a-zA-Z0-9#(),.%\s-]/', '', (string) $value );
	}

	/**
	 * Enqueue the price-variation stylesheet and script on a product page, and pass
	 * the admin-configured colours and sizes to them.
	 *
	 * @return void
	 */
	public function enqueue_price_variation_styles() {
		if ( ! is_product() ) {
			return;
		}

		// Вземаме продукта правилно - винаги използваме wc_get_product()
		$product_id = get_the_ID();
		if ( ! $product_id ) {
			return;
		}

		$product = wc_get_product( $product_id );

		if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->is_type( 'variable' ) ) {
			return;
		}

		// Вземаме highlight_selected настройка.
		$highlight_selected = (bool) get_option( 'flexmior_price_variation_highlight_selected', 1 );

		// Вземаме настройките за цветове и размери - Table.
		$table_border_color     = get_option( 'flexmior_price_variation_table_border_color', '#d1d5db' );
		$table_header_bg        = get_option( 'flexmior_price_variation_table_header_bg', '#f9fafb' );
		$table_header_text      = get_option( 'flexmior_price_variation_table_header_text', '#1d2327' );
		$table_row_border       = get_option( 'flexmior_price_variation_table_row_border', '#e5e7eb' );
		$table_hover_bg         = get_option( 'flexmior_price_variation_table_hover_bg', '#f0f9f4' );
		$table_selected_bg      = get_option( 'flexmior_price_variation_table_selected_bg', '#e3f2fd' );
		$table_font_size        = get_option( 'flexmior_price_variation_table_font_size', 14 );
		$table_padding          = get_option( 'flexmior_price_variation_table_padding', 12 );
		$table_header_font_size = get_option( 'flexmior_price_variation_table_header_font_size', 13 );

		// Badge and Element Colors.
		$stock_badge_bg          = get_option( 'flexmior_price_variation_stock_badge_bg', '#d4edda' );
		$stock_badge_text        = get_option( 'flexmior_price_variation_stock_badge_text', '#155724' );
		$out_of_stock_badge_bg   = get_option( 'flexmior_price_variation_out_of_stock_badge_bg', '#f8d7da' );
		$out_of_stock_badge_text = get_option( 'flexmior_price_variation_out_of_stock_badge_text', '#721c24' );
		$sale_badge_bg           = get_option( 'flexmior_price_variation_sale_badge_bg', '#dc2626' );
		$sale_badge_text         = get_option( 'flexmior_price_variation_sale_badge_text', '#ffffff' );
		$price_color             = get_option( 'flexmior_price_variation_price_color', '#2271b1' );
		$sale_price_color        = get_option( 'flexmior_price_variation_sale_price_color', '#dc2626' );
		$regular_price_color     = get_option( 'flexmior_price_variation_regular_price_color', '#8c8f94' );
		$wrapper_bg              = get_option( 'flexmior_price_variation_wrapper_bg', '#ffffff' );
		$wrapper_border          = get_option( 'flexmior_price_variation_wrapper_border', '#e5e7eb' );
		$text_color              = get_option( 'flexmior_price_variation_text_color', '#374151' );

		// Добавяме CSS за Checkbox темплейта.
		$checkbox_size           = get_option( 'flexmior_price_variation_checkbox_size', 24 );
		$checkbox_bg             = get_option( 'flexmior_price_variation_checkbox_bg', '#ffffff' );
		$checkbox_border         = get_option( 'flexmior_price_variation_checkbox_border', '#2271b1' );
		$checkbox_selected_bg    = get_option( 'flexmior_price_variation_checkbox_selected_bg', '#2271b1' );
		$checkbox_selected_check = get_option( 'flexmior_price_variation_checkbox_selected_check', '#ffffff' );

		// Every configurable value above is handed to assets/price-variation.css as a
		// custom property, so the stylesheet itself stays a static, cacheable file
		// instead of a ~530-line string rebuilt in PHP on every product page.
		$vars = array(
			'checkbox-bg' => self::css_value( $checkbox_bg ),
			'checkbox-border' => self::css_value( $checkbox_border ),
			'checkbox-check-size' => absint( $checkbox_size * 0.6 ) . 'px',
			'checkbox-selected-bg' => self::css_value( $checkbox_selected_bg ),
			'checkbox-selected-check' => self::css_value( $checkbox_selected_check ),
			'checkbox-size' => absint( $checkbox_size ) . 'px',
			'out-of-stock-badge-bg' => self::css_value( $out_of_stock_badge_bg ),
			'out-of-stock-badge-text' => self::css_value( $out_of_stock_badge_text ),
			'price-color' => self::css_value( $price_color ),
			'regular-price-color' => self::css_value( $regular_price_color ),
			'sale-badge-bg' => self::css_value( $sale_badge_bg ),
			'sale-badge-text' => self::css_value( $sale_badge_text ),
			'sale-price-color' => self::css_value( $sale_price_color ),
			'stock-badge-bg' => self::css_value( $stock_badge_bg ),
			'stock-badge-text' => self::css_value( $stock_badge_text ),
			'table-border-color' => self::css_value( $table_border_color ),
			'table-font-size' => absint( $table_font_size ) . 'px',
			'table-header-bg' => self::css_value( $table_header_bg ),
			'table-header-font-size' => absint( $table_header_font_size ) . 'px',
			'table-header-text' => self::css_value( $table_header_text ),
			'table-hover-bg' => self::css_value( $table_hover_bg ),
			'table-padding' => absint( $table_padding ) . 'px',
			'table-row-border' => self::css_value( $table_row_border ),
			'table-selected-bg' => self::css_value( $table_selected_bg ),
			'text-color' => self::css_value( $text_color ),
		);

		$declarations = '';
		foreach ( $vars as $name => $value ) {
			$declarations .= '--fmo-pv-' . $name . ':' . $value . ';';
		}

		wp_enqueue_style(
			'flexmior-price-variation',
			FLEXMIOR_PLUGIN_URL . 'assets/price-variation.css',
			array(),
			FLEXMIOR_VERSION
		);
		wp_add_inline_style( 'flexmior-price-variation', ':root{' . $declarations . '}' );

		// Добавяме JavaScript за избор на вариация при кликване.
		wp_enqueue_script(
			'flexmior-price-variation',
			FLEXMIOR_PLUGIN_URL . 'assets/price-variation.js',
			array( 'jquery' ),
			FLEXMIOR_VERSION,
			true
		);
		wp_localize_script(
			'flexmior-price-variation',
			'flexmiorPriceVariation',
			array(
				'checkboxBg'         => self::css_value( $checkbox_bg ),
				'checkboxSelectedBg' => self::css_value( $checkbox_selected_bg ),
			)
		);
	}
}
