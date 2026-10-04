<?php
/**
 * Email Capture feature.
 *
 * Collects email addresses from across the plugin and pushes them to an email
 * marketing service (Mailchimp, Brevo, MailerLite, Klaviyo).
 *
 * Every address is stored locally first and synced afterwards on a scheduled
 * event. Two reasons: a slow or failing provider must never delay — let alone
 * break — the customer action that produced the address, and an outage must not
 * lose the address, because it can be retried from the local row.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email Capture feature module.
 */
class Flexmior_Feature_Email_Capture extends Flexmior_Feature {

	/**
	 * Cron hook that pushes pending addresses to the providers.
	 */
	const CRON_HOOK = 'flexmior_email_sync';

	/**
	 * How many times a failing address is retried before it is left alone.
	 */
	const MAX_ATTEMPTS = 5;

	/**
	 * Guard so assets print once.
	 *
	 * @var bool
	 */
	private static $assets_done = false;

	/**
	 * Feature id → option flexmior_feature_email_capture_enabled.
	 *
	 * @return string
	 */
	public function id() {
		return 'email_capture';
	}

	/**
	 * The signup shortcode stays registered regardless of the toggle.
	 *
	 * @return void
	 */
	public function register_always() {
		add_shortcode( 'flexmior_subscribe', array( $this, 'shortcode' ) );
	}

	/**
	 * Register the endpoint and the sync worker.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_ajax_flexmior_subscribe', array( $this, 'ajax_subscribe' ) );
		add_action( 'wp_ajax_nopriv_flexmior_subscribe', array( $this, 'ajax_subscribe' ) );

		add_action( self::CRON_HOOK, array( $this, 'process_queue' ) );
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 300, 'hourly', self::CRON_HOOK );
		}
	}

	// ── Providers ─────────────────────────────────────────────────────────────

	/**
	 * All known providers.
	 *
	 * @return Flexmior_Email_Provider[]
	 */
	public static function providers() {
		static $cache = null;
		if ( null !== $cache ) {
			return $cache;
		}
		$cache = array();
		foreach ( array( 'Flexmior_Email_Mailchimp', 'Flexmior_Email_Brevo', 'Flexmior_Email_Mailerlite', 'Flexmior_Email_Klaviyo' ) as $class ) {
			if ( class_exists( $class ) ) {
				$p                 = new $class();
				$cache[ $p->id() ] = $p;
			}
		}
		return $cache;
	}

	/**
	 * Providers the admin switched on and filled in.
	 *
	 * @return Flexmior_Email_Provider[]
	 */
	public static function active_providers() {
		return array_filter(
			self::providers(),
			function ( $p ) {
				return $p->is_active();
			}
		);
	}

	// ── Storage ───────────────────────────────────────────────────────────────

