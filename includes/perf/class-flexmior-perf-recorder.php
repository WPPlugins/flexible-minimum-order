<?php
/**
 * Health & Load Guard — per-request recorder.
 *
 * Measures what one request cost (time, peak memory, DB queries, external HTTP)
 * and, on a sampled subset, attributes the DB and HTTP cost to the plugin that
 * caused it. Everything here must be cheap and must never disturb the request:
 * the whole run is wrapped so a failure in the monitor is swallowed, logged and
 * forgotten rather than shown to a customer.
 *
 * Why only DB + external HTTP are attributed per plugin: those are the two costs
 * that can be tied to an exact origin safely (a query's and an HTTP call's own
 * backtrace), and they are precisely what exhausts PHP-FPM workers — a slow
 * remote API holds a worker open far longer than any amount of local PHP. Memory
 * cannot be split per plugin reliably, so it is reported per request, not blamed.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Perf recorder.
 */
class Flexmior_Perf_Recorder {

	/**
	 * Seconds spent inside this class's own profiling work on the current request.
	 *
	 * @var float
	 */
	private $profiling_overhead = 0.0;

	/**
	 * Whether this request is being profiled (per-plugin attribution on).
	 *
	 * @var bool
	 */
	private $profiling = false;

	/**
	 * Running total of external HTTP calls.
	 *
	 * @var int
	 */
	private $http_calls = 0;

	/**
	 * Running total of external HTTP time, seconds.
	 *
	 * @var float
	 */
	private $http_time = 0.0;

	/**
	 * Stack of [start_time, plugin_slug] for in-flight HTTP calls.
	 *
	 * @var array
	 */
	private $http_stack = array();

	/**
	 * Per-plugin HTTP time, seconds, keyed by slug.
	 *
	 * @var array<string,float>
	 */
	private $http_by_plugin = array();

	/**
	 * Per-plugin HTTP call count, keyed by slug.
	 *
	 * @var array<string,int>
	 */
	private $http_calls_by_plugin = array();

	/**
	 * Absolute path of the plugins directory, with trailing slash.
	 *
	 * @var string
	 */
	private $plugins_dir;

	/**
	 * Wire the hooks. Called as early as the feature can manage.
	 *
	 * @return void
	 */
	public function boot() {
		// WP-CLI is not what this feature protects: it consumes no PHP-FPM worker,
		// runs with no memory limit by default, and is meant to run long (imports,
		// cron batches, backups). Measuring it would skew the figures and could
		// raise slow/query warnings — or, in automatic mode, disable a plugin —
		// because of a nightly batch job. Leave CLI alone entirely.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return;
		}

		$this->plugins_dir = wp_normalize_path( WP_PLUGIN_DIR ) . '/';
		$this->profiling   = $this->decide_profiling();

		// HTTP timing is always on (cheap: two closures around calls that are, by
		// definition, already the slow part of the request).
		add_action( 'http_api_debug', array( $this, 'on_http_debug' ), 10, 5 );
		add_filter( 'pre_http_request', array( $this, 'on_http_start' ), 1, 3 );

		if ( $this->profiling ) {
			// WordPress logs queries (with timing) only when the SAVEQUERIES
			// constant is truthy — the wpdb property that looks like it controls
			// this does not, and writing to it only raises a notice. Define the
			// constant for this profiled request so every query from here to
			// shutdown is logged and can be attributed. If wp-config already fixed
			// the constant we respect that and collect whatever is available.
			if ( ! defined( 'SAVEQUERIES' ) ) {
				define( 'SAVEQUERIES', true );
			}
			add_filter( 'log_query_custom_data', array( $this, 'tag_query_origin' ), 10, 5 );
		}

