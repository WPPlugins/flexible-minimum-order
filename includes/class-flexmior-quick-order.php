<?php
/**
 * Quick Order — Frontend renderer, DB schema, email notifications.
 *
 * The Quick Order feature lets customers submit a short order form right under
 * the Add-to-Cart button (or via shortcode / modal). Submissions are stored in
 * a dedicated table and can later be converted into real WooCommerce orders.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.WP.I18n.TextDomainMismatch

/**
 * Quick Order feature class.
 */
class Flexmior_Quick_Order {

	const DB_VERSION_OPTION = 'flexmior_quick_order_db_version';
	const DB_VERSION        = '1.0.0';
	const TABLE             = 'flexmior_quick_orders';

	const OPT_FIELDS        = 'flexmior_quick_order_fields';
	const OPT_AUTO_RENDER   = 'flexmior_quick_order_auto_render';
	const OPT_DISPLAY_MODE  = 'flexmior_quick_order_display_mode'; // inline | modal
	const OPT_BUTTON_TEXT   = 'flexmior_quick_order_button_text';
	const OPT_TRIGGER_TEXT  = 'flexmior_quick_order_trigger_text';
	const OPT_FORM_TITLE    = 'flexmior_quick_order_form_title';
	const OPT_SUCCESS_TEXT  = 'flexmior_quick_order_success_text';
	const OPT_EMAIL_ADMIN   = 'flexmior_quick_order_email_admin';
	const OPT_EMAIL_TO      = 'flexmior_quick_order_email_to';
	const OPT_EMAIL_CUSTOMER= 'flexmior_quick_order_email_customer';
	const OPT_RATE_LIMIT    = 'flexmior_quick_order_rate_limit'; // per minute per IP

	// Button styling options.
	const OPT_BTN_BG        = 'flexmior_quick_order_btn_bg';
	const OPT_BTN_BG_HOVER  = 'flexmior_quick_order_btn_bg_hover';
	const OPT_BTN_COLOR     = 'flexmior_quick_order_btn_color';
	const OPT_BTN_FONT_SIZE = 'flexmior_quick_order_btn_font_size';
	const OPT_BTN_FONT      = 'flexmior_quick_order_btn_font';
	const OPT_BTN_PADDING   = 'flexmior_quick_order_btn_padding';
	const OPT_BTN_RADIUS    = 'flexmior_quick_order_btn_radius';
	const OPT_BTN_WEIGHT    = 'flexmior_quick_order_btn_weight';

	// Inline collapsed mode: start as a small button, expand on click.
	const OPT_COLLAPSIBLE     = 'flexmior_quick_order_collapsible';
	const OPT_COLLAPSED_TEXT  = 'flexmior_quick_order_collapsed_text';

	/**
	 * Returns the prefixed table name.
	 */
	public static function table_name() {
		global $wpdb;
		return $wpdb->prefix . self::TABLE;
	}

