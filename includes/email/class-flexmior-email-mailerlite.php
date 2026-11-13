<?php
/**
 * MailerLite provider.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * MailerLite subscribers API.
 */
class Flexmior_Email_Mailerlite extends Flexmior_Email_Provider {

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function id() {
		return 'mailerlite';
	}

	/**
	 * Provider label.
	 *
	 * @return string
	 */
	public function label() {
		return 'MailerLite';
	}

	/**
	 * MailerLite.
	 *
	 * @return string
	 */
	public function site_url() {
		return 'https://www.mailerlite.com/';
	}

	/**
	 * Credential fields.
	 *
	 * @return array
	 */
	public function fields() {
		return array(
			'api_key'  => array(
				'label' => __( 'API key', 'flexible-minimum-order' ),
				'help'  => __( 'MailerLite → Integrations → MailerLite API.', 'flexible-minimum-order' ),
				'url'   => 'https://dashboard.mailerlite.com/integrations/api',
			),
			'group_id' => array(
				'label' => __( 'Group ID', 'flexible-minimum-order' ),
				'help'  => __( 'Subscribers → Groups. The id appears in the group URL.', 'flexible-minimum-order' ),
				'url'   => 'https://dashboard.mailerlite.com/groups',
			),
		);
	}

	/**
	 * Create or update a subscriber.
	 *
	 * @param string $email Email address.
	 * @param array  $args  Extra data.
	 * @return array
	 */
	public function subscribe( $email, $args = array() ) {
		$name = isset( $args['name'] ) ? trim( (string) $args['name'] ) : '';

		$body = array(
			'email'  => $email,
			'groups' => array( $this->setting( 'group_id' ) ),
		);
		if ( '' !== $name ) {
			$body['fields'] = array( 'name' => $name );
		}

		// Honour the "Double opt-in" setting: MailerLite leaves an unconfirmed
		// subscriber pending and sends its own confirmation. This used to be ignored,
		// so every address was created as fully subscribed.
		if ( ! empty( $args['double_optin'] ) ) {
			$body['status'] = 'unconfirmed';
		}

		$res = $this->request(
			'https://connect.mailerlite.com/api/subscribers',
			array( 'Authorization' => 'Bearer ' . $this->setting( 'api_key' ) ),
			$body
		);

		if ( $res['ok'] ) {
			return $this->ok();
		}
		if ( 0 === $res['code'] ) {
			return $this->fail( $res['message'] );
		}

		$msg = isset( $res['data']['message'] ) ? $res['data']['message'] : '';
		/* translators: 1: HTTP status code, 2: message from the service */
		return $this->fail( sprintf( __( 'MailerLite returned %1$d: %2$s', 'flexible-minimum-order' ), $res['code'], $msg ) );
	}
}
