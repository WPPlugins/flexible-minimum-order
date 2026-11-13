<?php
/**
 * Price Tracking feature.
 *
 * Records a product's price every time it changes and shows the history on the
 * product page — as a tab and via the [flexmior_price_history] shortcode — with an
 * inline SVG chart, stat tiles, an EU Omnibus "lowest price in the last 30 days"
 * badge, and an optional "notify me when the price drops" email subscription.
 *
 * Two custom tables:
 *   {prefix}flexmior_price_history      one row per recorded price point
 *   {prefix}flexmior_price_subscribers  price-drop notification sign-ups
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Price Tracking feature module.
 */
class Flexmior_Feature_Price_Tracking extends Flexmior_Feature {

	/**
	 * How many subscriber rows one cron run examines.
	 */
	const SUBS_BATCH = 500;

	/**
	 * Non-autoloaded cursor so successive runs sweep the whole subscriber table.
	 */
	const OPT_SUBS_CURSOR = 'flexmior_pt_subs_cursor';

	/**
	 * Cron hook that processes price-drop notifications.
	 */
	const CRON_HOOK = 'flexmior_price_tracking_cron';

	/**
	 * Guard so per-request inline assets/styles print only once.
	 *
	 * @var bool
	 */
	private static $printed_assets = false;

	/**
	 * Feature id → option flexmior_feature_price_tracking_enabled.
	 *
	 * @return string
	 */
	public function id() {
		return 'price_tracking';
	}

	/**
	 * The [flexmior_price_history] shortcode is always registered so existing
	 * content keeps working when the feature is toggled off.
	 *
	 * @return void
	 */
	public function register_always() {
		add_shortcode( 'flexmior_price_history', array( $this, 'shortcode' ) );
	}

	/**
	 * Register recording, display, cron and AJAX hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		// Record price whenever a product is created/updated.
		add_action( 'woocommerce_update_product', array( $this, 'record_on_save' ), 20, 1 );
		add_action( 'woocommerce_new_product', array( $this, 'record_on_save' ), 20, 1 );

		// Product tab.
		if ( get_option( 'flexmior_pt_show_tab', 1 ) ) {
			add_filter( 'woocommerce_product_tabs', array( $this, 'add_tab' ), 60 );
		}

		// Omnibus "lowest in 30 days" badge on the single product page.
		if ( get_option( 'flexmior_pt_omnibus', 1 ) ) {
			add_action( 'woocommerce_single_product_summary', array( $this, 'render_omnibus_badge' ), 11 );
		}

		// Assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ) );

		// Public AJAX: switch chart range + subscribe to price-drop alerts.
		add_action( 'wp_ajax_flexmior_pt_chart', array( $this, 'ajax_chart' ) );
		add_action( 'wp_ajax_nopriv_flexmior_pt_chart', array( $this, 'ajax_chart' ) );
		add_action( 'wp_ajax_flexmior_pt_subscribe', array( $this, 'ajax_subscribe' ) );
		add_action( 'wp_ajax_nopriv_flexmior_pt_subscribe', array( $this, 'ajax_subscribe' ) );

		// One-click unsubscribe link handler.
		add_action( 'init', array( $this, 'maybe_unsubscribe' ) );

		// Daily cron for price-drop notifications.
		add_action( self::CRON_HOOK, array( $this, 'process_subscribers' ) );
		if ( get_option( 'flexmior_pt_notify', 1 ) && ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	// ── Tables ──────────────────────────────────────────────────────────────────

	/**
	 * Create the price-history and subscribers tables. Called from activation and
	 * lazily when the feature is first enabled.
	 *
	 * @return void
	 */
	public static function install_tables() {
		global $wpdb;
		$charset = $wpdb->get_charset_collate();
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$history = $wpdb->prefix . 'flexmior_price_history';
		dbDelta(
			"CREATE TABLE $history (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				product_id bigint(20) UNSIGNED NOT NULL,
				price decimal(20,6) NOT NULL,
				regular_price decimal(20,6) DEFAULT NULL,
				sale_price decimal(20,6) DEFAULT NULL,
				currency varchar(10) NOT NULL DEFAULT '',
				recorded_at datetime NOT NULL,
				PRIMARY KEY  (id),
				KEY product_time (product_id, recorded_at)
			) $charset;"
		);

