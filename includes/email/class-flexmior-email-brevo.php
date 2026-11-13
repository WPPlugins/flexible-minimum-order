<?php
/**
 * Brevo (formerly Sendinblue) provider.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Brevo contacts API.
 */
class Flexmior_Email_Brevo extends Flexmior_Email_Provider {

	/**
	 * Provider id.
	 *
	 * @return string
	 */
	public function id() {
		return 'brevo';
	}

	/**
	 * Provider label.
	 *
	 * @return string
	 */
	public function label() {
		return 'Brevo (Sendinblue)';
	}

	/**
	 * Brevo.
	 *
	 * @return string
	 */
	public function site_url() {
		return 'https://www.brevo.com/';
	}

	/**
	 * Credential fields.
	 *
	 * @return array
	 */
	public function fields() {
		return array(
			'api_key' => array(
				'label' => __( 'API key (v3)', 'flexible-minimum-order' ),
				'help'  => __( 'Brevo → SMTP & API → API keys.', 'flexible-minimum-order' ),
				'url'   => 'https://app.brevo.com/settings/keys/api',
			),
			'list_id' => array(
				'label' => __( 'List ID', 'flexible-minimum-order' ),
				'help'  => __( 'Contacts → Lists. Use the numeric id shown for the list.', 'flexible-minimum-order' ),
				'url'   => 'https://app.brevo.com/contact/list-listing',
			),
		);
	}

	/**
	 * Create or update a contact.
	 *
	 * @param string $email Email address.
	 * @param array  $args  Extra data.
	 * @return array
	 */
	public function subscribe( $email, $args = array() ) {
		list( $first, $last ) = $this->split_name( $args );

		$body = array(
			'email'         => $email,
			'listIds'       => array( (int) $this->setting( 'list_id' ) ),
			'updateEnabled' => true,
		);
		if ( '' !== $first || '' !== $last ) {
			$body['attributes'] = array(
				'FIRSTNAME' => $first,
				'LASTNAME'  => $last,
			);
		}

		// Honour the "Double opt-in" setting: Brevo confirms the address itself when the
		// contact is created through its DOI endpoint. Without this the setting was
		// silently ignored and every address went in as already subscribed.
		$endpoint = 'https://api.brevo.com/v3/contacts';

		if ( ! empty( $args['double_optin'] ) ) {
			$template_id   = (int) $this->setting( 'doi_template_id' );
			$redirect      = (string) $this->setting( 'doi_redirect_url' );
			if ( $template_id > 0 && '' !== $redirect ) {
				$endpoint                  = 'https://api.brevo.com/v3/contacts/doubleOptinConfirmation';
				$body['includeListIds']    = $body['listIds'];
				$body['templateId']        = $template_id;
				$body['redirectionUrl']    = $redirect;
				unset( $body['listIds'] );
			}
		}

		$res = $this->request(
			$endpoint,
			array( 'api-key' => $this->setting( 'api_key' ) ),
			$body
		);

		if ( $res['ok'] ) {
			return $this->ok();
		}
		if ( 0 === $res['code'] ) {
			return $this->fail( $res['message'] );
		}
		// An existing contact is not an error — updateEnabled already merged it.
		if ( isset( $res['data']['code'] ) && 'duplicate_parameter' === $res['data']['code'] ) {
			return $this->ok();
		}

		$msg = isset( $res['data']['message'] ) ? $res['data']['message'] : '';
		/* translators: 1: HTTP status code, 2: message from the service */
		return $this->fail( sprintf( __( 'Brevo returned %1$d: %2$s', 'flexible-minimum-order' ), $res['code'], $msg ) );
	}
}
