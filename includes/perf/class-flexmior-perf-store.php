<?php
/**
 * Health & Load Guard — storage layer.
 *
 * Owns the three tables the monitor writes to and every read the admin screen
 * needs. Kept deliberately small: raw per-request samples are pruned after a
 * short retention window, while the per-plugin picture lives in an hourly
 * rollup that never grows with traffic.
 *
 * Every write is wrapped by the callers in a way that must never disturb the
 * request that produced it — a monitor that throws is worse than no monitor.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Perf storage.
 */
class Flexmior_Perf_Store {

	/**
	 * Schema version, bumped when a table changes so install can re-run dbDelta.
	 */
	const SCHEMA_VERSION = 1;

	/**
	 * Option holding the installed schema version.
	 */
	const SCHEMA_OPTION = 'flexmior_perf_schema';

	/**
	 * Raw per-request samples table.
	 *
	 * @return string
	 */
	public static function samples_table() {
		global $wpdb;
		return $wpdb->prefix . 'flexmior_perf_samples';
	}

	/**
	 * Per-plugin hourly rollup table.
	 *
	 * @return string
	 */
	public static function plugins_table() {
		global $wpdb;
		return $wpdb->prefix . 'flexmior_perf_plugins';
	}

	/**
	 * Overload events table.
	 *
	 * @return string
	 */
	public static function events_table() {
		global $wpdb;
		return $wpdb->prefix . 'flexmior_perf_events';
	}

	/**
	 * Create or migrate the tables. Safe to call repeatedly.
	 *
	 * @return void
	 */
	/**
	 * Whether both perf tables are present.
	 *
	 * @return bool
	 */
	private static function tables_exist() {
		global $wpdb;
		foreach ( array( self::samples_table(), self::plugins_table() ) as $table ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
				return false;
			}
		}
		return true;
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// Re-run on a schema bump. SCHEMA_OPTION was written here but never read back,
		// so a new column would never have reached an existing install.
		$installed = get_option( self::SCHEMA_OPTION, '0' );
		if ( version_compare( (string) $installed, (string) self::SCHEMA_VERSION, '>=' ) && self::tables_exist() ) {
			return;
		}
		$charset = $wpdb->get_charset_collate();

		$samples = self::samples_table();
		$plugins = self::plugins_table();
		$events  = self::events_table();

		dbDelta(
			"CREATE TABLE $samples (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				ts datetime NOT NULL,
				ctx varchar(12) NOT NULL DEFAULT '',
				url_key varchar(190) NOT NULL DEFAULT '',
				duration_ms int(10) UNSIGNED NOT NULL DEFAULT 0,
				mem_peak bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				mem_limit bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				queries int(10) UNSIGNED NOT NULL DEFAULT 0,
				query_ms int(10) UNSIGNED NOT NULL DEFAULT 0,
				http_calls int(10) UNSIGNED NOT NULL DEFAULT 0,
				http_ms int(10) UNSIGNED NOT NULL DEFAULT 0,
				user_type varchar(10) NOT NULL DEFAULT '',
				is_slow tinyint(1) NOT NULL DEFAULT 0,
				profiled tinyint(1) NOT NULL DEFAULT 0,
				top_plugin varchar(190) NOT NULL DEFAULT '',
				top_plugin_ms int(10) UNSIGNED NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY ts (ts),
				KEY is_slow (is_slow)
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE $plugins (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				period_hour datetime NOT NULL,
				plugin varchar(190) NOT NULL DEFAULT '',
				samples int(10) UNSIGNED NOT NULL DEFAULT 0,
				time_ms bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				queries bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				query_ms bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				http_calls bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				http_ms bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				UNIQUE KEY period_plugin (period_hour, plugin),
				KEY period_hour (period_hour)
			) $charset;"
		);

