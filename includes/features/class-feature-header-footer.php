<?php
/**
 * Header & Footer Scripts feature module.
 *
 * Prints admin-supplied code in <head>, right after <body> and before </body>,
 * which is what analytics and advertising snippets (Google Analytics, Google
 * Tag Manager, the Meta pixel, Clarity, Hotjar …) ask for. The code is stored
 * and printed verbatim on purpose: a tracking snippet is a <script> block, so
 * running it through wp_kses would strip exactly the part that matters. What
 * guards it instead is who may write it — see the capability check in the
 * settings view.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Header & Footer Scripts feature module.
 */
class Flexmior_Feature_Header_Footer extends Flexmior_Feature {

	/**
	 * Feature id.
	 *
	 * @return string
	 */
	public function id() {
		return 'header_footer';
	}

	/**
	 * Hook the three output slots.
	 *
	 * Priorities are chosen for what usually goes in each slot: head code runs
	 * early because tracking snippets want to fire before the page renders, and
	 * footer code runs late so it can rely on the scripts the page enqueued.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_head', array( $this, 'print_head' ), 1 );
		add_action( 'wp_body_open', array( $this, 'print_body' ), 1 );
		add_action( 'wp_footer', array( $this, 'print_footer' ), 99 );
	}

	/**
	 * Print the <head> code.
	 *
	 * @return void
	 */
	public function print_head() {
		$this->output( 'flexmior_hf_head' );
	}

	/**
	 * Print the code that belongs right after the opening <body> tag.
	 *
	 * @return void
	 */
	public function print_body() {
		$this->output( 'flexmior_hf_body' );
	}

	/**
	 * Print the code that belongs before </body>.
	 *
	 * @return void
	 */
	public function print_footer() {
		$this->output( 'flexmior_hf_footer' );
		$this->note_body_support();
	}

	/**
	 * Record whether the theme ever fired wp_body_open on this page.
	 *
	 * Without it the body snippet is dropped with nothing to see — the worst kind
	 * of failure for half a Tag Manager container. By the time the footer runs the
	 * answer is known, so it is stored for the settings screen to warn about. The
	 * write only happens when the answer changes, so a normal page view writes
	 * nothing.
	 *
	 * @return void
	 */
	protected function note_body_support() {
		if ( ! $this->should_output() ) {
			return;
		}
		if ( '' === trim( (string) get_option( 'flexmior_hf_body', '' ) ) ) {
			return;
		}
		$supported = did_action( 'wp_body_open' ) ? 1 : 0;
		if ( (int) get_option( 'flexmior_hf_body_ok', 1 ) !== $supported ) {
			update_option( 'flexmior_hf_body_ok', $supported );
		}
	}

	/**
	 * Print one stored snippet, unless this request should not carry it.
	 *
	 * @param string $option Option holding the snippet.
	 * @return void
	 */
	protected function output( $option ) {
		if ( ! $this->should_output() ) {
			return;
		}

		$code = (string) get_option( $option, '' );
		if ( '' === trim( $code ) ) {
			return;
		}

		/**
		 * Filter one Header & Footer snippet before it is printed.
		 *
		 * @param string $code   The stored code.
		 * @param string $option The option it came from.
		 */
		$code = (string) apply_filters( 'flexmior_header_footer_code', $code, $option );

		echo "\n" . $code . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Verbatim by design: this is admin-authored markup (tracking snippets are <script> blocks), writable only by users with unfiltered_html.
	}

	/**
	 * Whether the snippets belong on this request.
	 *
	 * Feeds and the customizer preview are left alone — a tracking pixel has no
	 * business in an RSS item, and a snippet that rewrites the page breaks the
	 * customizer. Administrators can be excluded so their own visits do not land
	 * in the store's analytics.
	 *
	 * @return bool
	 */
	protected function should_output() {
		if ( is_admin() || is_feed() ) {
			return false;
		}
		if ( function_exists( 'is_customize_preview' ) && is_customize_preview() ) {
			return false;
		}
		if ( get_option( 'flexmior_hf_hide_admins', 0 ) && current_user_can( 'manage_options' ) ) {
			return false;
		}
		return true;
	}
}
