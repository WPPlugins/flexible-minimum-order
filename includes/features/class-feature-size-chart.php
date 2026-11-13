<?php
/**
 * Size Chart feature.
 *
 * Shows an admin-built size table on the product page — as a product tab, as a
 * popup, or anywhere via the [flexmior_size_chart] shortcode.
 *
 * The chart matching a product is looked up once per request and reused, and the
 * stylesheet/script load only on pages that actually show a chart.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Size Chart feature module.
 */
class Flexmior_Feature_Size_Chart extends Flexmior_Feature {

	/**
	 * Per-request lookup cache: "{product_id}:{display_type}" => chart|null.
	 *
	 * @var array
	 */
	private $chart_cache = array();

	/**
	 * Feature id.
	 *
	 * @return string
	 */
	public function id() {
		return 'size_chart';
	}

	/**
	 * Hooks that run regardless of the feature toggle (the shortcode must always
	 * resolve so saved content does not break when the feature is switched off).
	 *
	 * @return void
	 */
	public function register_always() {
		add_shortcode( 'flexmior_size_chart', array( $this, 'size_chart_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
	}

	/**
	 * Register the front-end hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_filter( 'woocommerce_product_tabs', array( $this, 'add_size_chart_tab' ), 98 );

		// The popup trigger is rendered server-side through a WooCommerce hook, so it
		// does not depend on a theme-specific selector being present.
		add_action( 'woocommerce_single_product_summary', array( $this, 'render_popup_trigger' ), 35 );
		add_action( 'wp_footer', array( $this, 'size_chart_popup_html' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue_on_product' ), 20 );
	}

	/**
	 * Register (not enqueue) the assets so any entry point can pull them in.
	 *
	 * @return void
	 */
	public function register_assets() {
		wp_register_style(
			'flexmior-size-chart',
			FLEXMIOR_PLUGIN_URL . 'assets/size-chart.css',
			array(),
			FLEXMIOR_VERSION
		);
		wp_register_script(
			'flexmior-size-chart',
			FLEXMIOR_PLUGIN_URL . 'assets/size-chart.js',
			array(),
			FLEXMIOR_VERSION,
			true
		);
	}

	/**
	 * Pull in the assets. Safe to call more than once.
	 *
	 * @param bool $with_script Whether the popup script is needed too.
	 * @return void
	 */
	private function enqueue_assets( $with_script = false ) {
		if ( ! wp_style_is( 'flexmior-size-chart', 'registered' ) ) {
			$this->register_assets();
		}

		wp_enqueue_style( 'flexmior-size-chart' );

		if ( $with_script ) {
			wp_enqueue_script( 'flexmior-size-chart' );
		}
	}

	/**
	 * Load the assets on a product page only when that product really has a chart.
	 *
	 * @return void
	 */
	public function maybe_enqueue_on_product() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		// This runs in wp_head, before the loop sets the global $product, so resolve
		// the product from the queried object instead.
		$product = function_exists( 'wc_get_product' ) ? wc_get_product( get_queried_object_id() ) : null;
		if ( ! $product ) {
			return;
		}

		$has_popup = (bool) $this->get_size_chart_for_product( $product, 'popup' );
		$has_tab   = (bool) $this->get_size_chart_for_product( $product, 'tab' );

		if ( $has_popup || $has_tab ) {
			$this->enqueue_assets( $has_popup );
		}
	}

	/**
	 * Render the size chart for a given shortcode id.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function size_chart_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'id' => 0,
			),
			$atts,
			'flexmior_size_chart'
		);

		$chart_id = absint( $atts['id'] );
		if ( $chart_id <= 0 ) {
			return '';
		}

		global $wpdb;
		$table_name = esc_sql( $wpdb->prefix . 'flexmior_size_charts' );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$chart = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_name}` WHERE id = %d", $chart_id ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( ! $chart ) {
			return '';
		}

		$this->enqueue_assets();

		ob_start();
		?>
		<div class="flexmior-size-chart-wrapper">
			<?php if ( $chart->title ) : ?>
				<h3 class="flexmior-size-chart-title"><?php echo esc_html( $chart->title ); ?></h3>
			<?php endif; ?>

			<?php if ( $chart->image_id ) : ?>
				<div class="flexmior-size-chart-image">
					<?php echo wp_get_attachment_image( $chart->image_id, 'large' ); ?>
				</div>
			<?php endif; ?>

			<?php if ( $chart->content ) : ?>
				<div class="flexmior-size-chart-content" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Size chart', 'flexible-minimum-order' ); ?>">
					<?php echo wp_kses_post( $chart->content ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Добавя Size Chart таб в продуктовата страница
	 *
	 * @param array $tabs Product tabs.
	 * @return array
	 */
	public function add_size_chart_tab( $tabs ) {
		global $product;

		if ( ! $product ) {
			return $tabs;
		}

		$chart = $this->get_size_chart_for_product( $product, 'tab' );

		if ( ! $chart ) {
			return $tabs;
		}

		$tabs['flexmior_size_chart'] = array(
			'title'    => $chart->title ? $chart->title : __( 'Size Chart', 'flexible-minimum-order' ),
			'priority' => 25,
			'callback' => array( $this, 'size_chart_tab_content' ),
		);

		return $tabs;
	}

	/**
	 * Намира подходящия size chart за даден продукт.
	 *
	 * @param WC_Product $product      Product object.
	 * @param string     $display_type tab|popup|shortcode.
	 * @return object|null
	 */
	private function get_size_chart_for_product( $product, $display_type = 'tab' ) {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return null;
		}

		$product_id = $product->get_id();
		$cache_key  = $product_id . ':' . $display_type;

		// Each product page asks for the same chart two or three times (tab filter,
		// tab body, footer popup); resolve it once per request.
		if ( array_key_exists( $cache_key, $this->chart_cache ) ) {
			return $this->chart_cache[ $cache_key ];
		}

		global $wpdb;
		$table_name = esc_sql( $wpdb->prefix . 'flexmior_size_charts' );

		// Fetch all charts with the requested display_type.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$charts = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM `{$table_name}` WHERE display_type = %s ORDER BY id DESC",
				$display_type
			)
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( empty( $charts ) ) {
			$this->chart_cache[ $cache_key ] = null;
			return null;
		}

