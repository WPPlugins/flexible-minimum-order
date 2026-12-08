<?php
/**
 * Flexible Minimum Order Plugin
 *
 * Note: The "Text Domain" header is set to 'flexible-minimum-order' which is correct.
 * Some linters may warn about mismatch with directory name 'trunk', but this is expected
 * as 'trunk' is just the SVN directory structure name, not the actual plugin slug.
 * The text domain 'flexible-minimum-order' matches the plugin's actual slug and is correct.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit; } // Exit if accessed directly

/**
 * Plugin Name: ShopBoost – WooCommerce Toolkit
 * Plugin URI: https://wpsupporting.com/plugins/flexible-minimum-order/
 * Description: Powerful WooCommerce toolkit with minimum order amounts, category-based rules, auto-add products, and direct checkout links. Increase your average order value with modern admin interface and full HPOS compatibility.
 * Version: 1.9.5
 * Author: wpsupporting
 * Author URI: https://wpsupporting.com
 * Text Domain: flexible-minimum-order
 * Domain Path: /languages
 * Requires at least: 6.1
 * Tested up to: 7.1
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.5
 * Requires Plugins: woocommerce
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Flexible_Minimum_Order
 *
 * @phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
 * @phpcs:disable WordPress.WP.I18n.TextDomainMismatch
 * Text Domain 'flexible-minimum-order' is correct. Linter expects 'trunk' (directory name) which is incorrect.
 */

// Декларираме съвместимост с HPOS.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

// Check if WooCommerce is active.
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress core hook.
if ( ! in_array( 'woocommerce/woocommerce.php', (array) apply_filters( 'active_plugins', get_option( 'active_plugins', array() ) ), true ) ) {
	return;
}

// Проверка за двойно зареждане - предотвратява фатални грешки ако плъгинът е инсталиран на няколко места.
if ( defined( 'FLEXIBLE_MINIMUM_ORDER_LOADED' ) ) {
	// Плъгинът вече е зареден от друга директория.
	return; // Тихо спираме изпълнението на плъгина
}
define( 'FLEXIBLE_MINIMUM_ORDER_LOADED', true );

// Дефинираме константи.
// Важно: тази версия се използва за cache-busting на CSS/JS (admin.js/admin.css)
define( 'FLEXMIOR_VERSION', '1.9.5' );
define( 'FLEXMIOR_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLEXMIOR_PLUGIN_URL', plugin_dir_url( __FILE__ ) );


/**
 * Главна клас на плъгина
 */
class FLEXMIOR_Plugin {

	/**
	 * Единствена инстанция на класа
	 */
	private static $instance = null;

	/**
	 * Мениджър за интеграции
	 */
	private $integration_manager;

	/**
	 * Feature modules instantiated for this request, keyed by feature id.
	 *
	 * @var array
	 */
	private $features = array();

	/**
	 * The Minimum Order module, kept reachable for the theme integrations.
	 *
	 * @var Flexmior_Feature_Minimum_Order|null
	 */
	private $mo = null;

	/**
	 * The Product Links module, for the generate_direct_checkout_link() delegator.
	 *
	 * @var Flexmior_Feature_Product_Links|null
	 */
	private $pl = null;

	/**
	 * Връща единствената инстанция на класа
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Конструктор
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	/**
	 * Инициализиране на плъгина
	 */
	public function init() {

		// Register the optional admin-language override FIRST, before any plugin
		// string is translated. Modern WordPress loads our .mo just-in-time straight
		// from determine_locale() and never consults the plugin_locale filter, so we
		// swap the .mo file itself via load_textdomain_mofile. It has to be in place
		// before load_files() or the settings page can trigger that first load.
		if ( is_admin() ) {
			add_filter( 'load_textdomain_mofile', array( $this, 'filter_admin_mofile' ), 10, 2 );
		}

		// Проверяваме дали WooCommerce е активен.
		if ( ! $this->is_woocommerce_active() ) {
			return;
		}

		// Зареждаме файловете.
		$this->load_files();

		// Инициализираме интеграциите.
		$this->init_integrations();

		// Инициализираме хуковете.
		$this->init_hooks();
	}


	/**
	 * Проверява дали WooCommerce е активен
	 */
	public function is_woocommerce_active() {
		return is_plugin_active( 'woocommerce/woocommerce.php' );
	}


