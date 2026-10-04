<?php
/**
 * View: size_chart_page_html
 *
 * Rendered inside Flexmior_Settings_Page::size_chart_page_html().
 * The $this-> reference is valid because this file is require()d from within
 * the corresponding method context.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

	// Enqueue WordPress Media Library.
	wp_enqueue_media();

	// Обработваме запазването.
if ( isset( $_POST['flexmior_save_size_chart'] ) ) {
	if ( isset( $_POST['flexmior_size_chart_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_size_chart_nonce'] ) ), 'flexmior_save_size_chart' ) ) {
		$chart_title   = isset( $_POST['flexmior_size_chart_title'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_size_chart_title'] ) ) : '';
		$chart_content = isset( $_POST['flexmior_size_chart_content'] ) ? wp_kses_post( wp_unslash( $_POST['flexmior_size_chart_content'] ) ) : '';
		$chart_image   = isset( $_POST['flexmior_size_chart_image'] ) ? absint( $_POST['flexmior_size_chart_image'] ) : 0;
		$display_type  = isset( $_POST['flexmior_size_chart_display_type'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_size_chart_display_type'] ) ) : 'tab';
		$chart_id      = isset( $_POST['flexmior_size_chart_id'] ) ? absint( $_POST['flexmior_size_chart_id'] ) : 0;

		// Assignment type: 'all', 'category', or 'product'.
		$assignment_type_save = isset( $_POST['flexmior_size_chart_assignment_type'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_size_chart_assignment_type'] ) ) : 'all';
		if ( ! in_array( $assignment_type_save, array( 'all', 'category', 'product' ), true ) ) {
			$assignment_type_save = 'all';
		}

		// Category IDs — only read when assignment type is 'category'.
		$category_ids_json = null;
		if ( 'category' === $assignment_type_save ) {
			$category_ids = array();
			if ( isset( $_POST['flexmior_size_chart_categories'] ) && is_array( $_POST['flexmior_size_chart_categories'] ) ) {
				$category_ids = array_map( 'absint', wp_unslash( $_POST['flexmior_size_chart_categories'] ) );
				$category_ids = array_filter( $category_ids );
			}
			$category_ids_json = ! empty( $category_ids ) ? wp_json_encode( $category_ids ) : null;
		}

		// Product IDs — only read when assignment type is 'product'.
		$product_ids_json = null;
		if ( 'product' === $assignment_type_save ) {
			$product_ids = array();
			if ( isset( $_POST['flexmior_size_chart_products'] ) ) {
				if ( is_array( $_POST['flexmior_size_chart_products'] ) ) {
					$product_ids = array_map( 'absint', wp_unslash( $_POST['flexmior_size_chart_products'] ) );
				} else {
					// Comma-separated string.
					$product_ids_str = sanitize_text_field( wp_unslash( $_POST['flexmior_size_chart_products'] ) );
					if ( ! empty( $product_ids_str ) ) {
						$product_ids = array_map( 'absint', explode( ',', $product_ids_str ) );
					}
				}
				$product_ids = array_filter( $product_ids );
			}
			$product_ids_json = ! empty( $product_ids ) ? wp_json_encode( $product_ids ) : null;
		}

		global $wpdb;
		$table_name = $wpdb->prefix . 'flexmior_size_charts';

		if ( $chart_id > 0 ) {
			// Обновяване.
			$wpdb->update(
				$table_name,
				array(
					'title'        => $chart_title,
					'content'      => $chart_content,
					'image_id'     => $chart_image,
					'display_type' => $display_type,
					'category_ids' => $category_ids_json,
					'product_ids'  => $product_ids_json,
					'updated_at'   => current_time( 'mysql' ),
				),
				array( 'id' => $chart_id ),
				array( '%s', '%s', '%d', '%s', '%s', '%s', '%s' ),
				array( '%d' )
			);
			$message = __( 'Size chart updated successfully!', 'flexible-minimum-order' );
		} else {
			// Създаване.
			$wpdb->insert(
				$table_name,
				array(
					'title'        => $chart_title,
					'content'      => $chart_content,
					'image_id'     => $chart_image,
					'display_type' => $display_type,
					'category_ids' => $category_ids_json,
					'product_ids'  => $product_ids_json,
					'created_at'   => current_time( 'mysql' ),
					'updated_at'   => current_time( 'mysql' ),
				),
				array( '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s' )
			);
			$message = __( 'Size chart created successfully!', 'flexible-minimum-order' );
		}

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
	}
}

	// Обработваме изтриването.
if ( isset( $_GET['delete_chart'] ) && isset( $_GET['_wpnonce'] ) ) {
	if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'delete_size_chart_' . absint( $_GET['delete_chart'] ) ) ) {
		global $wpdb;
		$table_name = $wpdb->prefix . 'flexmior_size_charts';
		$wpdb->delete( $table_name, array( 'id' => absint( $_GET['delete_chart'] ) ), array( '%d' ) );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Size chart deleted successfully!', 'flexible-minimum-order' ) . '</p></div>';
	}
}

	// Fetch all size charts.
	global $wpdb;
	$table_name = $wpdb->prefix . 'flexmior_size_charts';
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$charts = $wpdb->get_results( "SELECT * FROM `{$table_name}` ORDER BY created_at DESC" );

	// Load the chart currently being edited (if any). Admin-only screen, capability checked above.
	$current_chart = null;
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Admin-only GET; capability check performed at screen entry.
	$chart_id = isset( $_GET['edit_chart'] ) ? absint( wp_unslash( $_GET['edit_chart'] ) ) : 0;
if ( $chart_id > 0 ) {
	$current_chart = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `{$table_name}` WHERE id = %d", $chart_id ) );
}
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	$chart_title   = $current_chart ? $current_chart->title : '';
	$chart_content = $current_chart ? $current_chart->content : '';
	$chart_image   = $current_chart ? $current_chart->image_id : 0;
	$display_type  = $current_chart ? $current_chart->display_type : 'tab';

	/**
	 * Parse a saved size-chart HTML table into structured arrays.
	 *
	 * Handles both the exact shape we produce (thead > tr > th, tbody > tr > td)
	 * and older variants without an explicit thead/tbody.
	 *
	 * @param string $html Saved chart content.
	 * @return array{headers: string[], rows: array<int, string[]>}
	 */
	$flexmior_parse_size_chart = function ( $html ) {
		$result = array(
			'headers' => array(),
			'rows'    => array(),
		);
		if ( empty( $html ) || false === stripos( $html, '<table' ) ) {
			return $result;
		}
		$dom                     = new DOMDocument();
		$dom->preserveWhiteSpace = false;
		$prev                    = libxml_use_internal_errors( true );
		// DOMDocument expects an XML/HTML document root; wrap so loadHTML is happy.
		$dom->loadHTML( '<?xml encoding="utf-8"?><div>' . $html . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );

		$tables = $dom->getElementsByTagName( 'table' );
		if ( 0 === $tables->length ) {
			return $result;
		}
		$table = $tables->item( 0 );

		$get_cell_text = function ( $cell ) {
			$text = trim( $cell->textContent );
			return ( '' === $text || '&nbsp;' === $text || "\xc2\xa0" === $text ) ? '' : $text;
		};

		// Headers: prefer thead > tr > th; fall back to the first row's <th> cells.
		$header_row  = null;
		$theads      = $table->getElementsByTagName( 'thead' );
		if ( $theads->length > 0 ) {
			$header_trs = $theads->item( 0 )->getElementsByTagName( 'tr' );
			if ( $header_trs->length > 0 ) {
				$header_row = $header_trs->item( 0 );
			}
		}
		if ( ! $header_row ) {
			$all_trs = $table->getElementsByTagName( 'tr' );
			if ( $all_trs->length > 0 ) {
				$first    = $all_trs->item( 0 );
				$ths_only = true;
				foreach ( $first->childNodes as $child ) {
					if ( XML_ELEMENT_NODE === $child->nodeType && 'th' !== strtolower( $child->nodeName ) ) {
						$ths_only = false;
						break;
					}
				}
				if ( $ths_only ) {
					$header_row = $first;
				}
			}
		}
		if ( $header_row ) {
			foreach ( $header_row->childNodes as $cell ) {
				if ( XML_ELEMENT_NODE === $cell->nodeType && in_array( strtolower( $cell->nodeName ), array( 'th', 'td' ), true ) ) {
					$result['headers'][] = $get_cell_text( $cell );
				}
			}
		}

		// Body rows: prefer tbody > tr, fall back to all trs skipping the header row.
		$body_trs = null;
		$tbodies  = $table->getElementsByTagName( 'tbody' );
		if ( $tbodies->length > 0 ) {
			$body_trs = $tbodies->item( 0 )->getElementsByTagName( 'tr' );
		}
		if ( $body_trs && $body_trs->length > 0 ) {
			foreach ( $body_trs as $tr ) {
				$row = array();
				foreach ( $tr->childNodes as $cell ) {
					if ( XML_ELEMENT_NODE === $cell->nodeType && 'td' === strtolower( $cell->nodeName ) ) {
						$row[] = $get_cell_text( $cell );
					}
				}
				if ( ! empty( $row ) ) {
					$result['rows'][] = $row;
				}
			}
		} else {
			$all_trs = $table->getElementsByTagName( 'tr' );
			foreach ( $all_trs as $tr ) {
				if ( $tr === $header_row ) {
					continue;
				}
				$row = array();
				foreach ( $tr->childNodes as $cell ) {
					if ( XML_ELEMENT_NODE === $cell->nodeType && 'td' === strtolower( $cell->nodeName ) ) {
						$row[] = $get_cell_text( $cell );
					}
				}
				if ( ! empty( $row ) ) {
					$result['rows'][] = $row;
				}
			}
		}

		return $result;
	};

	$flexmior_chart_initial = $flexmior_parse_size_chart( $chart_content );
	// Default structure when editing a brand-new chart.
	if ( empty( $flexmior_chart_initial['headers'] ) ) {
		$flexmior_chart_initial['headers'] = array(
			__( 'Size', 'flexible-minimum-order' ),
			__( 'EU', 'flexible-minimum-order' ),
			__( 'US', 'flexible-minimum-order' ),
			__( 'UK', 'flexible-minimum-order' ),
		);
		$flexmior_chart_initial['rows']    = array(
			array( '', '', '', '' ),
			array( '', '', '', '' ),
			array( '', '', '', '' ),
		);
	}

	// Parse category and product IDs.
	$chart_category_ids = array();
