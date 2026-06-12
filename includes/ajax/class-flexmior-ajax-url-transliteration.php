<?php
/**
 * AJAX handlers for the URL Transliteration feature.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * URL Transliteration AJAX handler.
 */
class Flexmior_Ajax_Url_Transliteration extends Flexmior_Ajax_Handler {

	/**
	 * Transliterator service.
	 *
	 * @var Flexmior_Url_Transliterator
	 */
	private $transliterator;

	/**
	 * Constructor.
	 *
	 * @param Flexmior_Url_Transliterator $transliterator The transliterator service.
	 */
	public function __construct( Flexmior_Url_Transliterator $transliterator ) {
		$this->transliterator = $transliterator;
	}

	/**
	 * Register AJAX hooks.
	 */
	public function register() {
		add_action( 'wp_ajax_flexmior_scan_urls', array( $this, 'ajax_scan_urls' ) );
		add_action( 'wp_ajax_flexmior_run_scan_now', array( $this, 'ajax_run_scan_now' ) );
		add_action( 'wp_ajax_flexmior_url_health_check', array( $this, 'ajax_health_check' ) );
		add_action( 'wp_ajax_flexmior_fix_menu_urls', array( $this, 'ajax_fix_menu_urls' ) );
	}

	/**
	 * Scan the site for Cyrillic URLs.
	 */
	public function ajax_scan_urls() {
		$this->verify_request( 'flexmior_scan_urls' );
		wp_send_json_success( $this->transliterator->scan_site_urls() );
	}

	/**
	 * Trigger an immediate scan + transliteration pass (manual button).
	 */
	public function ajax_run_scan_now() {
		$this->verify_request( 'flexmior_run_scan_now' );
		wp_send_json_success( $this->transliterator->run_scan_now() );
	}

	/**
	 * Full health check — posts/terms + menu items.
	 */
	public function ajax_health_check() {
		$this->verify_request( 'flexmior_url_health_check' );
		wp_send_json_success( $this->transliterator->health_check() );
	}

	/**
	 * Fix selected menu item custom-link URLs.
	 */
	public function ajax_fix_menu_urls() {
		$this->verify_request( 'flexmior_fix_menu_urls' );

		$ids = isset( $_POST['menu_item_ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['menu_item_ids'] ) ) : array();
		if ( empty( $ids ) ) {
			wp_send_json_error( array( 'message' => __( 'No menu items selected.', 'flexible-minimum-order' ) ) );
		}

		$count = $this->transliterator->fix_menu_item_urls( $ids );
		wp_send_json_success(
			array(
				'fixed'   => $count,
				'message' => sprintf(
					/* translators: %d: Number of menu items fixed. */
					__( 'Fixed %d menu item URLs.', 'flexible-minimum-order' ),
					$count
				),
			)
		);
	}
}