	/**
	 * Load plugin files.
	 */
	private function load_files() {
		$is_admin = is_admin();

		// Base classes needed in every context.
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/abstract-class-flexmior-ajax-handler.php';
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/abstract-class-flexmior-feature.php';

		// The admin settings screen and the feature AJAX handlers only ever run in
		// the admin (plugin pages + admin-ajax). Their wp_ajax_* hooks never fire on
		// the front end, so the front end never loads these files at all.
		if ( $is_admin ) {
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/class-settings-page.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-redirects.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-checkout-fields.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-product-generator.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-bulk-edit.php';
			( new Flexmior_Ajax_Redirects() )->register();
			( new Flexmior_Ajax_Checkout_Fields() )->register();
			( new Flexmior_Ajax_Product_Generator() )->register();
			( new Flexmior_Ajax_Bulk_Edit() )->register();
		}

		// URL Transliterator service: needed in the admin (manual tool + its AJAX),
		// and on the front/cron only when the feature auto-transliterates slugs.
		if ( $is_admin || get_option( 'flexmior_feature_url_transliteration_enabled', 0 ) ) {
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/class-flexmior-url-transliterator.php';
			$transliterator = Flexmior_Url_Transliterator::instance();
			$transliterator->register();
			if ( $is_admin ) {
				require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-url-transliteration.php';
				( new Flexmior_Ajax_Url_Transliteration( $transliterator ) )->register();
			}
		}
	}

	private function init_integrations() {
		// Every theme integration exists to place the Minimum Order warning — they call
		// nothing else on the plugin. With that feature off they would load three more
		// files per request and hook a dozen actions that can never render anything.
		if ( ! get_option( 'flexmior_feature_minimum_order_enabled', 0 ) ) {
			return;
		}

		require_once FLEXMIOR_PLUGIN_DIR . 'integrations/class-integration-manager.php';

		$this->integration_manager = new Flexmior_Integration_Manager( $this );
	}

