<?php
/**
 * Health & Load Guard feature module.
 *
 * Measures what every request costs, attributes the database and external-HTTP
 * cost to the plugin that caused it, warns when thresholds are crossed, and —
 * when the admin allows it — disables and quarantines a culprit plugin so the
 * site stays up. A companion must-use plugin provides recovery for a site that
 * has already gone down.
 *
 * The module is inert when switched off: it registers no hooks, writes nothing,
 * and leaves no recorder on the request.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Perf monitor feature.
 */
class Flexmior_Feature_Perf_Monitor extends Flexmior_Feature {

	/**
	 * Daily cleanup cron hook.
	 */
	const PRUNE_HOOK = 'flexmior_perf_prune';

	/**
	 * The live recorder for this request, for the admin-bar snapshot.
	 *
	 * @var Flexmior_Perf_Recorder|null
	 */
	private static $recorder = null;

	/**
	 * Feature id → option flexmior_feature_perf_monitor_enabled.
	 *
	 * @return string
	 */
	public function id() {
		return 'perf_monitor';
	}

	/**
	 * Wire the monitor. Only called when the feature is enabled.
	 *
	 * @return void
	 */
	public function register_hooks() {
		// Start measuring as early as we are allowed to.
		self::$recorder = new Flexmior_Perf_Recorder();
		self::$recorder->boot();

		// Admin surface: warnings and the dashboard's endpoints.
		Flexmior_Perf_Guard::init();

		// Live indicator in the toolbar (front and admin) for logged-in admins.
		if ( get_option( 'flexmior_perf_adminbar', 1 ) ) {
			add_action( 'admin_bar_menu', array( $this, 'admin_bar_node' ), 100 );
			add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_bar' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_bar' ) );
		}

		// Daily housekeeping.
		add_action( self::PRUNE_HOOK, array( $this, 'prune' ) );
		if ( ! wp_next_scheduled( self::PRUNE_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::PRUNE_HOOK );
		}
	}

	/**
	 * The recorder for this request, if the feature is active.
	 *
	 * @return Flexmior_Perf_Recorder|null
	 */
	public static function recorder() {
		return self::$recorder;
	}

	/**
	 * Prune old data.
	 *
	 * @return void
	 */
	public function prune() {
		$raw = (int) get_option( 'flexmior_perf_retain_days', 7 );
		Flexmior_Perf_Store::prune( max( 1, $raw ), 90 );
	}

	/**
	 * Enqueue the tiny admin-bar stylesheet.
	 *
	 * @return void
	 */
	public function enqueue_bar() {
		if ( ! is_admin_bar_showing() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_enqueue_style( 'flexmior-perf-bar', FLEXMIOR_PLUGIN_URL . 'assets/perf-monitor.css', array(), FLEXMIOR_VERSION );
	}

	/**
	 * Add the live load indicator to the toolbar.
	 *
	 * @param WP_Admin_Bar $bar Toolbar.
	 * @return void
	 */
	public function admin_bar_node( $bar ) {
		if ( ! current_user_can( 'manage_options' ) || ! self::$recorder ) {
			return;
		}
		$s  = self::$recorder->live_snapshot();
		$th = Flexmior_Perf_Guard::thresholds();

		// Colour by the worst of the live signals.
		$level = 'ok';
		if ( $s['mem_limit'] > 0 && $s['mem_pct'] >= $th['mem_pct_critical'] ) {
			$level = 'crit';
		} elseif ( $s['mem_limit'] > 0 && $s['mem_pct'] >= $th['mem_pct'] ) {
			$level = 'warn';
		}

		$mem_txt = $s['mem_limit'] > 0 ? $s['mem_pct'] . '%' : size_format( $s['mem_peak'] );
		$title   = '<span class="fmo-perf-dot fmo-perf-' . esc_attr( $level ) . '"></span>'
			. '<span class="fmo-perf-bar-label">' . esc_html( $mem_txt ) . '</span>';

		$bar->add_node(
			array(
				'id'    => 'flexmior-perf',
				'title' => $title,
				'href'  => admin_url( 'admin.php?page=flexible-minimum-order-health' ),
				'meta'  => array( 'title' => __( 'ShopBoost — server load', 'flexible-minimum-order' ) ),
			)
		);

		$rows = array(
			/* translators: 1: peak memory used, 2: PHP memory limit */
			sprintf( __( 'Memory: %1$s of %2$s', 'flexible-minimum-order' ), size_format( $s['mem_peak'] ), $s['mem_limit'] > 0 ? size_format( $s['mem_limit'] ) : '∞' ),
			/* translators: %s: request duration in milliseconds */
			sprintf( __( 'This request: %s ms', 'flexible-minimum-order' ), number_format_i18n( $s['duration_ms'] ) ),
			/* translators: %s: number of database queries */
			sprintf( __( 'DB queries: %s', 'flexible-minimum-order' ), number_format_i18n( $s['queries'] ) ),
		);
		if ( $s['http_calls'] > 0 ) {
			/* translators: 1: number of external calls, 2: total time in milliseconds */
			$rows[] = sprintf( __( 'External calls: %1$s (%2$s ms)', 'flexible-minimum-order' ), number_format_i18n( $s['http_calls'] ), number_format_i18n( $s['http_ms'] ) );
		}
		foreach ( $rows as $i => $row ) {
			$bar->add_node(
				array(
					'id'     => 'flexmior-perf-' . $i,
					'parent' => 'flexmior-perf',
					'title'  => esc_html( $row ),
				)
			);
		}
	}
}
