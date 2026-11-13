<?php
/**
 * Product Photo Upload.
 *
 * Optional per-product image field. The upload is validated (extension, MIME and
 * image decode), stored under a random name in a non-executable folder, and
 * attached to the order on checkout. The admin gets a thumbnail and download
 * link; the file name appears in the order email.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product Photo Upload feature module.
 */
class Flexmior_Feature_Product_Photo extends Flexmior_Feature {

	/**
	 * Daily cleanup of abandoned temporary uploads.
	 */
	const CRON_HOOK = 'flexmior_photo_cleanup';

	/**
	 * How long a temporary upload is kept before cleanup (seconds).
	 */
	const TMP_TTL = DAY_IN_SECONDS;

	/**
	 * Every image format the feature can handle: format key => MIME.
	 *
	 * @return array<string,string>
	 */
	public static function all_formats() {
		return array(
			'jpg'  => 'image/jpeg',
			'png'  => 'image/png',
			'gif'  => 'image/gif',
			'webp' => 'image/webp',
		);
	}

	/**
	 * Format keys the shop currently accepts (defaults to all).
	 *
	 * @return string[]
	 */
	public static function enabled_formats() {
		$saved = get_option( 'flexmior_photo_formats', array_keys( self::all_formats() ) );
		$saved = is_array( $saved ) ? array_values( array_intersect( array_keys( self::all_formats() ), $saved ) ) : array();
		return $saved ? $saved : array_keys( self::all_formats() );
	}

	/**
	 * Accepted uploads as extension => MIME, honouring the enabled formats.
	 * "jpg" also permits the "jpeg" extension.
	 *
	 * @return array<string,string>
	 */
	public static function allowed_types() {
		$map = array(
			'jpg'  => 'image/jpeg',
			'jpeg' => 'image/jpeg',
			'png'  => 'image/png',
			'gif'  => 'image/gif',
			'webp' => 'image/webp',
		);
		$on  = self::enabled_formats();
		$out = array();
		foreach ( $map as $ext => $mime ) {
			$key = 'jpeg' === $ext ? 'jpg' : $ext;
			if ( in_array( $key, $on, true ) ) {
				$out[ $ext ] = $mime;
			}
		}
		return $out ? $out : $map;
	}

	// ── Customisable, per-language customer texts ───────────────────────────────

	/**
	 * The text keys an admin can override, with their built-in English default.
	 * `label` is the fallback product label; the rest cannot be set per product.
	 *
	 * @param string $key Text key.
	 * @return string
	 */
	private function string_default( $key ) {
		switch ( $key ) {
			case 'label':
				return __( 'Upload your photo', 'flexible-minimum-order' );
			case 'choose':
				return __( 'Choose an image', 'flexible-minimum-order' );
			case 'hint':
				return $this->default_hint();
			case 'remove':
				return __( 'Remove', 'flexible-minimum-order' );
			case 'required':
				return __( 'Please upload a photo first.', 'flexible-minimum-order' );
			case 'too_big':
				return __( 'That image is too large.', 'flexible-minimum-order' );
			case 'bad_type':
				return __( 'Please choose an image in an accepted format.', 'flexible-minimum-order' );
		}
		return '';
	}

	/**
	 * The default hint line, built from the enabled formats and the size cap.
	 *
	 * @return string
	 */
	private function default_hint() {
		$formats = implode( ', ', array_map( 'strtoupper', self::enabled_formats() ) );
		return sprintf(
			/* translators: 1: comma-separated list of formats, 2: maximum size in MB */
			__( '%1$s, up to %2$s MB.', 'flexible-minimum-order' ),
			$formats,
			(string) round( $this->max_bytes() / MB_IN_BYTES, 1 )
		);
	}

	/**
	 * The two-letter language in play, used to pick a text set.
	 *
	 * @return string
	 */
	public static function current_lang() {
		return strtolower( substr( (string) get_locale(), 0, 2 ) );
	}