	/**
	 * Инициализиране на хуковете.
	 *
	 * Hooks are grouped by feature and registered only when that feature's option
	 * is enabled, so a disabled feature adds nothing to the hook graph.
	 */
	private function init_hooks() {
		// Always-on: admin settings screen, assets, settings link, shortcodes.
		if ( is_admin() ) {
			new FLEXMIOR_Settings_Page();
		}
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_scripts' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'frontend_scripts' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_settings_link' ) );

		// Feature shortcodes resolve for every request; the module behind one is
		// loaded only if that shortcode is actually used.
		$this->register_shortcodes();

		// Minimum Order Amount is now the Flexmior_Feature_Minimum_Order module
		// (its shortcode and checkout hooks register in register_features() below).

		// Redirects, Checkout Field Editor, Price Variation, Size Chart, Auto-Add Product,
		// Conditional Free Shipping and BGN↔EUR are now self-contained feature modules
		// (see includes/features/). They are registered via register_features() below.

		// URL Transliteration is now the Flexmior_Feature_Url_Transliteration module
		// (its save-time slug hooks register in register_features() below). The batch
		// scan / manual tool stays in the Flexmior_Url_Transliterator service above.

		// Self-contained feature modules (see includes/features/). Each checks its
		// own master toggle and registers zero hooks when disabled.
		$this->register_features();
	}

	/**
	 * Feature modules: id => [ file, class, always ].
	 *
	 * "always" means the module has an always-on part (a shortcode registered via
	 * register_always()) and must load even when its toggle is off, so content
	 * containing the shortcode does not break. Everything else loads only when the
	 * feature is enabled, so a disabled feature is never even parsed.
	 *
	 * @return array<string,array{0:string,1:string,2:bool}>
	 */
	private function feature_map() {
		return array(
			'minimum_order'             => array( 'class-feature-minimum-order.php', 'Flexmior_Feature_Minimum_Order', false ),
			'product_links'             => array( 'class-feature-product-links.php', 'Flexmior_Feature_Product_Links', false ),
			'bgn_eur'                   => array( 'class-feature-bgn-eur.php', 'Flexmior_Feature_Bgn_Eur', false ),
			'conditional_free_shipping' => array( 'class-feature-conditional-free-shipping.php', 'Flexmior_Feature_Conditional_Free_Shipping', false ),
			'redirect'                  => array( 'class-feature-redirect.php', 'Flexmior_Feature_Redirect', false ),
			'checkout_field_editor'     => array( 'class-feature-checkout-fields.php', 'Flexmior_Feature_Checkout_Fields', false ),
			'price_variation'           => array( 'class-feature-price-variation.php', 'Flexmior_Feature_Price_Variation', false ),
			'size_chart'                => array( 'class-feature-size-chart.php', 'Flexmior_Feature_Size_Chart', false ),
			'auto_add_product'          => array( 'class-feature-auto-add-product.php', 'Flexmior_Feature_Auto_Add_Product', false ),
			'bogo'                      => array( 'class-feature-bogo.php', 'Flexmior_Feature_Bogo', false ),
			'price_tracking'            => array( 'class-feature-price-tracking.php', 'Flexmior_Feature_Price_Tracking', false ),
			'advent_calendar'           => array( 'class-feature-advent-calendar.php', 'Flexmior_Feature_Advent_Calendar', false ),
			'email_capture'             => array( 'class-feature-email-capture.php', 'Flexmior_Feature_Email_Capture', false ),
			'perf_monitor'              => array( 'class-feature-perf-monitor.php', 'Flexmior_Feature_Perf_Monitor', false ),
			'withdrawal'                => array( 'class-feature-withdrawal.php', 'Flexmior_Feature_Withdrawal', false ),
			'product_photo'             => array( 'class-feature-product-photo.php', 'Flexmior_Feature_Product_Photo', false ),
			'url_transliteration'       => array( 'class-feature-url-transliteration.php', 'Flexmior_Feature_Url_Transliteration', false ),
			'quick_order'               => array( 'class-feature-quick-order.php', 'Flexmior_Feature_Quick_Order', false ),
			'header_footer'             => array( 'class-feature-header-footer.php', 'Flexmior_Feature_Header_Footer', false ),
		);
	}

	/**
	 * Load one feature module's class file on demand. Safe to call repeatedly.
	 *
	 * @param string $id Feature id.
	 * @return string The class name, or '' if the id is unknown.
	 */
	public function load_feature_class( $id ) {
		$map = $this->feature_map();
		if ( ! isset( $map[ $id ] ) ) {
			return '';
		}
		$class = $map[ $id ][1];
		if ( ! class_exists( $class ) ) {
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/' . $map[ $id ][0];
		}
		return $class;
	}

	/**
	 * Load the extra classes a feature needs before its hooks run or its tables
	 * are installed: the email providers for Email Capture, the perf classes for
	 * the Health & Load Guard. Loaded only when that feature is actually active.
	 *
	 * @param string $id Feature id.
	 * @return void
	 */
	public function load_feature_deps( $id ) {
		if ( 'email_capture' === $id ) {
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/email/abstract-class-flexmior-email-provider.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/email/class-flexmior-email-mailchimp.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/email/class-flexmior-email-brevo.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/email/class-flexmior-email-mailerlite.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/email/class-flexmior-email-klaviyo.php';
		} elseif ( 'quick_order' === $id ) {
			// The module itself is a thin shim; the form, the table and the submit
			// endpoint live in these two. The General Functions toggle also relies on
			// Flexmior_Quick_Order existing here so it can create the table on enable.
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/class-flexmior-quick-order.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-quick-order.php';
		} elseif ( 'perf_monitor' === $id ) {
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-store.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-advisor.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-killswitch.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-guard.php';
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-recorder.php';
		}
	}

	/**
	 * Instantiate the feature modules that need to run this request. A disabled
	 * feature with no always-on part is not loaded at all.
	 *
	 * @return void
	 */
	/**
	 * Shortcode tag => [ feature id, method on the feature class ].
	 *
	 * These are registered for every request, whether or not the feature is on, so a
	 * page containing one never prints the raw tag. The feature class itself is only
	 * loaded when the shortcode actually runs — before this, seven modules (~4,600
	 * lines) were parsed on every front-end request purely to keep these registered.
	 *
	 * @return array
	 */
	private function shortcode_map() {
		return array(
			'flexmior_minimum_order_notice' => array( 'minimum_order', 'shortcode_minimum_order_notice' ),
			'flexmior_size_chart'           => array( 'size_chart', 'size_chart_shortcode' ),
			'flexmior_price_history'        => array( 'price_tracking', 'shortcode' ),
			'flexmior_advent_calendar'      => array( 'advent_calendar', 'shortcode' ),
			'flexmior_subscribe'            => array( 'email_capture', 'shortcode' ),
			'flexmior_withdrawal'           => array( 'withdrawal', 'shortcode' ),
			'flexmior_quick_order'          => array( 'quick_order', 'shortcode' ),
		);
	}

	/**
	 * Register every feature shortcode behind a loader.
	 *
	 * @return void
	 */
	private function register_shortcodes() {
		foreach ( $this->shortcode_map() as $tag => $target ) {
			add_shortcode(
				$tag,
				function ( $atts = array(), $content = null ) use ( $target ) {
					return $this->render_feature_shortcode( $target[0], $target[1], $atts, $content );
				}
			);
		}
	}

	/**
	 * Run a feature's shortcode, loading the feature only now.
	 *
	 * @param string $id      Feature id.
	 * @param string $method  Method on the feature class.
	 * @param array  $atts    Shortcode attributes.
	 * @param string $content Enclosed content.
	 * @return string
	 */
	private function render_feature_shortcode( $id, $method, $atts, $content ) {
		if ( ! get_option( 'flexmior_feature_' . $id . '_enabled', 0 ) ) {
			return '';
		}

		$feature = $this->feature_instance( $id );
		if ( ! $feature || ! method_exists( $feature, $method ) ) {
			return '';
		}

		return (string) $feature->$method( $atts, $content );
	}

	/**
	 * The live instance of a feature module, created on demand if the registry has
	 * not already built it for this request.
	 *
	 * @param string $id Feature id.
	 * @return Flexmior_Feature|null
	 */
	public function feature_instance( $id ) {
		if ( isset( $this->features[ $id ] ) ) {
			return $this->features[ $id ];
		}

		$class = $this->load_feature_class( $id );
		if ( '' === $class || ! class_exists( $class ) ) {
			return null;
		}

		$this->load_feature_deps( $id );
		$this->features[ $id ] = new $class( $this );

		return $this->features[ $id ];
	}

	/**
	 * Instantiate the feature modules that need to run this request. A disabled
	 * feature with no always-on part is not loaded at all.
	 *
	 * @return void
	 */
	private function register_features() {
		foreach ( $this->feature_map() as $id => $meta ) {
			$enabled = (bool) get_option( 'flexmior_feature_' . $id . '_enabled', 0 );
			if ( ! $enabled && ! $meta[2] ) {
				continue;
			}
			$class = $this->load_feature_class( $id );
			if ( '' === $class || ! class_exists( $class ) ) {
				continue;
			}
			$feature                = new $class( $this );
			$this->features[ $id ] = $feature;
			if ( 'minimum_order' === $id ) {
				// Kept reachable for the theme integrations, which call its public
				// data methods through the plugin (see the delegators below).
				$this->mo = $feature;
			} elseif ( 'product_links' === $id ) {
				$this->pl = $feature;
			}
			$feature->register_always();
			if ( $enabled ) {
				$this->load_feature_deps( $id );
				$feature->register_hooks();
			}
		}
	}

	// ── Minimum Order delegators ────────────────────────────────────────────────
	// The theme integrations call these on the plugin instance; each forwards to
	// the Minimum Order module, where the logic now lives.

	/**
	 * Whether Minimum Order is active.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return $this->mo ? $this->mo->is_enabled() : false;
	}

	/**
	 * Whether the cart meets the minimum.
	 *
	 * @return bool
	 */
	public function is_cart_valid() {
		return $this->mo ? $this->mo->is_cart_valid() : false;
	}

	/**
	 * The current cart total.
	 *
	 * @return float
	 */
	public function get_cart_total() {
		return $this->mo ? $this->mo->get_cart_total() : 0.0;
	}

	/**
	 * The configured minimum amount.
	 *
	 * @return float
	 */
	public function get_minimum_amount() {
		return $this->mo ? $this->mo->get_minimum_amount() : 0.0;
	}

	/**
	 * Whether to show the notice in the cart.
	 *
	 * @return bool
	 */
	public function should_display_in_cart() {
		return $this->mo ? $this->mo->should_display_in_cart() : false;
	}

	/**
	 * Whether to show the notice at checkout.
	 *
	 * @return bool
	 */
	public function should_display_in_checkout() {
		return $this->mo ? $this->mo->should_display_in_checkout() : false;
	}

	/**
	 * The configured notice text.
	 *
	 * @return string
	 */
	public function get_custom_message_text() {
		return $this->mo ? $this->mo->get_custom_message_text() : '';
	}

	/**
	 * The notice custom styles.
	 *
	 * @return array
	 */
	public function get_custom_styles() {
		return $this->mo ? $this->mo->get_custom_styles() : array();
	}

	/**
	 * Expand the notice placeholders.
	 *
	 * @param string $text             Message template.
	 * @param mixed  $minimum_amount   Minimum amount.
	 * @param mixed  $current_amount   Current cart amount.
	 * @param mixed  $remaining_amount Remaining amount.
	 * @return string
	 */
	public function process_message_shortcodes( $text, $minimum_amount, $current_amount, $remaining_amount ) {
		return $this->mo
			? $this->mo->process_message_shortcodes( $text, $minimum_amount, $current_amount, $remaining_amount )
			: (string) $text;
	}

	/**
	 * Build a direct checkout link for a product.
	 *
	 * Kept on the plugin facade because view-product-links.php calls it through
	 * flexmior()->generate_direct_checkout_link().
	 *
	 * @param int $product_id   Product id.
	 * @param int $variation_id Variation id, or 0 for a simple product.
	 * @return string
	 */
	public function generate_direct_checkout_link( $product_id, $variation_id = 0 ) {
		return $this->pl ? $this->pl->generate_direct_checkout_link( $product_id, $variation_id ) : '';
	}







	/**
	 * Зареждане на frontend стилове – само на WooCommerce страници (cart, checkout, shop, product)
	 */

	public function frontend_scripts() {
		if ( ! function_exists( 'is_cart' ) || ! function_exists( 'is_checkout' ) ) {
			return;
		}
		// frontend.css only styles two things: the Minimum Order notices (cart, checkout
		// and the shortcode) and the secondary-currency price (anywhere a price shows).
		// With both features off nothing on the page uses it, so skip it entirely.
		$minimum_order_on = (bool) get_option( 'flexmior_feature_minimum_order_enabled', 0 );
		$secondary_cur_on = (bool) get_option( 'flexmior_feature_bgn_eur_enabled', 0 );

		if ( ! $minimum_order_on && ! $secondary_cur_on ) {
			return;
		}

		// Secondary-currency prices also appear in the mini-cart widget and on the
		// order-received / My Account screens, so it is not limited to shop templates.
		$needs_styles = $secondary_cur_on
			|| ( $minimum_order_on && ( is_cart() || is_checkout() ) );

		// The notice shortcode can sit on any page.
		if ( ! $needs_styles && $minimum_order_on && is_singular() ) {
			$needs_styles = has_shortcode(
				(string) get_post_field( 'post_content', get_queried_object_id() ),
				'flexmior_minimum_order_notice'
			);
		}

		if ( ! $needs_styles ) {
			return;
		}

		wp_enqueue_style(
			'flexmior-frontend-styles',
			FLEXMIOR_PLUGIN_URL . 'assets/frontend.css',
			array(),
			FLEXMIOR_VERSION
		);
	}


	/**
	 * Зареждане на админ стилове и скриптове
	 */
	public function admin_scripts( $hook ) {
		$screen    = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$screen_id = $screen ? (string) $screen->id : '';

		// WordPress builds sub-page screen IDs from the sanitised menu *title*
		// (sanitize_title('ShopBoost') = 'shopboost'), not from the menu slug.
		// So submenu screen IDs look like 'shopboost_page_flexmior-*'.
		// We therefore check for both the parent slug ('flexible-minimum-order')
		// AND the common submenu-slug prefix ('flexmior') to catch every plugin page.
		// The $hook parameter is used as a second safety net.
		$is_plugin_page = false !== strpos( $screen_id, 'flexible-minimum-order' )
			|| false !== strpos( $screen_id, 'flexmior' )
			|| false !== strpos( $hook, 'flexible-minimum-order' )
			|| false !== strpos( $hook, 'flexmior' );

		// The product list page only needs the admin bundle when Product Links is enabled
		// (the "Copy Checkout Link" row action). Avoid loading 86 KB on every products
		// list page visit when the feature is off.
		$is_product_list = ( 'edit-product' === $screen_id )
			&& get_option( 'flexmior_feature_product_links_enabled', 0 );

		if ( ! $is_plugin_page && ! $is_product_list ) {
			return;
		}

		wp_enqueue_style( 'fmo-admin-style', FLEXMIOR_PLUGIN_URL . 'assets/admin.css', array(), FLEXMIOR_VERSION );

		// The Bulk Edit screen has its own toolbar/table styling; no other page uses it.
		if ( false !== strpos( $hook, 'flexible-minimum-order-bulk-edit' ) ) {
			wp_enqueue_style( 'fmo-bulk-edit-style', FLEXMIOR_PLUGIN_URL . 'assets/bulk-edit.css', array( 'fmo-admin-style' ), FLEXMIOR_VERSION );
		}

		// Only the Checkout Field Editor and Quick Order screens have drag-to-reorder
		// rows; the other plugin pages do not need jQuery UI sortable (and its three
		// jQuery UI dependencies) loaded at all.
		$admin_deps = array( 'jquery' );
		if ( false !== strpos( $hook, 'flexmior-checkout-field-editor' ) || false !== strpos( $hook, 'flexmior-quick-order' ) ) {
			wp_enqueue_script( 'jquery-ui-sortable' );
			$admin_deps[] = 'jquery-ui-sortable';
		}

		wp_enqueue_script( 'fmo-admin-script', FLEXMIOR_PLUGIN_URL . 'assets/admin.js', $admin_deps, FLEXMIOR_VERSION, true );

		// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
		$localize_data = array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'flexmior-ajax-nonce' ),
			'debug'   => ( defined( 'WP_DEBUG' ) && WP_DEBUG ),
			'strings' => array(
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'loading'             => __( 'Loading...', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'error'               => __( 'Error loading variations', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'copied'              => __( 'Copied!', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'copyFailed'          => __( 'Failed to copy link. Please copy manually.', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountPercent'     => __( 'Enter the discount percentage (e.g., 10 for 10% discount).', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountFixed'       => __( 'Enter the fixed discount amount (e.g., 5.00).', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountPrice'       => __( 'Enter the specific price for the product (e.g., 20.00).', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'selectProduct'       => __( '-- Select Product --', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'remove'              => __( 'Remove', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountTypePercent' => __( 'Percentage (%)', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountTypeFixed'   => __( 'Fixed Amount', 'flexible-minimum-order' ),
				// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
				'discountTypePrice'   => __( 'Set Price', 'flexible-minimum-order' ),
			),
		);

		// Auto Add Product page: inject full product list (limit 500 for performance).
		if ( false !== strpos( $hook, 'flexmior-auto-add-product' ) && class_exists( 'WooCommerce' ) ) {
			$products      = wc_get_products(
				array(
					'limit'   => 500,
					'status'  => 'publish',
					'orderby' => 'title',
					'order'   => 'ASC',
				)
			);
			$products_data = array();
			foreach ( $products as $product ) {
				$products_data[] = array(
					'id'   => $product->get_id(),
					'name' => $product->get_name(),
				);
			}
			$localize_data['allProducts'] = $products_data;
		}

		wp_localize_script( 'fmo-admin-script', 'flexmiorAdmin', $localize_data );

		// Order Progress extra script — only on that specific page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'flexmior-order-progress' === sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) {
			wp_enqueue_script( 'fmo-order-progress-script', FLEXMIOR_PLUGIN_URL . 'assets/order-progress.js', array( 'jquery' ), FLEXMIOR_VERSION, true );
		}
	}

	/**
	 * Добавя линк за настройки в списъка с плъгини
	 */
	public function add_settings_link( $links ) {
		// phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=flexible-minimum-order-settings' ) ) . '">' . esc_html__( 'Settings', 'flexible-minimum-order' ) . '</a>';
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Force the plugin's admin interface into the language picked on the General
	 * Functions page, by swapping the .mo file WordPress loads for our text domain.
	 * Only our own domain is touched, and only in the admin (the filter is registered
	 * inside the is_admin() branch), so the rest of WordPress and the customer-facing
	 * side keep the site locale.
	 *
	 * '' means follow the site language (leave the file untouched); 'en_US' forces the
	 * untranslated source strings (no .mo); any other locale loads our bundled .mo.
	 *
	 * @param string $mofile Path to the .mo file WordPress is about to load.
	 * @param string $domain The text domain being loaded.
	 * @return string
	 */
	public function filter_admin_mofile( $mofile, $domain ) {
		if ( 'flexible-minimum-order' !== $domain ) {
			return $mofile;
		}
		$choice = get_option( 'flexmior_admin_locale', '' );
		if ( '' === $choice ) {
			return $mofile;
		}
		if ( 'en_US' === $choice ) {
			return '';
		}
		$custom = FLEXMIOR_PLUGIN_DIR . 'languages/flexible-minimum-order-' . $choice . '.mo';
		return is_readable( $custom ) ? $custom : $mofile;
	}

}

/**
 * Функция за лесен достъп до главния клас
 */
function flexmior() {
	return FLEXMIOR_Plugin::get_instance();
}

/**
 * Функция за лесен достъп до минималната сума (за външни използвания)
 */
function flexmior_get_minimum_amount() {
	return flexmior()->get_minimum_amount();
}

// Инициализираме плъгина.
flexmior();

/**
 * Миграция на старите опции към новите
 */
function flexmior_upgrade_options() {
	$map = array(
		'wc_custom_min_order_amount'              => 'flexmior_min_order_amount',
		'wc_custom_min_order_enabled'             => 'flexmior_min_order_enabled',
		'wc_custom_min_order_categories_enabled'  => 'flexmior_min_order_categories_enabled',
		'wc_custom_min_order_categories_settings' => 'flexmior_min_order_categories_settings',
		'wc_custom_min_order_message_text'        => 'flexmior_min_order_message_text',
	);
	foreach ( $map as $old => $new ) {
		if ( get_option( $new, null ) === null ) {
			$v = get_option( $old, null );
			if ( $v !== null ) {
				update_option( $new, $v );
			}
		}
	}
}

/**
 * Функция за активиране на плъгина
 */
/**
 * Run schema work after an in-place update.
 *
 * register_activation_hook() does NOT fire when a plugin is updated through the
 * dashboard, WP-CLI or auto-updates — only on a manual activate. Without this, a site
 * that updates normally never gets new tables or new columns, and the code then reads
 * columns that are not there.
 *
 * @return void
 */
function flexmior_maybe_upgrade() {
	$installed = get_option( 'flexmior_db_version', '0' );

	if ( version_compare( $installed, FLEXMIOR_VERSION, '>=' ) ) {
		return;
	}

	flexmior_create_redirects_table();
	flexmior_create_checkout_fields_table();
	flexmior_create_size_charts_table();
	flexmior_migrate_size_charts_table();

	if ( ! class_exists( 'Flexmior_Quick_Order' ) && file_exists( FLEXMIOR_PLUGIN_DIR . 'includes/class-flexmior-quick-order.php' ) ) {
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/class-flexmior-quick-order.php';
	}
	if ( class_exists( 'Flexmior_Quick_Order' ) ) {
		Flexmior_Quick_Order::maybe_install_table();
	}

	flexmior_upgrade_options();

	update_option( 'flexmior_db_version', FLEXMIOR_VERSION );
}
add_action( 'plugins_loaded', 'flexmior_maybe_upgrade', 5 );

register_activation_hook( __FILE__, 'flexmior_activate' );
function flexmior_activate() {
	// Мигрираме старите опции.
	flexmior_upgrade_options();

	update_option( 'flexmior_db_version', FLEXMIOR_VERSION );

	// Set default values (only if the option has never been saved).
	if ( false === get_option( 'flexmior_min_order_amount', false ) ) {
		update_option( 'flexmior_min_order_amount', 25 );
	}

	// By default the plugin is DISABLED on first activation.
	if ( false === get_option( 'flexmior_min_order_enabled', false ) ) {
		update_option( 'flexmior_min_order_enabled', 0 );
	}

	// Създаваме таблица за редиректи.
	flexmior_create_redirects_table();

	// Създаваме таблица за checkout полета.
	flexmior_create_checkout_fields_table();

	// Създаваме/обновяваме таблица за size charts.
	flexmior_create_size_charts_table();
	flexmior_migrate_size_charts_table();

	// Quick Order table.
	if ( class_exists( 'Flexmior_Quick_Order' ) ) {
		Flexmior_Quick_Order::maybe_install_table();
	} else {
		// Plugin file order means class may not be loaded yet at activation. Require explicitly.
		$qo_file = FLEXMIOR_PLUGIN_DIR . 'includes/class-flexmior-quick-order.php';
		if ( file_exists( $qo_file ) ) {
			require_once $qo_file;
			Flexmior_Quick_Order::maybe_install_table();
		}
	}

	// Price Tracking tables.
	$pt_file = FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-price-tracking.php';
	if ( file_exists( $pt_file ) ) {
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/abstract-class-flexmior-feature.php';
		require_once $pt_file;
		if ( class_exists( 'Flexmior_Feature_Price_Tracking' ) ) {
			Flexmior_Feature_Price_Tracking::install_tables();
		}
	}

	// Withdrawal requests table.
	$wd_file = FLEXMIOR_PLUGIN_DIR . 'includes/features/class-feature-withdrawal.php';
	if ( file_exists( $wd_file ) ) {
		require_once FLEXMIOR_PLUGIN_DIR . 'includes/features/abstract-class-flexmior-feature.php';
		require_once $wd_file;
		if ( class_exists( 'Flexmior_Feature_Withdrawal' ) ) {
			Flexmior_Feature_Withdrawal::install_table();
		}
	}

	// Health & Load Guard tables.
	$perf_file = FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-store.php';
	if ( file_exists( $perf_file ) ) {
		require_once $perf_file;
		if ( class_exists( 'Flexmior_Perf_Store' ) ) {
			Flexmior_Perf_Store::install();
		}
	}
}

/**
 * Създава таблица за редиректи
 */
function flexmior_create_redirects_table() {
	global $wpdb;

	$table_name      = $wpdb->prefix . 'flexmior_redirects';
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        source_url varchar(255) NOT NULL,
        target_url varchar(255) NOT NULL,
        redirect_type varchar(10) NOT NULL DEFAULT '301',
        enabled tinyint(1) NOT NULL DEFAULT 1,
        hit_count bigint(20) UNSIGNED NOT NULL DEFAULT 0,
        last_hit datetime DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY source_url (source_url),
        KEY enabled (enabled),
        KEY redirect_type (redirect_type)
    ) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	// Проверяваме версията на таблицата.
	$db_version = get_option( 'flexmior_redirects_db_version', '0' );
	if ( version_compare( $db_version, '1.0', '<' ) ) {
		update_option( 'flexmior_redirects_db_version', '1.0' );
	}

	// The front end caches "no redirects table" for a day; clear that now the table exists.
	delete_transient( 'flexmior_redirect_map' );
}

/**
 * Създава таблица за size charts
 */
function flexmior_create_size_charts_table() {
	global $wpdb;

	$table_name      = esc_sql( $wpdb->prefix . 'flexmior_size_charts' );
	$charset_collate = $wpdb->get_charset_collate();

	$sql = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        title varchar(255) NOT NULL,
        content longtext,
        image_id bigint(20) UNSIGNED DEFAULT NULL,
        display_type varchar(20) NOT NULL DEFAULT 'tab',
        category_ids text DEFAULT NULL,
        product_ids text DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id)
    ) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );
}

