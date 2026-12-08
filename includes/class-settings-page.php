<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; } // Exit if accessed directly

// phpcs:disable WordPress.WP.I18n.TextDomainMismatch
// Text domain 'flexible-minimum-order' is correct. Linter expects 'trunk' (directory name) which is incorrect.

/**
 * Клас за страницата с настройки
 */

/**
 * Клас за управление на настройките
 */
class FLEXMIOR_Settings_Page {

	/**
	 * Статична променлива за предотвратяване на дублиране
	 */
	private static $instance = null;

	/**
	 * Конструктор
	 */
	public function __construct() {
		// Проверяваме дали вече е инстанциран.
		if ( self::$instance !== null ) {
			return;
		}

		self::$instance = $this;

		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_menu' ), 80 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'maybe_save_admin_locale' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
		add_action( 'wp_ajax_flexmior_toggle_feature', array( $this, 'ajax_toggle_feature' ) );
		// Order Progress admin-post action премахнато.

		// URL Transliteration AJAX + cron hooks are registered by Flexmior_Url_Transliterator and Flexmior_Ajax_Url_Transliteration.

		// Redirects AJAX handlers are registered by Flexmior_Ajax_Redirects (see includes/ajax/).

		// Checkout Field Editor AJAX handlers are registered by Flexmior_Ajax_Checkout_Fields.
		// Bulk Edit AJAX handlers are registered by Flexmior_Ajax_Bulk_Edit.
		// Product Generator AJAX handler is registered by Flexmior_Ajax_Product_Generator.
	}

