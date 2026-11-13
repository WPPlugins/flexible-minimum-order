<?php
/**
 * Advent Calendar feature.
 *
 * Renders a grid of numbered doors via the [flexmior_advent_calendar] shortcode.
 * One door unlocks per day from a configurable start date; days already past stay
 * open so a customer who missed one can still collect it. Each door can hold a
 * coupon code, a featured product, and a free-text message with an image.
 *
 * Door content is never printed into the page — locked doors would otherwise leak
 * tomorrow's gift to anyone reading the HTML source. The markup carries numbers
 * only; content is fetched per door and the server re-checks the date before
 * returning anything, which also keeps the feature correct on cached pages.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Advent Calendar feature module.
 */
class Flexmior_Feature_Advent_Calendar extends Flexmior_Feature {

	/**
	 * Option holding the per-door configuration.
	 */
	const DOORS_OPTION = 'flexmior_advent_doors';

	/**
	 * Largest number of doors a calendar may have.
	 */
	const MAX_DOORS = 31;

	/**
	 * Guard so assets are enqueued once per request.
	 *
	 * @var bool
	 */
	private static $assets_done = false;

	/**
	 * Feature id → option flexmior_feature_advent_calendar_enabled.
	 *
	 * @return string
	 */
	public function id() {
		return 'advent_calendar';
	}

	/**
	 * The shortcode stays registered even when the feature is off, so a page
	 * containing it degrades to nothing instead of printing raw shortcode text.
	 *
	 * @return void
	 */
	public function register_always() {
		add_shortcode( 'flexmior_advent_calendar', array( $this, 'shortcode' ) );
	}

	/**
	 * Register the door-opening endpoint.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_ajax_flexmior_advent_open', array( $this, 'ajax_open' ) );
		add_action( 'wp_ajax_nopriv_flexmior_advent_open', array( $this, 'ajax_open' ) );
		add_action( 'wp_ajax_flexmior_advent_gate', array( $this, 'ajax_gate' ) );
		add_action( 'wp_ajax_nopriv_flexmior_advent_gate', array( $this, 'ajax_gate' ) );

		// Page caches serve one visitor's baked-in progress (and a nonce that expires)
		// to everyone, so the calendar asks for its own state on load instead.
		add_action( 'wp_ajax_flexmior_advent_state', array( $this, 'ajax_state' ) );
		add_action( 'wp_ajax_nopriv_flexmior_advent_state', array( $this, 'ajax_state' ) );
	}

	// ── Configuration ─────────────────────────────────────────────────────────

	/**
	 * Number of doors in the calendar.
	 *
	 * @return int
	 */
	public function door_count() {
		$n = (int) get_option( 'flexmior_advent_days', 24 );
		return max( 1, min( self::MAX_DOORS, $n ) );
	}

