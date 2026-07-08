<?php
/**
 * Base class for ShopBoost feature modules.
 *
 * Each feature (Minimum Order, BGN↔EUR, Auto-Add, …) lives in its own class that
 * extends this base and owns its front-end/admin hooks. The main plugin only asks
 * the registry which features exist, checks is_enabled(), and calls register_hooks().
 *
 * A disabled feature registers zero hooks — the same "truly inert when off" guarantee
 * the plugin had before, now expressed one class per feature instead of one giant
 * init_hooks() method.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract feature module.
 */
abstract class Flexmior_Feature {

	/**
	 * Main plugin instance, for access to shared helpers
	 * (get_cart_total(), is_cart_valid(), process_message_shortcodes(), …).
	 *
	 * @var FLEXMIOR_Plugin
	 */
	protected $plugin;

	/**
	 * Constructor.
	 *
	 * @param FLEXMIOR_Plugin $plugin Main plugin instance.
	 */
	public function __construct( $plugin = null ) {
		$this->plugin = $plugin;
	}

	/**
	 * Feature id — the middle part of the master option name
	 * flexmior_feature_{id}_enabled.
	 *
	 * Example: 'bgn_eur' → option 'flexmior_feature_bgn_eur_enabled'.
	 *
	 * @return string
	 */
	abstract public function id();

	/**
	 * Register the feature's WordPress/WooCommerce hooks.
	 *
	 * Only called by the registry when is_enabled() is true. Any inner sub-toggles
	 * (e.g. Minimum Order's own "Enable" checkbox) are checked inside this method.
	 *
	 * @return void
	 */
	abstract public function register_hooks();

	/**
	 * Register hooks that must run REGARDLESS of the feature toggle.
	 *
	 * Used for shortcodes: a shortcode is kept always-registered so that content
	 * containing it does not break when the feature is toggled off — it simply
	 * renders nothing / its default. Most features leave this empty.
	 *
	 * @return void
	 */
	public function register_always() {}

	/**
	 * Name of the master feature toggle option.
	 *
	 * @return string
	 */
	public function feature_option() {
		return 'flexmior_feature_' . $this->id() . '_enabled';
	}

	/**
	 * Whether the feature's master toggle is on. Features default to OFF so a fresh
	 * install registers nothing until the admin explicitly enables it.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return (bool) get_option( $this->feature_option(), 0 );
	}
}