		dbDelta(
			"CREATE TABLE $events (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				ts datetime NOT NULL,
				type varchar(16) NOT NULL DEFAULT '',
				metric_value bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				threshold_value bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				ctx varchar(12) NOT NULL DEFAULT '',
				url_key varchar(190) NOT NULL DEFAULT '',
				plugin varchar(190) NOT NULL DEFAULT '',
				action varchar(16) NOT NULL DEFAULT 'none',
				note text DEFAULT NULL,
				acknowledged tinyint(1) NOT NULL DEFAULT 0,
				PRIMARY KEY  (id),
				KEY ts (ts),
				KEY acknowledged (acknowledged)
			) $charset;"
		);

		update_option( self::SCHEMA_OPTION, self::SCHEMA_VERSION, false );
	}

	/**
	 * Insert one request sample.
	 *
	 * @param array $row Column => value.
	 * @return void
	 */
	public static function insert_sample( $row ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->insert( self::samples_table(), $row );
	}

	/**
	 * Add a profiled request's per-plugin figures into the current hour's rollup.
	 *
	 * @param string $period_hour Y-m-d H:00:00 (UTC).
	 * @param array  $plugins     plugin => array{queries,query_ms,http_calls,http_ms,time_ms}.
	 * @return void
	 */
	public static function add_plugin_rollup( $period_hour, $plugins ) {
		global $wpdb;
		$table = self::plugins_table();
		foreach ( $plugins as $plugin => $m ) {
			$plugin   = substr( (string) $plugin, 0, 190 );
			$queries  = (int) ( $m['queries'] ?? 0 );
			$query_ms = (int) round( $m['query_ms'] ?? 0 );
			$http     = (int) ( $m['http_calls'] ?? 0 );
			$http_ms  = (int) round( $m['http_ms'] ?? 0 );
			$time_ms  = (int) round( $m['time_ms'] ?? ( $query_ms + $http_ms ) );

			// Upsert: one row per plugin per hour, summed. INSERT .. ON DUPLICATE
			// keeps this a single round trip and free of a read-modify-write race.
			// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					"INSERT INTO `$table` (period_hour, plugin, samples, time_ms, queries, query_ms, http_calls, http_ms)
					 VALUES (%s, %s, 1, %d, %d, %d, %d, %d)
					 ON DUPLICATE KEY UPDATE
						samples = samples + 1,
						time_ms = time_ms + VALUES(time_ms),
						queries = queries + VALUES(queries),
						query_ms = query_ms + VALUES(query_ms),
						http_calls = http_calls + VALUES(http_calls),
						http_ms = http_ms + VALUES(http_ms)",
					$period_hour,
					$plugin,
					$time_ms,
					$queries,
					$query_ms,
					$http,
					$http_ms
				)
			);
			// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}
	}

	/**
	 * Record an overload event.
	 *
	 * @param array $row Column => value.
	 * @return int Inserted id.
	 */
	public static function insert_event( $row ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->insert( self::events_table(), $row );
		return (int) $wpdb->insert_id;
	}

	/**
	 * Recent events for the admin screen.
	 *
	 * @param int $limit Row cap.
	 * @return array
	 */
	public static function recent_events( $limit = 50 ) {
		global $wpdb;
		$table = self::events_table();
		$limit = max( 1, min( 500, (int) $limit ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (array) $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `$table` ORDER BY id DESC LIMIT %d", $limit ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Count of events not yet acknowledged by the admin.
	 *
	 * @return int
	 */
	public static function unacknowledged_count() {
		global $wpdb;
		$table = self::events_table();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$table` WHERE acknowledged = 0" );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Mark every event acknowledged.
	 *
	 * @return void
	 */
	public static function acknowledge_all() {
		global $wpdb;
		$table = self::events_table();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( "UPDATE `$table` SET acknowledged = 1 WHERE acknowledged = 0" );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Hourly aggregates over a window, for the trend chart.
	 *
	 * @param int $hours How many hours back.
	 * @return array Rows: hour, requests, avg_ms, max_ms, avg_mem_pct, max_mem_pct.
	 */
	public static function hourly_trend( $hours = 24 ) {
		global $wpdb;
		$table = self::samples_table();
		$since = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, (int) $hours ) * HOUR_IN_SECONDS ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT DATE_FORMAT(ts, '%%Y-%%m-%%d %%H:00:00') AS hour,
					COUNT(*) AS requests,
					ROUND(AVG(duration_ms)) AS avg_ms,
					MAX(duration_ms) AS max_ms,
					ROUND(AVG(CASE WHEN mem_limit > 0 THEN mem_peak/mem_limit*100 ELSE 0 END)) AS avg_mem_pct,
					ROUND(MAX(CASE WHEN mem_limit > 0 THEN mem_peak/mem_limit*100 ELSE 0 END)) AS max_mem_pct,
					SUM(is_slow) AS slow
				FROM `$table`
				WHERE ts >= %s
				GROUP BY hour
				ORDER BY hour ASC",
				$since
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Headline numbers for the snapshot cards.
	 *
	 * @param int $hours Window.
	 * @return array
	 */
	public static function summary( $hours = 24 ) {
		global $wpdb;
		$table = self::samples_table();
		$since = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, (int) $hours ) * HOUR_IN_SECONDS ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT COUNT(*) AS requests,
					ROUND(AVG(duration_ms)) AS avg_ms,
					MAX(duration_ms) AS max_ms,
					ROUND(MAX(CASE WHEN mem_limit > 0 THEN mem_peak/mem_limit*100 ELSE 0 END)) AS max_mem_pct,
					MAX(mem_peak) AS max_mem,
					SUM(is_slow) AS slow
				FROM `$table` WHERE ts >= %s",
				$since
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return is_array( $row ) ? $row : array();
	}

	/**
	 * Top plugins by attributed load over a window.
	 *
	 * @param int $hours Window.
	 * @param int $limit Row cap.
	 * @return array
	 */
	public static function top_plugins( $hours = 24, $limit = 20 ) {
		global $wpdb;
		$table = self::plugins_table();
		$since = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, (int) $hours ) * HOUR_IN_SECONDS ) );
		$limit = max( 1, min( 100, (int) $limit ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT plugin,
					SUM(samples) AS samples,
					SUM(query_ms) AS query_ms,
					SUM(queries) AS queries,
					SUM(http_ms) AS http_ms,
					SUM(http_calls) AS http_calls,
					SUM(time_ms) AS time_ms,
					ROUND(SUM(time_ms)/SUM(samples)) AS avg_ms
				FROM `$table`
				WHERE period_hour >= %s
				GROUP BY plugin
				ORDER BY time_ms DESC
				LIMIT %d",
				$since,
				$limit
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Slowest recent requests, for the "what happened" log.
	 *
	 * @param int $limit Row cap.
	 * @return array
	 */
	public static function slow_log( $limit = 30 ) {
		global $wpdb;
		$table = self::samples_table();
		$limit = max( 1, min( 200, (int) $limit ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (array) $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `$table` WHERE is_slow = 1 ORDER BY id DESC LIMIT %d",
				$limit
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Delete data older than the retention windows. Raw samples go first; the
	 * per-plugin rollup and events are kept longer because they are already small.
	 *
	 * @param int $sample_days  Keep raw samples this many days.
	 * @param int $rollup_days  Keep rollup + events this many days.
	 * @return void
	 */
	public static function prune( $sample_days = 7, $rollup_days = 90 ) {
		global $wpdb;
		$samples   = self::samples_table();
		$plugins   = self::plugins_table();
		$events    = self::events_table();
		$cut_raw   = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, (int) $sample_days ) * DAY_IN_SECONDS ) );
		$cut_long  = gmdate( 'Y-m-d H:i:s', time() - ( max( 1, (int) $rollup_days ) * DAY_IN_SECONDS ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "DELETE FROM `$samples` WHERE ts < %s", $cut_raw ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM `$plugins` WHERE period_hour < %s", $cut_long ) );
		$wpdb->query( $wpdb->prepare( "DELETE FROM `$events` WHERE ts < %s AND acknowledged = 1", $cut_long ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * Remove every row (used by "clear data").
	 *
	 * @return void
	 */
	public static function truncate_all() {
		global $wpdb;
		$samples = self::samples_table();
		$plugins = self::plugins_table();
		$events  = self::events_table();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( "TRUNCATE TABLE `$samples`" );
		$wpdb->query( "TRUNCATE TABLE `$plugins`" );
		$wpdb->query( "TRUNCATE TABLE `$events`" );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}
}