/**
 * Мигрира съществуващата таблица за size charts (добавя нови колони)
 */
function flexmior_migrate_size_charts_table() {
	global $wpdb;

	$table_name = $wpdb->prefix . 'flexmior_size_charts';

	// Проверяваме дали таблицата съществува.
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_name ) ) !== $table_name ) {
		return;
	}

	// Check whether the new columns already exist and add them if missing.
	// Table name derived from $wpdb->prefix; schema migration is required here.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$columns = $wpdb->get_col( "DESCRIBE `{$table_name}`" );

	if ( ! in_array( 'category_ids', $columns, true ) ) {
		$wpdb->query( "ALTER TABLE `{$table_name}` ADD COLUMN category_ids text DEFAULT NULL" );
	}

	if ( ! in_array( 'product_ids', $columns, true ) ) {
		$wpdb->query( "ALTER TABLE `{$table_name}` ADD COLUMN product_ids text DEFAULT NULL" );
	}
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
}

/**
 * Създава таблица за checkout полета
 */
function flexmior_create_checkout_fields_table() {
	global $wpdb;

	$table_name      = $wpdb->prefix . 'flexmior_checkout_fields';
	$charset_collate = $wpdb->get_charset_collate();

	// Създаваме таблица за size charts.
	flexmior_create_size_charts_table();
	flexmior_migrate_size_charts_table();

	$table_name = $wpdb->prefix . 'flexmior_checkout_fields';
	$sql        = "CREATE TABLE IF NOT EXISTS $table_name (
        id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        field_key varchar(100) NOT NULL,
        field_type varchar(50) NOT NULL DEFAULT 'text',
        field_label varchar(255) NOT NULL,
        field_placeholder varchar(255) DEFAULT NULL,
        field_default_value text DEFAULT NULL,
        field_options text DEFAULT NULL,
        field_required tinyint(1) NOT NULL DEFAULT 0,
        field_enabled tinyint(1) NOT NULL DEFAULT 1,
        field_position varchar(50) NOT NULL DEFAULT 'billing',
        field_priority int(11) NOT NULL DEFAULT 100,
        field_validation varchar(255) DEFAULT NULL,
        field_conditional_logic text DEFAULT NULL,
        field_show_in_email tinyint(1) NOT NULL DEFAULT 1,
        field_show_in_order tinyint(1) NOT NULL DEFAULT 1,
        field_css_class varchar(255) DEFAULT NULL,
        field_wrapper_class varchar(255) DEFAULT NULL,
        field_description text DEFAULT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY  (id),
        UNIQUE KEY field_key (field_key),
        KEY field_position (field_position),
        KEY field_enabled (field_enabled),
        KEY field_priority (field_priority)
    ) $charset_collate;";

	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( $sql );

	// Проверяваме версията на таблицата.
	$db_version = get_option( 'flexmior_checkout_fields_db_version', '0' );
	if ( version_compare( $db_version, '1.0', '<' ) ) {
		update_option( 'flexmior_checkout_fields_db_version', '1.0' );
	}
}

