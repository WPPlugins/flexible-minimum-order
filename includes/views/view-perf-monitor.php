<?php
/**
 * View: health_page_html — Health & Load Guard dashboard + settings.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

// ── Save settings ───────────────────────────────────────────────────────────────
if ( isset( $_POST['flexmior_save_perf'] ) && isset( $_POST['flexmior_perf_nonce'] )
	&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_perf_nonce'] ) ), 'flexmior_save_perf' ) ) {

	update_option( 'flexmior_perf_th_mem_pct', max( 10, min( 100, (int) ( $_POST['th_mem_pct'] ?? 85 ) ) ) );
	update_option( 'flexmior_perf_th_mem_critical', max( 10, min( 100, (int) ( $_POST['th_mem_critical'] ?? 95 ) ) ) );
	update_option( 'flexmior_perf_th_time_front', max( 200, (int) ( $_POST['th_time_front'] ?? 3000 ) ) );
	update_option( 'flexmior_perf_th_time_admin', max( 200, (int) ( $_POST['th_time_admin'] ?? 6000 ) ) );
	update_option( 'flexmior_perf_th_queries', max( 10, (int) ( $_POST['th_queries'] ?? 200 ) ) );
	update_option( 'flexmior_perf_th_http_ms', max( 100, (int) ( $_POST['th_http_ms'] ?? 3000 ) ) );

	$mode = sanitize_key( wp_unslash( $_POST['guard_mode'] ?? 'report' ) );
	update_option( 'flexmior_perf_guard_mode', in_array( $mode, array( 'report', 'ask', 'auto' ), true ) ? $mode : 'report' );
	update_option( 'flexmior_perf_auto_hits', max( 2, (int) ( $_POST['auto_hits'] ?? 5 ) ) );

	$freq = sanitize_key( wp_unslash( $_POST['alert_freq'] ?? 'hourly' ) );
	update_option( 'flexmior_perf_alert_freq', in_array( $freq, array( 'event', 'hourly', 'always' ), true ) ? $freq : 'hourly' );

	update_option( 'flexmior_perf_email_on', isset( $_POST['email_on'] ) ? 1 : 0 );
	$to = sanitize_email( wp_unslash( $_POST['email_to'] ?? '' ) );
	update_option( 'flexmior_perf_email_to', is_email( $to ) ? $to : '' );

	update_option( 'flexmior_perf_adminbar', isset( $_POST['adminbar'] ) ? 1 : 0 );
	update_option( 'flexmior_perf_sample_pct', max( 1, min( 100, (int) ( $_POST['sample_pct'] ?? 25 ) ) ) );
	update_option( 'flexmior_perf_profile_rate', max( 0, min( 100, (int) ( $_POST['profile_rate'] ?? 5 ) ) ) );
	update_option( 'flexmior_perf_retain_days', max( 1, min( 90, (int) ( $_POST['retain_days'] ?? 7 ) ) ) );

	$protected = isset( $_POST['protected'] ) && is_array( $_POST['protected'] )
		? array_map( 'sanitize_text_field', wp_unslash( $_POST['protected'] ) )
		: array();
	update_option( 'flexmior_perf_protected', array_values( $protected ) );

	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'flexible-minimum-order' ) . '</p></div>';
}

// ── Data ──────────────────────────────────────────────────────────────────────
$fmo_window   = 24;
$fmo_summary  = Flexmior_Perf_Store::summary( $fmo_window );
$fmo_trend    = Flexmior_Perf_Store::hourly_trend( $fmo_window );
$fmo_top      = Flexmior_Perf_Store::top_plugins( $fmo_window, 15 );
$fmo_slow     = Flexmior_Perf_Store::slow_log( 20 );
$fmo_events   = Flexmior_Perf_Store::recent_events( 25 );
$fmo_th       = Flexmior_Perf_Guard::thresholds();
$fmo_mode     = Flexmior_Perf_Guard::mode();
$fmo_labels   = Flexmior_Perf_Guard::type_labels();
$fmo_quar     = Flexmior_Perf_Guard::quarantined();
$fmo_ks       = Flexmior_Perf_Killswitch::is_installed();
$fmo_protected = Flexmior_Perf_Guard::protected_plugins();

if ( ! function_exists( 'get_plugins' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
$fmo_all_plugins = get_plugins();

/**
 * Tiny inline bar chart. Values 0..max drawn as columns; no external library.
 *
 * @param array  $rows  Each: array( 'label' => string, 'value' => float ).
 * @param float  $max   Scale maximum.
 * @param string $unit  Suffix for the tooltip.
 * @param string $color CSS colour.
 * @return string
 */