	/**
	 * Calendar start date as Y-m-d, or '' when unset.
	 *
	 * @return string
	 */
	public function start_date() {
		$d = (string) get_option( 'flexmior_advent_start_date', '' );
		return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d ) ? $d : '';
	}

	/**
	 * Stored configuration for every door, index 1..N.
	 *
	 * @return array<int,array>
	 */
	public function doors() {
		$stored = get_option( self::DOORS_OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();
		$out    = array();

		for ( $i = 1; $i <= $this->door_count(); $i++ ) {
			$row        = isset( $stored[ $i ] ) && is_array( $stored[ $i ] ) ? $stored[ $i ] : array();
			$out[ $i ] = array(
				'title'      => isset( $row['title'] ) ? (string) $row['title'] : '',
				'message'    => isset( $row['message'] ) ? (string) $row['message'] : '',
				'image_id'   => isset( $row['image_id'] ) ? absint( $row['image_id'] ) : 0,
				'coupon'     => isset( $row['coupon'] ) ? (string) $row['coupon'] : '',
				'product_id' => isset( $row['product_id'] ) ? absint( $row['product_id'] ) : 0,
				'link'       => isset( $row['link'] ) ? (string) $row['link'] : '',
			);
		}
		return $out;
	}

	/**
	 * The date a given door unlocks on, as Y-m-d.
	 *
	 * @param int $day Door number (1-based).
	 * @return string Empty when no start date is configured.
	 */
	public function door_date( $day ) {
		$start = $this->start_date();
		if ( '' === $start ) {
			return '';
		}
		$ts = strtotime( $start . ' +' . ( max( 1, (int) $day ) - 1 ) . ' days' );
		return $ts ? gmdate( 'Y-m-d', $ts ) : '';
	}

	/**
	 * Today's date in the site's timezone.
	 *
	 * @return string Y-m-d
	 */
	private function today() {
		return current_time( 'Y-m-d' );
	}

	/**
	 * Whether missed days may still be collected later.
	 *
	 * @return bool
	 */
	public function allows_missed() {
		return (bool) get_option( 'flexmior_advent_allow_missed', 1 );
	}

	/**
	 * Whether the streak bonus door is in use.
	 *
	 * @return bool
	 */
	public function bonus_enabled() {
		return (bool) get_option( 'flexmior_advent_bonus_enabled', 0 );
	}

	/**
	 * How many doors in a row must be opened to earn the bonus.
	 *
	 * @return int
	 */
	public function bonus_streak() {
		$n = (int) get_option( 'flexmior_advent_bonus_streak', 10 );
		return max( 2, min( self::MAX_DOORS, $n ) );
	}

	/**
	 * Configuration of the bonus door.
	 *
	 * @return array
	 */
	public function bonus_door() {
		$row = get_option( 'flexmior_advent_bonus', array() );
		$row = is_array( $row ) ? $row : array();
		return array(
			'title'      => isset( $row['title'] ) ? (string) $row['title'] : '',
			'message'    => isset( $row['message'] ) ? (string) $row['message'] : '',
			'image_id'   => isset( $row['image_id'] ) ? absint( $row['image_id'] ) : 0,
			'coupon'     => isset( $row['coupon'] ) ? (string) $row['coupon'] : '',
			'product_id' => isset( $row['product_id'] ) ? absint( $row['product_id'] ) : 0,
			'link'       => isset( $row['link'] ) ? (string) $row['link'] : '',
		);
	}

	// ── Who opened what ───────────────────────────────────────────────────────

	/**
	 * Name of the cookie identifying a guest across requests.
	 */
	const VISITOR_COOKIE = 'flexmior_adv_visitor';

	/**
	 * Stable per-visitor token. Logged-in users are keyed by their user id; guests
	 * get a random token in a cookie.
	 *
	 * A cookie is forgeable, but the only thing at stake is collecting a gift a day
	 * early, and the alternative — forcing registration — would cost far more than
	 * it protects.
	 *
	 * @param bool $create Issue a cookie when the visitor has none yet.
	 * @return string Empty when there is no token and none was created.
	 */
	private function visitor_token( $create = false ) {
		if ( is_user_logged_in() ) {
			return 'u' . get_current_user_id();
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotValidated -- Sanitised on the next line.
		$raw = isset( $_COOKIE[ self::VISITOR_COOKIE ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::VISITOR_COOKIE ] ) ) : '';
		$raw = preg_replace( '/[^a-zA-Z0-9]/', '', $raw );

		if ( strlen( $raw ) >= 20 ) {
			return 'g' . $raw;
		}
		if ( ! $create || headers_sent() ) {
			return '';
		}

		$new = wp_generate_password( 32, false, false );
		setcookie( self::VISITOR_COOKIE, $new, time() + ( 120 * DAY_IN_SECONDS ), COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
		$_COOKIE[ self::VISITOR_COOKIE ] = $new;

		return 'g' . $new;
	}

	/**
	 * Identifier of the current calendar run.
	 *
	 * Progress is keyed by this rather than by the start date, so correcting the
	 * date or adding a door mid-campaign does not wipe everyone's collected days —
	 * which, with catching up disabled, would turn them into permanently missed
	 * ones. Starting a fresh calendar is an explicit action (Reset progress).
	 *
	 * @return string
	 */
	public function campaign_token() {
		$token = (string) get_option( 'flexmior_advent_campaign', '' );
		if ( '' === $token ) {
			$token = wp_generate_password( 12, false, false );
			update_option( 'flexmior_advent_campaign', $token, false );
		}
		return $token;
	}

	/**
	 * Storage key for a visitor's progress in the current calendar run.
	 *
	 * @param string $token Visitor token.
	 * @return string
	 */
	private function progress_key( $token ) {
		return 'flexmior_adv_' . md5( $token . '|' . $this->campaign_token() );
	}

	/**
	 * Door numbers this visitor has already opened.
	 *
	 * @return int[]
	 */
	public function opened_days() {
		$token = $this->visitor_token( false );
		if ( '' === $token ) {
			return array();
		}
		if ( is_user_logged_in() ) {
			$days = get_user_meta( get_current_user_id(), $this->progress_key( $token ), true );
		} else {
			$days = get_transient( $this->progress_key( $token ) );
		}
		if ( ! is_array( $days ) ) {
			return array();
		}
		$days = array_values( array_unique( array_map( 'absint', $days ) ) );
		sort( $days );
		return $days;
	}

	/**
	 * Record that a door was opened.
	 *
	 * @param int $day Door number.
	 * @return int[] The updated list.
	 */
	private function mark_opened( $day ) {
		$token = $this->visitor_token( true );
		if ( '' === $token ) {
			return array();
		}
		$days = $this->opened_days();
		if ( ! in_array( (int) $day, $days, true ) ) {
			$days[] = (int) $day;
			sort( $days );
		}
		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), $this->progress_key( $token ), $days );
		} else {
			set_transient( $this->progress_key( $token ), $days, 120 * DAY_IN_SECONDS );
		}
		$this->mark_date();
		return $days;
	}

	/**
	 * Calendar dates (Y-m-d, site timezone) on which this visitor opened a door.
	 *
	 * The streak is built from these rather than from door numbers: with catching
	 * up allowed, a visitor could open days 1..10 in a single sitting, which is not
	 * the daily habit the bonus rewards. What counts is coming back on consecutive
	 * days, so that is what is recorded.
	 *
	 * @return string[]
	 */
	private function opened_dates() {
		$token = $this->visitor_token( false );
		if ( '' === $token ) {
			return array();
		}
		if ( is_user_logged_in() ) {
			$dates = get_user_meta( get_current_user_id(), $this->progress_key( $token ) . '_dates', true );
		} else {
			$dates = get_transient( $this->progress_key( $token ) . '_dates' );
		}
		if ( ! is_array( $dates ) ) {
			return array();
		}
		$dates = array_values( array_unique( array_filter( array_map( 'strval', $dates ) ) ) );
		sort( $dates );
		return $dates;
	}

	/**
	 * Record that the visitor opened a door today (once per calendar day).
	 *
	 * @return void
	 */
	private function mark_date() {
		$token = $this->visitor_token( true );
		if ( '' === $token ) {
			return;
		}
		$today = $this->today();
		$dates = $this->opened_dates();
		if ( in_array( $today, $dates, true ) ) {
			return;
		}
		$dates[] = $today;
		sort( $dates );
		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), $this->progress_key( $token ) . '_dates', $dates );
		} else {
			set_transient( $this->progress_key( $token ) . '_dates', $dates, 120 * DAY_IN_SECONDS );
		}
	}

	/**
	 * Longest run of consecutive door numbers this visitor has opened.
	 *
	 * @return int
	 */
	public function streak() {
		$best = 0;
		$run  = 0;
		$prev = null;
		foreach ( $this->opened_dates() as $date ) {
			// Parse as UTC so a DST change never makes two calendar days look like
			// more or fewer than one apart.
			$ts = strtotime( $date . ' 00:00:00 UTC' );
			if ( ! $ts ) {
				continue;
			}
			$idx  = (int) floor( $ts / DAY_IN_SECONDS );
			$run  = ( null !== $prev && $idx === $prev + 1 ) ? $run + 1 : 1;
			$best = max( $best, $run );
			$prev = $idx;
		}
		return $best;
	}

	/**
	 * Whether the bonus door may be opened.
	 *
	 * @return bool
	 */
	public function is_bonus_unlocked() {
		return $this->bonus_enabled() && $this->streak() >= $this->bonus_streak();
	}

	/**
	 * Whether an email is required before any door opens.
	 *
	 * @return bool
	 */
	public function requires_email() {
		return (bool) get_option( 'flexmior_advent_require_email', 0 );
	}

	/**
	 * How the email gate is presented: 'inline' banner above the grid, or a
	 * 'modal' that opens as soon as the calendar is on screen.
	 *
	 * @return string
	 */
	public function gate_style() {
		$v = (string) get_option( 'flexmior_advent_gate_style', 'inline' );
		return in_array( $v, array( 'inline', 'modal' ), true ) ? $v : 'inline';
	}

	/**
	 * The icon shown next to the gate message.
	 *
	 * An uploaded image wins; otherwise an inline envelope is drawn, which reads as
	 * "hand over your address" rather than repeating the padlock already on every
	 * door. Returns an empty string when the admin turned the icon off.
	 *
	 * @return string
	 */
	public function gate_icon() {
		if ( ! get_option( 'flexmior_advent_gate_icon_show', 1 ) ) {
			return '';
		}

		$id = absint( get_option( 'flexmior_advent_gate_icon', 0 ) );
		if ( $id ) {
			$img = wp_get_attachment_image( $id, 'thumbnail', false, array( 'class' => 'fmo-adv-gatebar-img', 'alt' => '' ) );
			if ( $img ) {
				return $img;
			}
		}

		return '<svg class="fmo-adv-gatebar-svg" viewBox="0 0 32 32" width="30" height="30" fill="none" '
			. 'stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'
			. '<rect x="2" y="7" width="28" height="20" rx="3"/>'
			. '<path d="M3.5 9 16 18.5 28.5 9"/>'
			. '</svg>';
	}

	/**
	 * Whether the gate is standing between this visitor and the calendar.
	 *
	 * @return bool
	 */
	public function gate_active() {
		return $this->requires_email() && ! $this->has_email();
	}

	/**
	 * Whether this visitor already gave an address for this calendar.
	 *
	 * @return bool
	 */
	public function has_email() {
		$token = $this->visitor_token( false );
		if ( '' === $token ) {
			return false;
		}
		if ( is_user_logged_in() ) {
			return '' !== (string) get_user_meta( get_current_user_id(), $this->progress_key( $token ) . '_email', true );
		}
		return (bool) get_transient( $this->progress_key( $token ) . '_email' );
	}

	/**
	 * Remember the address this visitor gave.
	 *
	 * @param string $email Email address.
	 * @return void
	 */
	private function store_email( $email ) {
		$token = $this->visitor_token( true );
		if ( '' === $token ) {
			return;
		}
		if ( is_user_logged_in() ) {
			update_user_meta( get_current_user_id(), $this->progress_key( $token ) . '_email', $email );
		} else {
			set_transient( $this->progress_key( $token ) . '_email', $email, 120 * DAY_IN_SECONDS );
		}
	}

	/**
	 * Whether a door may be opened right now.
	 *
	 * Today's door is always available. Future doors never are. A past door depends
	 * on the missed-days policy: when catching up is off, only doors this visitor
	 * already collected stay viewable — a genuinely missed day is gone.
	 *
	 * @param int $day Door number.
	 * @return bool
	 */
	public function is_unlocked( $day ) {
		$day = (int) $day;
		if ( $day < 1 || $day > $this->door_count() ) {
			return false;
		}
		$date = $this->door_date( $day );
		if ( '' === $date ) {
			return false;
		}

		$today = $this->today();
		if ( $date > $today ) {
			return false;
		}
		if ( $date === $today ) {
			return true;
		}
		if ( $this->allows_missed() ) {
			return true;
		}
		return in_array( $day, $this->opened_days(), true );
	}

	// ── Front end ─────────────────────────────────────────────────────────────

	/**
	 * [flexmior_advent_calendar] — renders the grid of doors.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		if ( ! $this->is_enabled() ) {
			return '';
		}
		if ( '' === $this->start_date() ) {
			if ( current_user_can( 'manage_options' ) ) {
				return '<p class="fmo-adv-notice">' . esc_html__( 'Advent Calendar: set a start date in ShopBoost → Advent Calendar. (Only administrators see this message.)', 'flexible-minimum-order' ) . '</p>';
			}
			return '';
		}

		$atts = shortcode_atts( array( 'title' => '' ), $atts, 'flexmior_advent_calendar' );
		$this->enqueue();

		$heading = '' !== $atts['title'] ? $atts['title'] : (string) get_option( 'flexmior_advent_title', '' );
		$accent  = get_option( 'flexmior_advent_accent', '#c0392b' );
		$accent  = sanitize_hex_color( $accent ) ? $accent : '#c0392b';
		$count   = $this->door_count();

		ob_start();
		?>
		<?php $gated = $this->gate_active(); ?>
		<div class="fmo-adv<?php echo $gated ? ' is-gated' : ''; ?>" style="--fmo-adv-accent:<?php echo esc_attr( $accent ); ?>"
			data-start="<?php echo esc_attr( $this->start_date() ); ?>"
			data-days="<?php echo esc_attr( $count ); ?>"
			data-gate-style="<?php echo esc_attr( $this->gate_style() ); ?>"
			data-allow-missed="<?php echo $this->allows_missed() ? '1' : '0'; ?>"
			data-opened="<?php echo esc_attr( implode( ',', $this->opened_days() ) ); ?>"
			data-streak="<?php echo esc_attr( $this->streak() ); ?>"
			data-bonus-streak="<?php echo esc_attr( $this->bonus_enabled() ? $this->bonus_streak() : 0 ); ?>"
			data-needs-email="<?php echo ( $this->requires_email() && ! $this->has_email() ) ? '1' : '0'; ?>">

			<?php if ( '' !== $heading ) : ?>
				<h2 class="fmo-adv-heading"><?php echo esc_html( $heading ); ?></h2>
			<?php endif; ?>

			<?php if ( $gated ) : ?>
				<?php
				$gate_msg = (string) get_option( 'flexmior_advent_email_text', '' );
				$gate_msg = '' !== $gate_msg ? $gate_msg : __( 'Enter your email to unlock the calendar.', 'flexible-minimum-order' );
				?>
				<div class="fmo-adv-gatebar">
					<?php echo $this->gate_icon(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped within. ?>
					<p class="fmo-adv-gatebar-text"><?php echo esc_html( $gate_msg ); ?></p>
					<form class="fmo-adv-gateform" novalidate>
						<input type="email" class="fmo-adv-gate-email" required
							placeholder="<?php esc_attr_e( 'your@email.com', 'flexible-minimum-order' ); ?>"
							aria-label="<?php esc_attr_e( 'Email address', 'flexible-minimum-order' ); ?>">
						<button type="submit" class="fmo-adv-gate-go"><?php esc_html_e( 'Unlock', 'flexible-minimum-order' ); ?></button>
					</form>
					<p class="fmo-adv-gate-msg" role="status" aria-live="polite"></p>
				</div>
			<?php endif; ?>

			<div class="fmo-adv-grid">
				<?php
				for ( $i = 1; $i <= $count; $i++ ) :
					$unlocked = $this->is_unlocked( $i );
					?>
					<button type="button"
						class="fmo-adv-door<?php echo ( $unlocked && ! $gated ) ? ' is-open' : ' is-locked'; ?><?php echo $gated ? ' is-gated-door' : ''; ?>"
						data-day="<?php echo esc_attr( $i ); ?>"
						data-date="<?php echo esc_attr( $this->door_date( $i ) ); ?>"
						<?php echo ( $unlocked && ! $gated ) ? '' : 'aria-disabled="true"'; ?>>
						<span class="fmo-adv-num"><?php echo esc_html( $i ); ?></span>
						<span class="fmo-adv-lock" aria-hidden="true"></span>
					</button>
				<?php endfor; ?>

				<?php if ( $this->bonus_enabled() ) : ?>
					<?php $bonus_open = $this->is_bonus_unlocked() && ! $gated; ?>
					<button type="button"
						class="fmo-adv-door fmo-adv-bonus<?php echo $bonus_open ? ' is-open' : ' is-locked'; ?>"
						data-day="0"
						title="<?php echo esc_attr( sprintf( /* translators: %d: number of days in a row */ __( 'Open %d days in a row to unlock', 'flexible-minimum-order' ), $this->bonus_streak() ) ); ?>"
						<?php echo $bonus_open ? '' : 'aria-disabled="true"'; ?>>
						<span class="fmo-adv-num" aria-hidden="true">&#9733;</span>
						<span class="fmo-adv-lock" aria-hidden="true"></span>
					</button>
				<?php endif; ?>
			</div>

			<?php if ( $this->bonus_enabled() ) : ?>
				<p class="fmo-adv-streak" data-required="<?php echo esc_attr( $this->bonus_streak() ); ?>">
					<?php
					printf(
						/* translators: 1: current streak, 2: required streak */
						esc_html__( 'Streak: %1$d of %2$d days in a row — keep going to unlock the bonus.', 'flexible-minimum-order' ),
						(int) $this->streak(),
						(int) $this->bonus_streak()
					);
					?>
				</p>
			<?php endif; ?>

			<?php if ( ! $this->allows_missed() ) : ?>
				<p class="fmo-adv-rule"><?php esc_html_e( 'One door per day — a day you miss cannot be opened later.', 'flexible-minimum-order' ); ?></p>
			<?php endif; ?>

			<div class="fmo-adv-modal" hidden>
				<div class="fmo-adv-modal-box" role="dialog" aria-modal="true" aria-labelledby="fmo-adv-modal-title">
					<button type="button" class="fmo-adv-close" aria-label="<?php esc_attr_e( 'Close', 'flexible-minimum-order' ); ?>">&times;</button>
					<div class="fmo-adv-modal-body" id="fmo-adv-modal-title"></div>
				</div>
			</div>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Open a door: validate the date server-side, then return its content.
	 *
	 * @return void
	 */
	/**
	 * The current visitor's own calendar state, plus a fresh nonce.
	 *
	 * Read-only and therefore nonce-free: it exposes nothing but what this visitor has
	 * already done. It exists so the markup can be cached publicly while the progress,
	 * the streak, the email gate and the action nonce stay correct and current.
	 *
	 * @return void
	 */
	public function ajax_state() {
		wp_send_json_success(
			array(
				'opened'     => array_map( 'intval', (array) $this->opened_days() ),
				'streak'     => (int) $this->streak(),
				'needsEmail' => ( $this->requires_email() && ! $this->has_email() ) ? 1 : 0,
				'nonce'      => wp_create_nonce( 'flexmior_advent' ),
			)
		);
	}

	public function ajax_open() {
		if ( ! $this->is_enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Calendar unavailable.', 'flexible-minimum-order' ) ) );
		}
		if ( ! check_ajax_referer( 'flexmior_advent', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page.', 'flexible-minimum-order' ) ), 403 );
		}

		$day = isset( $_POST['day'] ) ? absint( wp_unslash( $_POST['day'] ) ) : 0;

		// Door 0 is the streak bonus.
		if ( 0 === $day ) {
			if ( ! $this->is_bonus_unlocked() ) {
				wp_send_json_error(
					array(
						'message' => sprintf(
							/* translators: 1: current streak, 2: required streak */
							__( 'Locked. Open %2$d doors in a row to earn this — you are at %1$d.', 'flexible-minimum-order' ),
							(int) $this->streak(),
							(int) $this->bonus_streak()
						),
						'locked'  => true,
					)
				);
			}
			wp_send_json_success(
				array(
					'day'    => 0,
					'html'   => $this->render_door( 0, $this->bonus_door() ),
					'opened' => $this->opened_days(),
					'streak' => $this->streak(),
				)
			);
		}

		// The date is re-checked here rather than trusted from the page, so a stale
		// cached page or a wrong client clock can never hand out a future gift.
		if ( ! $this->is_unlocked( $day ) ) {
			wp_send_json_error(
				array(
					'message' => $this->allows_missed()
						? __( 'This door is still closed — come back on its day.', 'flexible-minimum-order' )
						: __( 'Too late for this one — it could only be opened on its own day.', 'flexible-minimum-order' ),
					'locked'  => true,
				)
			);
		}

		// Optional email gate: ask once, then remember for the rest of the calendar.
		if ( $this->requires_email() && ! $this->has_email() ) {
			$given = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
			if ( ! is_email( $given ) ) {
				wp_send_json_error(
					array(
						'message'    => (string) get_option( 'flexmior_advent_email_text', '' ) !== ''
							? (string) get_option( 'flexmior_advent_email_text', '' )
							: __( 'Enter your email to open the calendar.', 'flexible-minimum-order' ),
						'needsEmail' => true,
					)
				);
			}
			$this->store_email( $given );
			if ( class_exists( 'Flexmior_Feature_Email_Capture' ) ) {
				Flexmior_Feature_Email_Capture::collect( $given, array( 'source' => 'advent' ) );
			}
		}

		$doors  = $this->doors();
		$door   = isset( $doors[ $day ] ) ? $doors[ $day ] : array();
		$opened = $this->mark_opened( $day );

		wp_send_json_success(
			array(
				'day'          => $day,
				'html'         => $this->render_door( $day, $door ),
				'opened'       => $opened,
				'streak'       => $this->streak(),
				'bonusUnlocked' => $this->is_bonus_unlocked(),
			)
		);
	}

	/**
	 * Unlock the calendar for this visitor by taking their address.
	 *
	 * Separate from opening a door so the visitor unlocks the grid once and then
	 * picks whichever day they want, rather than being pushed into day one.
	 *
	 * @return void
	 */
	public function ajax_gate() {
		if ( ! $this->is_enabled() || ! $this->requires_email() ) {
			wp_send_json_error( array( 'message' => __( 'Calendar unavailable.', 'flexible-minimum-order' ) ) );
		}
		if ( ! check_ajax_referer( 'flexmior_advent', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page.', 'flexible-minimum-order' ) ), 403 );
		}

		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email address.', 'flexible-minimum-order' ) ) );
		}

		$this->store_email( $email );
		if ( class_exists( 'Flexmior_Feature_Email_Capture' ) ) {
			Flexmior_Feature_Email_Capture::collect( $email, array( 'source' => 'advent' ) );
		}

		wp_send_json_success(
			array(
				'unlocked' => true,
				'opened'   => $this->opened_days(),
				'streak'   => $this->streak(),
			)
		);
	}

	/**
	 * Build the revealed content of a door.
	 *
	 * @param int   $day  Door number.
	 * @param array $door Door configuration.
	 * @return string
	 */
	private function render_door( $day, $door ) {
		$has_any = ( '' !== trim( $door['title'] ) || '' !== trim( $door['message'] )
			|| $door['image_id'] || '' !== trim( $door['coupon'] ) || $door['product_id']
			|| '' !== trim( $door['link'] ) );

		ob_start();
		?>
		<div class="fmo-adv-reveal">
			<span class="fmo-adv-reveal-day">
				<?php
				echo esc_html(
					0 === (int) $day
						? __( 'Bonus', 'flexible-minimum-order' )
						/* translators: %d: door number */
						: sprintf( __( 'Day %d', 'flexible-minimum-order' ), $day )
				);
				?>
			</span>

			<?php if ( ! $has_any ) : ?>
				<p class="fmo-adv-empty"><?php esc_html_e( 'Nothing behind this door — check back tomorrow!', 'flexible-minimum-order' ); ?></p>
			<?php endif; ?>

			<?php if ( '' !== trim( $door['title'] ) ) : ?>
				<h3 class="fmo-adv-reveal-title"><?php echo esc_html( $door['title'] ); ?></h3>
			<?php endif; ?>

			<?php if ( $door['image_id'] ) : ?>
				<?php echo wp_get_attachment_image( $door['image_id'], 'medium', false, array( 'class' => 'fmo-adv-img' ) ); ?>
			<?php endif; ?>

			<?php if ( '' !== trim( $door['message'] ) ) : ?>
				<p class="fmo-adv-msg"><?php echo esc_html( $door['message'] ); ?></p>
			<?php endif; ?>

			<?php echo $this->render_coupon( $door['coupon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped within. ?>
			<?php echo $this->render_product( $door['product_id'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped within. ?>

			<?php if ( '' !== trim( $door['link'] ) ) : ?>
				<a class="fmo-adv-cta" href="<?php echo esc_url( $door['link'] ); ?>">
					<?php esc_html_e( 'See the offer', 'flexible-minimum-order' ); ?>
				</a>
			<?php endif; ?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Coupon block with a copy button.
	 *
	 * @param string $code Coupon code.
	 * @return string
	 */
	private function render_coupon( $code ) {
		$code = trim( (string) $code );
		if ( '' === $code ) {
			return '';
		}
		ob_start();
		?>
		<div class="fmo-adv-coupon">
			<span class="fmo-adv-coupon-label"><?php esc_html_e( 'Your coupon code', 'flexible-minimum-order' ); ?></span>
			<code class="fmo-adv-coupon-code"><?php echo esc_html( $code ); ?></code>
			<button type="button" class="fmo-adv-copy" data-code="<?php echo esc_attr( $code ); ?>">
				<?php esc_html_e( 'Copy', 'flexible-minimum-order' ); ?>
			</button>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Featured product block.
	 *
	 * @param int $product_id Product id.
	 * @return string
	 */
	private function render_product( $product_id ) {
		$product_id = absint( $product_id );
		if ( ! $product_id || ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		$product = wc_get_product( $product_id );
		if ( ! $product || 'publish' !== $product->get_status() ) {
			return '';
		}
		ob_start();
		?>
		<a class="fmo-adv-product" href="<?php echo esc_url( get_permalink( $product_id ) ); ?>">
			<?php echo wp_kses_post( $product->get_image( 'woocommerce_thumbnail' ) ); ?>
			<span class="fmo-adv-product-info">
				<span class="fmo-adv-product-name"><?php echo esc_html( $product->get_name() ); ?></span>
				<span class="fmo-adv-product-price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span>
			</span>
		</a>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Enqueue the calendar assets once.
	 *
	 * @return void
	 */
	private function enqueue() {
		if ( self::$assets_done ) {
			return;
		}
		self::$assets_done = true;

		wp_enqueue_style( 'flexmior-advent', FLEXMIOR_PLUGIN_URL . 'assets/advent-calendar.css', array(), FLEXMIOR_VERSION );
		wp_enqueue_script( 'flexmior-advent', FLEXMIOR_PLUGIN_URL . 'assets/advent-calendar.js', array( 'jquery' ), FLEXMIOR_VERSION, true );
		wp_localize_script(
			'flexmior-advent',
			'flexmiorAdvent',
			array(
				'ajax'     => admin_url( 'admin-ajax.php' ),
				'nonce'    => wp_create_nonce( 'flexmior_advent' ),
				'copied'   => __( 'Copied!', 'flexible-minimum-order' ),
				'copy'     => __( 'Copy', 'flexible-minimum-order' ),
				'error'    => __( 'Something went wrong. Please try again.', 'flexible-minimum-order' ),
				'loading'  => __( 'Opening…', 'flexible-minimum-order' ),
				'emailPlaceholder' => __( 'your@email.com', 'flexible-minimum-order' ),
				'emailButton'      => __( 'Open', 'flexible-minimum-order' ),
				'gateNeeded'       => __( 'Enter your email first to unlock the calendar.', 'flexible-minimum-order' ),
				'unlocked'         => __( 'Unlocked! Pick a day.', 'flexible-minimum-order' ),
			)
		);
	}
}