/**
 * Функция за деактивиране на плъгина
 */
register_deactivation_hook( __FILE__, 'flexmior_deactivate' );
function flexmior_deactivate() {
	// Clear the Price Tracking daily cron so no orphaned event remains scheduled.
	wp_clear_scheduled_hook( 'flexmior_price_tracking_cron' );

	// Leave no scheduled work behind from the other features either.
	wp_clear_scheduled_hook( 'flexmior_perf_prune' );
	wp_clear_scheduled_hook( 'flexmior_photo_cleanup' );
	wp_clear_scheduled_hook( 'flexmior_email_sync' );
	wp_clear_scheduled_hook( 'flexmior_auto_scan_urls' );

	// Health & Load Guard: remove the recovery must-use plugin and release the
	// quarantine. Nothing of ours should keep running — or keep another plugin
	// invisibly held down — once the user has switched this plugin off. Anything
	// the guard disabled simply stays deactivated in the normal way, visible and
	// fixable on the Plugins screen.
	$flexmior_ks_file = FLEXMIOR_PLUGIN_DIR . 'includes/perf/class-flexmior-perf-killswitch.php';
	if ( file_exists( $flexmior_ks_file ) ) {
		require_once $flexmior_ks_file;
		if ( class_exists( 'Flexmior_Perf_Killswitch' ) ) {
			Flexmior_Perf_Killswitch::remove();
		}
	}
	delete_option( 'flexmior_perf_quarantine' );
}