		// Last thing to run: measure and store.
		add_action( 'shutdown', array( $this, 'on_shutdown' ), PHP_INT_MAX );
	}

	/**
	 * Whether to profile this request.
	 *
	 * @return bool
	 */
	private function decide_profiling() {
		// A one-shot forced by the "Profile the next visit" button wins — but only
		// on a real front-end pageview, so a background heartbeat/ajax request does
		// not quietly consume it before the admin loads a storefront page.
		if ( get_transient( 'flexmior_perf_profile_once' ) ) {
			$is_front_view = ( ! is_admin()
				&& ! ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() )
				&& ! ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() )
				&& ( ! defined( 'REST_REQUEST' ) || ! REST_REQUEST )
				&& isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' === strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) );
			if ( $is_front_view ) {
				delete_transient( 'flexmior_perf_profile_once' );
				return true;
			}
		}
		$rate = (int) get_option( 'flexmior_perf_profile_rate', 5 );
		$rate = max( 0, min( 100, $rate ) );
		if ( 0 === $rate ) {
			return false;
		}
		return wp_rand( 1, 100 ) <= $rate;
	}

	// ── HTTP attribution ───────────────────────────────────────────────────────

	/**
	 * Mark the start of an outbound HTTP call. Returns the short-circuit value it
	 * was given, unchanged — this filter only observes.
	 *
	 * @param mixed  $preempt Whatever a prior filter decided (usually false).
	 * @param array  $args    Request args.
	 * @param string $url     Target URL.
	 * @return mixed
	 */
	public function on_http_start( $preempt, $args = array(), $url = '' ) {
		$slug             = $this->profiling ? $this->caller_plugin() : '';
		$this->http_stack[] = array( microtime( true ), $slug );
		return $preempt;
	}

	/**
	 * Mark the end of an outbound HTTP call.
	 *
	 * @param mixed  $response Response or WP_Error.
	 * @param string $context  'response' etc.
	 * @param string $class    Transport class.
	 * @param array  $args     Request args.
	 * @param string $url      Target URL.
	 * @return void
	 */
	public function on_http_debug( $response, $context = '', $class = '', $args = array(), $url = '' ) {
		$frame = array_pop( $this->http_stack );
		$this->http_calls++;
		if ( ! is_array( $frame ) ) {
			return;
		}
		$elapsed          = max( 0, microtime( true ) - $frame[0] );
		$this->http_time += $elapsed;
		$slug             = $frame[1];
		if ( '' !== $slug ) {
			$this->http_by_plugin[ $slug ]       = ( $this->http_by_plugin[ $slug ] ?? 0 ) + $elapsed;
			$this->http_calls_by_plugin[ $slug ] = ( $this->http_calls_by_plugin[ $slug ] ?? 0 ) + 1;
		}
	}

	// ── Query attribution ────────────────────────────────────────────────────────

	/**
	 * Tag each logged query with the plugin that issued it. Runs only while
	 * profiling (save_queries on). The returned value is stored as the query's
	 * custom data and read back at shutdown.
	 *
	 * @param mixed  $data       Existing custom data.
	 * @param string $query      SQL.
	 * @param float  $query_time Duration.
	 * @param string $callstack  Caller summary.
	 * @param float  $query_start Start time.
	 * @return array
	 */
	public function tag_query_origin( $data, $query = '', $query_time = 0, $callstack = '', $query_start = 0 ) {
		return array( 'fmo_plugin' => $this->caller_plugin() );
	}

	/**
	 * The plugin slug nearest on the call stack, or '' when the origin is core,
	 * a theme, or this plugin itself.
	 *
	 * @return string
	 */
	private function caller_plugin() {
		// A backtrace per query is not free, and on a profiled request it is the single
		// biggest thing this class adds to the page. Time it so record() can take it
		// back out before the result is compared against the slow-request threshold.
		$overhead_start = microtime( true );

		// Args are dropped to keep this light; we only read file paths.
		$frames = debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS, 40 ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace
		foreach ( $frames as $f ) {
			if ( empty( $f['file'] ) ) {
				continue;
			}
			$file = wp_normalize_path( $f['file'] );
			if ( 0 !== strpos( $file, $this->plugins_dir ) ) {
				continue;
			}
			$rest = substr( $file, strlen( $this->plugins_dir ) );
			$slug = strtok( $rest, '/' );
			if ( ! $slug || 'flexible-minimum-order' === $slug ) {
				continue; // Don't blame the monitor for the work it is measuring.
			}
			$this->profiling_overhead += microtime( true ) - $overhead_start;
			return $slug;
		}

		$this->profiling_overhead += microtime( true ) - $overhead_start;
		return '';
	}

	// ── Shutdown ─────────────────────────────────────────────────────────────────

	/**
	 * Compute the request's cost and persist it. Fail-safe.
	 *
	 * @return void
	 */
	public function on_shutdown() {
		try {
			$this->record();
		} catch ( \Throwable $e ) {
			// A monitor must never surface. Note it for the log and move on.
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				error_log( 'ShopBoost perf recorder: ' . $e->getMessage() ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			}
		}
	}

	/**
	 * The real work of on_shutdown().
	 *
	 * @return void
	 */
	private function record() {
		global $wpdb;

		$start    = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime( true );

		// Take the profiler's own cost back out. Per-plugin attribution only exists on
		// profiled requests, which are also the only requests this class slows down —
		// so without this the monitor could trip its own auto-disable on a page that is
		// only slow because it was being measured.
		$duration = (int) round( ( ( microtime( true ) - $start ) - $this->profiling_overhead ) * 1000 );
		$duration = max( 0, $duration );
		$mem_peak = memory_get_peak_usage( true );
		$mem_lim  = $this->memory_limit_bytes();
		$ctx      = $this->context();
		$queries  = isset( $wpdb->num_queries ) ? (int) $wpdb->num_queries : 0;

		// Per-plugin attribution (profiled requests only).
		$by_plugin = array();
		$query_ms  = 0;
		if ( $this->profiling && isset( $wpdb->queries ) && is_array( $wpdb->queries ) ) {
			foreach ( $wpdb->queries as $q ) {
				$qtime     = isset( $q[1] ) ? (float) $q[1] : 0.0;
				$query_ms += $qtime * 1000;
				$slug      = '';
				if ( isset( $q[4]['fmo_plugin'] ) ) {
					$slug = (string) $q[4]['fmo_plugin'];
				}
				if ( '' === $slug ) {
					continue;
				}
				if ( ! isset( $by_plugin[ $slug ] ) ) {
					$by_plugin[ $slug ] = array( 'queries' => 0, 'query_ms' => 0.0, 'http_calls' => 0, 'http_ms' => 0.0 );
				}
				$by_plugin[ $slug ]['queries']  += 1;
				$by_plugin[ $slug ]['query_ms'] += $qtime * 1000;
			}
		}
		// Fold HTTP attribution in.
		foreach ( $this->http_by_plugin as $slug => $secs ) {
			if ( ! isset( $by_plugin[ $slug ] ) ) {
				$by_plugin[ $slug ] = array( 'queries' => 0, 'query_ms' => 0.0, 'http_calls' => 0, 'http_ms' => 0.0 );
			}
			$by_plugin[ $slug ]['http_ms']    += $secs * 1000;
			$by_plugin[ $slug ]['http_calls'] += (int) ( $this->http_calls_by_plugin[ $slug ] ?? 0 );
		}

		// Heaviest plugin this request, by attributed time.
		$top_plugin    = '';
		$top_plugin_ms = 0;
		foreach ( $by_plugin as $slug => $m ) {
			$t = (int) round( $m['query_ms'] + $m['http_ms'] );
			$m['time_ms']       = $t;
			$by_plugin[ $slug ] = $m;
			if ( $t > $top_plugin_ms ) {
				$top_plugin_ms = $t;
				$top_plugin    = $slug;
			}
		}

		$thresholds = Flexmior_Perf_Guard::thresholds();
		$slow_limit = ( 'admin' === $ctx || 'ajax' === $ctx ) ? $thresholds['time_admin'] : $thresholds['time_front'];
		$is_slow    = $duration >= $slow_limit;

		// Volume control: never drop a slow request or an admin request, but sample
		// the ordinary front-end ones so a busy shop is not writing a row per hit.
		if ( ! $this->should_record( $ctx, $is_slow ) ) {
			// Still let the guard see the live metrics even on an unrecorded hit.
			Flexmior_Perf_Guard::evaluate( $this->metrics( $duration, $mem_peak, $mem_lim, $queries, $query_ms, $ctx, $top_plugin ) );
			return;
		}

		$sample = array(
			'ts'            => gmdate( 'Y-m-d H:i:s' ),
			'ctx'           => $ctx,
			'url_key'       => $this->url_key( $ctx ),
			'duration_ms'   => $duration,
			'mem_peak'      => $mem_peak,
			'mem_limit'     => $mem_lim,
			'queries'       => $queries,
			'query_ms'      => (int) round( $query_ms ),
			'http_calls'    => $this->http_calls,
			'http_ms'       => (int) round( $this->http_time * 1000 ),
			'user_type'     => $this->user_type(),
			'is_slow'       => $is_slow ? 1 : 0,
			'profiled'      => $this->profiling ? 1 : 0,
			'top_plugin'    => $top_plugin,
			'top_plugin_ms' => $top_plugin_ms,
		);
		Flexmior_Perf_Store::insert_sample( $sample );

		if ( $this->profiling && $by_plugin ) {
			Flexmior_Perf_Store::add_plugin_rollup( gmdate( 'Y-m-d H:00:00' ), $by_plugin );
		}

		Flexmior_Perf_Guard::evaluate( $this->metrics( $duration, $mem_peak, $mem_lim, $queries, $query_ms, $ctx, $top_plugin ) );
	}

	/**
	 * Package the live metrics for the guard.
	 *
	 * @return array
	 */
	private function metrics( $duration, $mem_peak, $mem_lim, $queries, $query_ms, $ctx, $top_plugin ) {
		return array(
			'duration_ms' => $duration,
			'mem_peak'    => $mem_peak,
			'mem_limit'   => $mem_lim,
			'mem_pct'     => $mem_lim > 0 ? (int) round( $mem_peak / $mem_lim * 100 ) : 0,
			'queries'     => $queries,
			'query_ms'    => (int) round( $query_ms ),
			'http_calls'  => $this->http_calls,
			'http_ms'     => (int) round( $this->http_time * 1000 ),
			'ctx'         => $ctx,
			'url_key'     => $this->url_key( $ctx ),
			'top_plugin'  => $top_plugin,
		);
	}

	/**
	 * Whether this request should be written to the samples table.
	 *
	 * @param string $ctx     Request context.
	 * @param bool   $is_slow Whether it crossed the slow threshold.
	 * @return bool
	 */
	private function should_record( $ctx, $is_slow ) {
		if ( $is_slow || 'admin' === $ctx || 'cron' === $ctx ) {
			return true;
		}
		$pct = (int) get_option( 'flexmior_perf_sample_pct', 25 );
		$pct = max( 1, min( 100, $pct ) );
		if ( 100 === $pct ) {
			return true;
		}
		return wp_rand( 1, 100 ) <= $pct;
	}

	// ── Context helpers ──────────────────────────────────────────────────────────

	/**
	 * Which kind of request this is.
	 *
	 * @return string
	 */
	private function context() {
		if ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) {
			return 'cron';
		}
		if ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) {
			return 'ajax';
		}
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return 'rest';
		}
		if ( is_admin() ) {
			return 'admin';
		}
		return 'front';
	}

	/**
	 * A short, safe label for where the request went.
	 *
	 * @param string $ctx Context.
	 * @return string
	 */
	private function url_key( $ctx ) {
		if ( 'admin' === $ctx || 'ajax' === $ctx ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$page = isset( $_REQUEST['page'] ) ? sanitize_key( wp_unslash( $_REQUEST['page'] ) ) : '';
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
			$base   = basename( isset( $_SERVER['SCRIPT_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) : 'admin' );
			$label  = $base;
			if ( $action ) {
				$label .= '?action=' . $action;
			} elseif ( $page ) {
				$label .= '?page=' . $page;
			}
			return substr( $label, 0, 190 );
		}
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$uri = (string) wp_parse_url( $uri, PHP_URL_PATH );
		$uri = sanitize_text_field( $uri );
		return substr( '' !== $uri ? $uri : '/', 0, 190 );
	}

	/**
	 * Coarse visitor class.
	 *
	 * @return string
	 */
	private function user_type() {
		if ( ! is_user_logged_in() ) {
			return 'guest';
		}
		return current_user_can( 'manage_options' ) ? 'admin' : 'user';
	}

	/**
	 * The PHP memory limit in bytes (0 when unlimited/unknown).
	 *
	 * @return int
	 */
	private function memory_limit_bytes() {
		$raw = trim( (string) ini_get( 'memory_limit' ) );
		if ( '' === $raw || '-1' === $raw ) {
			return 0;
		}
		$unit = strtolower( substr( $raw, -1 ) );
		$val  = (int) $raw;
		switch ( $unit ) {
			case 'g':
				$val *= 1024;
				// Fall through.
			case 'm':
				$val *= 1024;
				// Fall through.
			case 'k':
				$val *= 1024;
		}
		return (int) $val;
	}

	/**
	 * The live figures for this request so far — used by the admin bar renderer.
	 *
	 * @return array
	 */
	public function live_snapshot() {
		$start   = isset( $_SERVER['REQUEST_TIME_FLOAT'] ) ? (float) $_SERVER['REQUEST_TIME_FLOAT'] : microtime( true );
		$mem_lim = $this->memory_limit_bytes();
		$mem     = memory_get_peak_usage( true );
		global $wpdb;
		return array(
			'duration_ms' => (int) round( ( microtime( true ) - $start ) * 1000 ),
			'mem_peak'    => $mem,
			'mem_limit'   => $mem_lim,
			'mem_pct'     => $mem_lim > 0 ? (int) round( $mem / $mem_lim * 100 ) : 0,
			'queries'     => isset( $wpdb->num_queries ) ? (int) $wpdb->num_queries : 0,
			'http_calls'  => $this->http_calls,
			'http_ms'     => (int) round( $this->http_time * 1000 ),
		);
	}
}