		$product_categories = null;
		$match              = null;

		// Проверяваме всеки chart дали отговаря на продукта.
		foreach ( $charts as $chart ) {
			$matches = false;

			// Проверка за конкретни продукти (приоритет).
			if ( ! empty( $chart->product_ids ) ) {
				$product_ids = json_decode( $chart->product_ids, true );
				if ( is_array( $product_ids ) && in_array( $product_id, $product_ids, true ) ) {
					$matches = true;
				}
			}

			// Проверка за категории (ако няма конкретни продукти или не са намерени).
			if ( ! $matches && ! empty( $chart->category_ids ) ) {
				$category_ids = json_decode( $chart->category_ids, true );
				if ( is_array( $category_ids ) && ! empty( $category_ids ) ) {
					// Fetched once per request, not once per chart row.
					if ( null === $product_categories ) {
						$product_categories = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
						if ( is_wp_error( $product_categories ) ) {
							$product_categories = array();
						}
					}
					if ( ! empty( array_intersect( $category_ids, $product_categories ) ) ) {
						$matches = true;
					}
				}
			}

			// Ако няма нито категории, нито продукти - показва се на всички.
			if ( empty( $chart->category_ids ) && empty( $chart->product_ids ) ) {
				$matches = true;
			}

			if ( $matches ) {
				$match = $chart;
				break;
			}
		}

		$this->chart_cache[ $cache_key ] = $match;

		return $match;
	}

	/**
	 * Съдържание на Size Chart таб
	 *
	 * @return void
	 */
	public function size_chart_tab_content() {
		global $product;

		if ( ! $product ) {
			return;
		}

		$chart = $this->get_size_chart_for_product( $product, 'tab' );

		if ( ! $chart ) {
			return;
		}

		$this->enqueue_assets();
		?>
		<div class="flexmior-size-chart-wrapper">
			<?php if ( $chart->image_id ) : ?>
				<div class="flexmior-size-chart-image">
					<?php echo wp_get_attachment_image( $chart->image_id, 'large' ); ?>
				</div>
			<?php endif; ?>

			<?php if ( $chart->content ) : ?>
				<div class="flexmior-size-chart-content" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Size chart', 'flexible-minimum-order' ); ?>">
					<?php echo wp_kses_post( $chart->content ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Бутон, който отваря popup-а. Рендира се от WooCommerce hook, за да не зависи
	 * от конкретен селектор в темата.
	 *
	 * @return void
	 */
	public function render_popup_trigger() {
		global $product;

		if ( ! $product || ! $this->get_size_chart_for_product( $product, 'popup' ) ) {
			return;
		}

		printf(
			'<button type="button" class="flexmior-size-chart-popup-trigger" aria-haspopup="dialog" aria-controls="flexmior-size-chart-popup">%s</button>',
			esc_html__( 'View Size Chart', 'flexible-minimum-order' )
		);
	}

	/**
	 * Добавя popup HTML за size charts
	 *
	 * @return void
	 */
	public function size_chart_popup_html() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}

		global $product;

		if ( ! $product ) {
			return;
		}

		$chart = $this->get_size_chart_for_product( $product, 'popup' );

		if ( ! $chart ) {
			return;
		}

		$title = $chart->title ? $chart->title : __( 'Size Chart', 'flexible-minimum-order' );
		?>
		<div id="flexmior-size-chart-popup" class="flexmior-size-chart-modal" role="dialog" aria-modal="true" aria-hidden="true" aria-label="<?php echo esc_attr( $title ); ?>">
			<div class="flexmior-size-chart-modal__box">
				<button type="button" class="flexmior-size-chart-modal__close" aria-label="<?php esc_attr_e( 'Close', 'flexible-minimum-order' ); ?>">&times;</button>

				<?php if ( $chart->title ) : ?>
					<h2 class="flexmior-size-chart-modal__title"><?php echo esc_html( $chart->title ); ?></h2>
				<?php endif; ?>

				<?php if ( $chart->image_id ) : ?>
					<div class="flexmior-size-chart-image">
						<?php echo wp_get_attachment_image( $chart->image_id, 'large' ); ?>
					</div>
				<?php endif; ?>

				<?php if ( $chart->content ) : ?>
					<div class="flexmior-size-chart-content" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Size chart', 'flexible-minimum-order' ); ?>">
						<?php echo wp_kses_post( $chart->content ); ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}
}