if ( ! function_exists( 'fmo_perf_bars' ) ) :
function fmo_perf_bars( $rows, $max, $unit, $color ) {
	if ( ! $rows ) {
		return '<p class="fmo-perf-empty">' . esc_html__( 'No data yet — traffic will fill this in.', 'flexible-minimum-order' ) . '</p>';
	}
	$max = max( 1, (float) $max );
	$n   = count( $rows );
	$w   = 100 / $n;
	$out = '<svg class="fmo-perf-chart" viewBox="0 0 100 40" preserveAspectRatio="none" role="img">';
	foreach ( array_values( $rows ) as $i => $r ) {
		$v  = max( 0, (float) $r['value'] );
		$h  = min( 40, $v / $max * 40 );
		$x  = $i * $w;
		$y  = 40 - $h;
		$tt = $r['label'] . ': ' . number_format_i18n( round( $v ) ) . $unit;
		$out .= '<rect x="' . round( $x + $w * 0.12, 2 ) . '" y="' . round( $y, 2 ) . '" width="' . round( $w * 0.76, 2 ) . '" height="' . round( $h, 2 ) . '" fill="' . esc_attr( $color ) . '"><title>' . esc_html( $tt ) . '</title></rect>';
	}
	$out .= '</svg>';
	return $out;
}
endif;

// Build chart rows from the hourly trend.
$fmo_mem_rows  = array();
$fmo_time_rows = array();
$fmo_req_rows  = array();
foreach ( $fmo_trend as $h ) {
	$label           = get_date_from_gmt( $h->hour, 'H:i' );
	$fmo_mem_rows[]  = array( 'label' => $label, 'value' => (float) $h->max_mem_pct );
	$fmo_time_rows[] = array( 'label' => $label, 'value' => (float) $h->avg_ms );
	$fmo_req_rows[]  = array( 'label' => $label, 'value' => (float) $h->requests );
}

