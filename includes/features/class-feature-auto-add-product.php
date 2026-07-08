<?php
/**
 * Auto-Add Product feature.
 *
 * Automatically adds a configured product to the cart when the customer reaches a
 * threshold, applies its discount, hides it from shop queries, and shows a notice.
 * Has an inner "Auto add" sub-toggle (flexmior_auto_add_enabled). Extracted verbatim.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Auto-Add Product feature module.
 */
class Flexmior_Feature_Auto_Add_Product extends Flexmior_Feature {

	/**
	 * Feature id.
	 *
	 * @return string
	 */
	public function id() {
		return 'auto_add_product';
	}

	/**
	 * Register Auto-Add hooks. The cart-mutating hooks are further gated behind the
	 * inner flexmior_auto_add_enabled toggle, exactly as before.
	 *
	 * @return void
	 */
	public function register_hooks() {
		// Exclude auto-add products from shop/archive queries.
		add_action( 'pre_get_posts', array( $this, 'exclude_auto_add_product_from_queries' ) );

		if ( get_option( 'flexmior_auto_add_enabled', 0 ) ) {
			add_action( 'woocommerce_cart_updated', array( $this, 'maybe_auto_add_product' ) );
			add_action( 'woocommerce_after_cart_item_quantity_update', array( $this, 'maybe_auto_add_product' ), 10, 4 );
			add_action( 'woocommerce_add_to_cart', array( $this, 'maybe_auto_add_product' ), 10, 6 );
			add_filter( 'woocommerce_product_is_visible', array( $this, 'hide_auto_add_product_from_shop' ), 10, 2 );
		}

		// Discount application and display — only meaningful when the feature is on.
		add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_auto_add_product_discount' ), 999, 1 );
		add_filter( 'woocommerce_cart_item_price',    array( $this, 'display_auto_add_product_discount_price' ),    10, 3 );
		add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'display_auto_add_product_discount_subtotal' ), 10, 3 );
		add_action( 'woocommerce_before_cart_table',    array( $this, 'display_discount_notice' ), 5 );
		add_action( 'woocommerce_before_checkout_form', array( $this, 'display_discount_notice' ), 5 );
	}

	/**
	 * Проверява и добавя автоматично продукти в количката при достигната сума
	 */
	public function maybe_auto_add_product() {
		// Защита срещу безкраен цикъл.
		static $processing = false;
		if ( $processing ) {
			return;
		}
		$processing = true;

		// Проверяваме дали функционалността е активирана.
		$auto_add_enabled = get_option( 'flexmior_auto_add_enabled', 0 );
		if ( ! $auto_add_enabled ) {
			$processing = false;
			return;
		}

		// Проверяваме дали WooCommerce е активен.
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			$processing = false;
			return;
		}

		// Вземаме настройките за множество продукти.
		$auto_add_products = get_option( 'flexmior_auto_add_products', array() );
		$remove_below      = get_option( 'flexmior_auto_add_remove_below', 0 );

		// Миграция от стари настройки (за обратна съвместимост)
		if ( empty( $auto_add_products ) ) {
			$old_product_id = get_option( 'flexmior_auto_add_product_id', 0 );
			$old_threshold  = get_option( 'flexmior_auto_add_threshold', 0 );
			if ( $old_product_id > 0 && $old_threshold > 0 ) {
				$auto_add_products = array(
					array(
						'product_id'     => $old_product_id,
						'threshold'      => $old_threshold,
						'discount_type'  => get_option( 'flexmior_auto_add_discount_type', 'percent' ),
						'discount_value' => get_option( 'flexmior_auto_add_discount_value', 0 ),
					),
				);
			}
		}

		if ( empty( $auto_add_products ) ) {
			$processing = false;
			return;
		}

		// Създаваме списък с ID-та на автоматично добавените продукти (без product_id = 0)
		$auto_add_product_ids = array();
		foreach ( $auto_add_products as $product_data ) {
			$product_id = intval( $product_data['product_id'] );
			if ( $product_id > 0 ) {
				$auto_add_product_ids[] = $product_id;
			}
		}

		// Изчисляваме текущата сума в количката (без автоматично добавените продукти)
		$cart_total = 0;
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
			// Пропускаме автоматично добавените продукти при изчисляване на сумата.
			if ( ! in_array( $cart_product_id, $auto_add_product_ids, true ) ) {
				$cart_total += floatval( $cart_item['line_subtotal'] );
			}
		}

		// Обработваме всеки продукт или отстъпка.
		foreach ( $auto_add_products as $product_data ) {
			$product_id = intval( $product_data['product_id'] );
			$threshold  = floatval( $product_data['threshold'] );

			// Пропускаме ако няма threshold.
			if ( $threshold <= 0 ) {
				continue;
			}

			// Ако product_id = 0, това е "Discount Only" - пропускаме добавянето на продукт.
			if ( $product_id === 0 ) {
				// За "Discount Only" не добавяме продукт, само отстъпката ще се приложи в apply_auto_add_product_discount()
				continue;
			}

			// Проверяваме дали продуктът съществува.
			$product = wc_get_product( $product_id );
			if ( ! $product || ! $product->is_purchasable() ) {
				continue;
			}

			// Проверяваме дали продуктът вече е в количката.
			$cart_item_key = $this->find_cart_item_key( $product_id );

			// Ако продуктът е в количката.
			if ( $cart_item_key !== false ) {
				// Проверяваме дали трябва да го премахнем (ако сумата е под threshold и опцията е активирана)
				if ( $remove_below && $cart_total < $threshold ) {
					WC()->cart->remove_cart_item( $cart_item_key );
				}
				continue;
			}

			// Ако продуктът не е в количката, проверяваме дали трябва да го добавим.
			if ( $cart_total >= $threshold ) {
				// Добавяме продукта в количката.
				$quantity = 1;
				if ( $product->is_type( 'variable' ) ) {
					// За вариации трябва да вземем първата налична вариация.
					$variations = $product->get_available_variations();
					if ( ! empty( $variations ) ) {
						$variation_id = $variations[0]['variation_id'];
						WC()->cart->add_to_cart( $product_id, $quantity, $variation_id );
					}
				} else {
					WC()->cart->add_to_cart( $product_id, $quantity );
				}
			}
		}

		$processing = false;
	}

	/**
	 * Намира cart item key за даден продукт
	 */
	private function find_cart_item_key( $product_id ) {
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			return false;
		}

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
			if ( $cart_product_id === (int) $product_id ) {
				return $cart_item_key;
			}
		}

		return false;
	}

	/**
	 * Скрива продуктите от магазина ако е настроено
	 */
	public function hide_auto_add_product_from_shop( $visible, $product_id ) {
		// Проверяваме дали функционалността е активирана.
		$auto_add_enabled      = get_option( 'flexmior_auto_add_enabled', 0 );
		$auto_add_hide_product = get_option( 'flexmior_auto_add_hide_product', 0 );

		if ( ! $auto_add_enabled || ! $auto_add_hide_product ) {
			return $visible;
		}

		// Вземаме списъка с продукти за автоматично добавяне.
		$auto_add_products = get_option( 'flexmior_auto_add_products', array() );

		// Миграция от стари настройки.
		if ( empty( $auto_add_products ) ) {
			$old_product_id = get_option( 'flexmior_auto_add_product_id', 0 );
			if ( $old_product_id > 0 ) {
				$auto_add_products = array( array( 'product_id' => $old_product_id ) );
			}
		}

		// Проверяваме дали това е продукт за автоматично добавяне.
		foreach ( $auto_add_products as $product_data ) {
			$auto_add_product_id = intval( $product_data['product_id'] );
			if ( (int) $product_id === $auto_add_product_id ) {
				// Скриваме продукта от магазина, но го показваме в количката.
				if ( is_cart() || is_checkout() ) {
					return true; // Показваме в количката и checkout
				}
				return false; // Скриваме от shop, category, search страници
			}
		}

		return $visible;
	}

	/**
	 * Изключва продуктите от заявките (shop, category, search)
	 */
	public function exclude_auto_add_product_from_queries( $query ) {
		// Проверяваме дали функционалността е активирана.
		$auto_add_enabled      = get_option( 'flexmior_auto_add_enabled', 0 );
		$auto_add_hide_product = get_option( 'flexmior_auto_add_hide_product', 0 );

		if ( ! $auto_add_enabled || ! $auto_add_hide_product ) {
			return;
		}

		// Проверяваме дали това е WooCommerce заявка.
		if ( ! $query->is_main_query() || is_admin() ) {
			return;
		}

		// Проверяваме дали сме на shop, category или search страница.
		if ( ! ( is_shop() || is_product_category() || is_product_tag() || is_search() ) ) {
			return;
		}

		// Вземаме списъка с продукти за автоматично добавяне.
		$auto_add_products = get_option( 'flexmior_auto_add_products', array() );

		// Миграция от стари настройки.
		if ( empty( $auto_add_products ) ) {
			$old_product_id = get_option( 'flexmior_auto_add_product_id', 0 );
			if ( $old_product_id > 0 ) {
				$auto_add_products = array( array( 'product_id' => $old_product_id ) );
			}
		}

		if ( empty( $auto_add_products ) ) {
			return;
		}

		// Събираме ID-та на продуктите.
		$product_ids = array();
		foreach ( $auto_add_products as $product_data ) {
			$product_id = intval( $product_data['product_id'] );
			if ( $product_id > 0 ) {
				$product_ids[] = $product_id;
			}
		}

		if ( empty( $product_ids ) ) {
			return;
		}

		// Изключваме продуктите от заявката.
		$post__not_in = $query->get( 'post__not_in' );
		if ( ! is_array( $post__not_in ) ) {
			$post__not_in = array();
		}
		$post__not_in = array_merge( $post__not_in, $product_ids );
		$query->set( 'post__not_in', $post__not_in );
	}

	/**
	 * Прилага отстъпка за автоматично добавените продукти (само ако сумата е над threshold)
	 * Използва cart item meta за да избегне конфликти с други плъгини
	 */
	public function apply_auto_add_product_discount( $cart ) {
		// Защита срещу множествено извикване.
		static $processing = false;
		if ( $processing ) {
			return;
		}
		$processing = true;

		// Проверяваме дали функционалността е активирана.
		$auto_add_enabled = get_option( 'flexmior_auto_add_enabled', 0 );

		if ( ! $auto_add_enabled ) {
			$processing = false;
			return;
		}

		// Проверяваме дали WooCommerce е активен.
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			$processing = false;
			return;
		}

		// Вземаме настройките за множество продукти.
		$auto_add_products = get_option( 'flexmior_auto_add_products', array() );

		// Миграция от стари настройки (за обратна съвместимост)
		if ( empty( $auto_add_products ) ) {
			$old_product_id     = get_option( 'flexmior_auto_add_product_id', 0 );
			$old_threshold      = get_option( 'flexmior_auto_add_threshold', 0 );
			$old_discount_type  = get_option( 'flexmior_auto_add_discount_type', 'percent' );
			$old_discount_value = get_option( 'flexmior_auto_add_discount_value', 0 );

			if ( $old_product_id > 0 && $old_threshold > 0 && $old_discount_value > 0 ) {
				$auto_add_products = array(
					array(
						'product_id'     => $old_product_id,
						'threshold'      => $old_threshold,
						'discount_type'  => $old_discount_type,
						'discount_value' => $old_discount_value,
					),
				);
			}
		}

		if ( empty( $auto_add_products ) ) {
			$processing = false;
			return;
		}

		// Създаваме мап на продуктите с техните настройки.
		$products_map         = array();
		$auto_add_product_ids = array();
		$discount_only_rules  = array(); // Правила за "Discount Only" (product_id = 0)

		foreach ( $auto_add_products as $product_data ) {
			$product_id = intval( $product_data['product_id'] );
			if ( $product_id > 0 ) {
				$products_map[ $product_id ] = $product_data;
				$auto_add_product_ids[]      = $product_id;
			} elseif ( $product_id === 0 ) {
				// Това е "Discount Only" правило.
				$discount_only_rules[] = $product_data;
			}
		}

		// Изчисляваме текущата сума в количката (без автоматично добавените продукти)
		$cart_total = 0;
		foreach ( $cart->get_cart() as $cart_item ) {
			$cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
			// Пропускаме автоматично добавените продукти при изчисляване на сумата.
			if ( ! in_array( $cart_product_id, $auto_add_product_ids, true ) ) {
				$cart_total += floatval( $cart_item['line_subtotal'] );
			}
		}

		// Прилагаме глобални отстъпки ("Discount Only") върху цялата количка.
		if ( ! empty( $discount_only_rules ) ) {
			// Намираме най-високото правило което е приложимо (най-висок threshold който е достигнат)
			$applicable_discount_rule = null;
			foreach ( $discount_only_rules as $rule ) {
				$threshold      = floatval( $rule['threshold'] );
				$discount_value = floatval( $rule['discount_value'] );

				if ( $cart_total >= $threshold && $discount_value > 0 ) {
					if ( $applicable_discount_rule === null || $threshold > floatval( $applicable_discount_rule['threshold'] ) ) {
						$applicable_discount_rule = $rule;
					}
				}
			}

			// Прилагаме глобалната отстъпка върху всички продукти в количката (без автоматично добавените)
			if ( $applicable_discount_rule !== null ) {
				$discount_type  = isset( $applicable_discount_rule['discount_type'] ) ? $applicable_discount_rule['discount_type'] : 'percent';
				$discount_value = floatval( $applicable_discount_rule['discount_value'] );

				foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
					$cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];

					// Пропускаме автоматично добавените продукти.
					if ( in_array( $cart_product_id, $auto_add_product_ids, true ) ) {
						continue;
					}

					// Вземаме оригиналната цена.
					if ( ! isset( $cart_item['flexmior_global_discount_original_price'] ) ) {
						$original_price = floatval( $cart_item['data']->get_price() );
						$cart->cart_contents[ $cart_item_key ]['flexmior_global_discount_original_price'] = $original_price;
					} else {
						$original_price = floatval( $cart_item['flexmior_global_discount_original_price'] );
					}

					// Прилагаме отстъпката.
					$discounted_price = $original_price;

					if ( $discount_type === 'percent' ) {
						$discount_amount  = ( $original_price * $discount_value ) / 100;
						$discounted_price = max( 0, $original_price - $discount_amount );
					} elseif ( $discount_type === 'fixed' ) {
						$discounted_price = max( 0, $original_price - $discount_value );
					}
					// За "price" тип не прилагаме при глобална отстъпка.

					// Запазваме отстъпката.
					$cart->cart_contents[ $cart_item_key ]['flexmior_global_discount_applied'] = true;
					$cart->cart_contents[ $cart_item_key ]['flexmior_global_discounted_price'] = $discounted_price;

					// Прилагаме отстъпката.
					$cart_item['data']->set_price( $discounted_price );
				}
			} else {
				// Премахваме глобалните отстъпки ако не са приложими.
				foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
					if ( isset( $cart_item['flexmior_global_discount_applied'] ) && $cart_item['flexmior_global_discount_applied'] ) {
						if ( isset( $cart_item['flexmior_global_discount_original_price'] ) ) {
							$original_price = floatval( $cart_item['flexmior_global_discount_original_price'] );
							$cart_item['data']->set_price( $original_price );
							unset( $cart->cart_contents[ $cart_item_key ]['flexmior_global_discount_applied'] );
							unset( $cart->cart_contents[ $cart_item_key ]['flexmior_global_discounted_price'] );
						}
					}
				}
			}
		} else {
			// Премахваме глобалните отстъпки ако няма правила.
			foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
				if ( isset( $cart_item['flexmior_global_discount_applied'] ) && $cart_item['flexmior_global_discount_applied'] ) {
					if ( isset( $cart_item['flexmior_global_discount_original_price'] ) ) {
						$original_price = floatval( $cart_item['flexmior_global_discount_original_price'] );
						$cart_item['data']->set_price( $original_price );
						unset( $cart->cart_contents[ $cart_item_key ]['flexmior_global_discount_applied'] );
						unset( $cart->cart_contents[ $cart_item_key ]['flexmior_global_discounted_price'] );
						unset( $cart->cart_contents[ $cart_item_key ]['flexmior_global_discount_original_price'] );
					}
				}
			}
		}

		// Ако няма продукти за обработка, излизаме.
		if ( empty( $products_map ) ) {
			$processing = false;
			return;
		}

		// Прилагаме отстъпка за всеки продукт САМО ако сумата е над неговия threshold.
		foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
			$cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];

			// Проверяваме дали това е автоматично добавен продукт.
			if ( ! isset( $products_map[ $cart_product_id ] ) ) {
				continue;
			}

			$product_data   = $products_map[ $cart_product_id ];
			$threshold      = floatval( $product_data['threshold'] );
			$discount_type  = isset( $product_data['discount_type'] ) ? $product_data['discount_type'] : 'percent';
			$discount_value = floatval( $product_data['discount_value'] );

			// Ако няма отстъпка, пропускаме.
			if ( $discount_value <= 0 ) {
				continue;
			}

			// Вземаме оригиналната цена от продукта.
			$product = wc_get_product( $cart_product_id );
			if ( ! $product ) {
				continue;
			}

			$original_price = floatval( $product->get_price() );

			// Запазваме оригиналната цена в cart item meta (за защита срещу презаписване)
			if ( ! isset( $cart_item['flexmior_original_price'] ) ) {
				$cart->cart_contents[ $cart_item_key ]['flexmior_original_price'] = $original_price;
			} else {
				// Използваме запазената оригинална цена.
				$original_price = floatval( $cart_item['flexmior_original_price'] );
			}

			if ( $cart_total >= $threshold ) {
				// Прилагаме отстъпка.
				$discounted_price = $original_price;

				if ( $discount_type === 'percent' ) {
					// Процентна отстъпка.
					$discount_amount  = ( $original_price * $discount_value ) / 100;
					$discounted_price = max( 0, $original_price - $discount_amount );
				} elseif ( $discount_type === 'fixed' ) {
					// Фиксирана отстъпка.
					$discounted_price = max( 0, $original_price - $discount_value );
				} elseif ( $discount_type === 'price' ) {
					// Директна цена.
					$discounted_price = max( 0, $discount_value );
				}

				// Запазваме отстъпката в cart item meta.
				$cart->cart_contents[ $cart_item_key ]['flexmior_discount_applied'] = true;
				$cart->cart_contents[ $cart_item_key ]['flexmior_discounted_price'] = $discounted_price;

				// Прилагаме отстъпката само ако цената не е променена от друг плъгин.
				$current_price = floatval( $cart_item['data']->get_price() );
				if ( abs( $current_price - $original_price ) < 0.01 ) {
					// Цената не е променена от друг плъгин, можем да приложим отстъпката.
					$cart_item['data']->set_price( $discounted_price );
				}
			} else {
				// Премахваме отстъпката (връщаме оригиналната цена)
				$cart->cart_contents[ $cart_item_key ]['flexmior_discount_applied'] = false;
				unset( $cart->cart_contents[ $cart_item_key ]['flexmior_discounted_price'] );

				// Връщаме оригиналната цена само ако не е променена от друг плъгин.
				$current_price = floatval( $cart_item['data']->get_price() );
				if ( isset( $cart_item['flexmior_discounted_price'] ) && abs( $current_price - floatval( $cart_item['flexmior_discounted_price'] ) ) < 0.01 ) {
					// Текущата цена е нашата отстъпка, можем да я върнем.
					$cart_item['data']->set_price( $original_price );
				}
			}
		}

		$processing = false;
	}

	/**
	 * Показва отстъпката в цената (за съвместимост с валутни плъгини)
	 */
	public function display_auto_add_product_discount_price( $price, $cart_item, $cart_item_key ) {
		// Проверяваме дали има приложена отстъпка.
		if ( ! isset( $cart_item['flexmior_discount_applied'] ) || ! $cart_item['flexmior_discount_applied'] ) {
			return $price;
		}

		if ( ! isset( $cart_item['flexmior_discounted_price'] ) ) {
			return $price;
		}

		// Показваме отстъпката.
		$discounted_price = floatval( $cart_item['flexmior_discounted_price'] );
		return wc_price( $discounted_price );
	}

	/**
	 * Показва отстъпката в subtotal (за съвместимост с валутни плъгини)
	 */
	public function display_auto_add_product_discount_subtotal( $subtotal, $cart_item, $cart_item_key ) {
		// Проверяваме дали има приложена отстъпка.
		if ( ! isset( $cart_item['flexmior_discount_applied'] ) || ! $cart_item['flexmior_discount_applied'] ) {
			return $subtotal;
		}

		if ( ! isset( $cart_item['flexmior_discounted_price'] ) ) {
			return $subtotal;
		}

		// Показваме отстъпката.
		$discounted_price = floatval( $cart_item['flexmior_discounted_price'] );
		$quantity         = intval( $cart_item['quantity'] );
		$total            = $discounted_price * $quantity;

		return wc_price( $total );
	}

	/**
	 * Показва визуално съобщение за приложената отстъпка в количката и checkout
	 */
	public function display_discount_notice() {
		// Проверяваме дали функционалността е активирана.
		$auto_add_enabled = get_option( 'flexmior_auto_add_enabled', 0 );
		if ( ! $auto_add_enabled ) {
			return;
		}

		// Проверяваме дали WooCommerce е активен.
		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		// Вземаме настройките за множество продукти.
		$auto_add_products = get_option( 'flexmior_auto_add_products', array() );
		if ( empty( $auto_add_products ) ) {
			return;
		}

		// Проверяваме за глобална отстъпка ("Discount Only")
		$discount_only_rules  = array();
		$auto_add_product_ids = array();
		foreach ( $auto_add_products as $product_data ) {
			$product_id = intval( $product_data['product_id'] );
			if ( $product_id === 0 ) {
				$discount_only_rules[] = $product_data;
			} elseif ( $product_id > 0 ) {
				$auto_add_product_ids[] = $product_id;
			}
		}

		// Изчисляваме текущата сума в количката (без автоматично добавените продукти)
		$cart_total = 0;
		foreach ( WC()->cart->get_cart() as $cart_item ) {
			$cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];
			if ( ! in_array( $cart_product_id, $auto_add_product_ids, true ) ) {
				$cart_total += floatval( $cart_item['line_subtotal'] );
			}
		}

		$discount_message = '';
		$discount_type    = '';
		$discount_value   = 0;

		// Проверяваме за глобална отстъпка.
		if ( ! empty( $discount_only_rules ) ) {
			$applicable_discount_rule = null;
			foreach ( $discount_only_rules as $rule ) {
				$threshold    = floatval( $rule['threshold'] );
				$discount_val = floatval( $rule['discount_value'] );

				if ( $cart_total >= $threshold && $discount_val > 0 ) {
					if ( $applicable_discount_rule === null || $threshold > floatval( $applicable_discount_rule['threshold'] ) ) {
						$applicable_discount_rule = $rule;
					}
				}
			}

			if ( $applicable_discount_rule !== null ) {
				$discount_type  = isset( $applicable_discount_rule['discount_type'] ) ? $applicable_discount_rule['discount_type'] : 'percent';
				$discount_value = floatval( $applicable_discount_rule['discount_value'] );

				// Проверяваме дали наистина има приложена отстъпка в количката.
				$has_applied_discount = false;
				foreach ( WC()->cart->get_cart() as $cart_item ) {
					if ( isset( $cart_item['flexmior_global_discount_applied'] ) && $cart_item['flexmior_global_discount_applied'] ) {
						$has_applied_discount = true;
						break;
					}
				}

				if ( $has_applied_discount ) {
					if ( $discount_type === 'percent' ) {
						$discount_message = sprintf(
							/* translators: %s: Discount percentage */
							esc_html__( '🎉 Промо код активен! Получавате %s%% отстъпка върху цялата количка!', 'flexible-minimum-order' ),
							number_format( $discount_value, 0 )
						);
					} elseif ( $discount_type === 'fixed' ) {
						$discount_message = sprintf(
							/* translators: %s: Discount amount */
							esc_html__( '🎉 Промо код активен! Получавате %s отстъпка върху цялата количка!', 'flexible-minimum-order' ),
							wc_price( $discount_value )
						);
					}
				}
			}
		}

		// Проверяваме за отстъпки на отделни продукти.
		if ( empty( $discount_message ) && ! empty( $auto_add_product_ids ) ) {
			$product_discounts = array();
			foreach ( WC()->cart->get_cart() as $cart_item ) {
				$cart_product_id = ! empty( $cart_item['variation_id'] ) ? $cart_item['variation_id'] : $cart_item['product_id'];

				if ( isset( $cart_item['flexmior_discount_applied'] ) && $cart_item['flexmior_discount_applied'] ) {
					// Намираме настройките за този продукт.
					foreach ( $auto_add_products as $product_data ) {
						$product_id = intval( $product_data['product_id'] );
						if ( $product_id === $cart_product_id ) {
							$disc_type = isset( $product_data['discount_type'] ) ? $product_data['discount_type'] : 'percent';
							$disc_val  = floatval( $product_data['discount_value'] );

							if ( $disc_type === 'percent' ) {
								$product_discounts[] = sprintf(
									/* translators: %s: Discount percentage */
									esc_html__( '%s%%', 'flexible-minimum-order' ),
									number_format( $disc_val, 0 )
								);
							} elseif ( $disc_type === 'fixed' ) {
								$product_discounts[] = wc_price( $disc_val );
							} elseif ( $disc_type === 'price' ) {
								$product_discounts[] = esc_html__( 'специална цена', 'flexible-minimum-order' );
							}
							break;
						}
					}
				}
			}

			if ( ! empty( $product_discounts ) ) {
				$discount_message = sprintf(
					/* translators: %s: List of discounts */
					esc_html__( '🎉 Промо код активен! Получавате отстъпка: %s', 'flexible-minimum-order' ),
					implode( ', ', array_unique( $product_discounts ) )
				);
			}
		}

		// Показваме съобщението ако има приложена отстъпка.
		if ( ! empty( $discount_message ) ) {
			echo '<div class="flexmior-discount-notice woocommerce-message woocommerce-info" style="background: #d4edda; border: 2px solid #28a745; color: #155724; padding: 15px 20px; margin: 20px 0; border-radius: 8px; font-weight: 600; font-size: 16px; text-align: center; box-shadow: 0 2px 8px rgba(40, 167, 69, 0.2);">';
			echo wp_kses_post( $discount_message );
			echo '</div>';
		}
	}
}