		$subs = $wpdb->prefix . 'flexmior_price_subscribers';
		dbDelta(
			"CREATE TABLE $subs (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				product_id bigint(20) UNSIGNED NOT NULL,
				email varchar(190) NOT NULL,
				price_at_signup decimal(20,6) NOT NULL DEFAULT 0,
				target_price decimal(20,6) DEFAULT NULL,
				status varchar(20) NOT NULL DEFAULT 'active',
				token varchar(64) NOT NULL DEFAULT '',
				created_at datetime NOT NULL,
				notified_at datetime DEFAULT NULL,
				PRIMARY KEY  (id),
				KEY product_status (product_id, status)
			) $charset;"
		);
	}

	/**
	 * History table name.
	 *
	 * @return string
	 */
	private function history_table() {
		global $wpdb;
		return $wpdb->prefix . 'flexmior_price_history';
	}

	/**
	 * Subscribers table name.
	 *
	 * @return string
	 */
	private function subs_table() {
		global $wpdb;
		return $wpdb->prefix . 'flexmior_price_subscribers';
	}

	// ── Recording ─────────────────────────────────────────────────────────────

	/**
	 * Record the product's current price on save, if it changed.
	 *
	 * @param int $product_id Product id.
	 * @return void
	 */
	public function record_on_save( $product_id ) {
		if ( wp_is_post_revision( $product_id ) ) {
			return;
		}
		$product = wc_get_product( $product_id );
		if ( $product ) {
			$this->record( $product );
		}
	}

	/**
	 * Insert a history row when the price differs from the last recorded one.
	 *
	 * @param WC_Product $product Product object.
	 * @return void
	 */
	private function record( $product ) {
		global $wpdb;
		$price = (float) $product->get_price();
		if ( $price <= 0 ) {
			return;
		}
		$pid   = $product->get_id();
		$table = $this->history_table();

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$last = $wpdb->get_var( $wpdb->prepare( "SELECT price FROM `$table` WHERE product_id = %d ORDER BY recorded_at DESC, id DESC LIMIT 1", $pid ) );
		if ( null !== $last && abs( (float) $last - $price ) < 0.00001 ) {
			return;
		}

		$regular = $product->get_regular_price();
		$sale    = $product->get_sale_price();
		$wpdb->insert(
			$table,
			array(
				'product_id'    => $pid,
				'price'         => $price,
				'regular_price' => ( '' !== $regular ) ? (float) $regular : null,
				'sale_price'    => ( '' !== $sale ) ? (float) $sale : null,
				'currency'      => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '',
				// Store UTC so it matches the gmdate()-based window queries in
				// get_history()/lowest_30d() and strtotime() reads it back as UTC.
				'recorded_at'   => current_time( 'mysql', true ),
			),
			array( '%d', '%f', '%f', '%f', '%s', '%s' )
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	}

	/**
	 * History rows for a product within the last N days (ascending).
	 * The current price is always appended so the chart ends at "today".
	 *
	 * @param int $product_id Product id.
	 * @param int $days       Range in days (0 = all).
	 * @return array<int,array{t:int,p:float}>
	 */
	private function get_history( $product_id, $days ) {
		global $wpdb;
		$table = $this->history_table();
		$days  = (int) $days;

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $days > 0 ) {
			$since = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
			$rows  = $wpdb->get_results( $wpdb->prepare( "SELECT price, recorded_at FROM `$table` WHERE product_id = %d AND recorded_at >= %s ORDER BY recorded_at ASC", $product_id, $since ) );
			// Seed the series with the last point BEFORE the window so the line
			// does not start mid-range.
			$seed = $wpdb->get_row( $wpdb->prepare( "SELECT price, recorded_at FROM `$table` WHERE product_id = %d AND recorded_at < %s ORDER BY recorded_at DESC LIMIT 1", $product_id, $since ) );
			if ( $seed ) {
				array_unshift( $rows, $seed );
			}
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT price, recorded_at FROM `$table` WHERE product_id = %d ORDER BY recorded_at ASC", $product_id ) );
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$points = array();
		foreach ( (array) $rows as $r ) {
			$points[] = array(
				't' => strtotime( $r->recorded_at ),
				'p' => (float) $r->price,
			);
		}

		// Always end at the current price / now.
		$product = wc_get_product( $product_id );
		if ( $product ) {
			$current = (float) $product->get_price();
			if ( $current > 0 ) {
				$points[] = array(
					't' => time(),
					'p' => $current,
				);
			}
		}
		return $points;
	}

	/**
	 * EU Omnibus reference price: the lowest price applied during the last 30 days
	 * BEFORE the current reduction. The active (reduced) price is excluded so the
	 * badge discloses the genuine prior low, not the sale price itself.
	 *
	 * @param int $product_id Product id.
	 * @return float 0 when there is no prior price to disclose.
	 */
	private function lowest_30d( $product_id ) {
		global $wpdb;
		$table   = $this->history_table();
		$since   = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
		$product = wc_get_product( $product_id );
		$current = $product ? (float) $product->get_price() : 0;

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$min = $wpdb->get_var( $wpdb->prepare( "SELECT MIN(price) FROM `$table` WHERE product_id = %d AND recorded_at >= %s AND ABS(price - %f) > 0.001", $product_id, $since, $current ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return ( null !== $min ) ? (float) $min : 0;
	}

	// ── Targeting ─────────────────────────────────────────────────────────────

	/**
	 * Whether the feature should display for a given product. Empty targeting =
	 * all products (so it works out of the box); otherwise a product qualifies if
	 * it is individually selected OR belongs to a selected category.
	 *
	 * @param int $product_id Product id.
	 * @return bool
	 */
	private function product_eligible( $product_id ) {
		$cats  = (array) get_option( 'flexmior_pt_category_ids', array() );
		$prods = (array) get_option( 'flexmior_pt_product_ids', array() );
		$cats  = array_filter( array_map( 'absint', $cats ) );
		$prods = array_filter( array_map( 'absint', $prods ) );

		if ( empty( $cats ) && empty( $prods ) ) {
			return true;
		}
		if ( $prods && in_array( absint( $product_id ), $prods, true ) ) {
			return true;
		}
		if ( $cats && has_term( $cats, 'product_cat', $product_id ) ) {
			return true;
		}
		return false;
	}

	// ── Display: tab + shortcode ──────────────────────────────────────────────

	/**
	 * Add the "Price history" product tab.
	 *
	 * @param array $tabs Existing tabs.
	 * @return array
	 */
	public function add_tab( $tabs ) {
		global $product;
		if ( ! ( $product instanceof WC_Product ) || ! $this->product_eligible( $product->get_id() ) ) {
			return $tabs;
		}
		$title            = get_option( 'flexmior_pt_tab_title', '' );
		$title            = ( '' !== $title ) ? $title : __( 'Price history', 'flexible-minimum-order' );
		$tabs['flexmior_price_history'] = array(
			'title'    => $title,
			'priority' => 60,
			'callback' => array( $this, 'render_tab' ),
		);
		return $tabs;
	}

	/**
	 * Tab content callback.
	 *
	 * @return void
	 */
	public function render_tab() {
		global $product;
		if ( $product instanceof WC_Product ) {
			echo $this->render( $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- render() returns escaped markup.
		}
	}

	/**
	 * [flexmior_price_history id="123"] shortcode.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		if ( ! $this->is_enabled() ) {
			return '';
		}
		$atts = shortcode_atts( array( 'id' => 0 ), $atts, 'flexmior_price_history' );
		$pid  = absint( $atts['id'] );
		if ( ! $pid ) {
			global $product;
			$pid = ( $product instanceof WC_Product ) ? $product->get_id() : 0;
		}
		if ( ! $pid ) {
			return '';
		}
		$this->enqueue();
		return $this->render( $pid );
	}

	/**
	 * Render the full price-tracking block (tiles + chart + omnibus + notify).
	 *
	 * @param int $product_id Product id.
	 * @param int $range      Range in days (0 = default from settings).
	 * @return string Escaped HTML.
	 */
	public function render( $product_id, $range = 0 ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return '';
		}
		if ( 0 === (int) $range ) {
			$range = (int) get_option( 'flexmior_pt_default_range', 90 );
		}
		$range  = in_array( $range, array( 30, 90, 365, 0 ), true ) ? $range : 90;
		$points = $this->get_history( $product_id, $range );

		$accent = get_option( 'flexmior_pt_accent', '#2271b1' );
		$accent = sanitize_hex_color( $accent ) ? $accent : '#2271b1';

		ob_start();
		?>
		<div class="fmo-pt" data-product="<?php echo esc_attr( $product_id ); ?>" data-range="<?php echo esc_attr( $range ); ?>" style="--fmo-pt-accent:<?php echo esc_attr( $accent ); ?>">
			<div class="fmo-pt-body">
				<?php echo $this->render_inner( $product, $points, $range ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped within. ?>
			</div>
			<?php
			if ( get_option( 'flexmior_pt_notify', 1 ) ) {
				echo $this->render_notify_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped within.
			}
			?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Price-drop notification sign-up form.
	 *
	 * @return string
	 */
	private function render_notify_form() {
		ob_start();
		?>
		<form class="fmo-pt-notify" novalidate>
			<span class="fmo-pt-notify-label"><?php esc_html_e( 'Notify me when the price drops', 'flexible-minimum-order' ); ?></span>
			<input type="email" class="fmo-pt-notify-email" required placeholder="<?php esc_attr_e( 'your email', 'flexible-minimum-order' ); ?>" aria-label="<?php esc_attr_e( 'your email', 'flexible-minimum-order' ); ?>">
			<button type="submit" class="fmo-pt-notify-btn"><?php esc_html_e( 'Subscribe', 'flexible-minimum-order' ); ?></button>
			<span class="fmo-pt-notify-msg" role="status" aria-live="polite"></span>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Inner block (re-rendered on range change). Escaped markup.
	 *
	 * @param WC_Product $product Product.
	 * @param array      $points  Price points.
	 * @param int        $range   Range in days.
	 * @return string
	 */
	private function render_inner( $product, $points, $range ) {
		$prices  = wp_list_pluck( $points, 'p' );
		$has_data = count( $points ) >= 2;
		$current = (float) $product->get_price();

		$min = $has_data ? min( $prices ) : $current;
		$max = $has_data ? max( $prices ) : $current;
		$avg = $has_data && count( $prices ) ? array_sum( $prices ) / count( $prices ) : $current;

		ob_start();
		?>
		<div class="fmo-pt-tiles">
			<div class="fmo-pt-tile">
				<span class="fmo-pt-k"><?php esc_html_e( 'Current', 'flexible-minimum-order' ); ?></span>
				<span class="fmo-pt-v"><?php echo wp_kses_post( wc_price( $current ) ); ?></span>
			</div>
			<div class="fmo-pt-tile">
				<span class="fmo-pt-k"><?php esc_html_e( 'Lowest', 'flexible-minimum-order' ); ?></span>
				<span class="fmo-pt-v"><?php echo wp_kses_post( wc_price( $min ) ); ?></span>
			</div>
			<div class="fmo-pt-tile">
				<span class="fmo-pt-k"><?php esc_html_e( 'Highest', 'flexible-minimum-order' ); ?></span>
				<span class="fmo-pt-v"><?php echo wp_kses_post( wc_price( $max ) ); ?></span>
			</div>
			<div class="fmo-pt-tile">
				<span class="fmo-pt-k"><?php esc_html_e( 'Average', 'flexible-minimum-order' ); ?></span>
				<span class="fmo-pt-v"><?php echo wp_kses_post( wc_price( $avg ) ); ?></span>
			</div>
		</div>

		<div class="fmo-pt-seg" role="tablist">
			<?php foreach ( array( 30, 90, 365 ) as $r ) : ?>
				<button type="button" class="fmo-pt-range<?php echo ( (int) $range === $r ) ? ' on' : ''; ?>" data-range="<?php echo esc_attr( $r ); ?>">
					<?php
					/* translators: %d: number of days */
					echo esc_html( 365 === $r ? __( '1 year', 'flexible-minimum-order' ) : sprintf( __( '%d days', 'flexible-minimum-order' ), $r ) );
					?>
				</button>
			<?php endforeach; ?>
		</div>

		<div class="fmo-pt-chart">
			<?php
			if ( $has_data ) {
				echo $this->build_svg( $points, $min, $max ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from numeric data.
			} else {
				echo '<p class="fmo-pt-empty">' . esc_html__( 'Not enough price history yet — it starts building from now on.', 'flexible-minimum-order' ) . '</p>';
			}
			?>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Build a stepped SVG line/area chart from price points.
	 *
	 * @param array $points Ascending [t,p] points.
	 * @param float $min    Min price.
	 * @param float $max    Max price.
	 * @return string
	 */
	private function build_svg( $points, $min, $max ) {
		$w    = 660;
		$x0   = 42;
		$x1   = 636;
		$ytop = 18;
		$ybot = 176;

		if ( $max - $min < 0.01 ) {
			$max = $min + max( 1, $min * 0.1 );
		}
		$times = wp_list_pluck( $points, 't' );
		$tmin  = min( $times );
		$tmax  = max( $times );
		if ( $tmax <= $tmin ) {
			$tmax = $tmin + 1;
		}

		$mx = function ( $t ) use ( $x0, $x1, $tmin, $tmax ) {
			return round( $x0 + ( $t - $tmin ) / ( $tmax - $tmin ) * ( $x1 - $x0 ), 1 );
		};
		$my = function ( $p ) use ( $ytop, $ybot, $min, $max ) {
			return round( $ybot - ( $p - $min ) / ( $max - $min ) * ( $ybot - $ytop ), 1 );
		};

		// Stepped (step-after) line + area.
		$n    = count( $points );
		$line = 'M' . $mx( $points[0]['t'] ) . ',' . $my( $points[0]['p'] );
		for ( $i = 1; $i < $n; $i++ ) {
			$line .= ' L' . $mx( $points[ $i ]['t'] ) . ',' . $my( $points[ $i - 1 ]['p'] );
			$line .= ' L' . $mx( $points[ $i ]['t'] ) . ',' . $my( $points[ $i ]['p'] );
		}
		$area = 'M' . $mx( $points[0]['t'] ) . ',' . $ybot . ' L' . substr( $line, 1 ) . ' L' . $mx( $points[ $n - 1 ]['t'] ) . ',' . $ybot . ' Z';

		// Lowest point marker (first occurrence of the minimum).
		$low_i = 0;
		foreach ( $points as $i => $pt ) {
			if ( $pt['p'] <= $points[ $low_i ]['p'] ) {
				$low_i = $i;
			}
		}
		$lx = $mx( $points[ $low_i ]['t'] );
		$ly = $my( $points[ $low_i ]['p'] );
		$ex = $mx( $points[ $n - 1 ]['t'] );
		$ey = $my( $points[ $n - 1 ]['p'] );

		// Gridlines at min / mid / max.
		$mid       = ( $min + $max ) / 2;
		$grid_html = '';
		foreach ( array( $max, $mid, $min ) as $gp ) {
			$gy         = $my( $gp );
			$grid_html .= '<line x1="' . $x0 . '" y1="' . $gy . '" x2="' . $x1 . '" y2="' . $gy . '" class="fmo-pt-grid"/>';
			$grid_html .= '<text x="' . ( $x0 - 6 ) . '" y="' . ( $gy + 4 ) . '" text-anchor="end" class="fmo-pt-axis">' . esc_html( wp_strip_all_tags( wc_price( $gp, array( 'decimals' => 0 ) ) ) ) . '</text>';
		}

		$svg  = '<svg viewBox="0 0 ' . $w . ' 196" width="100%" height="auto" role="img" preserveAspectRatio="xMidYMid meet">';
		$svg .= '<title>' . esc_attr__( 'Price history chart', 'flexible-minimum-order' ) . '</title>';
		$svg .= $grid_html;
		$svg .= '<path d="' . esc_attr( $area ) . '" class="fmo-pt-area"/>';
		$svg .= '<path d="' . esc_attr( $line ) . '" class="fmo-pt-line"/>';
		$svg .= '<circle cx="' . $lx . '" cy="' . $ly . '" r="4.5" class="fmo-pt-low"/>';
		$svg .= '<circle cx="' . $ex . '" cy="' . $ey . '" r="4.5" class="fmo-pt-cur"/>';
		$svg .= '<text x="' . $x0 . '" y="192" class="fmo-pt-axis">' . esc_html( wp_date( 'j M', $tmin ) ) . '</text>';
		$svg .= '<text x="' . $x1 . '" y="192" text-anchor="end" class="fmo-pt-axis">' . esc_html__( 'today', 'flexible-minimum-order' ) . '</text>';
		$svg .= '</svg>';
		return $svg;
	}

	/**
	 * EU Omnibus "lowest price in the last 30 days" badge on the product page.
	 *
	 * @return void
	 */
	public function render_omnibus_badge() {
		global $product;
		if ( ! ( $product instanceof WC_Product ) || ! $product->is_on_sale() ) {
			return;
		}
		if ( ! $this->product_eligible( $product->get_id() ) ) {
			return;
		}
		$lowest = $this->lowest_30d( $product->get_id() );
		if ( $lowest <= 0 ) {
			return;
		}
		$template = get_option( 'flexmior_pt_omnibus_text', '' );
		$template = ( '' !== $template ) ? $template : __( 'Lowest price in the last 30 days: {price}', 'flexible-minimum-order' );
		// Escape the admin text, then substitute the price as safe WooCommerce HTML
		// (wc_price emits entity-encoded currency symbols that must not be re-escaped).
		$html = str_replace( '{price}', wp_kses_post( wc_price( $lowest ) ), esc_html( $template ) );

		echo '<p class="fmo-pt-omnibus">' . $html . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escaped above; price is wc_price HTML.
	}

	// ── Notify me ─────────────────────────────────────────────────────────────

	/**
	 * Subscribe to price-drop alerts (public AJAX).
	 *
	 * @return void
	 */
	public function ajax_subscribe() {
		if ( ! $this->is_enabled() || ! get_option( 'flexmior_pt_notify', 1 ) ) {
			wp_send_json_error( array( 'message' => __( 'Notifications are disabled.', 'flexible-minimum-order' ) ) );
		}
		if ( ! check_ajax_referer( 'flexmior_pt', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'flexible-minimum-order' ) ), 403 );
		}

		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$email      = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		if ( ! $product_id || ! is_email( $email ) ) {
			wp_send_json_error( array( 'message' => __( 'Please enter a valid email.', 'flexible-minimum-order' ) ) );
		}

		// Basic per-IP rate limit.
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'flexmior_pt_rl_' . md5( $ip );
		if ( get_transient( $key ) ) {
			wp_send_json_error( array( 'message' => __( 'Please wait a moment before trying again.', 'flexible-minimum-order' ) ) );
		}
		set_transient( $key, 1, 20 );

		$product = wc_get_product( $product_id );
		if ( ! $product || ! $this->product_eligible( $product_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Product not found.', 'flexible-minimum-order' ) ) );
		}

		global $wpdb;
		$table = $this->subs_table();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$exists = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM `$table` WHERE product_id = %d AND email = %s AND status = 'active'", $product_id, $email ) );
		if ( $exists ) {
			wp_send_json_success( array( 'message' => __( 'You are already subscribed for this product.', 'flexible-minimum-order' ) ) );
		}
		$wpdb->insert(
			$table,
			array(
				'product_id'      => $product_id,
				'email'           => $email,
				'price_at_signup' => (float) $product->get_price(),
				'status'          => 'active',
				'token'           => wp_generate_password( 32, false ),
				'created_at'      => current_time( 'mysql' ),
			),
			array( '%d', '%s', '%f', '%s', '%s', '%s' )
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( class_exists( 'Flexmior_Feature_Email_Capture' ) ) {
			Flexmior_Feature_Email_Capture::collect( $email, array( 'source' => 'price_alert' ) );
		}

		wp_send_json_success( array( 'message' => __( 'Done! We will email you when the price drops.', 'flexible-minimum-order' ) ) );
	}

	/**
	 * Re-render the chart block for a new range (public AJAX).
	 *
	 * @return void
	 */
	public function ajax_chart() {
		if ( ! $this->is_enabled() ) {
			wp_send_json_error();
		}
		if ( ! check_ajax_referer( 'flexmior_pt', 'nonce', false ) ) {
			wp_send_json_error( null, 403 );
		}
		$product_id = isset( $_POST['product_id'] ) ? absint( wp_unslash( $_POST['product_id'] ) ) : 0;
		$range      = isset( $_POST['range'] ) ? absint( wp_unslash( $_POST['range'] ) ) : 90;
		$product    = wc_get_product( $product_id );
		if ( ! $product ) {
			wp_send_json_error();
		}
		$range  = in_array( $range, array( 30, 90, 365 ), true ) ? $range : 90;
		$points = $this->get_history( $product_id, $range );
		wp_send_json_success( array( 'html' => $this->render_inner( $product, $points, $range ) ) );
	}

	/**
	 * Daily cron: email active subscribers whose product dropped below their price.
	 *
	 * @return void
	 */
	public function process_subscribers() {
		global $wpdb;
		$table = $this->subs_table();

		// Walk the table with a stored cursor instead of always reading the same first
		// page: a subscriber only leaves 'active' when their price actually drops, so a
		// plain "LIMIT 500" let the oldest rows occupy every slot forever and newer
		// sign-ups were never examined at all.
		$cursor = (int) get_option( self::OPT_SUBS_CURSOR, 0 );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `$table` WHERE status = 'active' AND id > %d ORDER BY id ASC LIMIT %d",
				$cursor,
				self::SUBS_BATCH
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( empty( $rows ) ) {
			// Reached the end (or the table is empty) — start again from the top next run.
			if ( $cursor > 0 ) {
				update_option( self::OPT_SUBS_CURSOR, 0, false );
			}
			return;
		}

		$last_id = $cursor;

		foreach ( (array) $rows as $row ) {
			$last_id = (int) $row->id;

			$product = wc_get_product( $row->product_id );
			if ( ! $product ) {
				continue;
			}
			$current = (float) $product->get_price();
			$target  = ( null !== $row->target_price ) ? (float) $row->target_price : (float) $row->price_at_signup;
			if ( $current <= 0 || $current >= $target ) {
				continue;
			}

			$subject = sprintf(
				/* translators: 1: product name, 2: new price */
				__( 'Price drop: %1$s is now %2$s', 'flexible-minimum-order' ),
				$product->get_name(),
				html_entity_decode( wp_strip_all_tags( wc_price( $current ) ), ENT_QUOTES, 'UTF-8' )
			);
			$body    = $this->build_email_html( $product, $current, (float) $row->price_at_signup, $this->unsubscribe_url( $row ) );
			$headers = array( 'Content-Type: text/html; charset=UTF-8' );
			// Only burn the subscription if the mail actually went out — otherwise one
			// bad SMTP run would silently cost the customer their alert for good.
			if ( ! wp_mail( $row->email, $subject, $body, $headers ) ) {
				continue;
			}

			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update( $table, array( 'status' => 'notified', 'notified_at' => current_time( 'mysql' ) ), array( 'id' => $row->id ), array( '%s', '%s' ), array( '%d' ) );
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		}

		update_option( self::OPT_SUBS_CURSOR, $last_id, false );
	}

	/**
	 * One-click unsubscribe URL for a subscriber row.
	 *
	 * @param object $row Subscriber row.
	 * @return string
	 */
	private function unsubscribe_url( $row ) {
		return add_query_arg( 'flexmior_pt_unsub', rawurlencode( $row->token ), home_url( '/' ) );
	}

	/**
	 * Handle the one-click unsubscribe link.
	 *
	 * @return void
	 */
	public function maybe_unsubscribe() {
		// Token-based unsubscribe link from an email — the unguessable token is the
		// credential (a nonce cannot be used: emails outlive the 24h nonce lifetime).
		// phpcs:disable WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['flexmior_pt_unsub'] ) ) {
			return;
		}
		$token = sanitize_text_field( wp_unslash( $_GET['flexmior_pt_unsub'] ) );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended
		if ( '' === $token ) {
			return;
		}
		global $wpdb;
		$table = $this->subs_table();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( "UPDATE `$table` SET status = 'unsub' WHERE token = %s", $token ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		wp_die(
			esc_html__( 'You have been unsubscribed from price-drop alerts.', 'flexible-minimum-order' ),
			esc_html__( 'Unsubscribed', 'flexible-minimum-order' ),
			array( 'response' => 200 )
		);
	}

	/**
	 * Build the HTML body of the price-drop email.
	 *
	 * @param WC_Product $product   Product.
	 * @param float      $current   Current (dropped) price.
	 * @param float      $old       Price at sign-up.
	 * @param string     $unsub_url Unsubscribe URL.
	 * @return string
	 */
	private function build_email_html( $product, $current, $old, $unsub_url ) {
		$accent = get_option( 'flexmior_pt_accent', '#2271b1' );
		$accent = sanitize_hex_color( $accent ) ? $accent : '#2271b1';

		$site   = get_bloginfo( 'name' );
		$url    = get_permalink( $product->get_id() );
		$name   = $product->get_name();
		$img_id = $product->get_image_id();
		$img    = $img_id ? wp_get_attachment_image_url( $img_id, 'woocommerce_thumbnail' ) : wc_placeholder_img_src();

		$now_txt = html_entity_decode( wp_strip_all_tags( wc_price( $current ) ), ENT_QUOTES, 'UTF-8' );
		$old_txt = html_entity_decode( wp_strip_all_tags( wc_price( $old ) ), ENT_QUOTES, 'UTF-8' );
		$save    = max( 0, $old - $current );
		$pct     = ( $old > 0 ) ? (int) round( $save / $old * 100 ) : 0;
		$save_txt = html_entity_decode( wp_strip_all_tags( wc_price( $save ) ), ENT_QUOTES, 'UTF-8' );

		$save_line = '';
		if ( $save > 0 ) {
			$save_line = sprintf(
				/* translators: 1: amount saved, 2: percent */
				esc_html__( 'You save %1$s (%2$d%% off)', 'flexible-minimum-order' ),
				esc_html( $save_txt ),
				$pct
			);
		}

		ob_start();
		?>
		<!DOCTYPE html>
		<html lang="<?php echo esc_attr( get_bloginfo( 'language' ) ); ?>">
		<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
		<body style="margin:0;padding:0;background:#f4f5f7;">
		<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7;padding:24px 12px;">
			<tr><td align="center">
				<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:600px;max-width:100%;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e5e7eb;font-family:Arial,Helvetica,sans-serif;">

					<tr><td style="background:<?php echo esc_attr( $accent ); ?>;padding:18px 28px;">
						<span style="color:#ffffff;font-size:13px;letter-spacing:.3px;">
							<?php echo esc_html( $site ); ?>
						</span>
						<div style="color:#ffffff;font-size:20px;font-weight:bold;margin-top:2px;">
							<?php esc_html_e( 'Price drop alert', 'flexible-minimum-order' ); ?>
						</div>
					</td></tr>

					<tr><td style="padding:28px;">
						<table role="presentation" width="100%" cellpadding="0" cellspacing="0">
							<tr>
								<td width="96" valign="top" style="padding-right:16px;">
									<img src="<?php echo esc_url( $img ); ?>" width="96" height="96" alt="<?php echo esc_attr( $name ); ?>" style="width:96px;height:96px;border-radius:10px;object-fit:cover;border:1px solid #eee;display:block;">
								</td>
								<td valign="top">
									<div style="font-size:17px;font-weight:bold;color:#111827;line-height:1.35;">
										<?php echo esc_html( $name ); ?>
									</div>
									<div style="margin-top:10px;">
										<span style="font-size:14px;color:#9ca3af;text-decoration:line-through;"><?php echo esc_html( $old_txt ); ?></span>
										&nbsp;
										<span style="font-size:24px;font-weight:bold;color:<?php echo esc_attr( $accent ); ?>;"><?php echo esc_html( $now_txt ); ?></span>
									</div>
									<?php if ( '' !== $save_line ) : ?>
										<div style="margin-top:8px;display:inline-block;background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;border-radius:999px;padding:4px 12px;font-size:13px;">
											<?php echo esc_html( $save_line ); ?>
										</div>
									<?php endif; ?>
								</td>
							</tr>
						</table>

						<table role="presentation" cellpadding="0" cellspacing="0" style="margin-top:24px;">
							<tr><td style="border-radius:10px;background:<?php echo esc_attr( $accent ); ?>;">
								<a href="<?php echo esc_url( $url ); ?>" style="display:inline-block;padding:13px 30px;color:#ffffff;font-size:15px;font-weight:bold;text-decoration:none;border-radius:10px;">
									<?php esc_html_e( 'View product', 'flexible-minimum-order' ); ?>
								</a>
							</td></tr>
						</table>

						<p style="margin:22px 0 0;font-size:13px;color:#6b7280;line-height:1.6;">
							<?php esc_html_e( 'You are receiving this because you asked to be notified when this product gets cheaper.', 'flexible-minimum-order' ); ?>
						</p>
					</td></tr>

					<tr><td style="padding:18px 28px;border-top:1px solid #eee;background:#fafafa;">
						<span style="font-size:12px;color:#9ca3af;">
							<?php echo esc_html( $site ); ?> ·
							<a href="<?php echo esc_url( $unsub_url ); ?>" style="color:#9ca3af;text-decoration:underline;"><?php esc_html_e( 'Unsubscribe', 'flexible-minimum-order' ); ?></a>
						</span>
					</td></tr>

				</table>
			</td></tr>
		</table>
		</body>
		</html>
		<?php
		return (string) ob_get_clean();
	}

	// ── Assets ────────────────────────────────────────────────────────────────

	/**
	 * On product pages, enqueue the chart assets (hooked to wp_enqueue_scripts).
	 *
	 * @return void
	 */
	public function maybe_enqueue() {
		if ( ! $this->is_enabled() ) {
			return;
		}
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		// Shops that scoped the feature to a few categories were still shipping the
		// chart CSS/JS on every product page.
		if ( ! $this->product_eligible( get_queried_object_id() ) ) {
			return;
		}

		$this->enqueue();
	}

	/**
	 * Register + enqueue the chart CSS/JS once per request. The shortcode calls this
	 * directly so it also works on non-product pages.
	 *
	 * @return void
	 */
	private function enqueue() {
		if ( self::$printed_assets ) {
			return;
		}
		self::$printed_assets = true;

		wp_enqueue_style( 'flexmior-price-tracking', FLEXMIOR_PLUGIN_URL . 'assets/price-tracking.css', array(), FLEXMIOR_VERSION );
		wp_enqueue_script( 'flexmior-price-tracking', FLEXMIOR_PLUGIN_URL . 'assets/price-tracking.js', array( 'jquery' ), FLEXMIOR_VERSION, true );
		wp_localize_script(
			'flexmior-price-tracking',
			'flexmiorPT',
			array(
				'ajax'  => admin_url( 'admin-ajax.php' ),
				'nonce' => wp_create_nonce( 'flexmior_pt' ),
			)
		);
	}
}
