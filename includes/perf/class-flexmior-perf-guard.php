<?php
/**
 * Health & Load Guard — the safety valve.
 *
 * Reads the per-request metrics the recorder produces, decides whether anything
 * crossed a threshold, and reacts according to the mode the admin chose:
 *
 *   report  — write the event and show it in the dashboard/notice only.
 *   ask     — the same, plus a one-click "Disable <plugin>" offer (and an email
 *             if alerts are on). Nothing is ever disabled without a human click.
 *   auto    — may disable a culprit plugin on its own, but only a plugin that is
 *             not protected, only once the overload is severe or sustained, and
 *             always with an email saying what was done and how to undo it.
 *
 * A disabled culprit is also quarantined, so the companion mu-plugin keeps it
 * from loading on the next request even if something tries to switch it back on
 * while the site is still under strain.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Perf guard.
 */
class Flexmior_Perf_Guard {

	/**
	 * Option holding the list of quarantined plugin files.
	 */
	const QUARANTINE_OPTION = 'flexmior_perf_quarantine';

	/**
	 * Register the guard's admin surface (notices + endpoints).
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_notices', array( __CLASS__, 'admin_notice' ) );
		add_action( 'wp_ajax_flexmior_perf_action', array( __CLASS__, 'ajax_action' ) );
	}

	/**
	 * Current thresholds, with sane defaults.
	 *
	 * @return array
	 */
	public static function thresholds() {
		return array(
			'mem_pct'          => max( 10, min( 100, (int) get_option( 'flexmior_perf_th_mem_pct', 85 ) ) ),
			'mem_pct_critical' => max( 10, min( 100, (int) get_option( 'flexmior_perf_th_mem_critical', 95 ) ) ),
			'time_front'       => max( 200, (int) get_option( 'flexmior_perf_th_time_front', 3000 ) ),
			'time_admin'       => max( 200, (int) get_option( 'flexmior_perf_th_time_admin', 6000 ) ),
			'queries'          => max( 10, (int) get_option( 'flexmior_perf_th_queries', 200 ) ),
			'http_ms'          => max( 100, (int) get_option( 'flexmior_perf_th_http_ms', 3000 ) ),
		);
	}

	/**
	 * Guard mode: report | ask | auto.
	 *
	 * @return string
	 */
	public static function mode() {
		$m = (string) get_option( 'flexmior_perf_guard_mode', 'report' );
		return in_array( $m, array( 'report', 'ask', 'auto' ), true ) ? $m : 'report';
	}

	/**
	 * Plugins that must never be auto-disabled. WooCommerce and this plugin are
	 * always protected; the admin may add more.
	 *
	 * @return string[]
	 */
	public static function protected_plugins() {
		$extra = get_option( 'flexmior_perf_protected', array() );
		$extra = is_array( $extra ) ? $extra : array();
		$base  = array( 'woocommerce/woocommerce.php', plugin_basename( FLEXMIOR_PLUGIN_DIR . 'flexible-minimum-order.php' ) );
		return array_values( array_unique( array_merge( $base, $extra ) ) );
	}

	/**
	 * Whether the site is under strain right now — a cheap flag other features can
	 * read to shed their own heavy work (big preloads, non-urgent syncs).
	 *
	 * @return bool
	 */
	public static function is_overloaded() {
		return (bool) get_transient( 'flexmior_perf_overloaded' );
	}

