<?php
/**
 * Quick Order feature module.
 *
 * A thin registration layer over Flexmior_Quick_Order, which holds the form, the
 * shortcode body, the submissions table and the notification mail. Keeping the
 * implementation in its own class means every Flexmior_Quick_Order:: reference
 * elsewhere (the AJAX handler, the settings view, the activation routine) is
 * unaffected, while the feature now registers through the same registry as the
 * other modules instead of being wired by hand in the bootstrap.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Quick Order feature module.
 */
class Flexmior_Feature_Quick_Order extends Flexmior_Feature {

	/**
	 * Feature id.
	 *
	 * @return string
	 */
	public function id() {
		return 'quick_order';
	}

	/**
	 * The shortcode stays registered whether or not the feature is on, so a page
	 * containing it does not print the raw tag once the feature is switched off.
	 *
	 * Only this small class is loaded for that; the implementation is pulled in on
	 * demand, either here when the shortcode actually runs or in register_hooks().
	 *
	 * @return void
	 */
	public function register_always() {
		add_shortcode( 'flexmior_quick_order', array( $this, 'shortcode' ) );
	}

	/**
	 * Register the form, its assets and the submit endpoint.
	 *
	 * @return void
	 */
	public function register_hooks() {
		$this->load_implementation();

		// The public (nopriv) submit endpoint and the admin list screens.
		( new Flexmior_Ajax_Quick_Order() )->register();

		( new Flexmior_Quick_Order() )->register();
	}

	/**
	 * Render the shortcode, or nothing while the feature is off.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		if ( ! $this->is_enabled() ) {
			return '';
		}

		$this->load_implementation();

		$quick_order = new Flexmior_Quick_Order();

		return $quick_order->shortcode( $atts );
	}

	/**
	 * Pull in the implementation and its AJAX handler. Safe to call repeatedly.
	 *
	 * @return void
	 */
	private function load_implementation() {
		if ( ! class_exists( 'Flexmior_Quick_Order' ) ) {
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/class-flexmior-quick-order.php';
		}
		if ( ! class_exists( 'Flexmior_Ajax_Quick_Order' ) ) {
			require_once FLEXMIOR_PLUGIN_DIR . 'includes/ajax/class-flexmior-ajax-quick-order.php';
		}
	}
}