	/**
	 * Create / upgrade the DB table.
	 *
	 * Called from the plugin activation hook and lazily on init when the stored
	 * version differs from self::DB_VERSION.
	 */
	public static function maybe_install_table() {
		$stored = get_option( self::DB_VERSION_OPTION, '' );
		if ( $stored === self::DB_VERSION ) {
			return;
		}

		global $wpdb;
		$table           = self::table_name();
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table (
			id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			product_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			variation_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			qty INT(11) UNSIGNED NOT NULL DEFAULT 1,
			fields LONGTEXT NULL,
			status VARCHAR(20) NOT NULL DEFAULT 'new',
			wc_order_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			customer_name VARCHAR(191) NULL,
			customer_phone VARCHAR(64) NULL,
			customer_email VARCHAR(191) NULL,
			ip VARCHAR(45) NULL,
			user_agent VARCHAR(255) NULL,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id),
			KEY idx_product (product_id),
			KEY idx_status (status),
			KEY idx_created (created_at)
		) $charset_collate;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( self::DB_VERSION_OPTION, self::DB_VERSION );
	}

	/**
	 * Default field definitions used when no custom config is saved yet.
	 *
	 * Each field: key, label, type (text|textarea|email|tel|number|select|checkbox|radio),
	 *             required (bool), placeholder, options (array for select/radio).
	 */
	public static function default_fields() {
		return array(
			array(
				'key'         => 'name',
				'label'       => __( 'Name', 'flexible-minimum-order' ),
				'type'        => 'text',
				'required'    => 1,
				'placeholder' => '',
				'options'     => array(),
			),
			array(
				'key'         => 'phone',
				'label'       => __( 'Phone', 'flexible-minimum-order' ),
				'type'        => 'tel',
				'required'    => 1,
				'placeholder' => '',
				'options'     => array(),
			),
			array(
				'key'         => 'email',
				'label'       => __( 'Email', 'flexible-minimum-order' ),
				'type'        => 'email',
				'required'    => 0,
				'placeholder' => '',
				'options'     => array(),
			),
			array(
				'key'         => 'qty',
				'label'       => __( 'Quantity', 'flexible-minimum-order' ),
				'type'        => 'number',
				'required'    => 1,
				'placeholder' => '1',
				'options'     => array(),
			),
			array(
				'key'         => 'note',
				'label'       => __( 'Note', 'flexible-minimum-order' ),
				'type'        => 'textarea',
				'required'    => 0,
				'placeholder' => '',
				'options'     => array(),
			),
		);
	}

	/**
	 * Reads a text option, falling back to the default when the stored value is
	 * empty/whitespace. get_option() only applies its default when the option is
	 * missing entirely — an admin saving an empty field would otherwise leave
	 * buttons and titles blank.
	 *
	 * @param string $option        Option name.
	 * @param string $default_value Fallback text.
	 * @return string
	 */
	public static function get_text_option( $option, $default_value ) {
		$value = get_option( $option, $default_value );
		return ( is_string( $value ) && '' !== trim( $value ) ) ? $value : $default_value;
	}

	/**
	 * Returns the currently configured fields list (or defaults).
	 */
	public static function get_fields() {
		$fields = get_option( self::OPT_FIELDS, null );
		if ( ! is_array( $fields ) || empty( $fields ) ) {
			return self::default_fields();
		}
		return $fields;
	}

	/**
	 * Register front-end hooks (auto-render under Add to Cart, shortcode, AJAX nonce, etc.).
	 */
	public function register() {
		// DB schema check on init (idempotent).
		add_action( 'init', array( __CLASS__, 'maybe_install_table' ) );

		// Shortcode is always registered when feature is enabled.
		add_shortcode( 'flexmior_quick_order', array( $this, 'shortcode' ) );

		// Auto-render under Add to Cart.
		$mode = get_option( self::OPT_DISPLAY_MODE, 'inline' );
		if ( get_option( self::OPT_AUTO_RENDER, 1 ) ) {
			if ( $mode === 'modal' ) {
				// Render only the trigger button under add-to-cart; modal lives in footer.
				add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'render_modal_trigger' ), 20 );
				add_action( 'wp_footer', array( $this, 'render_modal_container' ) );
			} else {
				add_action( 'woocommerce_after_add_to_cart_form', array( $this, 'render_inline_for_current_product' ), 20 );
			}
		}

		// Frontend assets.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend' ) );
	}

	/**
	 * Enqueue front-end CSS/JS only on product pages (or where shortcode appears).
	 */
	public function enqueue_frontend() {
		if ( ! function_exists( 'is_product' ) ) {
			return;
		}
		// The form is auto-attached to product pages; anywhere else it only exists if
		// the shortcode is in the content. Loading on every singular post and page put
		// the CSS, JS and a fresh nonce on blog posts that have no form at all.
		$needed = is_product();

		if ( ! $needed && is_singular() ) {
			$content = (string) get_post_field( 'post_content', get_queried_object_id() );
			$needed  = has_shortcode( $content, 'flexmior_quick_order' );
		}

		/**
		 * Filter whether the Quick Order assets should load on the current request.
		 * Useful when the form is rendered from a template rather than the shortcode.
		 *
		 * @param bool $needed Whether to enqueue.
		 */
		if ( ! apply_filters( 'flexmior_quick_order_enqueue_assets', $needed ) ) {
			return;
		}

		wp_enqueue_style(
			'flexmior-quick-order',
			FLEXMIOR_PLUGIN_URL . 'assets/quick-order-frontend.css',
			array(),
			FLEXMIOR_VERSION
		);

		wp_enqueue_script(
			'flexmior-quick-order',
			FLEXMIOR_PLUGIN_URL . 'assets/quick-order-frontend.js',
			array( 'jquery' ),
			FLEXMIOR_VERSION,
			true
		);

		// Inject button styling overrides (custom colors/font/size) from admin settings.
		$inline_css = self::build_button_inline_css();
		if ( $inline_css ) {
			wp_add_inline_style( 'flexmior-quick-order', $inline_css );
		}

		wp_localize_script(
			'flexmior-quick-order',
			'flexmiorQuickOrder',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'flexmior-quick-order' ),
				'strings' => array(
					'submitting' => __( 'Submitting...', 'flexible-minimum-order' ),
					'success'    => self::get_text_option( self::OPT_SUCCESS_TEXT, __( 'Thank you! We will contact you shortly.', 'flexible-minimum-order' ) ),
					'error'      => __( 'Submission failed. Please try again.', 'flexible-minimum-order' ),
					'required'   => __( 'Please fill in all required fields.', 'flexible-minimum-order' ),
				),
			)
		);
	}

	/**
	 * Shortcode entry point.
	 */
	public function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'product_id' => 0,
				'mode'       => '', // inline | modal — overrides global default for this instance.
			),
			$atts,
			'flexmior_quick_order'
		);

		$product_id = (int) $atts['product_id'];
		if ( ! $product_id ) {
			// Fallback to current product page.
			global $product;
			if ( $product instanceof WC_Product ) {
				$product_id = $product->get_id();
			} elseif ( is_singular( 'product' ) ) {
				$product_id = (int) get_the_ID();
			}
		}

		if ( ! $product_id ) {
			return '<p class="flexmior-quick-order-error">' . esc_html__( 'Quick order: product ID is required.', 'flexible-minimum-order' ) . '</p>';
		}

		$mode = $atts['mode'] ? $atts['mode'] : get_option( self::OPT_DISPLAY_MODE, 'inline' );

		if ( $mode === 'modal' ) {
			ob_start();
			$this->render_modal_trigger( $product_id );
			// Hidden clone source: outside product pages the modal container has no
			// pre-rendered form, so the JS clones this one when the trigger is clicked.
			// The hidden style lives on this wrapper — the clone itself stays visible.
			echo '<div class="flexmior-qo-clone-src" style="display:none;" aria-hidden="true">';
			echo $this->render_form_html( $product_id, false ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
			echo '</div>';
			// One container per page is enough — duplicate IDs are fine for our markup.
			if ( ! did_action( 'flexmior_qo_modal_rendered' ) ) {
				$this->render_modal_container();
				do_action( 'flexmior_qo_modal_rendered' );
			}
			return ob_get_clean();
		}

		return $this->render_form_html( $product_id );
	}

	/**
	 * Auto-render hook for inline mode on single product pages.
	 */
	public function render_inline_for_current_product() {
		global $product;
		if ( ! ( $product instanceof WC_Product ) ) {
			return;
		}
		// Inline div sits below add-to-cart button via the woocommerce_after_add_to_cart_form hook.
		echo $this->render_form_html( $product->get_id() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
	}

	/**
	 * Render modal trigger button.
	 *
	 * @param int|null $product_id Optional product id (used when called from shortcode).
	 */
	public function render_modal_trigger( $product_id = null ) {
		if ( ! $product_id ) {
			global $product;
			if ( ! ( $product instanceof WC_Product ) ) {
				return;
			}
			$product_id = $product->get_id();
		}
		$label = self::get_text_option( self::OPT_TRIGGER_TEXT, __( 'Quick Order', 'flexible-minimum-order' ) );
		printf(
			'<button type="button" class="flexmior-qo-modal-trigger button" data-product-id="%d">%s</button>',
			(int) $product_id,
			esc_html( $label )
		);
	}

	/**
	 * Render the modal container (rendered once per page).
	 *
	 * In modal mode on a single product page we pre-render the full form HTML inside
	 * the container so the JS can show/hide instantly without having to clone an
	 * inline form (modal mode does not render an inline form).
	 */
	public function render_modal_container() {
		// Only one container per page — shortcode and the wp_footer auto-render
		// can both request it, which would duplicate the #flexmior-qo-modal id.
		static $rendered = false;
		if ( $rendered ) {
			return;
		}
		$rendered = true;

		$prefilled = '';
		if ( function_exists( 'is_product' ) && is_product() ) {
			global $product;
			if ( $product instanceof WC_Product ) {
				$prefilled = $this->render_form_html( $product->get_id(), false );
			} elseif ( is_singular( 'product' ) ) {
				$prefilled = $this->render_form_html( (int) get_the_ID(), false );
			}
		}
		?>
		<div class="flexmior-qo-modal" id="flexmior-qo-modal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="flexmior-qo-modal-title">
			<div class="flexmior-qo-modal-overlay"></div>
			<div class="flexmior-qo-modal-dialog">
				<button type="button" class="flexmior-qo-modal-close" aria-label="<?php esc_attr_e( 'Close', 'flexible-minimum-order' ); ?>">&times;</button>
				<div class="flexmior-qo-modal-content"><?php echo $prefilled; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside render_form_html. ?></div>
			</div>
		</div>
		<?php
	}

	/**
	 * Build the inline form HTML for the given product.
	 *
	 * @param int  $product_id        Target product.
	 * @param bool $allow_collapsible When true (default) the global "Collapsible"
	 *                                option is respected. Set to false when
	 *                                rendering inside a modal so we don't wrap
	 *                                the form with another toggle button.
	 */
	public function render_form_html( $product_id, $allow_collapsible = true ) {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return '';
		}

		$fields        = self::get_fields();
		$title         = self::get_text_option( self::OPT_FORM_TITLE, __( 'Quick Order', 'flexible-minimum-order' ) );
		$button_text   = self::get_text_option( self::OPT_BUTTON_TEXT, __( 'Order now', 'flexible-minimum-order' ) );
		// Collapsible applies only in inline display mode and only when the caller allows it.
		$display_mode  = get_option( self::OPT_DISPLAY_MODE, 'inline' );
		$collapsible   = ( $allow_collapsible && 'inline' === $display_mode ) ? (int) get_option( self::OPT_COLLAPSIBLE, 0 ) : 0;
		$collapsed_lbl = self::get_text_option( self::OPT_COLLAPSED_TEXT, __( 'Quick Order', 'flexible-minimum-order' ) );

		ob_start();
		if ( $collapsible ) :
		?>
		<div class="flexmior-qo-collapsible" data-product-id="<?php echo (int) $product_id; ?>">
			<button type="button" class="flexmior-qo-toggle" aria-expanded="false">
				<span class="flexmior-qo-toggle-icon" aria-hidden="true">+</span>
				<span class="flexmior-qo-toggle-text"><?php echo esc_html( $collapsed_lbl ); ?></span>
			</button>
			<div class="flexmior-qo-collapsible-body" style="display:none;">
		<?php endif; ?>
		<div class="flexmior-qo-wrap" data-product-id="<?php echo (int) $product_id; ?>">
			<form class="flexmior-qo-form" novalidate>
				<h3 class="flexmior-qo-title" id="flexmior-qo-modal-title"><?php echo esc_html( $title ); ?></h3>

				<input type="hidden" name="product_id" value="<?php echo (int) $product_id; ?>">
				<input type="hidden" name="variation_id" value="0" class="flexmior-qo-variation-id">
				<input type="hidden" name="nonce" value="<?php echo esc_attr( wp_create_nonce( 'flexmior-quick-order' ) ); ?>">
				<!-- Honeypot: humans leave this blank. Field name & label deliberately non-semantic so autofill/password managers ignore it. -->
				<div class="flexmior-qo-hp" aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;overflow:hidden;opacity:0;pointer-events:none;">
					<label for="flexmior-qo-hp-<?php echo (int) $product_id; ?>">Leave empty</label>
					<input type="text" tabindex="-1" autocomplete="new-password" id="flexmior-qo-hp-<?php echo (int) $product_id; ?>" name="flexmior_qo_hp_field" value="">
				</div>

				<?php foreach ( $fields as $field ) : ?>
					<?php $this->render_field( $field, $product_id ); ?>
				<?php endforeach; ?>

				<div class="flexmior-qo-row flexmior-qo-actions">
					<button type="submit" class="flexmior-qo-submit button"><?php echo esc_html( $button_text ); ?></button>
				</div>

				<div class="flexmior-qo-message" role="status" aria-live="polite"></div>
			</form>
		</div>
		<?php if ( $collapsible ) : ?>
			</div><!-- .flexmior-qo-collapsible-body -->
		</div><!-- .flexmior-qo-collapsible -->
		<?php endif; ?>
		<?php
		return ob_get_clean();
	}

	/**
	 * Render a single form field.
	 */
	private function render_field( $field, $product_id ) {
		$key         = isset( $field['key'] ) ? sanitize_key( $field['key'] ) : '';
		$label       = isset( $field['label'] ) ? $field['label'] : '';
		$type        = isset( $field['type'] ) ? $field['type'] : 'text';
		$required    = ! empty( $field['required'] );
		$placeholder = isset( $field['placeholder'] ) ? $field['placeholder'] : '';
		$options     = isset( $field['options'] ) && is_array( $field['options'] ) ? $field['options'] : array();
		$id          = 'flexmior-qo-' . $key . '-' . (int) $product_id;
		$name        = 'fields[' . $key . ']';
		$req_attr    = $required ? ' required aria-required="true"' : '';
		$req_mark    = $required ? ' <span class="flexmior-qo-req">*</span>' : '';

		echo '<div class="flexmior-qo-row flexmior-qo-field flexmior-qo-field-' . esc_attr( $type ) . '" data-field="' . esc_attr( $key ) . '">';

		if ( $type !== 'checkbox' ) {
			echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . wp_kses_post( $req_mark ) . '</label>';
		}

		switch ( $type ) {
			case 'textarea':
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . $req_attr . ' rows="3"></textarea>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'select':
				echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"' . $req_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo '<option value="">' . esc_html__( '— Select —', 'flexible-minimum-order' ) . '</option>';
				foreach ( $options as $opt ) {
					echo '<option value="' . esc_attr( $opt ) . '">' . esc_html( $opt ) . '</option>';
				}
				echo '</select>';
				break;
			case 'radio':
				foreach ( $options as $i => $opt ) {
					$rid = $id . '-' . $i;
					echo '<label class="flexmior-qo-inline"><input type="radio" id="' . esc_attr( $rid ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $opt ) . '"' . $req_attr . '> ' . esc_html( $opt ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				break;
			case 'checkbox':
				echo '<label class="flexmior-qo-inline"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1"' . $req_attr . '> ' . esc_html( $label ) . wp_kses_post( $req_mark ) . '</label>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'number':
				$default_val = ( 'qty' === $key ) ? ' value="1" min="1"' : '';
				echo '<input type="number" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . $req_attr . $default_val . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'email':
				echo '<input type="email" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . $req_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			case 'tel':
				echo '<input type="tel" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . $req_attr . ' autocomplete="tel">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
			default: // text
				echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" placeholder="' . esc_attr( $placeholder ) . '"' . $req_attr . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				break;
		}

		echo '</div>';
	}

	/**
	 * Build inline CSS that overrides the submit button styling based on saved options.
	 *
	 * Only emits rules for options that were actually customised — defaults stay in
	 * the static CSS file. Both the inline submit button and the modal-trigger
	 * button receive the same treatment so the look matches across display modes.
	 */
	public static function build_button_inline_css() {
		$bg       = get_option( self::OPT_BTN_BG, '' );
		$bg_hover = get_option( self::OPT_BTN_BG_HOVER, '' );
		$color    = get_option( self::OPT_BTN_COLOR, '' );
		$size     = (int) get_option( self::OPT_BTN_FONT_SIZE, 0 );
		$font     = get_option( self::OPT_BTN_FONT, '' );
		$padding  = get_option( self::OPT_BTN_PADDING, '' );
		$radius   = get_option( self::OPT_BTN_RADIUS, '' );
		$weight   = get_option( self::OPT_BTN_WEIGHT, '' );

		// Nothing to override.
		if ( '' === $bg && '' === $bg_hover && '' === $color && $size <= 0 && '' === $font && '' === $padding && '' === $radius && '' === $weight ) {
			return '';
		}

		$base_rules  = array();
		$hover_rules = array();

		if ( $bg !== '' ) {
			$base_rules[] = 'background-color: ' . esc_attr( $bg ) . ' !important';
			$base_rules[] = 'background: ' . esc_attr( $bg ) . ' !important';
		}
		if ( $color !== '' ) {
			$base_rules[] = 'color: ' . esc_attr( $color ) . ' !important';
		}
		if ( $size > 0 ) {
			$base_rules[] = 'font-size: ' . (int) $size . 'px !important';
		}
		if ( $font !== '' && $font !== 'inherit' ) {
			$base_rules[] = 'font-family: ' . esc_attr( $font ) . ' !important';
		}
		if ( $padding !== '' ) {
			$base_rules[] = 'padding: ' . esc_attr( $padding ) . ' !important';
		}
		if ( $radius !== '' ) {
			$base_rules[] = 'border-radius: ' . esc_attr( $radius ) . ' !important';
		}
		if ( $weight !== '' ) {
			$base_rules[] = 'font-weight: ' . esc_attr( $weight ) . ' !important';
		}
		if ( $bg_hover !== '' ) {
			$hover_rules[] = 'background-color: ' . esc_attr( $bg_hover ) . ' !important';
			$hover_rules[] = 'background: ' . esc_attr( $bg_hover ) . ' !important';
		}

		$css = '';
		if ( $base_rules ) {
			$css .= '.flexmior-qo-submit, .flexmior-qo-modal-trigger, .flexmior-qo-toggle { ' . implode( '; ', $base_rules ) . '; }';
		}
		if ( $hover_rules ) {
			$css .= '.flexmior-qo-submit:hover, .flexmior-qo-modal-trigger:hover { ' . implode( '; ', $hover_rules ) . '; }';
		}
		return $css;
	}

	/**
	 * Send notification emails after a successful submission.
	 *
	 * @param int   $entry_id Inserted row id.
	 * @param array $data     Submission data (sanitized).
	 */
	public static function send_notifications( $entry_id, $data ) {
		// Prefer the variation — its name includes the chosen attributes.
		$product = ! empty( $data['variation_id'] ) ? wc_get_product( (int) $data['variation_id'] ) : null;
		if ( ! $product && isset( $data['product_id'] ) ) {
			$product = wc_get_product( (int) $data['product_id'] );
		}
		$prod_name = $product ? $product->get_name() : '#' . (int) $data['product_id'];

		$lines = array();
		/* translators: %d: order number */
		$lines[] = sprintf( __( 'New Quick Order #%d', 'flexible-minimum-order' ), $entry_id );
		$lines[] = '';
		$lines[] = __( 'Product:', 'flexible-minimum-order' ) . ' ' . $prod_name;
		if ( ! empty( $data['qty'] ) ) {
			$lines[] = __( 'Quantity:', 'flexible-minimum-order' ) . ' ' . (int) $data['qty'];
		}
		if ( ! empty( $data['fields'] ) && is_array( $data['fields'] ) ) {
			$lines[] = '';
			$lines[] = __( 'Form fields:', 'flexible-minimum-order' );
			foreach ( $data['fields'] as $k => $v ) {
				if ( is_array( $v ) ) {
					$v = implode( ', ', array_map( 'strval', $v ) );
				}
				$lines[] = '  ' . $k . ': ' . $v;
			}
		}
		$lines[] = '';
		$lines[] = admin_url( 'admin.php?page=flexmior-quick-orders' );

		$body = implode( "\n", $lines );

		// Admin notification.
		if ( get_option( self::OPT_EMAIL_ADMIN, 1 ) ) {
			$to = get_option( self::OPT_EMAIL_TO, '' );
			if ( empty( $to ) ) {
				$to = get_option( 'admin_email' );
			}
			/* translators: 1: site name, 2: order number */
			$subject = sprintf( __( '[%1$s] New Quick Order #%2$d', 'flexible-minimum-order' ), wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ), $entry_id );
			wp_mail( $to, $subject, $body );
		}

		// Customer confirmation.
		if ( get_option( self::OPT_EMAIL_CUSTOMER, 1 ) && ! empty( $data['fields']['email'] ) && is_email( $data['fields']['email'] ) ) {
			/* translators: %s: site name */
			$cust_subject = sprintf( __( '[%s] Order received', 'flexible-minimum-order' ), wp_specialchars_decode( get_option( 'blogname' ), ENT_QUOTES ) );
			$cust_body    = __( 'Thank you for your order! We have received the following request:', 'flexible-minimum-order' ) . "\n\n" . $body;
			wp_mail( $data['fields']['email'], $cust_subject, $cust_body );
		}
	}
}