	/**
	 * Resolve one text: a matching language override, else the default set
	 * override, else the built-in default. {max} and {formats} are expanded.
	 *
	 * @param string $key Text key.
	 * @return string
	 */
	public function text( $key ) {
		$texts = get_option( 'flexmior_photo_texts', array() );
		$texts = is_array( $texts ) ? $texts : array();
		$value = '';
		foreach ( array( self::current_lang(), '' ) as $lang ) {
			if ( ! empty( $texts[ $lang ][ $key ] ) ) {
				$value = (string) $texts[ $lang ][ $key ];
				break;
			}
		}
		if ( '' === $value ) {
			return $this->string_default( $key );
		}
		return str_replace(
			array( '{max}', '{formats}' ),
			array(
				(string) round( $this->max_bytes() / MB_IN_BYTES, 1 ),
				implode( ', ', array_map( 'strtoupper', self::enabled_formats() ) ),
			),
			$value
		);
	}

	/**
	 * Feature id → option flexmior_feature_product_photo_enabled.
	 *
	 * @return string
	 */
	public function id() {
		return 'product_photo';
	}

	/**
	 * Register the admin, front-end and order hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {
		// Admin: per-product settings in the product's General tab.
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'product_fields' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_fields' ) );

		// Front-end: the upload field and its assets on the product page.
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'upload_field' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		// A product needing a photo can only be added from its own page.
		add_filter( 'woocommerce_loop_add_to_cart_link', array( $this, 'loop_button' ), 10, 2 );

		// The upload endpoint (logged-in and guests).
		add_action( 'wp_ajax_flexmior_photo_upload', array( $this, 'ajax_upload' ) );
		add_action( 'wp_ajax_nopriv_flexmior_photo_upload', array( $this, 'ajax_upload' ) );

		// Customer-supplied images must not outlive the order they belong to.
		add_action( 'before_delete_post', array( $this, 'delete_order_photos' ) );
		add_action( 'woocommerce_delete_order', array( $this, 'delete_order_photos' ) );

		// Cart → order flow.
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_add' ), 10, 3 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 2 );
		add_filter( 'woocommerce_get_item_data', array( $this, 'cart_item_display' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_order_line_item' ), 10, 4 );

		// Admin order screen: a thumbnail and a download link under the item,
		// and keep the internal file-path meta out of the meta list.
		add_action( 'woocommerce_after_order_itemmeta', array( $this, 'admin_order_thumb' ), 10, 2 );
		add_filter( 'woocommerce_hidden_order_itemmeta', array( $this, 'hide_itemmeta' ) );

		// Prune temp uploads that were never checked out.
		add_action( self::CRON_HOOK, array( $this, 'prune_tmp' ) );
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CRON_HOOK );
		}
	}

	// ── Storage ────────────────────────────────────────────────────────────────

	/**
	 * Base folder for uploads, inside wp-content/uploads.
	 *
	 * @return string
	 */
	public static function base_dir() {
		$up = wp_upload_dir();
		return trailingslashit( $up['basedir'] ) . 'flexmior-photos';
	}

	/**
	 * Public base URL matching base_dir().
	 *
	 * @return string
	 */
	public static function base_url() {
		$up = wp_upload_dir();
		return trailingslashit( $up['baseurl'] ) . 'flexmior-photos';
	}

