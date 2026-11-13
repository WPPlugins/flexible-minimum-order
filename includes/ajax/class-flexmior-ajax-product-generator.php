<?php
/**
 * AJAX handler for the Product Generator feature.
 *
 * Generates test products (simple/variable/grouped) for development.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product Generator AJAX handler.
 */
class Flexmior_Ajax_Product_Generator extends Flexmior_Ajax_Handler {

	const NONCE_ACTION = 'flexmior_generate_products_ajax';

	/**
	 * Register AJAX hooks.
	 */
	public function register() {
		// Action name must match what the JS sends: action = 'flexmior_generate_products_ajax'.
		add_action( 'wp_ajax_flexmior_generate_products_ajax', array( $this, 'ajax_generate_products' ) );
	}

	/**
	 * Generate a batch of test products.
	 */
	public function ajax_generate_products() {
		$this->verify_request( self::NONCE_ACTION );

		// Each generated product is a full WC_Product::save() (plus a media sideload when
		// images are on). An uncapped count simply runs until PHP times out and leaves a
		// half-generated catalogue with no report and nothing to resume from.
		$max = (int) apply_filters( 'flexmior_generator_max_per_run', 200 );

		$simple_count   = min( $this->post_int( 'simple_count' ), $max );
		$variable_count = min( $this->post_int( 'variable_count' ), $max );
		$grouped_count  = min( $this->post_int( 'grouped_count' ), $max );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$category_ids = isset( $_POST['category_ids'] ) ? array_map( 'absint', wp_unslash( $_POST['category_ids'] ) ) : array();
		$tag_names    = $this->post_text( 'tag_names' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$min_price = isset( $_POST['min_price'] ) ? floatval( wp_unslash( $_POST['min_price'] ) ) : 10;
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$max_price           = isset( $_POST['max_price'] ) ? floatval( wp_unslash( $_POST['max_price'] ) ) : 100;
		$generate_images     = ! empty( $_POST['generate_images'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$generate_categories = ! empty( $_POST['generate_categories'] ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.

		$total_generated    = 0;
		$generated_simple   = 0;
		$generated_variable = 0;
		$generated_grouped  = 0;

		if ( $simple_count > 0 ) {
			$generated_simple = $this->generate_test_products( $simple_count, 'simple', $category_ids, $tag_names, $min_price, $max_price, $generate_images, $generate_categories );
			$total_generated += $generated_simple;
		}
		if ( $variable_count > 0 ) {
			$generated_variable = $this->generate_test_products( $variable_count, 'variable', $category_ids, $tag_names, $min_price, $max_price, $generate_images, $generate_categories );
			$total_generated   += $generated_variable;
		}
		if ( $grouped_count > 0 ) {
			$generated_grouped = $this->generate_test_products( $grouped_count, 'grouped', $category_ids, $tag_names, $min_price, $max_price, $generate_images, $generate_categories );
			$total_generated  += $generated_grouped;
		}

		if ( $total_generated > 0 ) {
			$message = sprintf(
				/* translators: 1: Total products generated. 2: Simple products count. 3: Variable products count. 4: Grouped products count. */
				__( 'Successfully generated %1$d products! (Simple: %2$d, Variable: %3$d, Grouped: %4$d)', 'flexible-minimum-order' ),
				$total_generated,
				$generated_simple,
				$generated_variable,
				$generated_grouped
			);
			wp_send_json_success( array( 'message' => $message ) );
		}

		wp_send_json_error( array( 'message' => __( 'Error generating products. Please try again.', 'flexible-minimum-order' ) ) );
	}

	/**
	 * Core generator: creates $count test products of the given type.
	 *
	 * @param int    $count               Number of products to create.
	 * @param string $type                simple|variable|grouped.
	 * @param int[]  $category_ids        Category term IDs to attach.
	 * @param string $tag_names           Comma-separated tag names.
	 * @param float  $min_price           Minimum random price.
	 * @param float  $max_price           Maximum random price.
	 * @param bool   $generate_images     Whether to attach product images.
	 * @param bool   $generate_categories Whether to derive categories from image filenames.
	 * @return int Number of products actually created.
	 */
	protected function generate_test_products( $count, $type, $category_ids, $tag_names, $min_price, $max_price, $generate_images, $generate_categories = false ) {
		$images_dir  = FLEXMIOR_PLUGIN_DIR . 'assets/product-images/';
		$image_files = array();
		if ( is_dir( $images_dir ) ) {
			$files = glob( $images_dir . '*.{jpg,jpeg,png,gif,webp}', GLOB_BRACE );
			if ( $files ) {
				$image_files = $files;
			}
		}

		$tags_array  = ! empty( $tag_names ) ? array_map( 'trim', explode( ',', $tag_names ) ) : array( 'test', 'sample', 'demo', 'generated' );
		$generated   = 0;
		$image_index = 0;

		for ( $i = 0; $i < $count; $i++ ) {
			$current_image_file  = null;
			$product_name        = '';
			$product_description = '';

			if ( ! empty( $image_files ) ) {
				$current_image_file = $image_files[ $image_index % count( $image_files ) ];
				++$image_index;
				$filename             = basename( $current_image_file );
				$filename_without_ext = pathinfo( $filename, PATHINFO_FILENAME );
				$name_parts           = explode( ' ', str_replace( array( 'wpsupporting' ), '', strtolower( $filename_without_ext ) ) );
				$name_parts           = array_filter( array_map( 'trim', $name_parts ) );

				if ( ! empty( $name_parts ) ) {
					$product_name = ucwords( implode( ' ', $name_parts ) );
					if ( $i > 0 && count( $image_files ) <= $count && $image_index > count( $image_files ) ) {
						$product_name .= ' ' . ( (int) floor( ( $image_index - 1 ) / count( $image_files ) ) + 1 );
					}
				} else {
					$product_name = 'Product ' . ( $i + 1 );
				}
				$product_description = $this->generate_product_description( $product_name, $filename_without_ext );
			} else {
				$product_name        = 'Test Product ' . ( $i + 1 );
				$product_description = 'This is a test product generated for development purposes.';
			}

			if ( 'variable' === $type ) {
				$product = new WC_Product_Variable();
			} elseif ( 'grouped' === $type ) {
				$product = new WC_Product_Grouped();
			} else {
				$product = new WC_Product();
			}

			$product->set_name( $product_name );
			$product->set_description( $product_description );
			$product->set_short_description( 'High-quality ' . strtolower( $product_name ) . ' perfect for your needs.' );
			$product->set_regular_price( wp_rand( (int) ( $min_price * 100 ), (int) ( $max_price * 100 ) ) / 100 );
			$product->set_status( 'publish' );
			$product->set_catalog_visibility( 'visible' );
			$product->set_stock_status( 'instock' );
			$product->set_manage_stock( false );

			if ( $generate_images && $current_image_file ) {
				$image_id = $this->upload_image_from_file( $current_image_file );
				if ( $image_id ) {
					$product->set_image_id( $image_id );
				}
			}

			$product_id = $product->save();

			if ( $product_id ) {
				$final_category_ids = $category_ids;
				if ( $generate_categories && ! empty( $current_image_file ) ) {
					$category_name = $this->extract_category_from_filename( basename( $current_image_file ) );
					if ( $category_name ) {
						$category_term = get_term_by( 'name', $category_name, 'product_cat' );
						if ( ! $category_term ) {
							$term = wp_insert_term( $category_name, 'product_cat' );
							if ( ! is_wp_error( $term ) ) {
								$final_category_ids[] = $term['term_id'];
							}
						} else {
							$final_category_ids[] = $category_term->term_id;
						}
					}
				}
				if ( ! empty( $final_category_ids ) ) {
					wp_set_object_terms( $product_id, array_unique( $final_category_ids ), 'product_cat' );
				}
				if ( ! empty( $tags_array ) ) {
					wp_set_object_terms( $product_id, $tags_array, 'product_tag' );
				}
				++$generated;
			}
		}

		return $generated;
	}

	/**
	 * Random marketing-style product description.
	 *
	 * @param string $product_name Product name.
	 * @param string $filename     Original filename (unused, kept for future hooks).
	 * @return string
	 */
	protected function generate_product_description( $product_name, $filename ) {
		unset( $filename );
		$descriptions = array(
			'Discover the perfect ' . strtolower( $product_name ) . ' designed for modern lifestyles. Crafted with attention to detail and quality materials.',
			'Experience premium quality with our ' . strtolower( $product_name ) . '. Perfect combination of style and functionality.',
			'Introducing our latest ' . strtolower( $product_name ) . ' - a perfect blend of innovation and design. Made to exceed your expectations.',
			'Elevate your style with our exceptional ' . strtolower( $product_name ) . '. Premium quality and outstanding performance.',
			'The ' . strtolower( $product_name ) . ' you\'ve been waiting for. Superior craftsmanship meets contemporary design.',
		);
		return $descriptions[ array_rand( $descriptions ) ];
	}

	/**
	 * Derive a product category from an image filename.
	 *
	 * @param string $filename Image filename.
	 * @return string
	 */
	protected function extract_category_from_filename( $filename ) {
		$filename_lower = strtolower( $filename );
		$map            = array(
			'shoe'      => 'Shoes',
			'headphone' => 'Audio',
			'earbud'    => 'Audio',
			'phone'     => 'Electronics',
			'tablet'    => 'Electronics',
			'backpack'  => 'Bags & Luggage',
			'helmet'    => 'Safety',
			'car'       => 'Vehicles',
			'vehicle'   => 'Vehicles',
			'glasses'   => 'Accessories',
			'eyewear'   => 'Accessories',
			'bottle'    => 'Drinkware',
			'container' => 'Drinkware',
			'robot'     => 'Technology',
			'drone'     => 'Technology',
		);
		foreach ( $map as $needle => $category ) {
			if ( false !== strpos( $filename_lower, $needle ) ) {
				return $category;
			}
		}
		return 'General';
	}

	/**
	 * Upload an image from a local file into the media library.
	 *
	 * @param string $file_path Absolute path to image.
	 * @return int|false Attachment ID on success.
	 */
	protected function upload_image_from_file( $file_path ) {
		if ( ! file_exists( $file_path ) ) {
			return false;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$filename = basename( $file_path );
		$tmp      = wp_tempnam( $filename );
		if ( ! copy( $file_path, $tmp ) ) {
			return false;
		}

		$file_array = array(
			'name'     => $filename,
			'tmp_name' => $tmp,
		);

		$id = media_handle_sideload( $file_array, 0 );
		wp_delete_file( $tmp );

		if ( is_wp_error( $id ) ) {
			return false;
		}
		return $id;
	}
}
