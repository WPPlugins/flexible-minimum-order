<?php
/**
 * Minimum Order Amount.
 *
 * Blocks checkout below a configurable minimum (classic and Blocks), shows a cart
 * notice, and renders the [flexmior_minimum_order_notice] shortcode. The amount
 * can vary by category, and the notice is fully styleable.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Minimum Order feature module.
 */
class Flexmior_Feature_Minimum_Order extends Flexmior_Feature {

	/**
	 * Whether the checkout warning has already been printed on this request.
	 *
	 * @var bool
	 */
	private static $warning_displayed = false;

	/**
	 * Blocked-checkout counters, kept for 30 days.
	 *
	 * Prefixed like every other option so the uninstall cleanup (which deletes
	 * flexmior_%) actually reaches it, and never autoloaded.
	 */
	const OPT_ANALYTICS = 'flexmior_min_order_analytics';

	/**
	 * The unprefixed name used before 1.9.0; still read so old counters survive.
	 */
	const OPT_ANALYTICS_LEGACY = 'flexible_minimum_order_analytics';

	/**
	 * Feature id.
	 *
	 * @return string
	 */
	public function id() {
		return 'minimum_order';
	}

	/**
	 * The notice shortcode stays registered regardless of the toggle.
	 *
	 * @return void
	 */
	public function register_always() {
		add_shortcode( 'flexmior_minimum_order_notice', array( $this, 'shortcode_minimum_order_notice' ) );
	}

