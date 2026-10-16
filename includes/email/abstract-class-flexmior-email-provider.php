<?php
/**
 * Base class for email marketing providers.
 *
 * A provider turns a captured email into a contact in an external list. Every
 * implementation returns the same shaped result so the caller never has to know
 * which service it is talking to.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Abstract email marketing provider.
 */
abstract class Flexmior_Email_Provider {

	/**
	 * How long to wait on the remote API before giving up.
	 */
	const TIMEOUT = 10;

	/**
	 * Machine id, used in option names.
	 *
	 * @return string
	 */
	abstract public function id();

	/**
	 * Human name shown in the admin.
	 *
	 * @return string
	 */
	abstract public function label();

	/**
	 * Credential fields this provider needs: key => array( label, help, url ).
	 *
	 * `url` is optional and points at the exact screen in the service where the
	 * credential is found, so the merchant does not have to hunt for it.
	 *
	 * @return array<string,array{label:string,help:string,url?:string}>
	 */
	abstract public function fields();

	/**
	 * The service's own site, for merchants who do not have an account yet.
	 *
	 * Not abstract: a provider added from outside the plugin stays valid without
	 * one, and the admin simply shows no link.
	 *
	 * @return string
	 */
	public function site_url() {
		return '';
	}

	/**
	 * Send a contact to the provider.
	 *
	 * @param string $email Email address.
	 * @param array  $args  name, last_name, source, double_optin.
	 * @return array{ok:bool,message:string}
	 */
	abstract public function subscribe( $email, $args = array() );

	/**
	 * Option name holding a credential.
	 *
	 * @param string $key Field key.
	 * @return string
	 */
	public function option_name( $key ) {
		return 'flexmior_email_' . $this->id() . '_' . $key;
	}

	/**
	 * Stored credential value.
	 *
	 * @param string $key Field key.
	 * @return string
	 */
	public function setting( $key ) {
		return trim( (string) get_option( $this->option_name( $key ), '' ) );
	}

	/**
	 * Whether every credential is present.
	 *
	 * @return bool
	 */
	public function is_configured() {
		foreach ( array_keys( $this->fields() ) as $key ) {
			if ( '' === $this->setting( $key ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Whether the admin switched this provider on.
	 *
	 * @return bool
	 */
	public function is_active() {
		return (bool) get_option( 'flexmior_email_' . $this->id() . '_enabled', 0 ) && $this->is_configured();
	}

	/**
	 * Split a full name into first and last parts.
	 *
	 * @param array $args Subscribe args.
	 * @return array{0:string,1:string}
	 */
	protected function split_name( $args ) {
		$name = isset( $args['name'] ) ? trim( (string) $args['name'] ) : '';
		if ( '' === $name ) {
			return array( '', '' );
		}
		$parts = preg_split( '/\s+/', $name, 2 );
		return array( $parts[0], isset( $parts[1] ) ? $parts[1] : '' );
	}

	/**
	 * Perform a JSON request and normalise the outcome.
	 *
	 * @param string $url     Endpoint.
	 * @param array  $headers Request headers.
	 * @param array  $body    Payload.
	 * @param string $method  HTTP method.
	 * @return array{ok:bool,code:int,data:array,message:string}
	 */
	protected function request( $url, $headers, $body, $method = 'POST' ) {
		$response = wp_remote_request(
			$url,
			array(
				'method'  => $method,
				'timeout' => self::TIMEOUT,
				'headers' => array_merge(
					array(
						'Content-Type' => 'application/json',
						'Accept'       => 'application/json',
					),
					$headers
				),
				'body'    => wp_json_encode( $body ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return array(
				'ok'      => false,
				'code'    => 0,
				'data'    => array(),
				'message' => $response->get_error_message(),
			);
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		$data = is_array( $data ) ? $data : array();

		return array(
			'ok'      => ( $code >= 200 && $code < 300 ),
			'code'    => $code,
			'data'    => $data,
			'message' => '',
		);
	}

	/**
	 * Shorthand success result.
	 *
	 * @param string $message Optional note.
	 * @return array{ok:bool,message:string}
	 */
	protected function ok( $message = '' ) {
		return array(
			'ok'      => true,
			'message' => $message,
		);
	}

	/**
	 * Shorthand failure result.
	 *
	 * @param string $message Reason.
	 * @return array{ok:bool,message:string}
	 */
	protected function fail( $message ) {
		return array(
			'ok'      => false,
			'message' => $message,
		);
	}
}