	/**
	 * Create a sub-folder and (once) harden the root against execution/listing.
	 *
	 * @param string $sub Sub-path under the base folder.
	 * @return string Absolute path to the folder.
	 */
	private function ensure_dir( $sub = '' ) {
		$root = self::base_dir();
		$dir  = $root . ( '' !== $sub ? '/' . $sub : '' );
		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
		}
		// Harden the folder: deny directory listing and PHP execution. Uploads
		// already get image extensions and random names; this is a second layer.
		if ( ! file_exists( $root . '/.htaccess' ) || ! file_exists( $root . '/index.html' ) ) {
			global $wp_filesystem;
			require_once ABSPATH . 'wp-admin/includes/file.php';
			if ( WP_Filesystem() ) {
				if ( ! $wp_filesystem->exists( $root . '/.htaccess' ) ) {
					$wp_filesystem->put_contents(
						$root . '/.htaccess',
						"Options -Indexes\n<FilesMatch \"\\.(?i:php|phtml|phar|pht|php[0-9])$\">\nRequire all denied\n</FilesMatch>\n",
						FS_CHMOD_FILE
					);
				}
				if ( ! $wp_filesystem->exists( $root . '/index.html' ) ) {
					$wp_filesystem->put_contents( $root . '/index.html', '', FS_CHMOD_FILE );
				}
			}
		}
		return $dir;
	}

	// ── Per-product admin settings ──────────────────────────────────────────────

	/**
	 * Fields in the product's "General" data tab.
	 *
	 * @return void
	 */
	public function product_fields() {
		echo '<div class="options_group show_if_simple show_if_variable">';
		woocommerce_wp_checkbox(
			array(
				'id'          => '_flexmior_photo_enabled',
				'label'       => __( 'Customer photo upload', 'flexible-minimum-order' ),
				'description' => __( 'Let the customer attach a photo to this product.', 'flexible-minimum-order' ),
			)
		);
		woocommerce_wp_checkbox(
			array(
				'id'          => '_flexmior_photo_required',
				'label'       => __( 'Photo required', 'flexible-minimum-order' ),
				'description' => __( 'The product cannot be added to the cart without a photo.', 'flexible-minimum-order' ),
			)
		);
		woocommerce_wp_text_input(
			array(
				'id'          => '_flexmior_photo_label',
				'label'       => __( 'Upload label', 'flexible-minimum-order' ),
				'placeholder' => __( 'Upload your photo', 'flexible-minimum-order' ),
			)
		);
		echo '</div>';
	}

	/**
	 * Persist the per-product fields.
	 *
	 * @param int $post_id Product id.
	 * @return void
	 */
	public function save_product_fields( $post_id ) {
		// WooCommerce verifies this nonce when it saves product data.
		if ( ! isset( $_POST['woocommerce_meta_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['woocommerce_meta_nonce'] ) ), 'woocommerce_save_data' ) ) {
			return;
		}
		update_post_meta( $post_id, '_flexmior_photo_enabled', isset( $_POST['_flexmior_photo_enabled'] ) ? 'yes' : 'no' );
		update_post_meta( $post_id, '_flexmior_photo_required', isset( $_POST['_flexmior_photo_required'] ) ? 'yes' : 'no' );
		update_post_meta(
			$post_id,
			'_flexmior_photo_label',
			isset( $_POST['_flexmior_photo_label'] ) ? sanitize_text_field( wp_unslash( $_POST['_flexmior_photo_label'] ) ) : ''
		);
	}

	/**
	 * Whether a product accepts a customer photo.
	 *
	 * @param int $product_id Product id.
	 * @return bool
	 */
	private function product_enabled( $product_id ) {
		return 'yes' === get_post_meta( (int) $product_id, '_flexmior_photo_enabled', true );
	}

	/**
	 * Largest upload allowed, in bytes (shop setting, clamped to the server limit).
	 *
	 * @return int
	 */
	private function max_bytes() {
		$mb   = max( 1, (int) get_option( 'flexmior_photo_max_mb', 5 ) );
		$ours = $mb * MB_IN_BYTES;
		$srv  = (int) wp_max_upload_size();
		return $srv > 0 ? min( $ours, $srv ) : $ours;
	}

	// ── Front-end: the upload field ─────────────────────────────────────────────

	/**
	 * Enqueue the field's assets on a product page that uses it.
	 *
	 * @return void
	 */
	public function assets() {
		if ( ! function_exists( 'is_product' ) || ! is_product() ) {
			return;
		}
		global $product;
		$pid = $product instanceof WC_Product ? $product->get_id() : ( function_exists( 'wc_get_product' ) ? get_the_ID() : 0 );
		if ( ! $pid || ! $this->product_enabled( $pid ) ) {
			return;
		}
		wp_enqueue_style( 'flexmior-product-photo', FLEXMIOR_PLUGIN_URL . 'assets/product-photo.css', array(), FLEXMIOR_VERSION );
		wp_enqueue_script( 'flexmior-product-photo', FLEXMIOR_PLUGIN_URL . 'assets/product-photo.js', array( 'jquery' ), FLEXMIOR_VERSION, true );
		wp_localize_script(
			'flexmior-product-photo',
			'flexmiorPhoto',
			array(
				'ajaxurl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'flexmior_photo' ),
				'maxMb'   => round( $this->max_bytes() / MB_IN_BYTES, 1 ),
				'types'   => array_values( array_unique( array_keys( self::allowed_types() ) ) ),
				'i18n'    => array(
					'tooBig'    => $this->text( 'too_big' ),
					'badType'   => $this->text( 'bad_type' ),
					'uploading' => __( 'Uploading…', 'flexible-minimum-order' ),
					'remove'    => $this->text( 'remove' ),
					'failed'    => __( 'Upload failed. Please try again.', 'flexible-minimum-order' ),
					'required'  => $this->text( 'required' ),
				),
			)
		);
	}

	/**
	 * Render the upload control before the add-to-cart button.
	 *
	 * @return void
	 */
	public function upload_field() {
		global $product;
		if ( ! $product instanceof WC_Product || ! $this->product_enabled( $product->get_id() ) ) {
			return;
		}
		if ( ! $this->guests_allowed() ) {
			echo '<p class="fmo-photo-login">' . esc_html__( 'Please log in to upload a photo for this product.', 'flexible-minimum-order' ) . '</p>';
			return;
		}
		$pid      = $product->get_id();
		// A per-product label wins; otherwise the (customisable) default text.
		$label    = (string) get_post_meta( $pid, '_flexmior_photo_label', true );
		$label    = '' !== $label ? $label : $this->text( 'label' );
		$required = 'yes' === get_post_meta( $pid, '_flexmior_photo_required', true );
		$accept   = implode( ',', array_values( array_unique( array_values( self::allowed_types() ) ) ) );
		$accent   = sanitize_hex_color( (string) get_option( 'flexmior_photo_accent', '#2271b1' ) );
		$accent   = $accent ? $accent : '#2271b1';
		?>
		<div class="fmo-photo" data-required="<?php echo $required ? '1' : '0'; ?>" style="--fmo-photo-accent:<?php echo esc_attr( $accent ); ?>;">
			<label class="fmo-photo-label">
				<?php echo esc_html( $label ); ?>
				<?php if ( $required ) : ?>
					<span class="fmo-photo-req" aria-hidden="true">*</span>
				<?php endif; ?>
			</label>
			<div class="fmo-photo-drop">
				<input type="file" class="fmo-photo-input" accept="<?php echo esc_attr( $accept ); ?>">
				<input type="hidden" name="flexmior_photo_token" class="fmo-photo-token" value="">
				<span class="fmo-photo-cta"><?php echo esc_html( $this->text( 'choose' ) ); ?></span>
				<span class="fmo-photo-hint"><?php echo esc_html( $this->text( 'hint' ) ); ?></span>
			</div>
			<div class="fmo-photo-preview" hidden>
				<img class="fmo-photo-thumb" src="" alt="">
				<span class="fmo-photo-name"></span>
				<button type="button" class="fmo-photo-remove"><?php echo esc_html( $this->text( 'remove' ) ); ?></button>
			</div>
			<p class="fmo-photo-error" role="alert" hidden></p>
		</div>
		<?php
	}

	/**
	 * Send products that need a photo to their own page from a listing.
	 *
	 * @param string     $html    Button HTML.
	 * @param WC_Product $product Product.
	 * @return string
	 */
	public function loop_button( $html, $product ) {
		if ( ! $product instanceof WC_Product || ! $this->product_enabled( $product->get_id() ) ) {
			return $html;
		}
		return sprintf(
			'<a href="%s" class="button">%s</a>',
			esc_url( $product->get_permalink() ),
			esc_html__( 'Add your photo', 'flexible-minimum-order' )
		);
	}

	// ── Upload endpoint ─────────────────────────────────────────────────────────

	/**
	 * One vague message for every rejection, so the endpoint is not a probe.
	 *
	 * @return string
	 */
	private function generic_error() {
		return $this->text( 'bad_type' );
	}

	/**
	 * Per-visitor key for rate limiting.
	 *
	 * @return string
	 */
	private function attempt_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return 'flexmior_photo_try_' . md5( $ip );
	}

	/**
	 * Accept, validate and park one uploaded image.
	 *
	 * @return void
	 */
	/**
	 * Whether the current visitor may upload. Guests are allowed unless the shop has
	 * turned that off (it defaults to on, since guest checkout needs it).
	 *
	 * @return bool
	 */
	private function guests_allowed() {
		return (bool) get_option( 'flexmior_photo_allow_guests', 1 ) || is_user_logged_in();
	}

	/**
	 * Remove an order's uploaded photos when the order is deleted, so customer images
	 * do not linger on disk (and stay reachable by URL) after the order is gone.
	 *
	 * @param int $order_id Post/order id being deleted.
	 * @return void
	 */
	public function delete_order_photos( $order_id ) {
		$order_id = (int) $order_id;
		if ( $order_id <= 0 ) {
			return;
		}

		// before_delete_post fires for every post type; only act on orders.
		if ( 'shop_order' !== get_post_type( $order_id ) && ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$dir = self::base_dir() . '/orders/' . $order_id;
		if ( ! is_dir( $dir ) ) {
			return;
		}

		foreach ( (array) glob( $dir . '/*' ) as $file ) {
			if ( is_file( $file ) ) {
				wp_delete_file( $file );
			}
		}
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		@rmdir( $dir );
	}

	public function ajax_upload() {
		if ( ! check_ajax_referer( 'flexmior_photo', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Your session expired — please reload the page.', 'flexible-minimum-order' ) ), 403 );
		}

		// The upload field hides itself for guests when this is off; the endpoint has to
		// enforce it too, otherwise the setting only looks enforced.
		if ( ! $this->guests_allowed() ) {
			wp_send_json_error( array( 'message' => __( 'Please log in to upload a photo.', 'flexible-minimum-order' ) ), 403 );
		}

		$tries = (int) get_transient( $this->attempt_key() );
		if ( $tries >= 20 ) {
			wp_send_json_error( array( 'message' => __( 'Too many uploads. Please wait a few minutes.', 'flexible-minimum-order' ) ), 429 );
		}
		set_transient( $this->attempt_key(), $tries + 1, 15 * MINUTE_IN_SECONDS );

		if ( empty( $_FILES['file'] ) || ! isset( $_FILES['file']['tmp_name'] ) ) {
			wp_send_json_error( array( 'message' => $this->generic_error() ) );
		}

		// Read each field on its own; the temp path is used raw (unslashing it would
		// break is_uploaded_file()/move_uploaded_file()), everything else is cast or
		// sanitised, and the bytes are proven to be an image further down.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- server-provided temp path, validated by is_uploaded_file() next.
		$tmp_name = isset( $_FILES['file']['tmp_name'] ) ? $_FILES['file']['tmp_name'] : '';
		$name     = isset( $_FILES['file']['name'] ) ? sanitize_file_name( wp_unslash( $_FILES['file']['name'] ) ) : '';
		$size     = isset( $_FILES['file']['size'] ) ? (int) $_FILES['file']['size'] : 0;
		$err      = isset( $_FILES['file']['error'] ) ? (int) $_FILES['file']['error'] : UPLOAD_ERR_NO_FILE;

		if ( UPLOAD_ERR_OK !== $err || '' === $tmp_name || ! is_uploaded_file( $tmp_name ) ) {
			wp_send_json_error( array( 'message' => $this->generic_error() ) );
		}
		if ( $size <= 0 || $size > $this->max_bytes() ) {
			wp_send_json_error(
				array(
					'message' => sprintf(
						/* translators: 1: the too-large message, 2: maximum size in megabytes */
						'%1$s (%2$s MB).',
						$this->text( 'too_big' ),
						(string) round( $this->max_bytes() / MB_IN_BYTES, 1 )
					),
				)
			);
		}

		// 1) Extension + MIME must both be in our image whitelist.
		$allowed = self::allowed_types();
		$check   = wp_check_filetype_and_ext( $tmp_name, $name, $allowed );
		if ( empty( $check['ext'] ) || empty( $check['type'] ) || ! in_array( $check['type'], $allowed, true ) ) {
			wp_send_json_error( array( 'message' => $this->generic_error() ) );
		}
		// 2) It must actually decode as an image of a matching type.
		$info      = @getimagesize( $tmp_name ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- a non-image simply returns false.
		$img_mimes = array(
			IMAGETYPE_JPEG => 'image/jpeg',
			IMAGETYPE_PNG  => 'image/png',
			IMAGETYPE_GIF  => 'image/gif',
			IMAGETYPE_WEBP => 'image/webp',
		);
		if ( false === $info || empty( $info[2] ) || ! isset( $img_mimes[ $info[2] ] ) || $img_mimes[ $info[2] ] !== $check['type'] ) {
			wp_send_json_error( array( 'message' => $this->generic_error() ) );
		}

		// Hand the move to WordPress' own upload handler (the sanctioned way),
		// pointed at our hardened temp folder and forced to a random filename.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		$this->ensure_dir( 'tmp' );
		$token    = wp_generate_password( 32, false, false );
		$filename = $token . '.' . $check['ext'];
		$retarget = function ( $dirs ) use ( $filename ) {
			$dirs['subdir'] = '/flexmior-photos/tmp';
			$dirs['path']   = $dirs['basedir'] . $dirs['subdir'];
			$dirs['url']    = $dirs['baseurl'] . $dirs['subdir'];
			return $dirs;
		};
		$rename = function () use ( $filename ) {
			return $filename;
		};
		add_filter( 'upload_dir', $retarget );
		add_filter( 'wp_unique_filename', $rename );
		$moved = wp_handle_upload(
			$_FILES['file'], // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- wp_handle_upload is the sanctioned handler; the fields were validated above.
			array(
				'test_form' => false,
				'mimes'     => $allowed,
			)
		);
		remove_filter( 'upload_dir', $retarget );
		remove_filter( 'wp_unique_filename', $rename );

		if ( empty( $moved['file'] ) || ! empty( $moved['error'] ) ) {
			wp_send_json_error( array( 'message' => $this->generic_error() ) );
		}
		$dest = $moved['file'];

		set_transient(
			'flexmior_photo_' . $token,
			array(
				'name' => '' !== $name ? $name : ( 'image.' . $check['ext'] ),
				'file' => $dest,
			),
			self::TMP_TTL
		);

		wp_send_json_success(
			array(
				'token' => $token,
				'name'  => '' !== $name ? $name : ( 'image.' . $check['ext'] ),
				'url'   => isset( $moved['url'] ) ? $moved['url'] : ( self::base_url() . '/tmp/' . basename( $dest ) ),
			)
		);
	}

	/**
	 * Whether a token still points at a real temporary upload.
	 *
	 * @param string $token Upload token.
	 * @return array|false The stored meta, or false.
	 */
	private function tmp_meta( $token ) {
		if ( '' === $token || ! preg_match( '/^[A-Za-z0-9]{32}$/', $token ) ) {
			return false;
		}
		$meta = get_transient( 'flexmior_photo_' . $token );
		if ( ! is_array( $meta ) || empty( $meta['file'] ) || ! file_exists( $meta['file'] ) ) {
			return false;
		}
		return $meta;
	}

	// ── Cart → order ────────────────────────────────────────────────────────────

	/**
	 * Posted upload token for the current add-to-cart, if any.
	 *
	 * @return string
	 */
	private function posted_token() {
		// Read-only: the token names a random temp file and is pattern-checked in tmp_meta().
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- add-to-cart carries WooCommerce's own nonce.
		return isset( $_POST['flexmior_photo_token'] ) ? sanitize_text_field( wp_unslash( $_POST['flexmior_photo_token'] ) ) : '';
	}

	/**
	 * Block add-to-cart when a required photo is missing.
	 *
	 * @param bool $passed     Whether validation passed so far.
	 * @param int  $product_id Product id.
	 * @param int  $qty        Quantity.
	 * @return bool
	 */
	public function validate_add( $passed, $product_id, $qty ) {
		unset( $qty );
		if ( ! $this->product_enabled( $product_id ) ) {
			return $passed;
		}
		if ( 'yes' !== get_post_meta( (int) $product_id, '_flexmior_photo_required', true ) ) {
			return $passed;
		}
		if ( false === $this->tmp_meta( $this->posted_token() ) ) {
			wc_add_notice( __( 'Please upload a photo for this product before adding it to the cart.', 'flexible-minimum-order' ), 'error' );
			return false;
		}
		return $passed;
	}

	/**
	 * Attach the chosen photo to the cart line.
	 *
	 * @param array $data       Cart item data.
	 * @param int   $product_id Product id.
	 * @return array
	 */
	public function add_cart_item_data( $data, $product_id ) {
		if ( ! $this->product_enabled( $product_id ) || ! $this->guests_allowed() ) {
			return $data;
		}
		$token = $this->posted_token();
		$meta  = $this->tmp_meta( $token );
		if ( false === $meta ) {
			return $data;
		}
		$data['flexmior_photo'] = array(
			'token' => $token,
			'name'  => $meta['name'],
		);
		// Keep two lines with different photos from merging into one.
		$data['flexmior_photo_unique'] = md5( $token );
		return $data;
	}

	/**
	 * Show the attached photo's name in the cart and checkout.
	 *
	 * @param array $items     Item data rows.
	 * @param array $cart_item Cart item.
	 * @return array
	 */
	public function cart_item_display( $items, $cart_item ) {
		if ( ! empty( $cart_item['flexmior_photo']['name'] ) ) {
			$items[] = array(
				'key'   => __( 'Photo', 'flexible-minimum-order' ),
				'value' => esc_html( $cart_item['flexmior_photo']['name'] ),
			);
		}
		return $items;
	}

	/**
	 * Move the file beside the order and record it on the line item.
	 *
	 * @param WC_Order_Item_Product $item          Order line item.
	 * @param string                $cart_item_key Cart key.
	 * @param array                 $values        Cart item values.
	 * @param WC_Order              $order         Order.
	 * @return void
	 */
	public function save_order_line_item( $item, $cart_item_key, $values, $order ) {
		unset( $cart_item_key );
		if ( empty( $values['flexmior_photo']['token'] ) ) {
			return;
		}
		$token = (string) $values['flexmior_photo']['token'];
		$meta  = $this->tmp_meta( $token );
		if ( false === $meta ) {
			return;
		}
		$order_id = $order->get_id();
		$this->ensure_dir( 'orders/' . $order_id );
		$ext   = pathinfo( $meta['file'], PATHINFO_EXTENSION );
		$final = self::base_dir() . '/orders/' . $order_id . '/' . $token . '.' . $ext;

		// Move within our own uploads folder via the filesystem API.
		global $wp_filesystem;
		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( ! WP_Filesystem() || ! $wp_filesystem->move( $meta['file'], $final, true ) ) {
			return;
		}
		delete_transient( 'flexmior_photo_' . $token );

		$item->add_meta_data( '_flexmior_photo_file', 'orders/' . $order_id . '/' . $token . '.' . $ext, true );
		// Visible row — shows on the order screen and in the order email.
		$item->add_meta_data( __( 'Photo', 'flexible-minimum-order' ), (string) $meta['name'], true );
	}

	/**
	 * Keep the internal file-path meta out of the order item meta list.
	 *
	 * @param array $keys Hidden meta keys.
	 * @return array
	 */
	public function hide_itemmeta( $keys ) {
		$keys[] = '_flexmior_photo_file';
		return $keys;
	}

	/**
	 * A thumbnail and download link under the item on the order screen.
	 *
	 * @param int                   $item_id Order item id.
	 * @param WC_Order_Item_Product $item    Order item.
	 * @return void
	 */
	public function admin_order_thumb( $item_id, $item ) {
		if ( ! $item instanceof WC_Order_Item ) {
			return;
		}
		$rel = $item->get_meta( '_flexmior_photo_file' );
		if ( ! $rel ) {
			return;
		}
		$url = self::base_url() . '/' . ltrim( (string) $rel, '/' );
		echo '<div class="fmo-photo-admin" style="margin-top:6px;">'
			. '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">'
			. '<img src="' . esc_url( $url ) . '" alt="" style="max-width:90px;height:auto;border:1px solid #dcdcde;border-radius:4px;display:block;margin-bottom:4px;"></a>'
			. '<a href="' . esc_url( $url ) . '" download>' . esc_html__( 'Download photo', 'flexible-minimum-order' ) . '</a>'
			. '</div>';
	}

	// ── Maintenance ─────────────────────────────────────────────────────────────

	/**
	 * Delete temporary uploads older than their time-to-live.
	 *
	 * @return void
	 */
	public function prune_tmp() {
		$dir = self::base_dir() . '/tmp';
		if ( ! is_dir( $dir ) ) {
			return;
		}
		$cutoff = time() - self::TMP_TTL;
		$files  = glob( $dir . '/*' );
		if ( ! is_array( $files ) ) {
			return;
		}
		foreach ( $files as $file ) {
			if ( is_file( $file ) && filemtime( $file ) < $cutoff ) {
				wp_delete_file( $file );
			}
		}
	}
}
