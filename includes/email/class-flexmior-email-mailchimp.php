<?php
/**
 * Mailchimp provider.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Mailchimp marketing API.
 */
class Flexmior_Email_Mailchimp extends Flexmior_Email_Provider {

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function id() {
		return 'mailchimp';
	}

	/**
	 * Provider label.
	 *
	 * @return string
	 */
	public function label() {
		return 'Mailchimp';
	}

	/**
	 * Mailchimp.
	 *
	 * @return string
	 */
	public function site_url() {
		return 'https://mailchimp.com/';
	}

	/**
	 * Credential fields.
	 *
	 * @return array
	 */
	public function fields() {
		return array(
			'api_key' => array(
				'label' => __( 'API key', 'flexible-minimum-order' ),
				'help'  => __( 'Mailchimp → Account → Extras → API keys. It ends with a data-centre suffix such as -us21.', 'flexible-minimum-order' ),
				'url'   => 'https://admin.mailchimp.com/account/api/',
			),
			'list_id' => array(
				'label' => __( 'Audience ID', 'flexible-minimum-order' ),
				'help'  => __( 'Audience → Settings → Audience name and defaults → Audience ID.', 'flexible-minimum-order' ),
				'url'   => 'https://admin.mailchimp.com/lists/',
			),
		);
	}

	/**
	 * Add or update a contact.
	 *
	 * @param string $email Email address.
	 * @param array  $args  Extra data.
	 * @return array
	 */
	public function subscribe( $email, $args = array() ) {
		$key = $this->setting( 'api_key' );
		$dc  = strpos( $key, '-' ) !== false ? substr( strrchr( $key, '-' ), 1 ) : '';
		if ( '' === $dc ) {
			return $this->fail( __( 'The Mailchimp API key is missing its data-centre suffix (for example -us21).', 'flexible-minimum-order' ) );
		}

		list( $first, $last ) = $this->split_name( $args );

		$url = sprintf(
			'https://%s.api.mailchimp.com/3.0/lists/%s/members/%s',
			rawurlencode( $dc ),
			rawurlencode( $this->setting( 'list_id' ) ),
			md5( strtolower( $email ) )
		);

		$body = array(
			'email_address' => $email,
			// PUT upserts, so an existing contact is updated instead of erroring;
			// status_if_new keeps an already-subscribed contact from being reset.
			'status_if_new' => ! empty( $args['double_optin'] ) ? 'pending' : 'subscribed',
		);
		if ( '' !== $first || '' !== $last ) {
			$body['merge_fields'] = array(
				'FNAME' => $first,
				'LNAME' => $last,
			);
		}

		$res = $this->request(
			$url,
			array( 'Authorization' => 'Basic ' . base64_encode( 'flexmior:' . $key ) ), // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- HTTP Basic auth requires base64.
			$body,
			'PUT'
		);

		if ( $res['ok'] ) {
			return $this->ok();
		}
		if ( 0 === $res['code'] ) {
			return $this->fail( $res['message'] );
		}

		$detail = isset( $res['data']['detail'] ) ? $res['data']['detail'] : '';
		/* translators: 1: HTTP status code, 2: message from the service */
		return $this->fail( sprintf( __( 'Mailchimp returned %1$d: %2$s', 'flexible-minimum-order' ), $res['code'], $detail ) );
	}
}
