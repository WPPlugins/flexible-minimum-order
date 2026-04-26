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
	}

	/**
	 * Scan the site for Cyrillic URLs.
	 */
	public function ajax_scan_urls() {
		$this->verify_request( 'flexmior_scan_urls' );
		wp_send_json_success( $this->transliterator->scan_site_urls() );
	}

	/**
	 * Trigger an immediate scan + transliteration pass.
	 */
	public function ajax_run_scan_now() {
		$this->verify_request( 'flexmior_run_scan_now' );
		wp_send_json_success( $this->transliterator->auto_scan_and_transliterate() );
	}
}