	/**
	 * Subscribers table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'flexmior_subscribers';
	}

	/**
	 * Create the subscribers table.
	 *
	 * @return void
	 */
	public static function install_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE $table (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				email varchar(190) NOT NULL,
				name varchar(190) NOT NULL DEFAULT '',
				source varchar(40) NOT NULL DEFAULT '',
				consent tinyint(1) NOT NULL DEFAULT 0,
				consent_text text DEFAULT NULL,
				status varchar(20) NOT NULL DEFAULT 'pending',
				attempts smallint(5) UNSIGNED NOT NULL DEFAULT 0,
				last_error text DEFAULT NULL,
				synced_to varchar(190) NOT NULL DEFAULT '',
				created_at datetime NOT NULL,
				synced_at datetime DEFAULT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY email (email),
				KEY status (status)
			) $charset;"
		);
	}

	// ── Capture ───────────────────────────────────────────────────────────────

	/**
	 * Capture an address from anywhere in the plugin.
	 *
	 * A thin static wrapper so other features do not need to know whether the
	 * feature is on or how it is wired — they just offer the address.
	 *
	 * @param string $email Email address.
	 * @param array  $args  name, source, consent.
	 * @return void
	 */
	public static function collect( $email, $args = array() ) {
		if ( ! get_option( 'flexmior_feature_email_capture_enabled', 0 ) ) {
			return;
		}
		$source = isset( $args['source'] ) ? $args['source'] : '';
		// Each capture point has its own opt-in, so turning the feature on does not
		// silently start harvesting addresses people gave for another purpose.
		if ( $source && ! get_option( 'flexmior_email_source_' . sanitize_key( $source ), 0 ) ) {
			return;
		}
		( new self() )->capture( $email, $args );
	}

	/**
	 * Record an address and queue it for delivery.
	 *
	 * Safe to call from anywhere in the plugin; it never throws and never blocks
	 * on the network.
	 *
	 * @param string $email Email address.
	 * @param array  $args  name, source, consent, consent_text.
	 * @return bool Whether the address was stored.
	 */
	public function capture( $email, $args = array() ) {
		global $wpdb;

		$email = sanitize_email( $email );
		if ( ! is_email( $email ) || ! $this->is_enabled() ) {
			return false;
		}

		$table = self::table();
		$now   = current_time( 'mysql', true );

		$row = array(
			'email'        => $email,
			'name'         => isset( $args['name'] ) ? sanitize_text_field( $args['name'] ) : '',
			'source'       => isset( $args['source'] ) ? sanitize_key( $args['source'] ) : '',
			'consent'      => ! empty( $args['consent'] ) ? 1 : 0,
			'consent_text' => isset( $args['consent_text'] ) ? sanitize_text_field( $args['consent_text'] ) : '',
			'status'       => 'pending',
			'created_at'   => $now,
		);

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT id, status FROM `$table` WHERE email = %s", $email ) );
		if ( $existing ) {
			// Known address: refresh the details but do not re-queue one already sent.
			$update = array(
				'name'   => $row['name'],
				'source' => $row['source'],
			);
			if ( 'synced' !== $existing->status ) {
				// Re-queue and give the retry budget back — a fresh capture of an
				// address that had exhausted its attempts should try again, not stay
				// silently stuck at the attempt ceiling.
				$update['status']   = 'pending';
				$update['attempts'] = 0;
			}
			$wpdb->update( $table, $update, array( 'id' => $existing->id ) );
		} else {
			$wpdb->insert( $table, $row );
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$this->schedule_sync();
		return true;
	}

	/**
	 * Ask for a prompt delivery run without blocking the current request.
	 *
	 * @return void
	 */
	private function schedule_sync() {
		if ( ! self::active_providers() ) {
			return;
		}
		// A single event 30s out: near-immediate, yet still off the request that
		// captured the address. WordPress ignores a duplicate at the same timestamp,
		// so a burst of signups cannot pile up events.
		wp_schedule_single_event( time() + 30, self::CRON_HOOK );
	}

	/**
	 * Push queued addresses to every active provider.
	 *
	 * @return array{sent:int,failed:int}
	 */
	public function process_queue() {
		global $wpdb;

		$providers = self::active_providers();
		if ( ! $providers ) {
			return array(
				'sent'   => 0,
				'failed' => 0,
			);
		}

		$table = self::table();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `$table` WHERE status IN ('pending','failed') AND attempts < %d ORDER BY id ASC LIMIT 50",
				self::MAX_ATTEMPTS
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$sent   = 0;
		$failed = 0;
		$optin  = (bool) get_option( 'flexmior_email_double_optin', 0 );

		foreach ( (array) $rows as $row ) {
			$done   = array_filter( array_map( 'trim', explode( ',', (string) $row->synced_to ) ) );
			$errors = array();

			foreach ( $providers as $pid => $provider ) {
				if ( in_array( $pid, $done, true ) ) {
					continue;
				}
				$result = $provider->subscribe(
					$row->email,
					array(
						'name'         => $row->name,
						'source'       => $row->source,
						'double_optin' => $optin,
					)
				);
				if ( ! empty( $result['ok'] ) ) {
					$done[] = $pid;
				} else {
					$errors[] = $provider->label() . ': ' . $result['message'];
				}
			}

			$all_done = ( count( array_intersect( array_keys( $providers ), $done ) ) === count( $providers ) );

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$table,
				array(
					'status'     => $all_done ? 'synced' : 'failed',
					'attempts'   => (int) $row->attempts + 1,
					'synced_to'  => implode( ',', array_unique( $done ) ),
					'last_error' => $errors ? implode( ' | ', $errors ) : null,
					'synced_at'  => $all_done ? current_time( 'mysql', true ) : $row->synced_at,
				),
				array( 'id' => $row->id )
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			if ( $all_done ) {
				++$sent;
			} else {
				++$failed;
			}
		}

		return array(
			'sent'   => $sent,
			'failed' => $failed,
		);
	}

	// ── Front end ─────────────────────────────────────────────────────────────

	/**
	 * [flexmior_subscribe] signup form.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		if ( ! $this->is_enabled() ) {
			return '';
		}
		// The "Signup form" source governs the form: off means don't display it,
		// so a visitor is never shown a form whose submissions are ignored.
		if ( ! get_option( 'flexmior_email_source_form', 1 ) ) {
			return '';
		}
		$atts = shortcode_atts(
			array(
				'title'  => '',
				'text'   => '',
				'button' => '',
				'name'   => '',
			),
			$atts,
			'flexmior_subscribe'
		);

		$this->enqueue();

		$title   = '' !== $atts['title'] ? $atts['title'] : (string) get_option( 'flexmior_email_form_title', '' );
		$text    = '' !== $atts['text'] ? $atts['text'] : (string) get_option( 'flexmior_email_form_text', '' );
		$button  = '' !== $atts['button'] ? $atts['button'] : (string) get_option( 'flexmior_email_form_button', '' );
		$button  = '' !== $button ? $button : __( 'Subscribe', 'flexible-minimum-order' );
		$ask_nm  = 'yes' === $atts['name'] || ( '' === $atts['name'] && get_option( 'flexmior_email_ask_name', 0 ) );
		$consent = (string) get_option( 'flexmior_email_consent_text', '' );

		ob_start();
		?>
		<form class="fmo-sub" novalidate>
			<?php if ( '' !== $title ) : ?>
				<h3 class="fmo-sub-title"><?php echo esc_html( $title ); ?></h3>
			<?php endif; ?>
			<?php if ( '' !== $text ) : ?>
				<p class="fmo-sub-text"><?php echo esc_html( $text ); ?></p>
			<?php endif; ?>

			<div class="fmo-sub-row">
				<?php if ( $ask_nm ) : ?>
					<input type="text" class="fmo-sub-name" placeholder="<?php esc_attr_e( 'Your name', 'flexible-minimum-order' ); ?>" aria-label="<?php esc_attr_e( 'Your name', 'flexible-minimum-order' ); ?>">
				<?php endif; ?>
				<input type="email" class="fmo-sub-email" required placeholder="<?php esc_attr_e( 'your@email.com', 'flexible-minimum-order' ); ?>" aria-label="<?php esc_attr_e( 'Email address', 'flexible-minimum-order' ); ?>">
				<button type="submit" class="fmo-sub-btn"><?php echo esc_html( $button ); ?></button>
			</div>

			<?php if ( '' !== $consent ) : ?>
				<label class="fmo-sub-consent">
					<input type="checkbox" class="fmo-sub-consent-box" required>
					<span><?php echo esc_html( $consent ); ?></span>
				</label>
			<?php endif; ?>

			<p class="fmo-sub-msg" role="status" aria-live="polite"></p>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Public subscribe endpoint.
	 *
	 * @return void
	 */
	public function ajax_subscribe() {
		if ( ! $this->is_enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Subscriptions are closed.', 'flexible-minimum-order' ) ) );
		}
		if ( ! check_ajax_referer( 'flexmior_subscribe', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page.', 'flexible-minimum-order' ) ), 403 );
		}
		// Honour the "Signup form" source toggle so it is not a dead control.
		if ( ! get_option( 'flexmior_email_source_form', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'Subscriptions are closed.', 'flexible-minimum-order' ) ) );
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		$name  = isset( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'flexible-minimum-order' ) ) );
		}

		$consent_text = (string) get_option( 'flexmior_email_consent_text', '' );
		if ( '' !== $consent_text && empty( $_POST['consent'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Please tick the consent box to continue.', 'flexible-minimum-order' ) ) );
		}

		// Light per-IP throttle so the form cannot be used to hammer the provider.
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'flexmior_sub_rl_' . md5( $ip );
		if ( get_transient( $key ) ) {
			wp_send_json_error( array( 'message' => __( 'Please wait a moment before trying again.', 'flexible-minimum-order' ) ) );
		}
		set_transient( $key, 1, 15 );

		$this->capture(
			$email,
			array(
				'name'         => $name,
				'source'       => 'form',
				'consent'      => 1,
				'consent_text' => $consent_text,
			)
		);

		$thanks = (string) get_option( 'flexmior_email_form_thanks', '' );
		wp_send_json_success( array( 'message' => '' !== $thanks ? $thanks : __( 'Thank you! You are on the list.', 'flexible-minimum-order' ) ) );
	}

	/**
	 * Enqueue the form assets.
	 *
	 * @return void
	 */
	private function enqueue() {
		if ( self::$assets_done ) {
			return;
		}
		self::$assets_done = true;

		wp_enqueue_style( 'flexmior-subscribe', FLEXMIOR_PLUGIN_URL . 'assets/subscribe.css', array(), FLEXMIOR_VERSION );
		wp_enqueue_script( 'flexmior-subscribe', FLEXMIOR_PLUGIN_URL . 'assets/subscribe.js', array( 'jquery' ), FLEXMIOR_VERSION, true );
		wp_localize_script(
			'flexmior-subscribe',
			'flexmiorSubscribe',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'flexmior_subscribe' ),
				'error' => __( 'Something went wrong. Please try again.', 'flexible-minimum-order' ),
				'wait'  => __( 'Sending…', 'flexible-minimum-order' ),
			)
		);
	}
}