if ( $current_chart && ! empty( $current_chart->category_ids ) ) {
	$decoded = json_decode( $current_chart->category_ids, true );
	if ( is_array( $decoded ) ) {
		$chart_category_ids = $decoded;
	}
}

	$chart_product_ids = array();
if ( $current_chart && ! empty( $current_chart->product_ids ) ) {
	$decoded = json_decode( $current_chart->product_ids, true );
	if ( is_array( $decoded ) ) {
		$chart_product_ids = $decoded;
	}
}

	// Determine the current assignment type from saved data.
	$assignment_type = 'all';
	if ( ! empty( $chart_product_ids ) ) {
		$assignment_type = 'product';
	} elseif ( ! empty( $chart_category_ids ) ) {
		$assignment_type = 'category';
	}

	// Get all product categories for the select.
	$all_categories = get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => false,
		)
	);

	// Get all products for the select (limited to 100 for performance)
	$all_products = array();
	if ( class_exists( 'WooCommerce' ) ) {
		$products = wc_get_products(
			array(
				'limit'   => 100,
				'status'  => 'publish',
				'orderby' => 'title',
				'order'   => 'ASC',
			)
		);
		foreach ( $products as $product ) {
			$all_products[] = array(
				'id'   => $product->get_id(),
				'name' => $product->get_name(),
			);
		}
	}
	?>
	<div class="wrap fmo-admin">
		<div class="fmo-header">
			<h1 class="fmo-title"><?php esc_html_e( 'Size Chart Manager', 'flexible-minimum-order' ); ?> <span class="fmo-status-badge beta"><?php esc_html_e( 'Beta', 'flexible-minimum-order' ); ?></span></h1>
			<p class="fmo-subtitle"><?php esc_html_e( 'Create and manage size guide tables for your products.', 'flexible-minimum-order' ); ?></p>
		</div>
		
		<div class="fmo-settings-container" style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
			<!-- Create/Edit Form -->
			<div class="fmo-card">
				<h2 class="fmo-card-title"><?php echo $current_chart ? esc_html__( 'Edit Size Chart', 'flexible-minimum-order' ) : esc_html__( 'Create New Size Chart', 'flexible-minimum-order' ); ?></h2>
				
				<form method="post" action="" id="flexmior-size-chart-form">
					<?php wp_nonce_field( 'flexmior_save_size_chart', 'flexmior_size_chart_nonce' ); ?>
					<?php if ( $chart_id > 0 ) : ?>
						<input type="hidden" name="flexmior_size_chart_id" value="<?php echo esc_attr( $chart_id ); ?>">
					<?php endif; ?>

					<!-- Action buttons — top -->
					<div style="display: flex; align-items: center; gap: 12px; margin-bottom: 24px; padding-bottom: 20px; border-bottom: 1px solid #e5e7eb;">
						<button type="submit" name="flexmior_save_size_chart" class="fmo-btn fmo-btn-primary" style="padding: 10px 28px; font-size: 15px;">
							<?php echo $current_chart ? esc_html__( 'Update Chart', 'flexible-minimum-order' ) : esc_html__( 'Create Chart', 'flexible-minimum-order' ); ?>
						</button>
						<?php if ( $current_chart ) : ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=flexible-minimum-order-size-chart' ) ); ?>" class="fmo-btn fmo-btn-secondary" style="padding: 10px 28px; font-size: 15px; text-decoration: none;">
								<?php esc_html_e( 'Cancel', 'flexible-minimum-order' ); ?>
							</a>
						<?php endif; ?>
					</div>

					<div style="margin-bottom: 20px;">
						<label for="flexmior_size_chart_title" style="display: block; margin-bottom: 8px; font-weight: 500;">
							<?php esc_html_e( 'Chart Title', 'flexible-minimum-order' ); ?>
						</label>
						<input type="text" name="flexmior_size_chart_title" id="flexmior_size_chart_title" value="<?php echo esc_attr( $chart_title ); ?>" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;" required>
					</div>
					
					<div style="margin-bottom: 20px;">
						<label style="display: block; margin-bottom: 8px; font-weight: 500;">
							<?php esc_html_e( 'Size Chart Table', 'flexible-minimum-order' ); ?>
						</label>
						<p style="font-size: 13px; color: #646970; margin-bottom: 15px;">
							<?php esc_html_e( 'Build your size chart table easily. Add rows and columns, then fill in the data.', 'flexible-minimum-order' ); ?>
						</p>
						
						<!-- Table Builder -->
						<div id="flexmior-size-chart-builder" style="border: 1px solid #ddd; border-radius: 6px; padding: 15px; background: #f9fafb;">
							<div style="display: flex; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
								<button type="button" id="flexmior-add-row" class="button" style="background: #2271b1; color: #fff; border: none;">
									<?php esc_html_e( '+ Add Row', 'flexible-minimum-order' ); ?>
								</button>
								<button type="button" id="flexmior-add-column" class="button" style="background: #2271b1; color: #fff; border: none;">
									<?php esc_html_e( '+ Add Column', 'flexible-minimum-order' ); ?>
								</button>
								<button type="button" id="flexmior-remove-row" class="button">
									<?php esc_html_e( 'Remove Row', 'flexible-minimum-order' ); ?>
								</button>
								<button type="button" id="flexmior-remove-column" class="button">
									<?php esc_html_e( 'Remove Column', 'flexible-minimum-order' ); ?>
								</button>
							</div>
							
							<!--
								Empty container — JS renders the editable table from flexmiorSizeChartInitial.
								Data-driven: server parses the saved HTML into { headers, rows } and passes it as JSON.
								No DOM parsing, no retries, no race conditions.
							-->
							<div id="flexmior-size-chart-table-container" style="overflow-x: auto; border: 1px solid #ddd; background: #fff; border-radius: 4px;"></div>

							<input type="hidden" name="flexmior_size_chart_content" id="flexmior_size_chart_content" value="" />
							<script type="text/javascript">
								// Initial data for the Size Chart editor. JS builds the table from this.
								window.flexmiorSizeChartInitial = <?php echo wp_json_encode( $flexmior_chart_initial ); ?>;
							</script>
						</div>
					</div>
					
					<div style="margin-bottom: 20px; padding: 20px; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px;">
						<label style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 16px; color: #111827;">
							<?php esc_html_e( 'Display Settings', 'flexible-minimum-order' ); ?>
						</label>
						<p style="font-size: 13px; color: #6b7280; margin-bottom: 20px; line-height: 1.6;">
							<?php esc_html_e( 'Choose where this size chart should be displayed.', 'flexible-minimum-order' ); ?>
						</p>

						<!-- Segmented assignment-type toggle -->
						<div style="margin-bottom: 20px;">
							<label style="display: block; margin-bottom: 10px; font-weight: 600; font-size: 14px; color: #374151;">
								<?php esc_html_e( 'Show on', 'flexible-minimum-order' ); ?>
							</label>
							<div style="display: flex; border: 1px solid #d1d5db; border-radius: 6px; overflow: hidden; max-width: 480px;">
								<?php
								$segments = array(
									'all'      => __( 'All Products', 'flexible-minimum-order' ),
									'category' => __( 'By Category', 'flexible-minimum-order' ),
									'product'  => __( 'Specific Products', 'flexible-minimum-order' ),
								);
								$last_key  = array_key_last( $segments );
								foreach ( $segments as $seg_value => $seg_label ) :
									$is_active  = ( $assignment_type === $seg_value );
									$border_r   = ( $seg_value !== $last_key ) ? ' border-right: 1px solid #d1d5db;' : '';
									?>
									<label id="fmo-sc-type-label-<?php echo esc_attr( $seg_value ); ?>"
										style="flex: 1; text-align: center; padding: 10px 8px; cursor: pointer; font-size: 13px; font-weight: 500; transition: background 0.15s, color 0.15s;<?php echo esc_attr( $border_r ); ?> background: <?php echo $is_active ? '#2271b1' : '#fff'; ?>; color: <?php echo $is_active ? '#fff' : '#374151'; ?>;">
										<input type="radio" name="flexmior_size_chart_assignment_type"
											value="<?php echo esc_attr( $seg_value ); ?>"
											id="fmo-sc-type-<?php echo esc_attr( $seg_value ); ?>"
											style="position: absolute; opacity: 0; width: 0; height: 0;"
											<?php checked( $assignment_type, $seg_value ); ?>>
										<?php echo esc_html( $seg_label ); ?>
									</label>
								<?php endforeach; ?>
							</div>
						</div>

						<!-- Category panel — visible only when "By Category" is selected -->
						<div id="fmo-sc-category-section" style="margin-bottom: 0; <?php echo 'category' !== $assignment_type ? 'display:none;' : ''; ?>">
							<label for="flexmior_size_chart_categories" style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px; color: #374151;">
								<?php esc_html_e( 'Product Categories', 'flexible-minimum-order' ); ?>
							</label>
							<select name="flexmior_size_chart_categories[]" id="flexmior_size_chart_categories" multiple class="flexmior-multiselect" size="6" style="width: 100%; padding: 8px 12px; border: 2px solid #d1d5db; border-radius: 6px; background: #ffffff; font-size: 14px; color: #111827;">
								<?php foreach ( $all_categories as $category ) : ?>
									<option value="<?php echo esc_attr( $category->term_id ); ?>" <?php selected( in_array( $category->term_id, $chart_category_ids, true ) ); ?>>
										<?php echo esc_html( $category->name ); ?> (<?php echo esc_html( $category->count ); ?>)
									</option>
								<?php endforeach; ?>
							</select>
							<p style="font-size: 12px; color: #6b7280; margin-top: 8px;">
								<?php esc_html_e( 'Hold Ctrl/Cmd to select multiple categories. All products in the selected categories will show this size chart.', 'flexible-minimum-order' ); ?>
							</p>
						</div>

						<!-- Product panel — visible only when "Specific Products" is selected -->
						<div id="fmo-sc-product-section" style="margin-bottom: 0; <?php echo 'product' !== $assignment_type ? 'display:none;' : ''; ?>">
							<label for="flexmior_size_chart_products" style="display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px; color: #374151;">
								<?php esc_html_e( 'Specific Products', 'flexible-minimum-order' ); ?>
							</label>
							<select name="flexmior_size_chart_products[]" id="flexmior_size_chart_products" multiple class="flexmior-multiselect" size="6" style="width: 100%; padding: 8px 12px; border: 2px solid #d1d5db; border-radius: 6px; background: #ffffff; font-size: 14px; color: #111827;">
								<?php foreach ( $all_products as $product ) : ?>
									<option value="<?php echo esc_attr( $product['id'] ); ?>" <?php selected( in_array( $product['id'], $chart_product_ids, true ) ); ?>>
										<?php echo esc_html( $product['name'] ); ?> (ID: <?php echo esc_html( $product['id'] ); ?>)
									</option>
								<?php endforeach; ?>
							</select>
							<p style="font-size: 12px; color: #6b7280; margin-top: 8px;">
								<?php esc_html_e( 'Hold Ctrl/Cmd to select multiple products.', 'flexible-minimum-order' ); ?>
							</p>
						</div>
					</div>
					
					<div style="margin-bottom: 20px;">
						<label for="flexmior_size_chart_image" style="display: block; margin-bottom: 8px; font-weight: 500;">
							<?php esc_html_e( 'Size Chart Image (Optional)', 'flexible-minimum-order' ); ?>
						</label>
						<p style="font-size: 13px; color: #646970; margin-bottom: 15px;">
							<?php esc_html_e( 'Upload an image showing size measurements. This will be displayed above or alongside the size chart table.', 'flexible-minimum-order' ); ?>
						</p>
						
						<div id="flexmior_size_chart_image_upload_area" style="border: 2px dashed #ddd; border-radius: 8px; padding: 30px; text-align: center; background: #fafafa; transition: all 0.3s;">
							<input type="hidden" name="flexmior_size_chart_image" id="flexmior_size_chart_image" value="<?php echo esc_attr( $chart_image ); ?>">
							
							<div id="flexmior_size_chart_image_preview" style="margin-bottom: 15px;">
								<?php if ( $chart_image ) : ?>
									<div style="position: relative; display: inline-block;">
										<?php echo wp_get_attachment_image( $chart_image, 'medium', false, array( 'style' => 'max-width: 300px; height: auto; border-radius: 6px;' ) ); ?>
										<button type="button" class="button" id="flexmior_remove_size_chart_image" style="position: absolute; top: -10px; right: -10px; background: #dc3232; color: #fff; border: none; border-radius: 50%; width: 30px; height: 30px; cursor: pointer; font-size: 18px; line-height: 1;">×</button>
									</div>
								<?php else : ?>
									<div style="color: #646970;">
										<svg style="width: 64px; height: 64px; margin: 0 auto 15px; opacity: 0.5;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
											<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
										</svg>
										<p style="margin: 0; font-size: 14px; color: #646970;">
											<?php esc_html_e( 'Click the button below to upload size chart image', 'flexible-minimum-order' ); ?><br>
											<span style="font-size: 12px;"><?php esc_html_e( 'or drag and drop', 'flexible-minimum-order' ); ?></span>
										</p>
									</div>
								<?php endif; ?>
							</div>
							
							<button type="button" class="button button-primary" id="flexmior_upload_size_chart_image" style="<?php echo $chart_image ? 'display:none;' : ''; ?>">
								<?php esc_html_e( 'Select Image', 'flexible-minimum-order' ); ?>
							</button>
						</div>
					</div>
					
					<div style="margin-bottom: 20px;">
						<label for="flexmior_size_chart_display_type" style="display: block; margin-bottom: 8px; font-weight: 500;">
							<?php esc_html_e( 'Display Type', 'flexible-minimum-order' ); ?>
						</label>
						<select name="flexmior_size_chart_display_type" id="flexmior_size_chart_display_type" style="width: 100%; padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px;">
							<option value="tab" <?php selected( $display_type, 'tab' ); ?>><?php esc_html_e( 'Product Tab', 'flexible-minimum-order' ); ?></option>
							<option value="shortcode" <?php selected( $display_type, 'shortcode' ); ?>><?php esc_html_e( 'Shortcode', 'flexible-minimum-order' ); ?></option>
							<option value="popup" <?php selected( $display_type, 'popup' ); ?>><?php esc_html_e( 'Popup', 'flexible-minimum-order' ); ?></option>
						</select>
						<p style="font-size: 13px; color: #646970; margin-top: 5px;">
							<?php esc_html_e( 'Product Tab: Shows in product tabs | Shortcode: Use [flexmior_size_chart id="X"] | Popup: Shows as popup on product page', 'flexible-minimum-order' ); ?>
						</p>
					</div>
					
				</form>
			</div>
			
			<!-- Charts List -->
			<div class="fmo-card">
				<h2 class="fmo-card-title"><?php esc_html_e( 'Size Charts', 'flexible-minimum-order' ); ?></h2>
				
				<?php if ( empty( $charts ) ) : ?>
					<p style="color: #646970;"><?php esc_html_e( 'No size charts created yet.', 'flexible-minimum-order' ); ?></p>
				<?php else : ?>
					<div style="display: flex; flex-direction: column; gap: 15px;">
						<?php foreach ( $charts as $chart ) : ?>
							<div style="padding: 15px; border: 1px solid #e5e7eb; border-radius: 6px; background: #fff;">
								<div style="display: flex; justify-content: space-between; align-items: start;">
									<div style="flex: 1;">
										<h3 style="margin: 0 0 5px 0; font-size: 16px;"><?php echo esc_html( $chart->title ); ?></h3>
										<p style="margin: 0; font-size: 13px; color: #646970;">
											<?php
											$display_types = array(
												'tab'   => __( 'Product Tab', 'flexible-minimum-order' ),
												'shortcode' => __( 'Shortcode', 'flexible-minimum-order' ),
												'popup' => __( 'Popup', 'flexible-minimum-order' ),
											);
											echo esc_html( $display_types[ $chart->display_type ] ?? $chart->display_type );
											?>
										</p>
										<?php if ( $chart->display_type === 'shortcode' ) : ?>
											<p style="margin: 5px 0 0 0; font-size: 12px; color: #2271b1; font-family: monospace;">
												[flexmior_size_chart id="<?php echo esc_attr( $chart->id ); ?>"]
											</p>
										<?php endif; ?>
									</div>
									<div style="display: flex; gap: 5px;">
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=flexible-minimum-order-size-chart&edit_chart=' . $chart->id ) ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'flexible-minimum-order' ); ?></a>
										<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=flexible-minimum-order-size-chart&delete_chart=' . $chart->id ), 'delete_size_chart_' . $chart->id ) ); ?>" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to delete this size chart?', 'flexible-minimum-order' ); ?>');"><?php esc_html_e( 'Delete', 'flexible-minimum-order' ); ?></a>
									</div>
								</div>
							</div>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</div>
	
	<!-- Size Chart admin logic is handled in assets/admin.js (stable, no inline JS). -->
	
	<style>
	#flexmior-size-chart-table-container {
		max-height: 500px;
		overflow-y: auto;
	}
	#flexmior-table-body tr.selected {
		background: #e3f2fd !important;
	}
	#flexmior-header-row th.selected {
		background: #e3f2fd !important;
	}
	#flexmior_size_chart_image_upload_area:hover {
		border-color: #2271b1;
		background: #f0f9ff;
	}
	.flexmior-cell-input:focus {
		outline: none;
		border-color: #2271b1 !important;
		box-shadow: 0 0 0 2px rgba(34, 113, 177, 0.1);
	}
	</style>
	<?php