	/**
	 * Front-end hooks, added only when the inner "Enable" option is on too.
	 *
	 * @return void
	 */
	public function register_hooks() {
		if ( ! $this->is_enabled() ) {
			return;
		}
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'check_minimum_amount_checkout' ), 10, 2 );
		add_action( 'woocommerce_checkout_process', array( $this, 'classic_checkout_validation' ) );
		add_filter( 'woocommerce_store_api_checkout_errors', array( $this, 'blocks_checkout_validation' ), 10, 2 );
		add_action( 'woocommerce_before_cart_table', array( $this, 'display_cart_notice' ) );
		add_filter( 'woocommerce_order_button_text', array( $this, 'modify_checkout_button' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'inject_color_css_variables' ), 20 );
		if ( get_option( 'flexmior_show_notice_icon', 0 ) ) {
			add_filter( 'body_class', array( $this, 'add_notice_icon_body_class' ) );
		}
	}

	/**
	 * Проверява дали функционалността е активирана
	 */
	public function is_enabled() {
		return (bool) get_option( 'flexmior_feature_minimum_order_enabled', 0 )
			&& (bool) get_option( 'flexmior_min_order_enabled', 0 );
	}

	/**
	 * Проверява дали cart е достъпен и не е празен
	 */
	public function is_cart_valid() {
		return function_exists( 'WC' ) && WC() && WC()->cart && ! WC()->cart->is_empty();
	}

	/**
	 * Връща сумата само от продуктите в количката (без доставка, данъци и такси).
	 * Минималната поръчка се проверява само по тази сума.
	 */
	public function get_cart_total() {
		if ( ! $this->is_cart_valid() ) {
			return 0;
		}

		$cart_total = floatval( WC()->cart->get_cart_contents_total() );
		return max( 0, min( 999999, $cart_total ) );
	}

	/**
	 * Проверява дали категориите минимална сума е активирана
	 */
	public function is_categories_enabled() {
		return (bool) get_option( 'flexmior_min_order_categories_enabled', 0 );
	}

	/**
	 * Проверява дали трябва да се показва в кошницата
	 */
	public function should_display_in_cart() {
		$display_locations = get_option( 'flexmior_display_locations', 'all' );
		return in_array( $display_locations, array( 'all', 'checkout_cart', 'cart_only' ), true );
	}

	/**
	 * Проверява дали трябва да се показва в checkout
	 */
	public function should_display_in_checkout() {
		$display_locations = get_option( 'flexmior_display_locations', 'all' );
		return in_array( $display_locations, array( 'all', 'checkout_cart', 'checkout_only' ), true );
	}

	/**
	 * Проверява дали трябва да се показва в shortcode
	 */
	public function should_display_in_shortcode() {
		$display_locations = get_option( 'flexmior_display_locations', 'all' );
		return in_array( $display_locations, array( 'all', 'shortcode_only' ), true );
	}

	/**
	 * Връща ефективната минимална сума за поръчката
	 * Стандартна логика: max(глобален минимум, най-високият минимум от категориите в количката)
	 */
	public function get_minimum_amount() {
		return $this->get_effective_minimum_for_cart();
	}

	/**
	 * Връща ефективната минимална сума за количката
	 * Стандартна логика: max(глобален минимум, най-високият минимум от категориите в количката)
	 */
	public function get_effective_minimum_for_cart() {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return (float) get_option( 'flexmior_min_order_amount', 0 );
		}

		$global_min       = (float) get_option( 'flexmior_min_order_amount', 0 );
		$cat_mode_enabled = (bool) get_option( 'flexmior_min_order_categories_enabled', false );

		if ( ! $cat_mode_enabled ) {
			return $global_min;
		}

		$cat_settings    = (array) get_option( 'flexmior_min_order_categories_settings', array() );
		$applicable_mins = array();

		foreach ( WC()->cart->get_cart() as $item ) {
			// Always read categories from the parent product: product_cat is registered
			// for 'product', not 'product_variation', so asking a variation for its
			// categories returns nothing and the minimum silently never applied.
			$product_id = (int) $item['product_id'];
			$term_ids   = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
			if ( is_wp_error( $term_ids ) ) {
				continue;
			}

			foreach ( (array) $term_ids as $cat_id ) {
				if ( ! empty( $cat_settings[ $cat_id ]['enabled'] ) ) {
					$val = (float) ( $cat_settings[ $cat_id ]['amount'] ?? 0 );
					if ( $val > 0 ) {
						$applicable_mins[] = $val;
					}
				}
			}
		}

		if ( $applicable_mins ) {
			$cat_required = max( $applicable_mins );
			return max( $global_min, $cat_required ); // стандартно поведение
		}

		return $global_min;
	}

	/**
	 * Връща персонализирания текст за съобщението
	 */
	public function get_custom_message_text() {
		$custom_message_enabled = get_option( 'flexmior_custom_message_enabled', 0 );

		if ( $custom_message_enabled ) {
			$custom_text = get_option( 'flexmior_min_order_message_text', '' );
			if ( ! empty( $custom_text ) ) {
				return $custom_text;
			}
		}

		// Default message.
		/*
		translators: {minimum_amount}, {current_amount}, {remaining_amount} are placeholders for dynamic values */
		// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
		return __( 'Attention: The minimum order amount is {minimum_amount}. You currently have {current_amount}. Add {remaining_amount} more to complete your order.', 'flexible-minimum-order' );
	}

	/**
	 * Генерира персонализирани стилове за съобщенията
	 */
	public function get_custom_styles() {
		$text_color       = get_option( 'flexmior_text_color', '#333333' );
		$background_color = get_option( 'flexmior_background_color', '#f8f9fa' );
		$border_color     = get_option( 'flexmior_border_color', '#e5e7eb' );
		$font_family      = get_option( 'flexmior_font_family', 'inherit' );
		$font_size        = get_option( 'flexmior_font_size', 14 );
		$font_weight      = get_option( 'flexmior_font_weight', 'normal' );

		$styles = array();

		// Винаги прилагаме всички стилове с !important за да презапишем WooCommerce стиловете.
		$styles[] = 'color: ' . esc_attr( $text_color ) . ' !important';
		$styles[] = 'background-color: ' . esc_attr( $background_color ) . ' !important';
		$styles[] = 'border: 1px solid ' . esc_attr( $border_color ) . ' !important';
		$styles[] = 'padding: 15px !important';
		$styles[] = 'margin: 15px 0 !important';
		$styles[] = 'border-radius: 4px !important';

		if ( $font_family && $font_family !== 'inherit' ) {
			$styles[] = 'font-family: ' . esc_attr( $font_family ) . ' !important';
		}

		$styles[] = 'font-size: ' . esc_attr( $font_size ) . 'px !important';
		$styles[] = 'font-weight: ' . esc_attr( $font_weight ) . ' !important';

		$style_string = implode( '; ', $styles );

		return $style_string;
	}

	/**
	 * Обработва шорткодовете в текста
	 */
	public function process_message_shortcodes( $text, $minimum_amount, $current_amount, $remaining_amount ) {
		// Вземаме цветовете за плейсхолдърите.
		$minimum_amount_color   = get_option( 'flexmior_minimum_amount_color', '' );
		$current_amount_color   = get_option( 'flexmior_current_amount_color', '' );
		$remaining_amount_color = get_option( 'flexmior_remaining_amount_color', '' );

		// Форматираме сумите (wc_price() вече връща HTML)
		$minimum_price_html   = wc_price( $minimum_amount );
		$current_price_html   = wc_price( $current_amount );
		$remaining_price_html = wc_price( $remaining_amount );

		// Прилагаме цветовете чрез CSS класове ако са зададени.
		if ( ! empty( $minimum_amount_color ) ) {
			$minimum_price_html = '<span class="flexmior-minimum-amount">' . $minimum_price_html . '</span>';
		}
		if ( ! empty( $current_amount_color ) ) {
			$current_price_html = '<span class="flexmior-current-amount">' . $current_price_html . '</span>';
		}
		if ( ! empty( $remaining_amount_color ) ) {
			$remaining_price_html = '<span class="flexmior-remaining-amount">' . $remaining_price_html . '</span>';
		}

		// Заменяме плейсхолдърите.
		$text = str_replace( '{minimum_amount}', $minimum_price_html, $text );
		$text = str_replace( '{current_amount}', $current_price_html, $text );
		$text = str_replace( '{remaining_amount}', $remaining_price_html, $text );
		$text = str_replace( '{minimum_price}', $minimum_price_html, $text );
		$text = str_replace( '{current_price}', $current_price_html, $text );
		$text = str_replace( '{remaining_price}', $remaining_price_html, $text );

		return $text;
	}

	/**
	 * Записва аналитични данни за опит за checkout под минималната сума
	 */
	public function log_checkout_attempt( $cart_total, $minimum_amount ) {
		$analytics = get_option( self::OPT_ANALYTICS, array() );

		$today = wp_date( 'Y-m-d' );
		if ( ! isset( $analytics[ $today ] ) ) {
			$analytics[ $today ] = 0;
		}

		++$analytics[ $today ];

		// Запазваме само последните 30 дни.
		$analytics = array_slice( $analytics, -30, 30, true );

		update_option( self::OPT_ANALYTICS, $analytics, false );
	}

	/**
	 * Връща аналитичните данни
	 */
	public function get_analytics_data() {
		$data = get_option( self::OPT_ANALYTICS, null );
		if ( is_array( $data ) ) {
			return $data;
		}

		// Counters recorded before the option was renamed.
		return (array) get_option( self::OPT_ANALYTICS_LEGACY, array() );
	}

	/**
	 * Изчиства аналитичните данни
	 */
	public function clear_analytics_data() {
		delete_option( self::OPT_ANALYTICS );
		delete_option( self::OPT_ANALYTICS_LEGACY );
	}

	/**
	 * Shortcode за показване на съобщение за минимална сума
	 */
	public function shortcode_minimum_order_notice( $atts ) {
		if ( ! $this->is_enabled() || ! $this->should_display_in_shortcode() ) {
			return '';
		}

		if ( ! function_exists( 'WC' ) || ! WC() || ! WC()->cart ) {
			return '<div class="woocommerce-info flexible-minimum-order-shortcode-notice" style="background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; margin: 15px 0; border-radius: 4px;">WooCommerce is not active or cart is not available.</div>';
		}

		$minimum = $this->get_minimum_amount();
		if ( $minimum <= 0 ) {
			return '<div class="woocommerce-info flexible-minimum-order-shortcode-notice" style="background: #d1ecf1; border: 1px solid #bee5eb; color: #0c5460; padding: 15px; margin: 15px 0; border-radius: 4px;">Minimum order amount is not set. Please configure it in plugin settings.</div>';
		}

		$cart_total = WC()->cart->is_empty() ? 0 : $this->get_cart_total();
		$remaining  = max( 0, $minimum - $cart_total );

		$message = $this->process_message_shortcodes(
			$this->get_custom_message_text(),
			$minimum,
			$cart_total,
			$remaining
		);

		$styles = $this->get_custom_styles();
		// Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
		// Използваме wp_kses_post() като база и добавяме допълнителни разрешения.
		$allowed_html = wp_kses_allowed_html( 'post' );
		// Добавяме разрешение за style атрибута в span таговете.
		if ( ! isset( $allowed_html['span'] ) ) {
			$allowed_html['span'] = array();
		}
		$allowed_html['span']['style'] = array();
		$allowed_html['span']['class'] = array();
		$allowed_html['bdi']           = array();
		$message_safe                  = wp_kses( $message, $allowed_html );

		return '<div class="woocommerce-info flexible-minimum-order-shortcode-notice" style="' . esc_attr( $styles ) . '">' . $message_safe . '</div>';
	}

	/**
	 * Класически Checkout (shortcode) валидация
	 */
	public function classic_checkout_validation() {
		if ( ! $this->is_enabled() || ! $this->is_cart_valid() ) {
			return;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$remaining = $minimum - $cart_total;
			$message   = $this->process_message_shortcodes(
				$this->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			// Разрешаваме inline стилове за цветовете на плейсхолдърите.
			$allowed_html = wp_kses_allowed_html( 'post' );
			if ( ! isset( $allowed_html['span'] ) ) {
				$allowed_html['span'] = array();
			}
			$allowed_html['span']['style'] = array();
			$allowed_html['span']['class'] = array();
			$allowed_html['bdi']           = array();
			wc_add_notice( wp_kses( $message, $allowed_html ), 'error' );
		}
	}

	/**
	 * WooCommerce Blocks (Gutenberg) валидация за checkout
	 */
	public function blocks_checkout_validation( $errors, $request = null ) {
		return $this->blocks_validation( $errors );
	}

	/**
	 * WooCommerce Blocks (Gutenberg) валидация за cart
	 */
	public function blocks_cart_validation( $errors ) {
		return $this->blocks_validation( $errors );
	}

	/**
	 * Обща валидация за Blocks
	 */
	private function blocks_validation( $errors ) {
		if ( ! is_wp_error( $errors ) ) {
			$errors = new WP_Error();
		}

		if ( ! $this->is_enabled() || ! $this->is_cart_valid() ) {
			return $errors;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$remaining = $minimum - $cart_total;
			$message   = $this->process_message_shortcodes(
				$this->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			$errors->add( 'flexmior_min_total', sanitize_text_field( $message ) );
		}

		return $errors;
	}

	/**
	 * Проверява минималната сума при checkout и блокира завършването
	 */
	public function check_minimum_amount_checkout( $data, $errors ) {
		if ( ! $this->is_enabled() || ! $this->is_cart_valid() ) {
			return;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$this->log_checkout_attempt( $cart_total, $minimum );

			$remaining = $minimum - $cart_total;
			$message   = $this->process_message_shortcodes(
				$this->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			// Разрешаваме inline стилове за цветовете на плейсхолдърите.
			$allowed_html = wp_kses_allowed_html( 'post' );
			if ( ! isset( $allowed_html['span'] ) ) {
				$allowed_html['span'] = array();
			}
			$allowed_html['span']['style'] = array();
			$allowed_html['span']['class'] = array();
			$allowed_html['bdi']           = array();
			$errors->add( 'min_order_amount', wp_kses( $message, $allowed_html ) );
			// Разрешаваме inline стилове за цветовете на плейсхолдърите.
			$allowed_html = wp_kses_allowed_html( 'post' );
			if ( ! isset( $allowed_html['span'] ) ) {
				$allowed_html['span'] = array();
			}
			$allowed_html['span']['style'] = array();
			$allowed_html['span']['class'] = array();
			$allowed_html['bdi']           = array();
			wc_add_notice( wp_kses( $message, $allowed_html ), 'error' );
		}
	}

	/**
	 * Модифицира текста на checkout бутона ако не е достигната минималната сума
	 */
	public function modify_checkout_button( $button_text ) {
		if ( ! $this->is_enabled() || ! $this->is_cart_valid() ) {
			return $button_text;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		return ( $minimum > 0 && $cart_total < $minimum ) ?
            // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
			esc_html__( 'Add more products', 'flexible-minimum-order' ) :
			$button_text;
	}

	/**
	 * Добавя предупреждение в checkout страницата
	 */
	public function add_checkout_warning() {
		// Проверяваме дали вече има съобщение на страницата.
		if ( $this->has_warning_displayed() || ! $this->is_enabled() || ! $this->is_cart_valid() ) {
			return;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$remaining = $minimum - $cart_total;
			$message   = $this->process_message_shortcodes(
				$this->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			$styles        = $this->get_custom_styles();
			$inline_styles = $styles ? esc_attr( $styles ) . ' display: block !important; position: relative !important; z-index: 9999 !important;' : 'display: block !important; position: relative !important; z-index: 9999 !important;';

			// Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
			// Използваме wp_kses_post() като база и добавяме допълнителни разрешения.
			$allowed_html = wp_kses_allowed_html( 'post' );
			// Добавяме разрешение за style атрибута в span таговете.
			if ( ! isset( $allowed_html['span'] ) ) {
				$allowed_html['span'] = array();
			}
			$allowed_html['span']['style'] = array();
			$allowed_html['span']['class'] = array();
			$allowed_html['bdi']           = array();
			$message_safe                  = wp_kses( $message, $allowed_html );

			echo '<div class="woocommerce-error flexible-minimum-order-checkout-warning" style="' . esc_attr( $inline_styles ) . '">';
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses()
			echo $message_safe;
			echo '</div>';

			// Маркираме че съобщението е показано.
			$this->mark_warning_displayed();
		}
	}

	/**
	 * Проверява дали съобщението вече е показано
	 */
	private function has_warning_displayed() {
		return self::$warning_displayed;
	}

	/**
	 * Маркира че съобщението е показано
	 */
	private function mark_warning_displayed() {
		// Was a function-local static, so marking never affected the check and the
		// duplicate-suppression this and the theme integrations rely on did nothing.
		self::$warning_displayed = true;
	}

	/**
	 * Показва съобщение в кошницата
	 */
	public function display_cart_notice() {
		if ( ! $this->is_enabled() || ! $this->is_cart_valid() || ! $this->should_display_in_cart() ) {
			return;
		}

		// Проверяваме дали е WooCommerce Blocks - ако е, не показваме тук, защото JavaScript версията ще го покаже.
		// Използваме множество проверки за да сме сигурни.
		$is_blocks = false;

		// Проверка 1: has_block() за cart/checkout блокове (проверяваме в текущия пост и в шаблоните)
		if ( has_block( 'woocommerce/checkout' ) || has_block( 'woocommerce/cart' ) ) {
			$is_blocks = true;
		}

		// Проверка 2: WooCommerce Blocks функции.
		if ( function_exists( 'is_wc_blocks_checkout' ) && is_wc_blocks_checkout() ) {
			$is_blocks = true;
		}
		if ( function_exists( 'is_wc_blocks_cart' ) && is_wc_blocks_cart() ) {
			$is_blocks = true;
		}

		if ( $is_blocks ) {
			// Не показваме тук, защото JavaScript версията ще го покаже.
			return;
		}

		// Проверяваме дали вече е показано съобщение от интеграция.
		if ( Flexmior_Integration_Manager::has_warning_displayed() ) {
			return;
		}

		$minimum    = $this->get_minimum_amount();
		$cart_total = $this->get_cart_total();

		if ( $minimum > 0 && $cart_total < $minimum ) {
			$remaining = $minimum - $cart_total;
			$message   = $this->process_message_shortcodes(
				$this->get_custom_message_text(),
				$minimum,
				$cart_total,
				$remaining
			);

			$styles        = $this->get_custom_styles();
			$inline_styles = $styles ? esc_attr( $styles ) : '';

			// Разрешаваме inline стилове за цветовете на плейсхолдърите и всички тагове от wc_price()
			// Използваме wp_kses_post() като база и добавяме допълнителни разрешения.
			$allowed_html = wp_kses_allowed_html( 'post' );
			// Добавяме разрешение за style атрибута в span таговете.
			if ( ! isset( $allowed_html['span'] ) ) {
				$allowed_html['span'] = array();
			}
			$allowed_html['span']['style'] = array();
			$allowed_html['span']['class'] = array();
			$allowed_html['bdi']           = array();
			$message_safe                  = wp_kses( $message, $allowed_html );

			// Data attribute lets JS identify and remove this notice when a Blocks version is also rendered.
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Already escaped with wp_kses().
			echo '<div class="woocommerce-info flexible-minimum-order-cart-notice flexmior-php-notice"' . ( $inline_styles ? ' style="' . esc_attr( $inline_styles ) . '"' : '' ) . ' data-flexmior-source="php">' . $message_safe . '</div>';

			// Immediately remove this PHP notice if a Blocks notice is also present.
			$inline_js = '(function(){if(document.querySelector(".flexmior-blocks-warning")){var p=document.querySelector(".flexmior-php-notice");if(p){p.remove();}}})();';
			if ( function_exists( 'wp_print_inline_script_tag' ) ) {
				wp_print_inline_script_tag( $inline_js );
			} else {
				echo '<script type="text/javascript">' . $inline_js . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static string, no user input.
			}
		}
	}

	/**
	 * Add body class to enable the WooCommerce ::before notice icon.
	 * Only registered when flexmior_show_notice_icon = 1.
	 */
	public function add_notice_icon_body_class( $classes ) {
		$classes[] = 'fmo-show-notice-icon';
		return $classes;
	}

	/**
	 * Inject CSS custom properties for notice colours via wp_add_inline_style().
	 * Hooked to wp_enqueue_scripts at priority 20 (after frontend_scripts enqueues
	 * flexmior-frontend-styles at priority 10).
	 */
	public function inject_color_css_variables() {
		if ( ! function_exists( 'is_cart' ) || ! function_exists( 'is_checkout' ) ) {
			return;
		}
		if ( ! is_cart() && ! is_checkout() && ! is_shop() && ! is_product() ) {
			return;
		}

		$minimum_amount_color   = get_option( 'flexmior_minimum_amount_color', '' );
		$current_amount_color   = get_option( 'flexmior_current_amount_color', '' );
		$remaining_amount_color = get_option( 'flexmior_remaining_amount_color', '' );

		if ( empty( $minimum_amount_color ) && empty( $current_amount_color ) && empty( $remaining_amount_color ) ) {
			return;
		}

		$vars = ':root{';
		if ( ! empty( $minimum_amount_color ) ) {
			$vars .= '--flexmior-minimum-amount-color:' . esc_attr( $minimum_amount_color ) . ';';
		}
		if ( ! empty( $current_amount_color ) ) {
			$vars .= '--flexmior-current-amount-color:' . esc_attr( $current_amount_color ) . ';';
		}
		if ( ! empty( $remaining_amount_color ) ) {
			$vars .= '--flexmior-remaining-amount-color:' . esc_attr( $remaining_amount_color ) . ';';
		}
		$vars .= '}';

		wp_add_inline_style( 'flexmior-frontend-styles', $vars );
	}
}
