<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; } // Exit if accessed directly

/**
 * Мениджър за интеграции с различни теми
 */
class Flexmior_Integration_Manager {

	private $plugin;
	private $integrations             = array();
	private static $warning_displayed = false;

	public function __construct( $plugin ) {
		$this->plugin = $plugin;
		$this->load_integrations();
	}

	/**
	 * Зарежда подходящите интеграции
	 */
	private function load_integrations() {
		// Проверяваме дали WooCommerce е активен.
		if ( ! function_exists( 'WC' ) || ! WC() ) {
			return;
		}

		/**
		 * Зареждаме основната интеграция според темата,
		 * но винаги зареждаме и Gutenberg Blocks интеграцията.
		 *
		 * Причина:
		 * - Темата може да е Divi, Woodmart или друга, но магазинът да използва
		 *   WooCommerce Blocks за cart/checkout.
		 * - Blocks интеграцията има собствени проверки (is_blocks_checkout())
		 *   и ще се активира само когато наистина има блокове.
		 */
		if ( $this->is_woodmart_theme() ) {
			$this->load_integration( 'woodmart', 'Flexmior_Woodmart_Integration' );
		} elseif ( $this->is_divi_theme() ) {
			$this->load_integration( 'divi', 'Flexmior_Divi_Integration' );
		} else {
			$this->load_integration( 'default', 'Flexmior_Default_Integration' );
		}

		// Винаги се опитваме да заредим Blocks интеграцията.
		// Тя сама ще прецени дали да се активира на съответната страница.
		$this->load_integration( 'blocks', 'Flexmior_Blocks_Integration' );
	}

	/**
	 * Проверява дали е Woodmart тема
	 */
	private function is_woodmart_theme() {
		// Woodmart дефинира тези константи.
		if ( defined( 'WOODMART_THEME_DIR' ) ) {
			return true;
		}

		// Проверка за Woodmart функции.
		if ( function_exists( 'woodmart_get_opt' ) ) {
			return true;
		}

		// Проверка на името на темата.
		$template = strtolower( get_template() );
		return strpos( $template, 'woodmart' ) !== false;
	}

	/**
	 * Проверява дали е Divi тема
	 */
	private function is_divi_theme() {
		return function_exists( 'et_divi_fonts_url' ) ||
				( defined( 'ET_DIVI_VERSION' ) && ET_DIVI_VERSION ) ||
				get_template() === 'Divi';
	}

	/**
	 * Проверява дали е Gutenberg блокове checkout
	 */
	private function is_blocks_checkout() {
		return has_block( 'woocommerce/checkout' ) ||
				has_block( 'woocommerce/cart' ) ||
				( function_exists( 'is_wc_blocks_checkout' ) && is_wc_blocks_checkout() ) ||
				( function_exists( 'is_wc_blocks_cart' ) && is_wc_blocks_cart() );
	}

	/**
	 * Зарежда конкретна интеграция
	 */
	private function load_integration( $type, $class_name ) {
		$file_path = FLEXMIOR_PLUGIN_DIR . "integrations/{$type}/class-{$type}-integration.php";

		if ( file_exists( $file_path ) ) {
			require_once $file_path;

			if ( class_exists( $class_name ) ) {
				$this->integrations[ $type ] = new $class_name( $this->plugin );
			}
		}
	}

	/**
	 * Връща активните интеграции
	 */
	public function get_active_integrations() {
		return $this->integrations;
	}

	/**
	 * Проверява дали има активна интеграция
	 */
	public function has_active_integration( $type ) {
		return isset( $this->integrations[ $type ] );
	}

	/**
	 * Inline styles that pin the checkout warning so a theme cannot bury it.
	 *
	 * Shared by the theme integrations, which each carried a byte-identical copy of
	 * this literal. frontend.css relaxes the pinning below 600px, where a fixed banner
	 * would otherwise cover the top of the checkout with no way to dismiss it.
	 *
	 * @param string $base Styles configured by the admin, prepended when present.
	 * @return string
	 */
	public static function pinned_warning_styles( $base = '' ) {
		$pinned = 'display: block !important; position: fixed !important; top: 20px !important; left: 50% !important; transform: translateX(-50%) !important; z-index: 99999 !important; max-width: 90% !important; box-shadow: 0 4px 12px rgba(0,0,0,0.15) !important;';

		return '' !== $base ? esc_attr( $base ) . ' ' . $pinned : $pinned;
	}

	/**
	 * Проверява дали съобщението вече е показано
	 */
	public static function has_warning_displayed() {
		return self::$warning_displayed;
	}

	/**
	 * Маркира че съобщението е показано
	 */
	public static function mark_warning_displayed() {
		self::$warning_displayed = true;
	}
}