	/**
	 * Persist a single feature toggle (or the uninstall preference) over AJAX.
	 *
	 * The General Functions page saves each switch the moment it is flipped
	 * instead of behind a Save button, so this mirrors the side effects the old
	 * form save performed: create a feature's table the first time it is turned
	 * on, and stop its background cron when it is turned off.
	 *
	 * @return void
	 */
	public function ajax_toggle_feature() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to do this.', 'flexible-minimum-order' ) ), 403 );
		}
		check_ajax_referer( 'flexmior_toggle_feature', 'nonce' );

		$key     = isset( $_POST['feature'] ) ? sanitize_key( wp_unslash( $_POST['feature'] ) ) : '';
		$enabled = isset( $_POST['enabled'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['enabled'] ) ) ? 1 : 0;

		// The "delete data on uninstall" preference travels the same channel but
		// is not a feature, so it has its own option and no side effects.
		if ( 'remove_data_on_uninstall' === $key ) {
			update_option( 'flexmior_remove_data_on_uninstall', $enabled );
			wp_send_json_success( array( 'saved' => true ) );
		}

		if ( ! in_array( $key, self::feature_ids(), true ) ) {
			wp_send_json_error( array( 'message' => __( 'Unknown feature.', 'flexible-minimum-order' ) ), 400 );
		}

		update_option( 'flexmior_feature_' . $key . '_enabled', $enabled );

		// Feature modules load on demand, so a just-enabled one is not in memory
		// yet on this request — load its class and dependencies before touching
		// its storage.
		if ( $enabled && class_exists( 'FLEXMIOR_Plugin' ) ) {
			$fmo_plugin = FLEXMIOR_Plugin::get_instance();
			if ( $fmo_plugin ) {
				$fmo_plugin->load_feature_class( $key );
				$fmo_plugin->load_feature_deps( $key );
			}
		}

		// First time on: make sure the feature's storage exists.
		if ( $enabled && 'quick_order' === $key && class_exists( 'Flexmior_Quick_Order' ) ) {
			Flexmior_Quick_Order::maybe_install_table();
		} elseif ( $enabled && 'email_capture' === $key && class_exists( 'Flexmior_Feature_Email_Capture' ) ) {
			Flexmior_Feature_Email_Capture::install_table();
		} elseif ( $enabled && 'price_tracking' === $key && class_exists( 'Flexmior_Feature_Price_Tracking' ) ) {
			Flexmior_Feature_Price_Tracking::install_tables();
		} elseif ( $enabled && 'perf_monitor' === $key && class_exists( 'Flexmior_Perf_Store' ) ) {
			Flexmior_Perf_Store::install();
		} elseif ( $enabled && 'withdrawal' === $key && class_exists( 'Flexmior_Feature_Withdrawal' ) ) {
			Flexmior_Feature_Withdrawal::install_table();
		}

		// Turned off: stop the feature's recurring work.
		if ( ! $enabled && 'email_capture' === $key ) {
			wp_clear_scheduled_hook( 'flexmior_email_sync' );
		} elseif ( ! $enabled && 'price_tracking' === $key ) {
			wp_clear_scheduled_hook( 'flexmior_price_tracking_cron' );
		} elseif ( ! $enabled && 'perf_monitor' === $key ) {
			wp_clear_scheduled_hook( 'flexmior_perf_prune' );
		} elseif ( ! $enabled && 'product_photo' === $key ) {
			wp_clear_scheduled_hook( 'flexmior_photo_cleanup' );
		} elseif ( ! $enabled && 'url_transliteration' === $key ) {
			// Otherwise the scan keeps rewriting slugs for a feature the admin
			// believes is switched off, and re-arms itself on every admin request.
			wp_clear_scheduled_hook( 'flexmior_auto_scan_urls' );
		}

		wp_send_json_success( array( 'saved' => true ) );
	}

	/**
	 * Добавяне на меню в админ панела
	 */
	/**
	 * Admin submenu pages, in display order. Each row is one page; "feature"
	 * null means always shown, otherwise the page appears only when that
	 * feature is enabled.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private function menu_items() {
		return array(
			array(
				'feature'    => null,
				'page_title' => esc_html__( 'General Functions', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'General Functions', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-settings',
				'callback'   => 'general_functions_page_html',
			),
			array(
				'feature'    => 'minimum_order',
				'page_title' => esc_html__( 'Minimum Order', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Minimum Order', 'flexible-minimum-order' ),
				'slug'       => 'flexmior-minimum-order-settings',
				'callback'   => 'main_settings_page_html',
			),
			array(
				'feature'    => 'product_links',
				'page_title' => esc_html__( 'Product Links', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Product Links', 'flexible-minimum-order' ),
				'slug'       => 'flexmior-product-links',
				'callback'   => 'product_links_page_html',
			),
			array(
				'feature'    => 'auto_add_product',
				'page_title' => esc_html__( 'Auto Add Product', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Auto Add Product', 'flexible-minimum-order' ),
				'slug'       => 'flexmior-auto-add-product',
				'callback'   => 'auto_add_product_page_html',
			),
			array(
				'feature'    => 'url_transliteration',
				'page_title' => esc_html__( 'URL Transliteration', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'URL Transliteration', 'flexible-minimum-order' ),
				'slug'       => 'flexmior-url-transliteration',
				'callback'   => 'url_transliteration_page_html',
			),
			array(
				'feature'    => 'header_footer',
				'page_title' => esc_html__( 'Header & Footer Scripts', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Header & Footer', 'flexible-minimum-order' ),
				'slug'       => 'flexmior-header-footer',
				'callback'   => 'header_footer_page_html',
			),
			array(
				'feature'    => 'redirect',
				'page_title' => esc_html__( 'Redirect', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Redirect', 'flexible-minimum-order' ),
				'slug'       => 'flexmior-redirect',
				'callback'   => 'redirect_page_html',
			),
			array(
				'feature'    => 'checkout_field_editor',
				'page_title' => esc_html__( 'Checkout Field Editor', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Checkout Field Editor', 'flexible-minimum-order' ),
				'slug'       => 'flexmior-checkout-field-editor',
				'callback'   => 'checkout_field_editor_page_html',
			),
			array(
				'feature'    => 'price_variation',
				'page_title' => esc_html__( 'Price Variation', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Price Variation', 'flexible-minimum-order' ),
				'slug'       => 'flexmior-price-variation',
				'callback'   => 'price_variation_page_html',
			),
			array(
				'feature'    => 'size_chart',
				'page_title' => esc_html__( 'Size Chart', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Size Chart', 'flexible-minimum-order' ) . ' (Beta)',
				'slug'       => 'flexible-minimum-order-size-chart',
				'callback'   => 'size_chart_page_html',
			),
			array(
				'feature'    => 'product_generator',
				'page_title' => esc_html__( 'Product Generator', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Product Generator', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-product-generator',
				'callback'   => 'product_generator_page_html',
			),
			array(
				'feature'    => 'bulk_edit',
				'page_title' => esc_html__( 'Bulk Edit Products', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Bulk Edit Products', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-bulk-edit',
				'callback'   => 'bulk_edit_page_html',
			),
			array(
				'feature'    => 'mass_discount',
				'page_title' => esc_html__( 'Mass Discount', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Mass Discount', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-mass-discount',
				'callback'   => 'mass_discount_page_html',
			),
			array(
				'feature'    => 'quick_order',
				'page_title' => esc_html__( 'Quick Orders', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Quick Orders', 'flexible-minimum-order' ),
				'slug'       => 'flexmior-quick-orders',
				'callback'   => 'quick_orders_list_page_html',
			),
			array(
				'feature'    => 'quick_order',
				'page_title' => esc_html__( 'Quick Order Settings', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Quick Order Settings', 'flexible-minimum-order' ),
				'slug'       => 'flexmior-quick-order',
				'callback'   => 'quick_order_settings_page_html',
			),
			array(
				'feature'    => 'conditional_free_shipping',
				'page_title' => esc_html__( 'Conditional Free Shipping', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Conditional Free Shipping', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-conditional-free-shipping',
				'callback'   => 'conditional_free_shipping_page_html',
			),
			array(
				'feature'    => 'bgn_eur',
				'page_title' => esc_html__( 'Secondary Currency', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Secondary Currency', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-bgn-eur',
				'callback'   => 'bgn_eur_page_html',
			),
			array(
				'feature'    => 'bogo',
				'page_title' => esc_html__( 'Buy X Get Y Free', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Buy X Get Y Free', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-bogo',
				'callback'   => 'bogo_page_html',
			),
			array(
				'feature'    => 'price_tracking',
				'page_title' => esc_html__( 'Price Tracking', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Price Tracking', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-price-tracking',
				'callback'   => 'price_tracking_page_html',
			),
			array(
				'feature'    => 'advent_calendar',
				'page_title' => esc_html__( 'Advent Calendar', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Advent Calendar', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-advent-calendar',
				'callback'   => 'advent_calendar_page_html',
			),
			array(
				'feature'    => 'email_capture',
				'page_title' => esc_html__( 'Email Capture', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Email Capture', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-email-capture',
				'callback'   => 'email_capture_page_html',
			),
			array(
				'feature'    => 'withdrawal',
				'page_title' => esc_html__( 'Withdrawal', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Withdrawal', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-withdrawal',
				'callback'   => 'withdrawal_page_html',
			),
			array(
				'feature'    => 'product_photo',
				'page_title' => esc_html__( 'Product Photo Upload', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Product Photo', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-product-photo',
				'callback'   => 'product_photo_page_html',
			),
			array(
				'feature'    => 'perf_monitor',
				'page_title' => esc_html__( 'Health & Load', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'Health & Load', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-health',
				'callback'   => 'health_page_html',
			),
			array(
				'feature'    => null,
				'page_title' => esc_html__( 'About', 'flexible-minimum-order' ),
				'menu_title' => esc_html__( 'About', 'flexible-minimum-order' ),
				'slug'       => 'flexible-minimum-order-about',
				'callback'   => 'about_page_html',
			),
		);
	}

	public function add_menu() {

		// Определяме пътя към иконата за dashboard менюто.
		$icon_url = '';
		if ( defined( 'FLEXMIOR_PLUGIN_URL' ) ) {
			$assets_path = plugin_dir_path( __DIR__ ) . 'assets/';
			// Първо проверяваме за Shopboostar.png (основна икона)
			if ( file_exists( $assets_path . 'Shopboostar.png' ) ) {
				$icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Shopboostar.png';
			} elseif ( file_exists( $assets_path . 'shopboostar.png' ) ) {
				$icon_url = FLEXMIOR_PLUGIN_URL . 'assets/shopboostar.png';
			} elseif ( file_exists( $assets_path . 'Icondash.png' ) ) {
				$icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Icondash.png';
			} elseif ( file_exists( $assets_path . 'icondash.png' ) ) {
				$icon_url = FLEXMIOR_PLUGIN_URL . 'assets/icondash.png';
			} elseif ( file_exists( $assets_path . 'Icondash.ico' ) ) {
				$icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Icondash.ico';
			} elseif ( file_exists( $assets_path . 'icondash.ico' ) ) {
				$icon_url = FLEXMIOR_PLUGIN_URL . 'assets/icondash.ico';
			}
		}

		add_menu_page(
			esc_html__( 'ShopBoost', 'flexible-minimum-order' ),
			esc_html__( 'ShopBoost', 'flexible-minimum-order' ),
			'manage_options',
			'flexible-minimum-order-settings',
			array( $this, 'general_functions_page_html' ),
			$icon_url ? $icon_url : 'dashicons-cart',
			56
		);

		// Submenu pages — one data row each in menu_items(). Feature-gated rows show
		// only when enabled; General Functions and About are always present.
		foreach ( $this->menu_items() as $fmo_item ) {
			if ( null !== $fmo_item['feature'] && ! $this->is_feature_enabled( $fmo_item['feature'] ) ) {
				continue;
			}
			add_submenu_page(
				'flexible-minimum-order-settings',
				$fmo_item['page_title'],
				$fmo_item['menu_title'],
				'manage_options',
				$fmo_item['slug'],
				array( $this, $fmo_item['callback'] )
			);
		}
	}

	/**
	 * Добавя ShopBoost меню в админ бара за бърз достъп
	 */
	public function add_admin_bar_menu( $wp_admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$icon_url = '';
		if ( defined( 'FLEXMIOR_PLUGIN_URL' ) ) {
			$assets_path = plugin_dir_path( __DIR__ ) . 'assets/';
			if ( file_exists( $assets_path . 'Shopboostar.png' ) ) {
				$icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Shopboostar.png';
			} elseif ( file_exists( $assets_path . 'Icondash.ico' ) ) {
				$icon_url = FLEXMIOR_PLUGIN_URL . 'assets/Icondash.ico';
			}
		}
		$icon_html = $icon_url
			? '<span class="ab-icon" style="background:url(' . esc_url( $icon_url ) . ') center/contain no-repeat;width:20px;height:20px;display:inline-block;"></span>'
			: '<span class="ab-icon dashicons dashicons-cart"></span>';
		$args      = array(
			'id'    => 'shopboost-admin-bar',
			'title' => $icon_html . '<span class="ab-label">' . esc_html__( 'ShopBoost', 'flexible-minimum-order' ) . '</span>',
			'href'  => admin_url( 'admin.php?page=flexible-minimum-order-settings' ),
		);
		$wp_admin_bar->add_node( $args );
		$wp_admin_bar->add_node(
			array(
				'parent' => 'shopboost-admin-bar',
				'id'     => 'shopboost-settings',
				'title'  => esc_html__( 'Settings', 'flexible-minimum-order' ),
				'href'   => admin_url( 'admin.php?page=flexible-minimum-order-settings' ),
			)
		);
		if ( $this->is_feature_enabled( 'bulk_edit' ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'shopboost-admin-bar',
					'id'     => 'shopboost-bulk-edit',
					'title'  => esc_html__( 'Bulk Edit Products', 'flexible-minimum-order' ),
					'href'   => admin_url( 'admin.php?page=flexible-minimum-order-bulk-edit' ),
				)
			);
		}
		if ( $this->is_feature_enabled( 'conditional_free_shipping' ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'shopboost-admin-bar',
					'id'     => 'shopboost-conditional-free-shipping',
					'title'  => esc_html__( 'Conditional Free Shipping', 'flexible-minimum-order' ),
					'href'   => admin_url( 'admin.php?page=flexible-minimum-order-conditional-free-shipping' ),
				)
			);
		}
		if ( $this->is_feature_enabled( 'quick_order' ) ) {
			$wp_admin_bar->add_node(
				array(
					'parent' => 'shopboost-admin-bar',
					'id'     => 'shopboost-quick-orders',
					'title'  => esc_html__( 'Quick Orders', 'flexible-minimum-order' ),
					'href'   => admin_url( 'admin.php?page=flexmior-quick-orders' ),
				)
			);
		}
		$wp_admin_bar->add_node(
			array(
				'parent' => 'shopboost-admin-bar',
				'id'     => 'shopboost-about',
				'title'  => esc_html__( 'About', 'flexible-minimum-order' ),
				'href'   => admin_url( 'admin.php?page=flexible-minimum-order-about' ),
			)
		);
	}

	/**
	 * Ids of every toggleable feature — the single source of truth shared by the
	 * enable check, the AJAX toggle and the settings menu.
	 *
	 * @return string[]
	 */
	/**
	 * Admin-interface language choices for the General Functions selector.
	 *
	 * Returns locale => label. Always offers "follow site language" (empty) and
	 * English (the source strings). Only locales listed in $ready — the ones whose
	 * admin translation is complete — are offered as an override, and only when
	 * their compiled .mo is actually present in /languages. Keys double as the
	 * save whitelist. Add a locale here once its .po is fully translated.
	 *
	 * @return array
	 */
	public static function admin_locale_choices() {
		$choices = array(
			''      => __( 'Follow site language', 'flexible-minimum-order' ),
			'en_US' => __( 'English', 'flexible-minimum-order' ),
		);

		// Locale => native name. Only fully translated locales belong here.
		$ready = array(
			'bg_BG' => 'Български',
			'de_DE' => 'Deutsch',
			'el_GR' => 'Ελληνικά',
			'es_ES' => 'Español',
		);

		foreach ( $ready as $loc => $label ) {
			if ( is_readable( FLEXMIOR_PLUGIN_DIR . 'languages/flexible-minimum-order-' . $loc . '.mo' ) ) {
				$choices[ $loc ] = $label;
			}
		}

		return $choices;
	}

	public static function feature_ids() {
		return array(
			'minimum_order',
			'product_links',
			'auto_add_product',
			'url_transliteration',
			'redirect',
			'checkout_field_editor',
			'price_variation',
			'size_chart',
			'product_generator',
			'bulk_edit',
			'mass_discount',
			'quick_order',
			'conditional_free_shipping',
			'bgn_eur',
			'bogo',
			'price_tracking',
			'advent_calendar',
			'email_capture',
			'perf_monitor',
			'withdrawal',
			'product_photo',
			'header_footer',
		);
	}

	/**
	 * Whether a feature's master toggle is on.
	 *
	 * @param string $feature Feature id.
	 * @return bool
	 */
	private function is_feature_enabled( $feature ) {
		return in_array( $feature, self::feature_ids(), true )
			&& (bool) get_option( 'flexmior_feature_' . $feature . '_enabled', 0 );
	}

	/**
	 * Записва езика на административния интерфейс и презарежда страницата.
	 *
	 * Handled here, not inside the view, because the left-hand menu is built before
	 * any page callback runs: saving at admin_init and redirecting brings the menu,
	 * the page title and the page body back in the new language together, instead of
	 * the page that confirms the change being the last one in the old language.
	 *
	 * @return void
	 */
	public function maybe_save_admin_locale() {
		if ( ! isset( $_POST['flexmior_save_admin_locale'] ) || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! isset( $_POST['flexmior_admin_locale_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_admin_locale_nonce'] ) ), 'flexmior_save_admin_locale' ) ) {
			return;
		}

		$locale  = isset( $_POST['flexmior_admin_locale'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_admin_locale'] ) ) : '';
		$allowed = array_keys( self::admin_locale_choices() );
		if ( in_array( $locale, $allowed, true ) ) {
			update_option( 'flexmior_admin_locale', $locale );
		}

		$back = wp_get_referer();
		wp_safe_redirect( $back ? $back : admin_url( 'admin.php?page=flexible-minimum-order-settings' ) );
		exit;
	}

	/**
	 * Регистриране на настройките
	 */
	public function register_settings() {
		// Order Progress настройки премахнати - използваме само основните настройки.
	}


	/**
	 * Почистване на стойността за минималната сума
	 */
	public function sanitize_minimum_amount( $value ) {
		// Почистваме и валидираме входната стойност.
		$value = sanitize_text_field( $value );
		$value = floatval( $value );

		// Проверяваме дали стойността е в валиден диапазон.
		if ( $value < 0 ) {
			$value = 0;
		} elseif ( $value > 999999 ) {
			$value = 999999; // Максимална стойност
		}

		return $value;
	}

	/**
	 * Почистване на опцията за активиране
	 */
	public function sanitize_enabled_option( $value ) {

		// Ако стойността е null или празна (checkbox не е избран), връщаме 0.
		if ( $value === null || $value === '' || $value === false ) {
			return 0;
		}

		// Почистваме и валидираме входната стойност.
		$value = sanitize_text_field( $value );

		// Проверяваме дали стойността е валидна.
		if ( $value === '1' || $value === 1 || $value === true ) {
			return 1;
		}

		return 0;
	}


	/**
	 * Почистване на текста на съобщението
	 */
	public function sanitize_message_text( $value ) {
		// Позволяваме HTML тагове за форматиране, но почистваме опасните.
		$allowed_tags = array(
			'strong' => array(),
			'em'     => array(),
			'b'      => array(),
			'i'      => array(),
			'span'   => array( 'class' => array() ),
			'div'    => array( 'class' => array() ),
			'p'      => array(),
			'br'     => array(),
		);

		return wp_kses( $value, $allowed_tags );
	}



	// Order Progress функция премахната - използваме само основните настройки.

	/**
	 * Показване на админ съобщения
	 */
	public function admin_notices() {
		// Показваме съобщение ако WooCommerce не е активен.
		if ( ! class_exists( 'WooCommerce' ) ) {
			echo '<div class="notice notice-error"><p>';
			esc_html_e( 'ShopBoost requires WooCommerce to be active!', 'flexible-minimum-order' );
			echo '</p></div>';
		}
	}

	/**
	 * HTML за страницата Order Progress
	 */
	// Order Progress HTML функция премахната - използваме само основните настройки.

	/**
	 * Нулира всички настройки на плъгина
	 */
	private function reset_all_settings() {
		// Функции (General Functions)
		update_option( 'flexmior_feature_minimum_order_enabled', 0 );
		update_option( 'flexmior_feature_product_links_enabled', 0 );
		update_option( 'flexmior_feature_auto_add_product_enabled', 0 );
		update_option( 'flexmior_feature_url_transliteration_enabled', 0 );
		update_option( 'flexmior_feature_redirect_enabled', 0 );
		update_option( 'flexmior_feature_checkout_field_editor_enabled', 0 );
		update_option( 'flexmior_feature_conditional_free_shipping_enabled', 0 );
		update_option( 'flexmior_feature_bulk_edit_enabled', 0 );
		update_option( 'flexmior_feature_mass_discount_enabled', 0 );
		update_option( 'flexmior_auto_scan_enabled', 0 );
		update_option( 'flexmior_auto_scan_interval', '1hour' );
		update_option( 'flexmior_cfs_product_ids', array() );
		update_option( 'flexmior_cfs_method_ids', array() );
		update_option( 'flexmior_cfs_mode', 'any' );
		update_option( 'flexmior_cfs_not_calculated_text', '' );

		// Основни настройки.
		update_option( 'flexmior_min_order_enabled', 0 );
		update_option( 'flexmior_min_order_amount', 0 );
		update_option( 'flexmior_display_locations', 'all' );
		update_option( 'flexmior_custom_message_enabled', 0 );
		update_option( 'flexmior_min_order_message_text', '' );
		update_option( 'flexmior_min_order_categories_enabled', 0 );
		update_option( 'flexmior_min_order_categories_settings', array() );
		update_option( 'flexmior_product_links_enabled', 1 );
		update_option( 'flexmior_auto_add_enabled', 0 );
		update_option( 'flexmior_auto_add_hide_product', 0 );
		update_option( 'flexmior_auto_add_remove_below', 0 );
		update_option( 'flexmior_auto_add_products', array() );

		// Визуални настройки.
		update_option( 'flexmior_text_color', '#333333' );
		update_option( 'flexmior_background_color', '#f8f9fa' );
		update_option( 'flexmior_border_color', '#e5e7eb' );
		update_option( 'flexmior_minimum_amount_color', '' );
		update_option( 'flexmior_current_amount_color', '' );
		update_option( 'flexmior_remaining_amount_color', '' );
		update_option( 'flexmior_font_family', 'inherit' );
		update_option( 'flexmior_font_size', 14 );
		update_option( 'flexmior_font_weight', 'normal' );
	}

	/**
	 * HTML за страницата "General Functions"
	 */
	public function general_functions_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-general-functions.php';
	}

	/**
	 * HTML за главната страница с настройки
	 */
	public function main_settings_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-main-settings.php';
	}

	/**
	 * HTML за страницата "За нас"
	 */
	public function about_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-about.php';
	}

	/**
	 * HTML за страницата "Product Links"
	 */
	public function product_links_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-product-links.php';
	}

	/**
	 * HTML за страницата Auto Add Product
	 */
	public function auto_add_product_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-auto-add-product.php';
	}

	/**
	 * HTML за страницата "Header & Footer Scripts"
	 */
	public function header_footer_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-header-footer.php';
	}

	/**
	 * HTML за страницата "URL Transliteration"
	 */
	public function url_transliteration_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-url-transliteration.php';
	}


	/**
	 * HTML за страницата с редиректи
	 */
	public function redirect_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-redirect.php';
	}

	/**
	 * HTML за страницата с Checkout Field Editor
	 */
	public function checkout_field_editor_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-checkout-field-editor.php';
	}

	/**
	 * HTML за страницата Price Variation Settings
	 */
	public function price_variation_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-price-variation.php';
	}

	/**
	 * Size Chart Settings Page
	 */
	public function size_chart_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-size-chart.php';
	}

	/**
	 * Product Generator Settings Page
	 */
	public function product_generator_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-product-generator.php';
	}

	/**
	 * Conditional Free Shipping settings page
	 */
	public function conditional_free_shipping_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-conditional-free-shipping.php';
	}

	/**
	 * Bulk Edit Products page
	 */
	public function bulk_edit_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-bulk-edit.php';
	}

	/**
	 * Mass Discount page
	 */
	public function mass_discount_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-mass-discount.php';
	}

	/**
	 * BGN → EUR Dual Currency page
	 */
	public function bgn_eur_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-bgn-eur.php';
	}

	/**
	 * Buy X Get Y Free page
	 */
	public function bogo_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-bogo.php';
	}

	/**
	 * Price Tracking page
	 */
	public function price_tracking_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-price-tracking.php';
	}

	/**
	 * Advent Calendar page
	 */
	public function advent_calendar_page_html() {
		// The door rows use the media library picker.
		wp_enqueue_media();
		// WooCommerce's select2-based product search (it localises its own nonce).
		wp_enqueue_script( 'wc-enhanced-select' );
		wp_enqueue_style( 'woocommerce_admin_styles' );
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-advent-calendar.php';
	}

	/**
	 * Email Capture page
	 */
	public function withdrawal_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-withdrawal.php';
	}

	/**
	 * Product Photo Upload settings page.
	 *
	 * @return void
	 */
	public function product_photo_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-product-photo.php';
	}

	public function health_page_html() {
		wp_enqueue_script( 'flexmior-perf', FLEXMIOR_PLUGIN_URL . 'assets/perf-monitor.js', array( 'jquery' ), FLEXMIOR_VERSION, true );
		wp_enqueue_style( 'flexmior-perf', FLEXMIOR_PLUGIN_URL . 'assets/perf-monitor.css', array(), FLEXMIOR_VERSION );
		wp_localize_script(
			'flexmior-perf',
			'flexmiorPerf',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'flexmior_perf' ),
			)
		);
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-perf-monitor.php';
	}

	public function email_capture_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-email-capture.php';
	}

	/**
	 * Quick Order Settings page (field builder + display + emails)
	 */
	public function quick_order_settings_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-quick-order-settings.php';
	}

	/**
	 * Quick Orders — submissions list page
	 */
	public function quick_orders_list_page_html() {
		require FLEXMIOR_PLUGIN_DIR . 'includes/views/view-quick-orders-list.php';
	}
}

// Инициализираме класа.
new FLEXMIOR_Settings_Page();
