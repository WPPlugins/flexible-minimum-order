<?php
/**
 * Klaviyo provider.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Klaviyo subscription API.
 */
class Flexmior_Email_Klaviyo extends Flexmior_Email_Provider {

	/**
	 * API revision this integration is written against.
	 */
	const REVISION = '2024-10-15';

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function id() {
		return 'klaviyo';
	}

	/**
	 * Provider label.
	 *
	 * @return string
	 */
	public function label() {
		return 'Klaviyo';
	}

	/**
	 * Klaviyo.
	 *
	 * @return string
	 */
	public function site_url() {
		return 'https://www.klaviyo.com/';
	}

	/**
	 * Credential fields.
	 *
	 * @return array
	 */
	public function fields() {
		return array(
			'api_key' => array(
				'label' => __( 'Private API key', 'flexible-minimum-order' ),
				'help'  => __( 'Klaviyo → Settings → API keys. Starts with pk_.', 'flexible-minimum-order' ),
				'url'   => 'https://www.klaviyo.com/settings/account/api-keys',
			),
			'list_id' => array(
				'label' => __( 'List ID', 'flexible-minimum-order' ),
				'help'  => __( 'Audience → Lists & Segments. The id is in the list URL.', 'flexible-minimum-order' ),
				'url'   => 'https://www.klaviyo.com/lists',
			),
		);
	}

	/**
	 * Subscribe a profile to the list.
	 *
	 * Uses the bulk subscription job endpoint: it upserts the profile, records
	 * marketing consent and adds it to the list in a single call.
	 *
	 * @param string $email Email address.
	 * @param array  $args  Extra data.
	 * @return array
	 */
	public function subscribe( $email, $args = array() ) {
		list( $first, $last ) = $this->split_name( $args );

		$profile = array(
			'type'       => 'profile',
			'attributes' => array(
				'email'         => $email,
				'subscriptions' => array(
					'email' => array(
						// Asserting SUBSCRIBED skips confirmation entirely; when the shop
						// asked for double opt-in, hand Klaviyo an unconfirmed profile so
						// its own confirmation flow runs.
						'marketing' => array( 'consent' => empty( $args['double_optin'] ) ? 'SUBSCRIBED' : 'UNSUBSCRIBED' ),
					),
				),
			),
		);
		if ( '' !== $first ) {
			$profile['attributes']['first_name'] = $first;
		}
		if ( '' !== $last ) {
			$profile['attributes']['last_name'] = $last;
		}

		$body = array(
			'data' => array(
				'type'          => 'profile-subscription-bulk-create-job',
				'attributes'    => array(
					'profiles' => array( 'data' => array( $profile ) ),
				),
				'relationships' => array(
					'list' => array(
						'data' => array(
							'type' => 'list',
							'id'   => $this->setting( 'list_id' ),
						),
					),
				),
			),
		);

		$res = $this->request(
			'https://a.klaviyo.com/api/profile-subscription-bulk-create-jobs/',
			array(
				'Authorization' => 'Klaviyo-API-Key ' . $this->setting( 'api_key' ),
				'revision'      => self::REVISION,
			),
			$body
		);

		if ( $res['ok'] ) {
			return $this->ok();
		}
		if ( 0 === $res['code'] ) {
			return $this->fail( $res['message'] );
		}

		$msg = isset( $res['data']['errors'][0]['detail'] ) ? $res['data']['errors'][0]['detail'] : '';
		/* translators: 1: HTTP status code, 2: message from the service */
		return $this->fail( sprintf( __( 'Klaviyo returned %1$d: %2$s', 'flexible-minimum-order' ), $res['code'], $msg ) );
	}
}
