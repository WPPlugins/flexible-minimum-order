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
		<div class="flexmior-price-variation-wrapper flexmior-template-table">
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
		<div class="flexmior-price-variation-wrapper flexmior-template-cards">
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
		<div class="flexmior-price-variation-wrapper flexmior-template-compact">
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
		<div class="flexmior-price-variation-wrapper flexmior-template-grid">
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
		<div class="flexmior-price-variation-wrapper flexmior-template-checkbox">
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

		$css = '
        /* Общи стилове за всички темплейти */
        /* Custom Colors and Sizes */
        .flexmior-price-variation-wrapper {
            margin: 30px 0;
            padding: 24px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
        .flexmior-price-variation-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
            padding-bottom: 16px;
            border-bottom: 2px solid #2271b1;
        }
        .flexmior-price-variation-title {
            font-size: 20px;
            font-weight: 600;
            color: #1d2327;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .flexmior-variation-hint {
            font-size: 13px;
            color: #646970;
            font-style: italic;
        }
        .flexmior-price {
            color: ' . esc_attr( $price_color ) . ';
            font-size: 18px;
            font-weight: 600;
        }
        .flexmior-price-regular {
            color: ' . esc_attr( $regular_price_color ) . ';
            text-decoration: line-through;
            font-size: 14px;
            margin-right: 8px;
        }
        .flexmior-price-sale {
            color: ' . esc_attr( $sale_price_color ) . ';
            font-size: 18px;
            font-weight: 700;
        }
        .flexmior-stock-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .flexmior-stock-badge.in-stock {
            background: ' . esc_attr( $stock_badge_bg ) . ';
            color: ' . esc_attr( $stock_badge_text ) . ';
        }
        .flexmior-stock-badge.out-of-stock {
            background: ' . esc_attr( $out_of_stock_badge_bg ) . ';
            color: ' . esc_attr( $out_of_stock_badge_text ) . ';
        }
        .flexmior-sale-badge {
            display: inline-block;
            margin-left: 8px;
            padding: 2px 8px;
            background: ' . esc_attr( $sale_badge_bg ) . ';
            color: ' . esc_attr( $sale_badge_text ) . ';
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
        }
        .flexmior-template-compact .flexmior-sale-badge {
            margin-left: 6px;
            padding: 1px 6px;
            font-size: 10px;
        }
        .flexmior-price-variation-wrapper {
            color: ' . esc_attr( $text_color ) . ';
        }
        .flexmior-price-variation-wrapper .flexmior-price {
            color: ' . esc_attr( $price_color ) . ' !important;
        }
        .flexmior-price-variation-wrapper .flexmior-price-sale {
            color: ' . esc_attr( $sale_price_color ) . ' !important;
        }
        .flexmior-price-variation-wrapper .flexmior-price-regular {
            color: ' . esc_attr( $regular_price_color ) . ' !important;
        }
        
        /* Table Template - Подобрен */
        .flexmior-template-table .flexmior-price-variation-table-container {
            overflow-x: auto;
            width: 100%;
        }
        .flexmior-template-table .flexmior-price-variation-table {
            width: 100% !important;
            border-collapse: collapse !important;
            border-spacing: 0 !important;
            font-size: ' . absint( $table_font_size ) . 'px;
            display: table !important;
            table-layout: auto;
            margin: 0;
            background: #fff;
            border: 1px solid ' . esc_attr( $table_border_color ) . ';
            border-radius: 4px;
            overflow: hidden;
        }
        .flexmior-template-table .flexmior-price-variation-table thead {
            display: table-header-group !important;
            background: ' . esc_attr( $table_header_bg ) . ';
        }
        .flexmior-template-table .flexmior-price-variation-table tbody {
            display: table-row-group !important;
        }
        .flexmior-template-table .flexmior-price-variation-table tr {
            display: table-row !important;
        }
        .flexmior-template-table .flexmior-price-variation-table th,
        .flexmior-template-table .flexmior-price-variation-table td {
            display: table-cell !important;
            vertical-align: middle;
            border: 1px solid ' . esc_attr( $table_row_border ) . ';
        }
        .flexmior-template-table .flexmior-price-variation-table th {
            padding: ' . absint( $table_padding ) . 'px 16px;
            text-align: left;
            font-weight: 600;
            color: ' . esc_attr( $table_header_text ) . ';
            font-size: ' . absint( $table_header_font_size ) . 'px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: ' . esc_attr( $table_header_bg ) . ';
            border-bottom: 2px solid ' . esc_attr( $table_border_color ) . ';
            border-right: 1px solid ' . esc_attr( $table_row_border ) . ';
        }
        .flexmior-template-table .flexmior-price-variation-table th:last-child {
            border-right: none;
        }
        .flexmior-template-table .flexmior-price-variation-table th.flexmior-price-column,
        .flexmior-template-table .flexmior-price-variation-table th.flexmior-stock-column,
        .flexmior-template-table .flexmior-price-variation-table th.flexmior-sku-column {
            text-align: center;
        }
        .flexmior-template-table .flexmior-price-variation-table tbody tr {
            border-bottom: 1px solid #e5e7eb;
            transition: all 0.25s ease;
            background: #fff;
        }
        .flexmior-template-table .flexmior-price-variation-table tbody tr:last-child {
            border-bottom: none;
        }
        .flexmior-template-table .flexmior-price-variation-table tbody tr.in-stock:hover {
            background: ' . esc_attr( $table_hover_bg ) . ';
            box-shadow: inset 4px 0 0 #46b450;
            transform: translateX(2px);
        }
        .flexmior-template-table .flexmior-price-variation-table tbody tr.out-of-stock {
            opacity: 0.6;
        }
        ' . ( $highlight_selected ? '.flexmior-template-table .flexmior-price-variation-table tbody tr.flexmior-variation-row.selected {
            background: ' . esc_attr( $table_selected_bg ) . ';
            box-shadow: inset 4px 0 0 #2271b1;
        }' : '' ) . '
        .flexmior-template-table .flexmior-price-variation-table td {
            padding: ' . absint( $table_padding ) . 'px 16px;
            color: #374151;
            border-right: 1px solid ' . esc_attr( $table_row_border ) . ';
            border-bottom: 1px solid ' . esc_attr( $table_row_border ) . ';
        }
        .flexmior-template-table .flexmior-price-variation-table td:last-child {
            border-right: none;
        }
        .flexmior-template-table .flexmior-price-variation-table tbody tr:last-child td {
            border-bottom: none;
        }
        .flexmior-template-table .flexmior-price-variation-table .flexmior-price-cell {
            text-align: center;
            font-weight: 600;
        }
        .flexmior-template-table .flexmior-price-variation-table .flexmior-stock-cell {
            text-align: center;
        }
        .flexmior-template-table .flexmior-price-variation-table .flexmior-sku-cell {
            text-align: center;
            font-size: 13px;
            color: #646970;
        }
        
        /* Cards Template */
        .flexmior-template-cards .flexmior-price-variation-cards {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 16px;
            margin-top: 0;
        }
        .flexmior-template-cards .flexmior-variation-card {
            background: #f8f9fa;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 18px;
            transition: all 0.25s ease;
            display: flex;
            flex-direction: column;
            min-height: 120px;
        }
        .flexmior-template-cards .flexmior-variation-card.in-stock:hover {
            border-color: #2271b1;
            box-shadow: 0 4px 12px rgba(34, 113, 177, 0.15);
            transform: translateY(-2px);
        }
        ' . ( $highlight_selected ? '.flexmior-template-cards .flexmior-variation-card.selected {
            border-color: #2271b1;
            background: #e3f2fd;
            box-shadow: 0 4px 12px rgba(34, 113, 177, 0.2);
        }' : '' ) . '
        .flexmior-template-cards .flexmior-card-header {
            font-weight: 600;
            color: #1d2327;
            margin-bottom: 12px;
            font-size: 14px;
            line-height: 1.4;
        }
        .flexmior-template-cards .flexmior-card-attr {
            color: #2271b1;
        }
        .flexmior-template-cards .flexmior-card-body {
            display: flex;
            flex-direction: column;
            gap: 10px;
            flex: 1;
        }
        .flexmior-template-cards .flexmior-card-price {
            font-size: 20px;
            font-weight: 700;
            line-height: 1.2;
        }
        .flexmior-template-cards .flexmior-card-stock {
            margin-top: auto;
        }
        .flexmior-template-cards .flexmior-card-sku {
            margin-top: 8px;
            font-size: 12px;
            color: #646970;
        }
        
        /* Compact Template */
        .flexmior-template-compact .flexmior-price-variation-compact-list {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 0;
        }
        .flexmior-template-compact .flexmior-variation-compact-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            background: #f8f9fa;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            transition: all 0.2s ease;
            width: 100%;
            box-sizing: border-box;
        }
        .flexmior-template-compact .flexmior-variation-compact-item.in-stock:hover {
            background: #f0f9f4;
            border-color: #46b450;
            transform: translateX(4px);
        }
        ' . ( $highlight_selected ? '.flexmior-template-compact .flexmior-variation-compact-item.selected {
            background: #e3f2fd;
            border-color: #2271b1;
        }' : '' ) . '
        .flexmior-template-compact .flexmior-compact-info {
            flex: 1;
            font-size: 14px;
            color: #1d2327;
            min-width: 0;
        }
        .flexmior-template-compact .flexmior-compact-attributes {
            font-weight: 500;
            word-break: break-word;
        }
        .flexmior-template-compact .flexmior-compact-price {
            font-weight: 600;
            margin-right: 16px;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .flexmior-template-compact .flexmior-compact-stock {
            width: 12px;
            height: 12px;
            flex-shrink: 0;
        }
        .flexmior-template-compact .flexmior-stock-dot {
            display: block;
            width: 12px;
            height: 12px;
            border-radius: 50%;
        }
        .flexmior-template-compact .flexmior-stock-dot.in-stock {
            background: #46b450;
        }
        .flexmior-template-compact .flexmior-stock-dot.out-of-stock {
            background: #dc2626;
        }
        
        /* Grid Template */
        .flexmior-template-grid .flexmior-price-variation-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 14px;
            margin-top: 0;
        }
        .flexmior-template-grid .flexmior-variation-grid-item {
            background: #fff;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            padding: 16px;
            transition: all 0.25s ease;
            display: flex;
            flex-direction: column;
            min-height: 140px;
        }
        .flexmior-template-grid .flexmior-variation-grid-item.in-stock:hover {
            border-color: #2271b1;
            box-shadow: 0 4px 12px rgba(34, 113, 177, 0.15);
            transform: translateY(-2px);
        }
        ' . ( $highlight_selected ? '.flexmior-template-grid .flexmior-variation-grid-item.selected {
            border-color: #2271b1;
            background: #e3f2fd;
            box-shadow: 0 4px 12px rgba(34, 113, 177, 0.2);
        }' : '' ) . '
        .flexmior-template-grid .flexmior-grid-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
            gap: 10px;
        }
        .flexmior-template-grid .flexmior-grid-label {
            font-weight: 600;
            color: #1d2327;
            font-size: 14px;
            flex: 1;
            line-height: 1.4;
            word-break: break-word;
        }
        .flexmior-template-grid .flexmior-grid-badge {
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .flexmior-template-grid .flexmior-grid-badge.in-stock {
            background: #d4edda;
            color: #155724;
        }
        .flexmior-template-grid .flexmior-grid-badge.out-of-stock {
            background: #f8d7da;
            color: #721c24;
        }
        .flexmior-template-grid .flexmior-grid-price {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
        }
        .flexmior-template-grid .flexmior-grid-price-wrapper {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .flexmior-template-grid .flexmior-grid-price .flexmior-price {
            font-size: 20px;
            font-weight: 700;
            line-height: 1.2;
        }
        .flexmior-template-grid .flexmior-sale-badge {
            display: inline-block;
            margin-left: 8px;
            padding: 2px 8px;
            background: #dc2626;
            color: #fff;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
        }
        
        /* Sale Badge Styles */
        .flexmior-sale-badge {
            display: inline-block;
            margin-left: 8px;
            padding: 2px 8px;
            background: #dc2626;
            color: #fff;
            border-radius: 3px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .flexmior-price-variation-wrapper {
                padding: 16px;
                margin: 20px 0;
            }
            .flexmior-price-variation-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            .flexmior-price-variation-title {
                font-size: 18px;
            }
            .flexmior-template-table .flexmior-price-variation-table {
                font-size: 12px;
            }
            .flexmior-template-table .flexmior-price-variation-table th,
            .flexmior-template-table .flexmior-price-variation-table td {
                padding: 10px 12px;
            }
            .flexmior-template-cards .flexmior-price-variation-cards {
                grid-template-columns: 1fr;
                gap: 12px;
            }
            .flexmior-template-grid .flexmior-price-variation-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
                gap: 12px;
            }
            .flexmior-template-compact .flexmior-variation-compact-item {
                flex-wrap: wrap;
                gap: 8px;
            }
            .flexmior-template-compact .flexmior-compact-price {
                margin-right: 0;
                width: 100%;
            }
        }
        ';

		// Добавяме CSS за Checkbox темплейта.
		$checkbox_size           = get_option( 'flexmior_price_variation_checkbox_size', 24 );
		$checkbox_bg             = get_option( 'flexmior_price_variation_checkbox_bg', '#ffffff' );
		$checkbox_border         = get_option( 'flexmior_price_variation_checkbox_border', '#2271b1' );
		$checkbox_selected_bg    = get_option( 'flexmior_price_variation_checkbox_selected_bg', '#2271b1' );
		$checkbox_selected_check = get_option( 'flexmior_price_variation_checkbox_selected_check', '#ffffff' );

		$css .= '
        /* Checkbox Template Styles */
        .flexmior-template-checkbox .flexmior-price-variation-checkbox-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .flexmior-template-checkbox .flexmior-variation-checkbox-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border: 2px solid ' . esc_attr( $checkbox_border ) . ';
            border-radius: 8px;
            margin-bottom: 12px;
            cursor: pointer;
            transition: all 0.2s;
            background: ' . esc_attr( $checkbox_bg ) . ';
        }
        .flexmior-template-checkbox .flexmior-variation-checkbox-item:hover {
            border-color: ' . esc_attr( $checkbox_selected_bg ) . ';
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        ' . ( $highlight_selected ? '.flexmior-template-checkbox .flexmior-variation-checkbox-item.selected {
            border-color: ' . esc_attr( $checkbox_selected_bg ) . ';
            background: ' . esc_attr( $checkbox_bg ) . ';
            box-shadow: 0 2px 12px rgba(34, 113, 177, 0.2);
        }' : '' ) . '
        .flexmior-template-checkbox .flexmior-variation-checkbox-item.out-of-stock {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .flexmior-template-checkbox .flexmior-checkbox-wrapper {
            width: ' . absint( $checkbox_size ) . 'px;
            height: ' . absint( $checkbox_size ) . 'px;
            min-width: ' . absint( $checkbox_size ) . 'px;
            margin-right: 15px;
            border: 2px solid ' . esc_attr( $checkbox_border ) . ';
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: ' . esc_attr( $checkbox_bg ) . ';
            transition: all 0.2s;
        }
        .flexmior-template-checkbox .flexmior-variation-checkbox-item.selected .flexmior-checkbox-wrapper {
            background: ' . esc_attr( $checkbox_selected_bg ) . ';
            border-color: ' . esc_attr( $checkbox_selected_bg ) . ';
        }
        .flexmior-template-checkbox .flexmior-checkbox-check {
            color: ' . esc_attr( $checkbox_selected_check ) . ';
            font-size: ' . absint( $checkbox_size * 0.6 ) . 'px;
            font-weight: bold;
        }
        .flexmior-template-checkbox .flexmior-variation-checkbox-item.selected .flexmior-checkbox-check {
            display: block !important;
        }
        ';

		// Attach to our own handles. These used to hang off 'woocommerce-general' and
		// 'jquery' — handles this plugin does not own and that themes and optimisation
		// plugins routinely dequeue, which silently dropped all of the admin-configured
		// styling and, with "hide original variations" on, left the add-to-cart button
		// permanently disabled.
		if ( ! wp_style_is( 'flexmior-price-variation', 'registered' ) ) {
			wp_register_style( 'flexmior-price-variation', false, array(), FLEXMIOR_VERSION );
		}
		wp_enqueue_style( 'flexmior-price-variation' );
		wp_add_inline_style( 'flexmior-price-variation', $css );

		// Добавяме JavaScript за избор на вариация при кликване.
		$js = "
        (function($) {
            $(document).ready(function() {
                // Обработваме кликване за всички темплейти.
                function handleVariationClick(element) {
                    var variationId = $(element).data('variation-id');
                    
                    if (!variationId) return;
                    
                    // Премахваме предишния избор.
                    $('.flexmior-variation-row, .flexmior-variation-card, .flexmior-variation-compact-item, .flexmior-variation-grid-item, .flexmior-variation-checkbox-item').removeClass('selected');
                    // Маркираме текущия елемент.
                    $(element).addClass('selected');
                    
                    // Обновяваме скритото поле за variation_id.
                    $('#flexmior-selected-variation-id').val(variationId);
                    
                    // Опитваме се да изберем вариацията в формата.
                    if ($('.variations_form').length) {
                        // The attributes live on the clicked element; this used to read an
                        // undeclared global, so every click threw and the native selects
                        // were never set.
                        var variationAttributes = $(element).attr('data-variation-attributes');

                        if (typeof variationAttributes === 'string' && variationAttributes !== '') {
                            try {
                                variationAttributes = JSON.parse(variationAttributes);
                            } catch(e) {
                                return;
                            }
                        }

                        if (!variationAttributes || typeof variationAttributes !== 'object') {
                            return;
                        }

                        // Използваме данните от data-variation-attributes.
                        $.each(variationAttributes, function(attrName, attrValue) {
                            if (attrValue) {
                                // Търсим select за този атрибут - използваме по-безопасен начин.
                                var selectElements = $('.variations_form select');
                                var foundSelect = null;
                                selectElements.each(function() {
                                    if ($(this).attr('name') === attrName) {
                                        foundSelect = $(this);
                                        return false;
                                    }
                                });
                                
                                if (foundSelect && foundSelect.length) {
                                    // Търсим опцията която съответства на стойността.
                                    foundSelect.find('option').each(function() {
                                        var optionValue = $(this).val();
                                        if (optionValue === attrValue) {
                                            foundSelect.val(optionValue).trigger('change');
                                            return false;
                                        }
                                    });
                                }
                            }
                        });
                    }
                }
                
                // Функция за обновяване на визуалния вид на checkbox.
                function updateCheckboxVisual(element) {
                    var checkboxBg = '" . esc_js( $checkbox_bg ) . "';
                    var checkboxSelectedBg = '" . esc_js( $checkbox_selected_bg ) . "';
                    
                    // Премахваме визуалния избор от всички checkbox-ове.
                    $('.flexmior-variation-checkbox-item').each(function() {
                        $(this).find('.flexmior-checkbox-check').hide();
                        $(this).find('.flexmior-checkbox-wrapper').css('background', checkboxBg);
                    });
                    
                    // Показваме визуалния избор на избрания.
                    if ($(element).hasClass('selected')) {
                        $(element).find('.flexmior-checkbox-check').show();
                        $(element).find('.flexmior-checkbox-wrapper').css('background', checkboxSelectedBg);
                    }
                }
                
                // Функция за обновяване на Add to Cart бутона.
                function updateAddToCartButton() {
                    var selectedVariationId = $('.flexmior-variation-row.selected, .flexmior-variation-card.selected, .flexmior-variation-compact-item.selected, .flexmior-variation-grid-item.selected, .flexmior-variation-checkbox-item.selected').attr('data-variation-id');
                    if (selectedVariationId) {
                        $('#flexmior-selected-variation-id').val(selectedVariationId);
                        $('.flexmior-custom-add-to-cart button.single_add_to_cart_button').prop('disabled', false).removeClass('disabled');
                    } else {
                        $('#flexmior-selected-variation-id').val('');
                        $('.flexmior-custom-add-to-cart button.single_add_to_cart_button').prop('disabled', true).addClass('disabled');
                    }
                }
                
                // Table template.
                $(document).on('click', '.flexmior-variation-row.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Cards template.
                $(document).on('click', '.flexmior-variation-card.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Compact template.
                $(document).on('click', '.flexmior-variation-compact-item.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Grid template.
                $(document).on('click', '.flexmior-variation-grid-item.in-stock', function() {
                    handleVariationClick(this);
                    updateAddToCartButton();
                });
                
                // Checkbox template.
                $(document).on('click', '.flexmior-variation-checkbox-item.in-stock', function(e) {
                    e.preventDefault();
                    handleVariationClick(this);
                    updateAddToCartButton();
                    updateCheckboxVisual(this);
                });
                
                // Инициализираме бутона при зареждане.
                updateAddToCartButton();
                
                // Обновяваме визуалния вид на checkbox-овете.
                $('.flexmior-variation-checkbox-item.selected').each(function() {
                    updateCheckboxVisual(this);
                });
            });
        })(jQuery);
        ";

		if ( ! wp_script_is( 'flexmior-price-variation', 'registered' ) ) {
			wp_register_script( 'flexmior-price-variation', false, array( 'jquery' ), FLEXMIOR_VERSION, true );
		}
		wp_enqueue_script( 'flexmior-price-variation' );
		wp_add_inline_script( 'flexmior-price-variation', $js );
	}
}