$fmo_mem_limit = (int) ( $fmo_summary['max_mem'] ?? 0 );
?>
<div class="wrap fmo-admin fmo-perf-wrap">
	<h1><?php esc_html_e( 'Health & Load Guard', 'flexible-minimum-order' ); ?></h1>
	<p class="fmo-perf-intro"><?php esc_html_e( 'What your store costs the server, request by request — and who is responsible. Figures below cover the last 24 hours.', 'flexible-minimum-order' ); ?></p>

	<div class="fmo-perf-actions">
		<button type="button" class="fmo-btn fmo-btn-secondary fmo-perf-btn" data-do="profile_now"><?php esc_html_e( 'Profile the next visit', 'flexible-minimum-order' ); ?></button>
		<button type="button" class="fmo-btn fmo-btn-secondary fmo-perf-btn" data-do="acknowledge"><?php esc_html_e( 'Clear warnings', 'flexible-minimum-order' ); ?></button>
		<button type="button" class="fmo-btn fmo-btn-danger fmo-perf-btn" data-do="clear_data" data-confirm="1"><?php esc_html_e( 'Clear all data', 'flexible-minimum-order' ); ?></button>
		<span class="fmo-perf-msg" role="status" aria-live="polite"></span>
	</div>

	<div class="fmo-perf-layout">
	<div class="fmo-perf-main">

	<!-- Snapshot cards -->
	<div class="fmo-perf-cards">
		<div class="fmo-perf-card">
			<span class="fmo-perf-card-num"><?php echo esc_html( number_format_i18n( (int) ( $fmo_summary['max_mem_pct'] ?? 0 ) ) ); ?>%</span>
			<span class="fmo-perf-card-lbl"><?php esc_html_e( 'Peak memory', 'flexible-minimum-order' ); ?></span>
			<span class="fmo-perf-card-sub"><?php echo esc_html( $fmo_mem_limit ? size_format( $fmo_mem_limit ) : '—' ); ?></span>
		</div>
		<div class="fmo-perf-card">
			<span class="fmo-perf-card-num"><?php echo esc_html( number_format_i18n( (int) ( $fmo_summary['max_ms'] ?? 0 ) ) ); ?> <small>ms</small></span>
			<span class="fmo-perf-card-lbl"><?php esc_html_e( 'Slowest request', 'flexible-minimum-order' ); ?></span>
			<span class="fmo-perf-card-sub"><?php
				/* translators: %s: average response time in milliseconds */
				echo esc_html( sprintf( __( 'avg %s ms', 'flexible-minimum-order' ), number_format_i18n( (int) ( $fmo_summary['avg_ms'] ?? 0 ) ) ) );
			?></span>
		</div>
		<div class="fmo-perf-card">
			<span class="fmo-perf-card-num"><?php echo esc_html( number_format_i18n( (int) ( $fmo_summary['requests'] ?? 0 ) ) ); ?></span>
			<span class="fmo-perf-card-lbl"><?php esc_html_e( 'Requests measured', 'flexible-minimum-order' ); ?></span>
			<span class="fmo-perf-card-sub"><?php
				/* translators: %s: sampling percentage */
				echo esc_html( sprintf( __( 'sampled at %s%%', 'flexible-minimum-order' ), number_format_i18n( (int) get_option( 'flexmior_perf_sample_pct', 25 ) ) ) );
			?></span>
		</div>
		<div class="fmo-perf-card <?php echo ( (int) ( $fmo_summary['slow'] ?? 0 ) > 0 ) ? 'is-warn' : ''; ?>">
			<span class="fmo-perf-card-num"><?php echo esc_html( number_format_i18n( (int) ( $fmo_summary['slow'] ?? 0 ) ) ); ?></span>
			<span class="fmo-perf-card-lbl"><?php esc_html_e( 'Slow requests', 'flexible-minimum-order' ); ?></span>
			<span class="fmo-perf-card-sub"><?php
				/* translators: %s: slow-request threshold in milliseconds */
				echo esc_html( sprintf( __( 'over %s ms', 'flexible-minimum-order' ), number_format_i18n( $fmo_th['time_front'] ) ) );
			?></span>
		</div>
	</div>

	<!-- Charts -->
	<div class="fmo-perf-grid2">
		<div class="fmo-perf-panel">
			<h2><?php esc_html_e( 'Peak memory %', 'flexible-minimum-order' ); ?></h2>
			<?php echo fmo_perf_bars( $fmo_mem_rows, 100, '%', '#dc3545' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* inside. ?>
		</div>
		<div class="fmo-perf-panel">
			<h2><?php esc_html_e( 'Average response time', 'flexible-minimum-order' ); ?></h2>
			<?php echo fmo_perf_bars( $fmo_time_rows, max( 1, $fmo_th['time_front'] ), ' ms', '#111827' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* inside. ?>
		</div>
		<div class="fmo-perf-panel">
			<h2><?php esc_html_e( 'Requests per hour', 'flexible-minimum-order' ); ?></h2>
			<?php
			$req_max = 1;
			foreach ( $fmo_req_rows as $r ) {
				$req_max = max( $req_max, $r['value'] );
			}
			echo fmo_perf_bars( $fmo_req_rows, $req_max, '', '#46b450' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built with esc_* inside.
			?>
		</div>
	</div>

	<!-- Top plugins -->
	<div class="fmo-perf-panel">
		<h2><?php esc_html_e( 'What loads the server — by plugin', 'flexible-minimum-order' ); ?></h2>
		<p class="fmo-perf-note"><?php esc_html_e( 'Attributed from profiled requests: the database time and external-call time each plugin is responsible for. Memory cannot be split per plugin reliably, so it is not blamed here. Raise the profiling rate in Settings for a fuller picture.', 'flexible-minimum-order' ); ?></p>
		<?php if ( ! $fmo_top ) : ?>
			<p class="fmo-perf-empty"><?php esc_html_e( 'Nothing profiled yet. Click “Profile the next visit”, open your storefront, then refresh this page.', 'flexible-minimum-order' ); ?></p>
		<?php else : ?>
			<table class="fmo-perf-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Plugin', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Avg load / req', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'DB time', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Queries', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'External time', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'External calls', 'flexible-minimum-order' ); ?></th>
						<th></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$fmo_top_max = 1;
					foreach ( $fmo_top as $p ) {
						$fmo_top_max = max( $fmo_top_max, (int) $p->time_ms );
					}
					foreach ( $fmo_top as $p ) :
						$slug = (string) $p->plugin;
						$file = Flexmior_Perf_Guard::slug_to_plugin_file( $slug );
						$prot = $file && in_array( $file, $fmo_protected, true );
						$pct  = (int) round( (int) $p->time_ms / $fmo_top_max * 100 );
						?>
						<tr>
							<td>
								<strong><?php echo esc_html( $slug ); ?></strong>
								<span class="fmo-perf-barcell"><span style="width:<?php echo esc_attr( $pct ); ?>%"></span></span>
							</td>
							<td><?php echo esc_html( number_format_i18n( (int) $p->avg_ms ) ); ?> ms</td>
							<td><?php echo esc_html( number_format_i18n( (int) $p->query_ms ) ); ?> ms</td>
							<td><?php echo esc_html( number_format_i18n( (int) $p->queries ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( (int) $p->http_ms ) ); ?> ms</td>
							<td><?php echo esc_html( number_format_i18n( (int) $p->http_calls ) ); ?></td>
							<td>
								<?php if ( $file && ! $prot && in_array( $fmo_mode, array( 'ask', 'auto' ), true ) ) : ?>
									<button type="button" class="fmo-btn fmo-btn-danger fmo-btn-sm fmo-perf-btn" data-do="disable" data-plugin="<?php echo esc_attr( $file ); ?>" data-confirm="1"><?php esc_html_e( 'Disable', 'flexible-minimum-order' ); ?></button>
								<?php elseif ( $prot ) : ?>
									<span class="fmo-perf-tag"><?php esc_html_e( 'Protected', 'flexible-minimum-order' ); ?></span>
								<?php endif; ?>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

	<!-- Quarantine -->
	<?php if ( $fmo_quar ) : ?>
		<div class="fmo-perf-panel fmo-perf-quar">
			<h2><?php esc_html_e( 'Quarantined plugins', 'flexible-minimum-order' ); ?></h2>
			<p class="fmo-perf-note"><?php esc_html_e( 'These are held offline. With the recovery guard installed they will not load even if reactivated elsewhere, until released here.', 'flexible-minimum-order' ); ?></p>
			<ul class="fmo-perf-quar-list">
				<?php foreach ( $fmo_quar as $file ) : ?>
					<li>
						<strong><?php echo esc_html( strtok( (string) $file, '/' ) ); ?></strong>
						<button type="button" class="fmo-btn fmo-btn-secondary fmo-btn-sm fmo-perf-btn" data-do="reactivate" data-plugin="<?php echo esc_attr( $file ); ?>"><?php esc_html_e( 'Re-enable', 'flexible-minimum-order' ); ?></button>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<!-- Slow log -->
	<div class="fmo-perf-panel">
		<h2><?php esc_html_e( 'Slow request log', 'flexible-minimum-order' ); ?></h2>
		<p class="fmo-perf-note"><?php esc_html_e( 'The heaviest recent requests — useful for “what happened around the time it went down?”.', 'flexible-minimum-order' ); ?></p>
		<?php if ( ! $fmo_slow ) : ?>
			<p class="fmo-perf-empty"><?php esc_html_e( 'No slow requests recorded. Good sign.', 'flexible-minimum-order' ); ?></p>
		<?php else : ?>
			<table class="fmo-perf-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'When', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Type', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Where', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Time', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Memory', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Queries', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Top plugin', 'flexible-minimum-order' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $fmo_slow as $row ) : ?>
						<tr>
							<td><?php echo esc_html( get_date_from_gmt( $row->ts, 'M j, H:i' ) ); ?></td>
							<td><?php echo esc_html( $row->ctx ); ?></td>
							<td><code><?php echo esc_html( $row->url_key ); ?></code></td>
							<td><?php echo esc_html( number_format_i18n( (int) $row->duration_ms ) ); ?> ms</td>
							<td><?php echo esc_html( (int) $row->mem_limit > 0 ? round( $row->mem_peak / $row->mem_limit * 100 ) . '%' : size_format( $row->mem_peak ) ); ?></td>
							<td><?php echo esc_html( number_format_i18n( (int) $row->queries ) ); ?></td>
							<td><?php echo $row->top_plugin ? esc_html( $row->top_plugin . ' (' . number_format_i18n( (int) $row->top_plugin_ms ) . ' ms)' ) : '—'; ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

	<!-- Events -->
	<div class="fmo-perf-panel" id="fmo-perf-events">
		<h2><?php esc_html_e( 'Overload events', 'flexible-minimum-order' ); ?></h2>
		<?php if ( ! $fmo_events ) : ?>
			<p class="fmo-perf-empty"><?php esc_html_e( 'No warnings recorded.', 'flexible-minimum-order' ); ?></p>
		<?php else : ?>
			<table class="fmo-perf-table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'When', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Warning', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Measured', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Where', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Likely cause', 'flexible-minimum-order' ); ?></th>
						<th><?php esc_html_e( 'Action', 'flexible-minimum-order' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $fmo_events as $ev ) : ?>
						<tr>
							<td><?php echo esc_html( get_date_from_gmt( $ev->ts, 'M j, H:i' ) ); ?></td>
							<td><?php echo esc_html( $fmo_labels[ $ev->type ] ?? $ev->type ); ?></td>
							<td><?php echo esc_html( Flexmior_Perf_Guard::format_value( $ev->type, (int) $ev->metric_value ) . ' / ' . Flexmior_Perf_Guard::format_value( $ev->type, (int) $ev->threshold_value ) ); ?></td>
							<td><code><?php echo esc_html( $ev->url_key ); ?></code></td>
							<td><?php echo $ev->plugin ? esc_html( strtok( (string) $ev->plugin, '/' ) ) : '—'; ?></td>
							<td>
								<span class="fmo-perf-action fmo-perf-action-<?php echo esc_attr( $ev->action ); ?>"><?php echo esc_html( $ev->action ); ?></span>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</div>

	<!-- Recovery guard -->
	<div class="fmo-perf-panel">
		<h2><?php esc_html_e( 'Recovery guard (must-use plugin)', 'flexible-minimum-order' ); ?></h2>
		<p class="fmo-perf-note"><?php esc_html_e( 'Installs a tiny file in wp-content/mu-plugins that loads before everything else and keeps a quarantined plugin from loading — the only way to recover a site that a plugin is crashing on load. It does nothing while the quarantine list is empty, and is safe to remove.', 'flexible-minimum-order' ); ?></p>
		<p>
			<?php if ( $fmo_ks ) : ?>
				<span class="fmo-perf-tag fmo-perf-tag-on"><?php esc_html_e( 'Installed', 'flexible-minimum-order' ); ?></span>
				<button type="button" class="fmo-btn fmo-btn-secondary fmo-perf-btn" data-do="killswitch_off"><?php esc_html_e( 'Remove recovery guard', 'flexible-minimum-order' ); ?></button>
			<?php else : ?>
				<span class="fmo-perf-tag"><?php esc_html_e( 'Not installed', 'flexible-minimum-order' ); ?></span>
				<button type="button" class="fmo-btn fmo-btn-primary fmo-perf-btn" data-do="killswitch_on"><?php esc_html_e( 'Install recovery guard', 'flexible-minimum-order' ); ?></button>
			<?php endif; ?>
		</p>
	</div>

	<!-- Settings -->
	<form method="post" class="fmo-perf-panel fmo-perf-settings">
		<?php wp_nonce_field( 'flexmior_save_perf', 'flexmior_perf_nonce' ); ?>
		<h2><?php esc_html_e( 'Settings', 'flexible-minimum-order' ); ?></h2>

		<h3><?php esc_html_e( 'When to warn', 'flexible-minimum-order' ); ?></h3>
		<div class="fmo-perf-fields">
			<label><?php esc_html_e( 'Memory warning at (% of limit)', 'flexible-minimum-order' ); ?>
				<input type="number" name="th_mem_pct" min="10" max="100" value="<?php echo esc_attr( $fmo_th['mem_pct'] ); ?>"></label>
			<label><?php esc_html_e( 'Memory critical at (%)', 'flexible-minimum-order' ); ?>
				<input type="number" name="th_mem_critical" min="10" max="100" value="<?php echo esc_attr( $fmo_th['mem_pct_critical'] ); ?>"></label>
			<label><?php esc_html_e( 'Slow front-end request (ms)', 'flexible-minimum-order' ); ?>
				<input type="number" name="th_time_front" min="200" value="<?php echo esc_attr( $fmo_th['time_front'] ); ?>"></label>
			<label><?php esc_html_e( 'Slow admin/ajax request (ms)', 'flexible-minimum-order' ); ?>
				<input type="number" name="th_time_admin" min="200" value="<?php echo esc_attr( $fmo_th['time_admin'] ); ?>"></label>
			<label><?php esc_html_e( 'Too many queries (count)', 'flexible-minimum-order' ); ?>
				<input type="number" name="th_queries" min="10" value="<?php echo esc_attr( $fmo_th['queries'] ); ?>"></label>
			<label><?php esc_html_e( 'Slow external calls (ms total)', 'flexible-minimum-order' ); ?>
				<input type="number" name="th_http_ms" min="100" value="<?php echo esc_attr( $fmo_th['http_ms'] ); ?>"></label>
		</div>

		<h3><?php esc_html_e( 'How to react', 'flexible-minimum-order' ); ?></h3>
		<div class="fmo-perf-modes">
			<label class="<?php echo 'report' === $fmo_mode ? 'is-picked' : ''; ?>">
				<input type="radio" name="guard_mode" value="report" <?php checked( $fmo_mode, 'report' ); ?>>
				<span><strong><?php esc_html_e( 'Report only', 'flexible-minimum-order' ); ?></strong>
				<em><?php esc_html_e( 'Record and show warnings. Nothing is ever disabled.', 'flexible-minimum-order' ); ?></em></span>
			</label>
			<label class="<?php echo 'ask' === $fmo_mode ? 'is-picked' : ''; ?>">
				<input type="radio" name="guard_mode" value="ask" <?php checked( $fmo_mode, 'ask' ); ?>>
				<span><strong><?php esc_html_e( 'Ask me', 'flexible-minimum-order' ); ?></strong>
				<em><?php esc_html_e( 'Offer a one-click “Disable” for the likely culprit. You decide, every time.', 'flexible-minimum-order' ); ?></em></span>
			</label>
			<label class="fmo-perf-mode-auto <?php echo 'auto' === $fmo_mode ? 'is-picked' : ''; ?>">
				<input type="radio" name="guard_mode" value="auto" <?php checked( $fmo_mode, 'auto' ); ?>>
				<span><strong><?php esc_html_e( 'Automatic', 'flexible-minimum-order' ); ?></strong>
				<em><?php esc_html_e( 'Disable and quarantine a culprit on its own when the overload is severe or sustained. Protected plugins are never touched. You will be emailed.', 'flexible-minimum-order' ); ?></em></span>
			</label>
		</div>
		<label class="fmo-perf-inline"><?php esc_html_e( 'Automatic disable after this many warnings in an hour', 'flexible-minimum-order' ); ?>
			<input type="number" name="auto_hits" min="2" value="<?php echo esc_attr( (int) get_option( 'flexmior_perf_auto_hits', 5 ) ); ?>"></label>

		<h3><?php esc_html_e( 'Protected plugins (never auto-disabled)', 'flexible-minimum-order' ); ?></h3>
		<div class="fmo-perf-protected">
			<?php
			$fmo_saved_protected = get_option( 'flexmior_perf_protected', array() );
			$fmo_saved_protected = is_array( $fmo_saved_protected ) ? $fmo_saved_protected : array();
			foreach ( $fmo_all_plugins as $file => $data ) :
				$always = in_array( $file, array( 'woocommerce/woocommerce.php', plugin_basename( FLEXMIOR_PLUGIN_DIR . 'flexible-minimum-order.php' ) ), true );
				?>
				<label class="<?php echo $always ? 'is-locked' : ''; ?>">
					<input type="checkbox" name="protected[]" value="<?php echo esc_attr( $file ); ?>"
						<?php checked( $always || in_array( $file, $fmo_saved_protected, true ) ); ?>
						<?php disabled( $always ); ?>>
					<span><?php echo esc_html( $data['Name'] ); ?><?php echo $always ? ' <em>' . esc_html__( '(always)', 'flexible-minimum-order' ) . '</em>' : ''; ?></span>
				</label>
			<?php endforeach; ?>
		</div>

		<h3><?php esc_html_e( 'Alerts', 'flexible-minimum-order' ); ?></h3>
		<div class="fmo-perf-fields">
			<label><?php esc_html_e( 'How often to warn about the same thing', 'flexible-minimum-order' ); ?>
				<?php $fmo_freq = (string) get_option( 'flexmior_perf_alert_freq', 'hourly' ); ?>
				<select name="alert_freq">
					<option value="event" <?php selected( $fmo_freq, 'event' ); ?>><?php esc_html_e( 'Once per event (quiet)', 'flexible-minimum-order' ); ?></option>
					<option value="hourly" <?php selected( $fmo_freq, 'hourly' ); ?>><?php esc_html_e( 'At most once per hour', 'flexible-minimum-order' ); ?></option>
					<option value="always" <?php selected( $fmo_freq, 'always' ); ?>><?php esc_html_e( 'Every occurrence (verbose)', 'flexible-minimum-order' ); ?></option>
				</select>
			</label>
			<label class="fmo-perf-check"><input type="checkbox" name="email_on" value="1" <?php checked( (bool) get_option( 'flexmior_perf_email_on', 0 ) ); ?>> <?php esc_html_e( 'Email me warnings', 'flexible-minimum-order' ); ?></label>
			<label><?php esc_html_e( 'Send to', 'flexible-minimum-order' ); ?>
				<input type="email" name="email_to" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>" value="<?php echo esc_attr( (string) get_option( 'flexmior_perf_email_to', '' ) ); ?>"></label>
		</div>

		<h3><?php esc_html_e( 'Monitoring', 'flexible-minimum-order' ); ?></h3>
		<div class="fmo-perf-fields">
			<label class="fmo-perf-check"><input type="checkbox" name="adminbar" value="1" <?php checked( (bool) get_option( 'flexmior_perf_adminbar', 1 ) ); ?>> <?php esc_html_e( 'Show the live indicator in the toolbar', 'flexible-minimum-order' ); ?></label>
			<label><?php esc_html_e( 'Record this % of normal front-end requests', 'flexible-minimum-order' ); ?>
				<input type="number" name="sample_pct" min="1" max="100" value="<?php echo esc_attr( (int) get_option( 'flexmior_perf_sample_pct', 25 ) ); ?>"></label>
			<label><?php esc_html_e( 'Deep-profile this % of requests', 'flexible-minimum-order' ); ?>
				<input type="number" name="profile_rate" min="0" max="100" value="<?php echo esc_attr( (int) get_option( 'flexmior_perf_profile_rate', 5 ) ); ?>"></label>
			<label><?php esc_html_e( 'Keep detailed data for (days)', 'flexible-minimum-order' ); ?>
				<input type="number" name="retain_days" min="1" max="90" value="<?php echo esc_attr( (int) get_option( 'flexmior_perf_retain_days', 7 ) ); ?>"></label>
		</div>
		<p class="fmo-perf-note"><?php esc_html_e( 'Slow and admin requests are always recorded in full; the percentages only thin out ordinary traffic so a busy shop is not writing a row per visit. Deep-profiling is what fills the per-plugin table, and costs a little more — keep it low on live sites.', 'flexible-minimum-order' ); ?></p>

		<p><button type="submit" name="flexmior_save_perf" value="1" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save settings', 'flexible-minimum-order' ); ?></button></p>
	</form>

	</div><!-- /.fmo-perf-main -->

	<!-- Recommendations column -->
	<?php
	$fmo_reco      = Flexmior_Perf_Advisor::items();
	$fmo_reco_prog = Flexmior_Perf_Advisor::progress();
	$fmo_reco_pct  = $fmo_reco_prog['total'] > 0 ? (int) round( $fmo_reco_prog['done'] / $fmo_reco_prog['total'] * 100 ) : 0;
	?>
	<aside class="fmo-perf-aside">
		<div class="fmo-perf-panel fmo-perf-reco">
			<h2><?php esc_html_e( 'Recommendations', 'flexible-minimum-order' ); ?></h2>
			<p class="fmo-perf-note"><?php esc_html_e( 'The measures that keep a WooCommerce store fast and prevent worker-exhaustion outages. Where it can be checked, the live state is shown; tick the rest once you have done them.', 'flexible-minimum-order' ); ?></p>

			<div class="fmo-perf-reco-progress">
				<div class="fmo-perf-reco-bar"><span style="width:<?php echo esc_attr( $fmo_reco_pct ); ?>%"></span></div>
				<span class="fmo-perf-reco-count"><strong class="fmo-perf-reco-done"><?php echo esc_html( $fmo_reco_prog['done'] ); ?></strong> / <span class="fmo-perf-reco-total"><?php echo esc_html( $fmo_reco_prog['total'] ); ?></span> <?php esc_html_e( 'done', 'flexible-minimum-order' ); ?></span>
			</div>

			<ul class="fmo-perf-reco-list">
				<?php foreach ( $fmo_reco as $r ) : ?>
					<li class="fmo-perf-reco-item is-<?php echo esc_attr( $r['status'] ); ?><?php echo $r['satisfied'] ? ' is-satisfied' : ''; ?>" data-key="<?php echo esc_attr( $r['key'] ); ?>">
						<label class="fmo-perf-reco-check">
							<input type="checkbox" class="fmo-perf-reco-box" <?php checked( $r['done'] ); ?> data-key="<?php echo esc_attr( $r['key'] ); ?>">
							<span class="fmo-perf-reco-tick" aria-hidden="true"></span>
						</label>
						<div class="fmo-perf-reco-body">
							<div class="fmo-perf-reco-head">
								<span class="fmo-perf-reco-title"><?php echo esc_html( $r['title'] ); ?></span>
								<?php if ( 'good' === $r['status'] ) : ?>
									<span class="fmo-perf-reco-badge is-good"><?php esc_html_e( 'Looks good', 'flexible-minimum-order' ); ?></span>
								<?php elseif ( 'warn' === $r['status'] ) : ?>
									<span class="fmo-perf-reco-badge is-warn"><?php esc_html_e( 'Check this', 'flexible-minimum-order' ); ?></span>
								<?php endif; ?>
							</div>
							<p class="fmo-perf-reco-why"><?php echo esc_html( $r['why'] ); ?></p>
							<?php if ( '' !== $r['detail'] ) : ?>
								<p class="fmo-perf-reco-detail"><?php echo esc_html( $r['detail'] ); ?></p>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>
	</aside>
	</div><!-- /.fmo-perf-layout -->
</div>
