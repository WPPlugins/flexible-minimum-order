<?php
/**
 * Size Chart feature.
 *
 * Shows a size guide as a product tab, popup, or via the [flexmior_size_chart]
 * shortcode. The shortcode is registered always-on (register_always) so existing
 * content keeps working when the feature is off. Extracted verbatim.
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
	 * Feature id.
	 *
	 * @return string
	 */
	public function id() {
		return 'size_chart';
	}

	/**
	 * Register the product tab + popup output (gated by the feature toggle).
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_filter( 'woocommerce_product_tabs', array( $this, 'add_size_chart_tab' ), 98 );
		add_action( 'wp_footer', array( $this, 'size_chart_popup_html' ) );
	}

	/**
	 * The [flexmior_size_chart] shortcode is always registered.
	 *
	 * @return void
	 */
	public function register_always() {
		add_shortcode( 'flexmior_size_chart', array( $this, 'size_chart_shortcode' ) );
	}

	/**
	 * Size Chart Shortcode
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
				<div class="flexmior-size-chart-content">
					<?php echo wp_kses_post( $chart->content ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
		return ob_get_clean();
	}

	/**
	 * Добавя Size Chart таб в продуктовата страница
	 */
	public function add_size_chart_tab( $tabs ) {
		global $product;

		if ( ! $product ) {
			return $tabs;
		}

		// Вземаме size chart с display_type = 'tab' който отговаря на продукта/категорията.
		$chart = $this->get_size_chart_for_product( $product, 'tab' );

		if ( $chart ) {
			$tabs['flexmior_size_chart'] = array(
				'title'    => esc_html( ! empty( $chart->title ) ? $chart->title : __( 'Size Chart', 'flexible-minimum-order' ) ),
				'priority' => 25,
				'callback' => array( $this, 'size_chart_tab_content' ),
			);
		}

		return $tabs;
	}

	/**
	 * Връща size chart за конкретен продукт
	 */
	private function get_size_chart_for_product( $product, $display_type = 'tab' ) {
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			return null;
		}

		global $wpdb;
		$table_name = esc_sql( $wpdb->prefix . 'flexmior_size_charts' );
		$product_id = $product->get_id();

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
			return null;
		}

		// Проверяваме всеки chart дали отговаря на продукта.
		foreach ( $charts as $chart ) {
			$matches = false;

			// Проверка за конкретни продукти (приоритет)
			if ( ! empty( $chart->product_ids ) ) {
				$product_ids = json_decode( $chart->product_ids, true );
				if ( is_array( $product_ids ) && in_array( $product_id, $product_ids, true ) ) {
					$matches = true;
				}
			}

			// Проверка за категории (ако няма конкретни продукти или не са намерени)
			if ( ! $matches && ! empty( $chart->category_ids ) ) {
				$category_ids = json_decode( $chart->category_ids, true );
				if ( is_array( $category_ids ) && ! empty( $category_ids ) ) {
					$product_categories = wp_get_post_terms( $product_id, 'product_cat', array( 'fields' => 'ids' ) );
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
				return $chart;
			}
		}

		return null;
	}

	/**
	 * Съдържание на Size Chart таб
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

		?>
		<div class="flexmior-size-chart-wrapper">
			<?php if ( $chart->image_id ) : ?>
				<div class="flexmior-size-chart-image" style="margin-bottom: 20px;">
					<?php echo wp_get_attachment_image( $chart->image_id, 'large' ); ?>
				</div>
			<?php endif; ?>
			
			<?php if ( $chart->content ) : ?>
				<div class="flexmior-size-chart-content">
					<?php echo wp_kses_post( $chart->content ); ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Добавя popup HTML за size charts
	 */
	public function size_chart_popup_html() {
		if ( ! is_product() ) {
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

		?>
		<div id="flexmior-size-chart-popup" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); z-index: 999999; align-items: center; justify-content: center;">
			<div style="background: #fff; max-width: 800px; max-height: 90vh; overflow-y: auto; padding: 30px; border-radius: 8px; position: relative; margin: 20px;">
				<button id="flexmior-size-chart-close" style="position: absolute; top: 10px; right: 10px; background: #f0f0f0; border: none; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; font-size: 20px; line-height: 1;">&times;</button>
				
				<?php if ( $chart->title ) : ?>
					<h2 style="margin-top: 0;"><?php echo esc_html( $chart->title ); ?></h2>
				<?php endif; ?>
				
				<?php if ( $chart->image_id ) : ?>
					<div class="flexmior-size-chart-image" style="margin-bottom: 20px;">
						<?php echo wp_get_attachment_image( $chart->image_id, 'large' ); ?>
					</div>
				<?php endif; ?>
				
				<?php if ( $chart->content ) : ?>
					<div class="flexmior-size-chart-content">
						<?php echo wp_kses_post( $chart->content ); ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
		
		<style>
		.flexmior-size-chart-popup-trigger {
			display: inline-block;
			padding: 10px 20px;
			background: #2271b1;
			color: #fff;
			text-decoration: none;
			border-radius: 4px;
			margin: 20px 0;
		}
		.flexmior-size-chart-popup-trigger:hover {
			background: #135e96;
			color: #fff;
		}
		</style>
		
		<script>
		jQuery(document).ready(function($) {
			// Добавяме бутон за отваряне на popup.
			$('.product_meta, .woocommerce-product-details__short-description').after('<a href="#" class="flexmior-size-chart-popup-trigger"><?php echo esc_js( __( 'View Size Chart', 'flexible-minimum-order' ) ); ?></a>');
			
			// Отваряне на popup.
			$('.flexmior-size-chart-popup-trigger').on('click', function(e) {
				e.preventDefault();
				$('#flexmior-size-chart-popup').fadeIn(300);
			});
			
			// Затваряне на popup.
			$('#flexmior-size-chart-close, #flexmior-size-chart-popup').on('click', function(e) {
				if (e.target === this || $(e.target).attr('id') === 'flexmior-size-chart-close') {
					$('#flexmior-size-chart-popup').fadeOut(300);
				}
			});
		});
		</script>
		<?php
	}
}