	/**
	 * Evaluate one request's metrics and react.
	 *
	 * @param array $m Metrics from the recorder.
	 * @return void
	 */
	public static function evaluate( $m ) {
		try {
			self::evaluate_inner( $m );
		} catch ( \Throwable $e ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'ShopBoost perf guard: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		}
	}

	/**
	 * The real evaluation.
	 *
	 * @param array $m Metrics.
	 * @return void
	 */
	private static function evaluate_inner( $m ) {
		$th      = self::thresholds();
		$ctx     = isset( $m['ctx'] ) ? $m['ctx'] : 'front';
		$time_th = ( 'admin' === $ctx || 'ajax' === $ctx ) ? $th['time_admin'] : $th['time_front'];

		$breaches = array();
		if ( ! empty( $m['mem_limit'] ) && $m['mem_pct'] >= $th['mem_pct'] ) {
			$breaches['memory'] = array( 'value' => $m['mem_pct'], 'threshold' => $th['mem_pct'] );
		}
		if ( $m['duration_ms'] >= $time_th ) {
			$breaches['time'] = array( 'value' => $m['duration_ms'], 'threshold' => $time_th );
		}
		if ( $m['queries'] >= $th['queries'] ) {
			$breaches['queries'] = array( 'value' => $m['queries'], 'threshold' => $th['queries'] );
		}
		if ( $m['http_ms'] >= $th['http_ms'] ) {
			$breaches['http'] = array( 'value' => $m['http_ms'], 'threshold' => $th['http_ms'] );
		}

		if ( ! $breaches ) {
			return;
		}

		// Let other features ease off for a short while after any breach.
		set_transient( 'flexmior_perf_overloaded', 1, 2 * MINUTE_IN_SECONDS );

		$culprit_slug = self::resolve_culprit( $m );
		$culprit_file = $culprit_slug ? self::slug_to_plugin_file( $culprit_slug ) : '';
		$mode         = self::mode();

		// Auto-disable may only act on a culprit this very request measured
		// (per-request attribution), never on the hourly-rollup guess used for the
		// softer "ask" suggestion — disabling a generally-busy-but-fine plugin on a
		// one-off spike would do more harm than the spike.
		$culprit_from_request = ! empty( $m['top_plugin'] );

		foreach ( $breaches as $type => $b ) {
			// Count every breach occurrence, independently of how often we alert.
			// The alert rate-limit below must not starve the sustained-pressure
			// signal that auto-disable relies on, or auto mode could never act
			// under the default "once per hour" alerting.
			$hits = self::bump_hits( $type, $culprit_file );

			$action = 'alerted';
			$note   = '';

			// Auto mode may disable a sustained culprit this request actually measured.
			if ( 'auto' === $mode && $culprit_from_request && $culprit_file && self::may_auto_disable( $type, $culprit_file, $hits ) ) {
				if ( self::disable_plugin( $culprit_file, 'auto' ) ) {
					$action = 'disabled';
					$note   = 'Automatically disabled after a ' . $type . ' overload.';
					self::reset_hits( $type, $culprit_file );
				}
			}

			// Always record (and allow an email for) a real auto-disable; otherwise
			// honour the chosen alert frequency so warnings do not flood.
			if ( 'disabled' !== $action && ! self::should_log( $type ) ) {
				continue;
			}

			$event_id = Flexmior_Perf_Store::insert_event(
				array(
					'ts'              => gmdate( 'Y-m-d H:i:s' ),
					'type'            => $type,
					'metric_value'    => (int) $b['value'],
					'threshold_value' => (int) $b['threshold'],
					'ctx'             => $ctx,
					'url_key'         => isset( $m['url_key'] ) ? $m['url_key'] : '',
					'plugin'          => $culprit_file ? $culprit_file : $culprit_slug,
					'action'          => $action,
					'note'            => $note,
					'acknowledged'    => 0,
				)
			);

			self::maybe_email( $type, $b, $ctx, $m, $culprit_slug, $culprit_file, $action, $event_id );
		}
	}

	/**
	 * Increment and return the breach count for a type+culprit within a rolling
	 * one-hour window. Decoupled from event logging so the alert rate-limit cannot
	 * suppress the signal auto-disable depends on.
	 *
	 * @param string $type Breach type.
	 * @param string $file Culprit plugin file (or '').
	 * @return int The new count.
	 */
	private static function bump_hits( $type, $file ) {
		$key = 'flexmior_perf_hits_' . $type . '_' . md5( (string) $file );
		$n   = (int) get_transient( $key ) + 1;
		set_transient( $key, $n, HOUR_IN_SECONDS );
		return $n;
	}

	/**
	 * Clear the breach counter for a type+culprit.
	 *
	 * @param string $type Breach type.
	 * @param string $file Culprit plugin file.
	 * @return void
	 */
	private static function reset_hits( $type, $file ) {
		delete_transient( 'flexmior_perf_hits_' . $type . '_' . md5( (string) $file ) );
	}

	/**
	 * Whether a breach of this type should be logged now, honouring the chosen
	 * alert frequency.
	 *
	 * @param string $type Breach type.
	 * @return bool
	 */
	private static function should_log( $type ) {
		$freq = (string) get_option( 'flexmior_perf_alert_freq', 'hourly' );
		if ( 'always' === $freq ) {
			return true;
		}
		$ttl = ( 'event' === $freq ) ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS;
		$key = 'flexmior_perf_seen_' . $type;
		if ( get_transient( $key ) ) {
			return false;
		}
		set_transient( $key, 1, $ttl );
		return true;
	}

	/**
	 * Decide whether an auto-disable is warranted: severe (critical memory) or
	 * sustained (enough recent events for the same culprit).
	 *
	 * @param string $type Breach type.
	 * @param string $file Culprit plugin file.
	 * @param int    $hits Breaches counted for this type+culprit in the window.
	 * @return bool
	 */
	private static function may_auto_disable( $type, $file, $hits ) {
		if ( in_array( $file, self::protected_plugins(), true ) ) {
			return false;
		}
		// Memory has no reliable per-plugin owner (PHP cannot split it), so the
		// "culprit" on a memory breach is only the heaviest plugin by DB/HTTP time,
		// which may not be the memory hog at all. Never auto-disable on memory —
		// warn and email instead. Auto-disable is for DB/HTTP/time breaches, where
		// the attribution points at the plugin actually doing the work.
		if ( 'memory' === $type ) {
			return false;
		}
		$needed = max( 2, (int) get_option( 'flexmior_perf_auto_hits', 5 ) );
		return $hits >= $needed;
	}

	/**
	 * Best guess at which plugin caused this breach.
	 *
	 * @param array $m Metrics.
	 * @return string Plugin slug, or ''.
	 */
	private static function resolve_culprit( $m ) {
		if ( ! empty( $m['top_plugin'] ) ) {
			return (string) $m['top_plugin'];
		}
		$top = Flexmior_Perf_Store::top_plugins( 1, 1 );
		if ( $top && isset( $top[0]->plugin ) ) {
			return (string) $top[0]->plugin;
		}
		return '';
	}

	/**
	 * Resolve a plugin folder slug to its main plugin file (slug/main.php).
	 *
	 * @param string $slug Folder slug.
	 * @return string Plugin file, or '' when not found.
	 */
	public static function slug_to_plugin_file( $slug ) {
		$slug = trim( (string) $slug, '/' );
		if ( '' === $slug ) {
			return '';
		}
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		foreach ( array_keys( get_plugins() ) as $file ) {
			if ( 0 === strpos( $file, $slug . '/' ) ) {
				return $file;
			}
		}
		return '';
	}

	/**
	 * Deactivate a plugin and quarantine it so it stays down.
	 *
	 * @param string $file   Plugin file (slug/main.php).
	 * @param string $reason 'auto' or 'manual'.
	 * @return bool Whether it was disabled.
	 */
	public static function disable_plugin( $file, $reason = 'manual' ) {
		if ( '' === $file || in_array( $file, self::protected_plugins(), true ) ) {
			return false;
		}
		if ( ! function_exists( 'deactivate_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		deactivate_plugins( $file, true );
		self::quarantine_add( $file );
		return true;
	}

	/**
	 * Re-enable a quarantined plugin.
	 *
	 * @param string $file Plugin file.
	 * @return bool
	 */
	public static function reactivate_plugin( $file ) {
		if ( '' === $file ) {
			return false;
		}
		self::quarantine_remove( $file );
		if ( ! function_exists( 'activate_plugin' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$res = activate_plugin( $file );
		return ! is_wp_error( $res );
	}

	/**
	 * Add a plugin to the quarantine list.
	 *
	 * @param string $file Plugin file.
	 * @return void
	 */
	public static function quarantine_add( $file ) {
		$list = self::quarantined();
		if ( ! in_array( $file, $list, true ) ) {
			$list[] = $file;
			update_option( self::QUARANTINE_OPTION, array_values( $list ), false );
		}
	}

	/**
	 * Remove a plugin from the quarantine list.
	 *
	 * @param string $file Plugin file.
	 * @return void
	 */
	public static function quarantine_remove( $file ) {
		$list = array_values( array_diff( self::quarantined(), array( $file ) ) );
		update_option( self::QUARANTINE_OPTION, $list, false );
	}

	/**
	 * The quarantine list.
	 *
	 * @return string[]
	 */
	public static function quarantined() {
		$list = get_option( self::QUARANTINE_OPTION, array() );
		return is_array( $list ) ? $list : array();
	}

	/**
	 * Email the admin about a breach, throttled so a storm cannot flood the inbox.
	 *
	 * @return void
	 */
	private static function maybe_email( $type, $b, $ctx, $m, $slug, $file, $action, $event_id ) {
		if ( ! get_option( 'flexmior_perf_email_on', 0 ) ) {
			return;
		}
		// Always email a real auto-disable; throttle ordinary alerts.
		if ( 'disabled' !== $action ) {
			if ( get_transient( 'flexmior_perf_email_gap' ) ) {
				return;
			}
			set_transient( 'flexmior_perf_email_gap', 1, 15 * MINUTE_IN_SECONDS );
		}

		$to = get_option( 'flexmior_perf_email_to', '' );
		$to = is_email( $to ) ? $to : get_option( 'admin_email' );
		if ( ! is_email( $to ) ) {
			return;
		}

		$site    = wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES );
		$labels  = self::type_labels();
		$label   = isset( $labels[ $type ] ) ? $labels[ $type ] : $type;
		$subject = sprintf(
			/* translators: 1: site name, 2: breach label */
			__( '[%1$s] Load warning: %2$s', 'flexible-minimum-order' ),
			$site,
			$label
		);

		$lines   = array();
		/* translators: %s: the kind of threshold crossed (memory, slow request, etc.) */
		$lines[] = sprintf( __( 'A %s threshold was crossed on your site.', 'flexible-minimum-order' ), $label );
		$lines[] = '';
		/* translators: 1: measured value, 2: configured threshold */
		$lines[] = sprintf( __( 'Measured: %1$s (threshold %2$s)', 'flexible-minimum-order' ), self::format_value( $type, $b['value'] ), self::format_value( $type, $b['threshold'] ) );
		/* translators: 1: request URL/path, 2: request context (front, admin, ajax…) */
		$lines[] = sprintf( __( 'Request: %1$s (%2$s)', 'flexible-minimum-order' ), isset( $m['url_key'] ) ? $m['url_key'] : '-', $ctx );
		if ( $slug ) {
			/* translators: %s: plugin folder name most likely responsible */
			$lines[] = sprintf( __( 'Most likely cause: %s', 'flexible-minimum-order' ), $slug );
		}
		$lines[] = '';
		if ( 'disabled' === $action ) {
			/* translators: %s: the plugin that was disabled */
			$lines[] = sprintf( __( 'ShopBoost automatically disabled "%s" to protect the site.', 'flexible-minimum-order' ), $file ? $file : $slug );
			$lines[] = __( 'Re-enable it from ShopBoost → Health & Load once the cause is fixed.', 'flexible-minimum-order' );
		} else {
			$lines[] = __( 'Open ShopBoost → Health & Load to see the details.', 'flexible-minimum-order' );
		}
		$lines[] = admin_url( 'admin.php?page=flexible-minimum-order-health' );

		wp_mail( $to, $subject, implode( "\n", $lines ) );
	}

	// ── Admin notice + endpoints ─────────────────────────────────────────────────

	/**
	 * Show a dismissible notice when there are fresh overload events.
	 *
	 * @return void
	 */
	public static function admin_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		// On the Health & Load page itself the warnings are already on screen, so
		// the banner is just noise and its "Review" would point at the page you are
		// already looking at. Show it on other admin screens only.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'] ) && 'flexible-minimum-order-health' === sanitize_key( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}
		$count = Flexmior_Perf_Store::unacknowledged_count();
		if ( $count < 1 ) {
			return;
		}
		$events = Flexmior_Perf_Store::recent_events( 1 );
		$latest = $events ? $events[0] : null;
		// Land straight on the list of warnings, not just the top of the page.
		$url    = admin_url( 'admin.php?page=flexible-minimum-order-health#fmo-perf-events' );
		$labels = self::type_labels();
		?>
		<div class="notice notice-warning is-dismissible">
			<p>
				<strong><?php esc_html_e( 'ShopBoost — Health & Load', 'flexible-minimum-order' ); ?>:</strong>
				<?php
				printf(
					/* translators: %d: number of events */
					esc_html( _n( '%d server-load warning recorded.', '%d server-load warnings recorded.', $count, 'flexible-minimum-order' ) ),
					(int) $count
				);
				if ( $latest ) {
					$lbl = isset( $labels[ $latest->type ] ) ? $labels[ $latest->type ] : $latest->type;
					/* translators: %s: the most recent warning's label */
					echo ' ' . esc_html( sprintf( __( 'Latest: %s.', 'flexible-minimum-order' ), $lbl ) );
					if ( ! empty( $latest->plugin ) && 'ask' === self::mode() && 'disabled' !== $latest->action ) {
						$slug = strtok( (string) $latest->plugin, '/' );
						/* translators: %s: plugin folder name most likely responsible */
						echo ' ' . esc_html( sprintf( __( 'Likely cause: %s.', 'flexible-minimum-order' ), $slug ) );
					}
				}
				?>
				<a href="<?php echo esc_url( $url ); ?>" class="button button-small" style="margin-left:6px;"><?php esc_html_e( 'Review', 'flexible-minimum-order' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Single admin-ajax entry point for the dashboard actions.
	 *
	 * @return void
	 */
	public static function ajax_action() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions.', 'flexible-minimum-order' ) ), 403 );
		}
		if ( ! check_ajax_referer( 'flexmior_perf', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page.', 'flexible-minimum-order' ) ), 403 );
		}

		$do   = isset( $_POST['do'] ) ? sanitize_key( wp_unslash( $_POST['do'] ) ) : '';
		$file = isset( $_POST['plugin'] ) ? sanitize_text_field( wp_unslash( $_POST['plugin'] ) ) : '';

		switch ( $do ) {
			case 'disable':
				if ( self::disable_plugin( $file, 'manual' ) ) {
					wp_send_json_success( array( 'message' => __( 'Plugin disabled and quarantined.', 'flexible-minimum-order' ) ) );
				}
				wp_send_json_error( array( 'message' => __( 'This plugin is protected or could not be disabled.', 'flexible-minimum-order' ) ) );
				break;

			case 'reactivate':
				if ( self::reactivate_plugin( $file ) ) {
					wp_send_json_success( array( 'message' => __( 'Plugin re-enabled.', 'flexible-minimum-order' ) ) );
				}
				wp_send_json_error( array( 'message' => __( 'Could not re-enable the plugin.', 'flexible-minimum-order' ) ) );
				break;

			case 'profile_now':
				set_transient( 'flexmior_perf_profile_once', 1, 10 * MINUTE_IN_SECONDS );
				wp_send_json_success( array( 'message' => __( 'The next front-end request will be profiled.', 'flexible-minimum-order' ) ) );
				break;

			case 'acknowledge':
				Flexmior_Perf_Store::acknowledge_all();
				wp_send_json_success( array( 'message' => __( 'Warnings cleared.', 'flexible-minimum-order' ) ) );
				break;

			case 'clear_data':
				Flexmior_Perf_Store::truncate_all();
				wp_send_json_success( array( 'message' => __( 'Monitoring data cleared.', 'flexible-minimum-order' ) ) );
				break;

			case 'reco_toggle':
				$key  = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( $_POST['key'] ) ) : '';
				$done = ! empty( $_POST['done'] );
				if ( Flexmior_Perf_Advisor::set_done( $key, $done ) ) {
					$p = Flexmior_Perf_Advisor::progress();
					wp_send_json_success( array( 'done' => $p['done'], 'total' => $p['total'] ) );
				}
				wp_send_json_error( array( 'message' => __( 'Unknown recommendation.', 'flexible-minimum-order' ) ) );
				break;

			case 'killswitch_on':
				$res = Flexmior_Perf_Killswitch::install();
				if ( is_wp_error( $res ) ) {
					wp_send_json_error( array( 'message' => $res->get_error_message() ) );
				}
				wp_send_json_success( array( 'message' => __( 'Recovery guard installed.', 'flexible-minimum-order' ) ) );
				break;

			case 'killswitch_off':
				Flexmior_Perf_Killswitch::remove();
				wp_send_json_success( array( 'message' => __( 'Recovery guard removed.', 'flexible-minimum-order' ) ) );
				break;
		}

		wp_send_json_error( array( 'message' => __( 'Unknown action.', 'flexible-minimum-order' ) ) );
	}

	// ── Formatting helpers ───────────────────────────────────────────────────────

	/**
	 * Human labels for breach types.
	 *
	 * @return array
	 */
	public static function type_labels() {
		return array(
			'memory'  => __( 'High memory use', 'flexible-minimum-order' ),
			'time'    => __( 'Slow request', 'flexible-minimum-order' ),
			'queries' => __( 'Too many database queries', 'flexible-minimum-order' ),
			'http'    => __( 'Slow external requests', 'flexible-minimum-order' ),
		);
	}

	/**
	 * Format a metric value for display per type.
	 *
	 * @param string $type  Type.
	 * @param int    $value Value.
	 * @return string
	 */
	public static function format_value( $type, $value ) {
		switch ( $type ) {
			case 'memory':
				return $value . '%';
			case 'time':
			case 'http':
				return number_format_i18n( $value ) . ' ms';
			case 'queries':
				return number_format_i18n( $value );
		}
		return (string) $value;
	}
}
