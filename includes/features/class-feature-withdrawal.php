<?php
/**
 * Withdrawal (14-day right of withdrawal).
 *
 * Records a customer's withdrawal from a distance contract against the order and
 * notifies the merchant; no refund is issued automatically. Orders are matched
 * by number plus the checkout email, so guest orders work.
 *
 * The lookup is a public endpoint: it returns one generic message for any
 * failure and is rate limited per IP, so no order details can be probed.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Withdrawal feature module.
 */
class Flexmior_Feature_Withdrawal extends Flexmior_Feature {

	/**
	 * Order meta flag holding the latest request id.
	 */
	const ORDER_META = '_flexmior_withdrawal_id';

	/**
	 * How long a verified lookup stays valid before the customer must re-identify.
	 */
	const TOKEN_TTL = 1800;

	/**
	 * Guard so assets print once.
	 *
	 * @var bool
	 */
	private static $assets_done = false;

	/**
	 * Feature id → option flexmior_feature_withdrawal_enabled.
	 *
	 * @return string
	 */
	public function id() {
		return 'withdrawal';
	}

	/**
	 * The shortcode stays registered even when the feature is off, so a page
	 * containing it degrades to nothing instead of printing raw shortcode text.
	 *
	 * @return void
	 */
	public function register_always() {
		add_shortcode( 'flexmior_withdrawal', array( $this, 'shortcode' ) );
	}

	/**
	 * Register the endpoints and the places the customer can start from.
	 *
	 * @return void
	 */
	public function register_hooks() {
		add_action( 'wp_ajax_flexmior_wd_lookup', array( $this, 'ajax_lookup' ) );
		add_action( 'wp_ajax_nopriv_flexmior_wd_lookup', array( $this, 'ajax_lookup' ) );
		add_action( 'wp_ajax_flexmior_wd_submit', array( $this, 'ajax_submit' ) );
		add_action( 'wp_ajax_nopriv_flexmior_wd_submit', array( $this, 'ajax_submit' ) );

		if ( get_option( 'flexmior_wd_myaccount', 1 ) ) {
			add_filter( 'woocommerce_my_account_my_orders_actions', array( $this, 'my_account_action' ), 10, 2 );
			add_action( 'woocommerce_order_details_after_order_table', array( $this, 'order_details_panel' ), 20 );
		}
		if ( get_option( 'flexmior_wd_email_link', 1 ) ) {
			add_action( 'woocommerce_email_after_order_table', array( $this, 'email_link' ), 20, 4 );
		}

		// Show the request where the merchant actually looks: a banner under the
		// ordered products, a mark on the withdrawn line items, a column in the
		// orders list, and the detail box in the sidebar.
		add_action( 'add_meta_boxes', array( $this, 'add_order_metabox' ) );
		add_action( 'woocommerce_admin_order_items_after_line_items', array( $this, 'order_banner' ) );
		add_action( 'woocommerce_admin_order_item_headers', array( $this, 'item_header' ) );
		add_action( 'woocommerce_admin_order_item_values', array( $this, 'item_value' ), 10, 3 );

		// Orders list column, for both the HPOS and the legacy screen.
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'list_column' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'list_column_value' ), 10, 2 );
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'list_column' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'list_column_value' ), 10, 2 );
	}

	/**
	 * Withdrawn quantity per order line, keyed by item id.
	 *
	 * Resolved once per order and kept for the request, because the order items
	 * table asks for it row by row.
	 *
	 * @param int $order_id Order id.
	 * @return array<int,int>
	 */
	public function withdrawn_map( $order_id ) {
		static $cache = array();
		$order_id = (int) $order_id;
		if ( isset( $cache[ $order_id ] ) ) {
			return $cache[ $order_id ];
		}
		$map = array();
		$req = self::request_for_order( $order_id );
		if ( $req ) {
			$items = json_decode( (string) $req->items, true );
			if ( is_array( $items ) ) {
				foreach ( $items as $i ) {
					if ( ! empty( $i['item_id'] ) ) {
						$map[ (int) $i['item_id'] ] = (int) ( $i['qty'] ?? 1 );
					}
				}
			}
		}
		$cache[ $order_id ] = $map;
		return $map;
	}

	/**
	 * A banner right under the ordered products, so a withdrawal cannot be missed.
	 *
	 * Rendered inside the line-items table body, which is why it is wrapped in a
	 * full-width row rather than printed as a bare block.
	 *
	 * @param int $order_id Order id.
	 * @return void
	 */
	public function order_banner( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$req = self::request_for_order( $order->get_id() );
		if ( ! $req ) {
			return;
		}
		$statuses = self::statuses();
		$items    = json_decode( (string) $req->items, true );
		$items    = is_array( $items ) ? $items : array();
		$lines    = array();
		foreach ( $items as $i ) {
			$lines[] = ( $i['name'] ?? '' ) . ' × ' . ( $i['qty'] ?? 1 );
		}
		?>
		<tr class="fmo-wd-banner-row">
			<td colspan="100" style="padding:0 0 12px;border:0;">
				<div class="fmo-wd-banner" style="padding:12px 14px;border:1px solid #d63638;border-radius:6px;background:#fcf0f1;">
					<strong style="color:#b02a37;"><?php esc_html_e( 'The customer withdrew from this contract', 'flexible-minimum-order' ); ?></strong>
					<span style="color:#50575e;"> — <?php echo esc_html( $statuses[ $req->status ] ?? $req->status ); ?>, <?php echo esc_html( get_date_from_gmt( $req->requested_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></span>
					<div style="margin-top:6px;color:#1d2327;"><?php echo esc_html( implode( ', ', $lines ) ); ?></div>
					<?php if ( '' !== trim( (string) $req->reason ) ) : ?>
						<div style="margin-top:4px;color:#50575e;font-style:italic;"><?php echo esc_html( $req->reason ); ?></div>
					<?php endif; ?>
				</div>
			</td>
		</tr>
		<?php
	}

	/**
	 * Extra column header on the order items table.
	 *
	 * @return void
	 */
	public function item_header() {
		global $theorder;
		if ( ! $theorder instanceof WC_Order || ! self::request_for_order( $theorder->get_id() ) ) {
			return;
		}
		echo '<th class="fmo-wd-col" style="text-align:center;">' . esc_html__( 'Withdrawn', 'flexible-minimum-order' ) . '</th>';
	}

	/**
	 * Per-line withdrawn quantity on the order items table.
	 *
	 * @param WC_Product|null $product Product.
	 * @param array|object    $item    Order item.
	 * @param int             $item_id Order item id.
	 * @return void
	 */
	public function item_value( $product, $item, $item_id ) {
		global $theorder;
		if ( ! $theorder instanceof WC_Order || ! self::request_for_order( $theorder->get_id() ) ) {
			return;
		}
		$map = $this->withdrawn_map( $theorder->get_id() );
		$qty = isset( $map[ (int) $item_id ] ) ? (int) $map[ (int) $item_id ] : 0;
		echo '<td class="fmo-wd-col" style="text-align:center;">';
		if ( $qty > 0 ) {
			echo '<span style="display:inline-block;padding:2px 9px;border-radius:20px;background:#fcf0f1;color:#b02a37;font-weight:600;">− ' . esc_html( $qty ) . '</span>';
		} else {
			echo '<span style="color:#c3c4c7;">—</span>';
		}
		echo '</td>';
	}

	/**
	 * Add a withdrawal column to the orders list.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function list_column( $columns ) {
		if ( ! is_array( $columns ) ) {
			return $columns;
		}
		$out = array();
		foreach ( $columns as $key => $label ) {
			$out[ $key ] = $label;
			if ( 'order_status' === $key ) {
				$out['flexmior_withdrawal'] = __( 'Withdrawal', 'flexible-minimum-order' );
			}
		}
		if ( ! isset( $out['flexmior_withdrawal'] ) ) {
			$out['flexmior_withdrawal'] = __( 'Withdrawal', 'flexible-minimum-order' );
		}
		return $out;
	}

	/**
	 * Render the orders-list column.
	 *
	 * @param string       $column   Column key.
	 * @param int|WC_Order $order_or_id Order or post id, depending on the screen.
	 * @return void
	 */
	public function list_column_value( $column, $order_or_id = 0 ) {
		if ( 'flexmior_withdrawal' !== $column ) {
			return;
		}
		$order_id = $order_or_id instanceof WC_Order ? $order_or_id->get_id() : (int) $order_or_id;
		$req      = $order_id ? self::request_for_order( $order_id ) : null;
		if ( ! $req ) {
			echo '<span style="color:#c3c4c7;">—</span>';
			return;
		}
		$statuses = self::statuses();
		$colours  = array(
			'new'      => array( '#fdf3e0', '#9a6a00' ),
			'accepted' => array( '#d4edda', '#155724' ),
			'rejected' => array( '#fbe9ea', '#b02a37' ),
			'done'     => array( '#f3f4f6', '#374151' ),
		);
		$c = $colours[ $req->status ] ?? $colours['done'];
		printf(
			'<span style="display:inline-block;padding:2px 9px;border-radius:20px;background:%s;color:%s;font-weight:600;font-size:11.5px;">%s</span>',
			esc_attr( $c[0] ),
			esc_attr( $c[1] ),
			esc_html( $statuses[ $req->status ] ?? $req->status )
		);
	}

	// ── Storage ───────────────────────────────────────────────────────────────

	/**
	 * Requests table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'flexmior_withdrawals';
	}

	/**
	 * Create the requests table. Safe to call repeatedly.
	 *
	 * @return void
	 */
	public static function install_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$table   = self::table();
		$charset = $wpdb->get_charset_collate();

		dbDelta(
			"CREATE TABLE $table (
				id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				order_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
				order_number varchar(100) NOT NULL DEFAULT '',
				email varchar(190) NOT NULL DEFAULT '',
				status varchar(20) NOT NULL DEFAULT 'new',
				reason text DEFAULT NULL,
				items longtext DEFAULT NULL,
				admin_note text DEFAULT NULL,
				requested_at datetime NOT NULL,
				updated_at datetime DEFAULT NULL,
				PRIMARY KEY  (id),
				KEY order_id (order_id),
				KEY status (status)
			) $charset;"
		);
	}

	/**
	 * Request statuses and their labels.
	 *
	 * @return array
	 */
	public static function statuses() {
		return array(
			'new'      => __( 'New', 'flexible-minimum-order' ),
			'accepted' => __( 'Accepted', 'flexible-minimum-order' ),
			'rejected' => __( 'Rejected', 'flexible-minimum-order' ),
			'done'     => __( 'Refunded / closed', 'flexible-minimum-order' ),
		);
	}

	/**
	 * The request recorded for an order, if any.
	 *
	 * @param int $order_id Order id.
	 * @return object|null
	 */
	public static function request_for_order( $order_id ) {
		global $wpdb;
		$order_id = (int) $order_id;
		// The order-items table asks row by row, so cache the lookup for the
		// request. record() busts the entry when it writes a new row.
		if ( array_key_exists( $order_id, self::$req_cache ) ) {
			return self::$req_cache[ $order_id ];
		}
		$table = self::table();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM `$table` WHERE order_id = %d ORDER BY id DESC LIMIT 1", $order_id ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		self::$req_cache[ $order_id ] = $row;
		return $row;
	}

	/**
	 * Per-request cache of order_id => request row (or null).
	 *
	 * @var array<int,object|null>
	 */
	private static $req_cache = array();

	// ── Eligibility ───────────────────────────────────────────────────────────

	/**
	 * How many days the customer has to withdraw.
	 *
	 * @return int
	 */
	public function window_days() {
		return max( 1, (int) get_option( 'flexmior_wd_days', 14 ) );
	}

	/**
	 * Order statuses a withdrawal may be started from.
	 *
	 * @return string[]
	 */
	public function allowed_statuses() {
		$v = get_option( 'flexmior_wd_statuses', array( 'processing', 'completed' ) );
		return is_array( $v ) && $v ? $v : array( 'processing', 'completed' );
	}

	/**
	 * The date the withdrawal window counts from for a given order.
	 *
	 * Legally the clock starts when the goods are received, which a shop best
	 * approximates with the completion date; falling back to the order date keeps
	 * the window working for shops that never mark orders complete.
	 *
	 * @param WC_Order $order Order.
	 * @return int|null Unix timestamp, or null when unknown.
	 */
	public function window_start( $order ) {
		$basis = (string) get_option( 'flexmior_wd_basis', 'completed' );
		if ( 'completed' === $basis ) {
			$done = $order->get_date_completed();
			if ( $done ) {
				return $done->getTimestamp();
			}
		}
		$created = $order->get_date_created();
		return $created ? $created->getTimestamp() : null;
	}

	/**
	 * The moment the right of withdrawal lapses for an order.
	 *
	 * @param WC_Order $order Order.
	 * @return int|null
	 */
	public function deadline( $order ) {
		$start = $this->window_start( $order );
		return $start ? $start + ( $this->window_days() * DAY_IN_SECONDS ) : null;
	}

	/**
	 * Whether an order may be withdrawn from right now.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	public function is_eligible( $order ) {
		if ( ! $order instanceof WC_Order ) {
			return false;
		}
		if ( ! in_array( $order->get_status(), $this->allowed_statuses(), true ) ) {
			return false;
		}
		if ( self::request_for_order( $order->get_id() ) ) {
			return false; // Already asked; one declaration per order.
		}
		$deadline = $this->deadline( $order );
		if ( ! $deadline || time() > $deadline ) {
			return false;
		}
		/**
		 * Filter whether a specific order can be withdrawn from — for shops that
		 * sell goods the law exempts (perishables, unsealed media, custom-made).
		 *
		 * @param bool     $eligible Whether the order qualifies.
		 * @param WC_Order $order    The order.
		 */
		return (bool) apply_filters( 'flexmior_withdrawal_order_eligible', true, $order );
	}

	// ── Front end ─────────────────────────────────────────────────────────────

	/**
	 * [flexmior_withdrawal] — the customer-facing form.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string
	 */
	public function shortcode( $atts ) {
		if ( ! $this->is_enabled() ) {
			return '';
		}
		$atts = shortcode_atts( array( 'title' => '' ), $atts, 'flexmior_withdrawal' );
		$this->enqueue();

		$heading = '' !== $atts['title'] ? $atts['title'] : (string) get_option( 'flexmior_wd_title', '' );
		$intro   = (string) get_option( 'flexmior_wd_intro', '' );

		// A logged-in customer arriving from My Account needs no re-identification.
		$prefill = '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only prefill of a public form.
		$asked = isset( $_GET['wd_order'] ) ? absint( wp_unslash( $_GET['wd_order'] ) ) : 0;
		if ( $asked ) {
			$order = wc_get_order( $asked );
			if ( $order && $this->customer_owns( $order ) ) {
				$prefill = (string) $order->get_order_number();
			}
		}

		ob_start();
		?>
		<div class="fmo-wd" data-days="<?php echo esc_attr( $this->window_days() ); ?>">
			<?php if ( '' !== $heading ) : ?>
				<h2 class="fmo-wd-heading"><?php echo esc_html( $heading ); ?></h2>
			<?php endif; ?>
			<?php if ( '' !== $intro ) : ?>
				<p class="fmo-wd-intro"><?php echo esc_html( $intro ); ?></p>
			<?php endif; ?>

			<!-- Step 1 — identify the order. -->
			<form class="fmo-wd-step fmo-wd-lookup" novalidate>
				<div class="fmo-wd-fields">
					<label>
						<span><?php esc_html_e( 'Order number', 'flexible-minimum-order' ); ?></span>
						<input type="text" class="fmo-wd-order" value="<?php echo esc_attr( $prefill ); ?>" required
							autocomplete="off" inputmode="numeric">
					</label>
					<label>
						<span><?php esc_html_e( 'Email used for the order', 'flexible-minimum-order' ); ?></span>
						<input type="email" class="fmo-wd-email" required autocomplete="email"
							placeholder="<?php esc_attr_e( 'your@email.com', 'flexible-minimum-order' ); ?>">
					</label>
				</div>
				<button type="submit" class="fmo-wd-btn fmo-wd-find"><?php esc_html_e( 'Find my order', 'flexible-minimum-order' ); ?></button>
			</form>

			<!-- Step 2 — choose what is being returned. -->
			<div class="fmo-wd-step fmo-wd-request" hidden>
				<div class="fmo-wd-order-head"></div>
				<p class="fmo-wd-pick-label"><?php esc_html_e( 'Which items are you withdrawing from?', 'flexible-minimum-order' ); ?></p>
				<div class="fmo-wd-items"></div>
				<label class="fmo-wd-reason-wrap">
					<span><?php esc_html_e( 'Reason (optional)', 'flexible-minimum-order' ); ?></span>
					<textarea class="fmo-wd-reason" rows="3" maxlength="1000"
						placeholder="<?php esc_attr_e( 'You do not have to give a reason.', 'flexible-minimum-order' ); ?>"></textarea>
				</label>
				<div class="fmo-wd-actions">
					<button type="button" class="fmo-wd-btn fmo-wd-back-1"><?php esc_html_e( 'Back', 'flexible-minimum-order' ); ?></button>
					<button type="button" class="fmo-wd-btn fmo-wd-primary fmo-wd-review"><?php esc_html_e( 'Continue', 'flexible-minimum-order' ); ?></button>
				</div>
			</div>

			<!-- Step 3 — a separate, deliberate confirmation. -->
			<div class="fmo-wd-step fmo-wd-confirm" hidden>
				<div class="fmo-wd-summary"></div>
				<p class="fmo-wd-warning"><?php esc_html_e( 'Submitting this sends a formal withdrawal from the contract for the items listed above. It cannot be taken back here.', 'flexible-minimum-order' ); ?></p>
				<div class="fmo-wd-actions">
					<button type="button" class="fmo-wd-btn fmo-wd-back-2"><?php esc_html_e( 'Back', 'flexible-minimum-order' ); ?></button>
					<button type="button" class="fmo-wd-btn fmo-wd-primary fmo-wd-send"><?php esc_html_e( 'Confirm withdrawal', 'flexible-minimum-order' ); ?></button>
				</div>
			</div>

			<div class="fmo-wd-step fmo-wd-done" hidden></div>
			<p class="fmo-wd-msg" role="status" aria-live="polite"></p>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * A formatted price as plain text.
	 *
	 * wc_price() returns markup with HTML-encoded currency symbols, which would
	 * otherwise reach the customer as "&euro;" or "&#1083;&#1074;." once the value
	 * is sent as JSON and printed as text.
	 *
	 * @param string $html Formatted price markup.
	 * @return string
	 */
	private static function plain_price( $html ) {
		return html_entity_decode( wp_strip_all_tags( (string) $html ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Whether the current visitor is the customer the order belongs to.
	 *
	 * @param WC_Order $order Order.
	 * @return bool
	 */
	private function customer_owns( $order ) {
		return is_user_logged_in() && (int) $order->get_customer_id() === get_current_user_id();
	}

	/**
	 * Add a "Withdraw" action to My Account → Orders for eligible orders.
	 *
	 * @param array    $actions Existing actions.
	 * @param WC_Order $order   Order.
	 * @return array
	 */
	public function my_account_action( $actions, $order ) {
		// WooCommerce reuses this filter for the actions row inside a single
		// order, where order_details_panel() already shows the button with its
		// deadline. One button per screen.
		if ( is_wc_endpoint_url( 'view-order' ) ) {
			return $actions;
		}
		if ( ! $this->is_eligible( $order ) ) {
			return $actions;
		}
		$url = $this->page_url( $order->get_id() );
		if ( ! $url ) {
			return $actions;
		}
		$actions['flexmior_withdrawal'] = array(
			'url'  => $url,
			'name' => __( 'Withdraw from contract', 'flexible-minimum-order' ),
		);
		return $actions;
	}

	/**
	 * The withdrawal panel under a single order in My Account.
	 *
	 * The action in the orders list is easy to miss, and a customer who opens the
	 * order to decide finds nothing there. This shows either the button or, once
	 * a declaration exists, what became of it.
	 *
	 * Deliberately limited to the view-order endpoint: the same hook also runs on
	 * the order-received page, and offering to undo a purchase on the thank-you
	 * screen is not the moment for it.
	 *
	 * @param WC_Order $order Order.
	 * @return void
	 */
	public function order_details_panel( $order ) {
		if ( ! $order instanceof WC_Order || ! is_wc_endpoint_url( 'view-order' ) ) {
			return;
		}

		$req = self::request_for_order( $order->get_id() );
		if ( $req ) {
			$statuses = self::statuses();
			$items    = json_decode( (string) $req->items, true );
			$items    = is_array( $items ) ? $items : array();
			$lines    = array();
			foreach ( $items as $i ) {
				$lines[] = ( $i['name'] ?? '' ) . ' × ' . ( $i['qty'] ?? 1 );
			}
			?>
			<section class="fmo-wd-order-panel" style="margin:24px 0;padding:14px 16px;border:1px solid #d5d8dc;border-radius:6px;background:#f7f8f9;">
				<strong>
					<?php
					printf(
						/* translators: %s: date and time the withdrawal was declared */
						esc_html__( 'You withdrew from this contract on %s.', 'flexible-minimum-order' ),
						esc_html( get_date_from_gmt( $req->requested_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) )
					);
					?>
				</strong>
				<?php if ( $lines ) : ?>
					<div style="margin-top:6px;"><?php echo esc_html( implode( ', ', $lines ) ); ?></div>
				<?php endif; ?>
				<div style="margin-top:6px;">
					<?php
					printf(
						/* translators: %s: status of the withdrawal request */
						esc_html__( 'Status: %s', 'flexible-minimum-order' ),
						esc_html( $statuses[ $req->status ] ?? $req->status )
					);
					?>
				</div>
			</section>
			<?php
			return;
		}

		if ( ! $this->is_eligible( $order ) ) {
			return;
		}
		$url = $this->page_url( $order->get_id() );
		if ( ! $url ) {
			return;
		}
		$deadline = $this->deadline( $order );
		?>
		<section class="fmo-wd-order-panel" style="margin:24px 0;padding:14px 16px;border:1px solid #d5d8dc;border-radius:6px;background:#f7f8f9;">
			<?php if ( $deadline ) : ?>
				<p style="margin:0 0 10px;">
					<?php
					printf(
						/* translators: %s: the date the right of withdrawal expires */
						esc_html__( 'Changed your mind? You may withdraw from this purchase until %s.', 'flexible-minimum-order' ),
						esc_html( date_i18n( get_option( 'date_format' ), $deadline ) )
					);
					?>
				</p>
			<?php endif; ?>
			<a href="<?php echo esc_url( $url ); ?>" class="button fmo-wd-order-button">
				<?php esc_html_e( 'Withdraw from contract', 'flexible-minimum-order' ); ?>
			</a>
		</section>
		<?php
	}

	/**
	 * Append a link to the withdrawal page in WooCommerce order emails.
	 *
	 * @param WC_Order $order         Order.
	 * @param bool     $sent_to_admin Whether this is the admin copy.
	 * @param bool     $plain_text    Whether the email is plain text.
	 * @param WC_Email $email         Email object.
	 * @return void
	 */
	public function email_link( $order, $sent_to_admin = false, $plain_text = false, $email = null ) {
		if ( $sent_to_admin || ! $order instanceof WC_Order || ! $this->is_eligible( $order ) ) {
			return;
		}
		$url = $this->page_url( $order->get_id() );
		if ( ! $url ) {
			return;
		}
		$deadline = $this->deadline( $order );
		$text     = sprintf(
			/* translators: %s: the date the right of withdrawal expires */
			__( 'Changed your mind? You may withdraw from this purchase until %s.', 'flexible-minimum-order' ),
			$deadline ? date_i18n( get_option( 'date_format' ), $deadline ) : ''
		);

		if ( $plain_text ) {
			echo "\n" . esc_html( $text ) . "\n" . esc_url_raw( $url ) . "\n";
			return;
		}
		echo '<p style="margin:16px 0;font-size:14px;">' . esc_html( $text )
			. ' <a href="' . esc_url( $url ) . '">' . esc_html__( 'Withdraw from contract', 'flexible-minimum-order' ) . '</a></p>';
	}

	/**
	 * URL of the page holding the shortcode, optionally pointed at an order.
	 *
	 * @param int $order_id Order id to prefill.
	 * @return string Empty when no page is configured.
	 */
	public function page_url( $order_id = 0 ) {
		$page = (int) get_option( 'flexmior_wd_page', 0 );
		if ( ! $page ) {
			return '';
		}
		$url = get_permalink( $page );
		if ( ! $url ) {
			return '';
		}
		return $order_id ? add_query_arg( 'wd_order', (int) $order_id, $url ) : $url;
	}

	// ── Endpoints ─────────────────────────────────────────────────────────────

	/**
	 * The one message a stranger ever sees, whatever actually went wrong.
	 *
	 * Telling someone *why* a lookup failed would turn this form into an oracle
	 * for probing which order numbers exist and which address bought them.
	 *
	 * @return string
	 */
	private function generic_error() {
		return __( 'We could not find an order matching those details that can still be withdrawn from. Please check the order number and email address.', 'flexible-minimum-order' );
	}

	/**
	 * Step 1 — verify order number + email, then hand back the order's items.
	 *
	 * @return void
	 */
	public function ajax_lookup() {
		if ( ! $this->is_enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Unavailable.', 'flexible-minimum-order' ) ) );
		}
		if ( ! check_ajax_referer( 'flexmior_wd', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page.', 'flexible-minimum-order' ) ), 403 );
		}
		if ( $this->is_rate_limited() ) {
			wp_send_json_error( array( 'message' => __( 'Too many attempts. Please wait a few minutes and try again.', 'flexible-minimum-order' ) ), 429 );
		}

		$number = isset( $_POST['order'] ) ? sanitize_text_field( wp_unslash( $_POST['order'] ) ) : '';
		$email  = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

		$order = $this->find_order( $number, $email );
		if ( ! $order || ! $this->is_eligible( $order ) ) {
			$this->count_attempt();
			wp_send_json_error( array( 'message' => $this->generic_error() ) );
		}

		// A short-lived token stands in for the credentials from here on, so the
		// email never travels again and step 2 cannot be forged for another order.
		$token = wp_generate_password( 32, false, false );
		set_transient( 'flexmior_wd_' . $token, $order->get_id(), self::TOKEN_TTL );

		$items = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			$items[] = array(
				'id'    => (int) $item_id,
				'name'  => $item->get_name(),
				'qty'   => (int) $item->get_quantity(),
				'total' => self::plain_price( wc_price( (float) $item->get_total(), array( 'currency' => $order->get_currency() ) ) ),
			);
		}

		$deadline = $this->deadline( $order );
		wp_send_json_success(
			array(
				'token'    => $token,
				'number'   => $order->get_order_number(),
				'date'     => wc_format_datetime( $order->get_date_created() ),
				'total'    => self::plain_price( $order->get_formatted_order_total() ),
				'deadline' => $deadline ? date_i18n( get_option( 'date_format' ), $deadline ) : '',
				'items'    => $items,
			)
		);
	}

	/**
	 * Step 2 — record the confirmed withdrawal.
	 *
	 * @return void
	 */
	public function ajax_submit() {
		if ( ! $this->is_enabled() ) {
			wp_send_json_error( array( 'message' => __( 'Unavailable.', 'flexible-minimum-order' ) ) );
		}
		if ( ! check_ajax_referer( 'flexmior_wd', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed. Please refresh the page.', 'flexible-minimum-order' ) ), 403 );
		}

		$token = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
		// The separate confirmation step must reach the server as an explicit act,
		// not merely as a second click in the browser.
		if ( empty( $_POST['confirmed'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Please confirm the withdrawal to submit it.', 'flexible-minimum-order' ) ) );
		}

		$order_id = $token ? (int) get_transient( 'flexmior_wd_' . $token ) : 0;
		$order    = $order_id ? wc_get_order( $order_id ) : null;
		if ( ! $order || ! $this->is_eligible( $order ) ) {
			wp_send_json_error( array( 'message' => __( 'This request has expired. Please look up your order again.', 'flexible-minimum-order' ) ) );
		}

		// Only items that genuinely belong to this order, in sane quantities.
		// Sanitise at the door: cast every id and quantity to an integer so the
		// raw array never reaches the logic below.
		$posted = array();
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified above.
		$posted_raw = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? array_map( 'absint', wp_unslash( $_POST['items'] ) ) : array();
		foreach ( $posted_raw as $posted_id => $posted_qty ) {
			$posted[ (int) $posted_id ] = (int) $posted_qty;
		}
		$chosen = array();
		foreach ( $order->get_items() as $item_id => $item ) {
			if ( ! isset( $posted[ (int) $item_id ] ) ) {
				continue;
			}
			$qty = min( (int) $item->get_quantity(), max( 1, (int) $posted[ (int) $item_id ] ) );
			$chosen[] = array(
				'item_id' => (int) $item_id,
				'name'    => $item->get_name(),
				'qty'     => $qty,
			);
		}
		if ( ! $chosen ) {
			wp_send_json_error( array( 'message' => __( 'Please select at least one item.', 'flexible-minimum-order' ) ) );
		}

		$reason = isset( $_POST['reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reason'] ) ) : '';
		if ( get_option( 'flexmior_wd_require_reason', 0 ) && '' === trim( $reason ) ) {
			wp_send_json_error( array( 'message' => __( 'Please tell us the reason for the withdrawal.', 'flexible-minimum-order' ) ) );
		}

		$id = $this->record( $order, $chosen, $reason );

		// Nothing was stored — tell the customer to try again rather than confirming a
		// declaration that only exists in an email.
		if ( ! $id ) {
			wp_send_json_error(
				array(
					'message' => __( 'We could not record your withdrawal. Please try again, or contact the shop.', 'flexible-minimum-order' ),
				)
			);
		}

		delete_transient( 'flexmior_wd_' . $token );

		$this->notify( $order, $chosen, $reason, $id );

		$thanks = (string) get_option( 'flexmior_wd_thanks', '' );
		wp_send_json_success(
			array(
				'message' => '' !== $thanks ? $thanks : __( 'Your withdrawal has been submitted. We have emailed you a confirmation and the shop has been notified.', 'flexible-minimum-order' ),
				'ref'     => $id,
			)
		);
	}

	/**
	 * Store the request and stamp it on the order.
	 *
	 * @param WC_Order $order  Order.
	 * @param array    $items  Chosen items.
	 * @param string   $reason Reason.
	 * @return int Inserted id.
	 */
	private function record( $order, $items, $reason ) {
		global $wpdb;
		$now = current_time( 'mysql', true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = $wpdb->insert(
			self::table(),
			array(
				'order_id'     => $order->get_id(),
				'order_number' => (string) $order->get_order_number(),
				'email'        => $order->get_billing_email(),
				'status'       => 'new',
				'reason'       => $reason,
				'items'        => wp_json_encode( $items ),
				'requested_at' => $now,
			)
		);

		// A withdrawal is a legal declaration: if it did not reach the table, the
		// customer must not be told it was received.
		if ( false === $inserted ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
			error_log( 'ShopBoost: could not record a withdrawal for order ' . $order->get_id() . ' — ' . $wpdb->last_error );
			return 0;
		}

		$id = (int) $wpdb->insert_id;
		unset( self::$req_cache[ (int) $order->get_id() ] );

		$order->update_meta_data( self::ORDER_META, $id );
		$lines = array();
		foreach ( $items as $i ) {
			$lines[] = $i['name'] . ' × ' . $i['qty'];
		}
		$order->add_order_note(
			sprintf(
				/* translators: 1: list of items, 2: reason or a dash */
				__( 'Customer withdrew from the contract. Items: %1$s. Reason: %2$s', 'flexible-minimum-order' ),
				implode( ', ', $lines ),
				'' !== trim( $reason ) ? $reason : '—'
			)
		);
		$order->save();

		return $id;
	}

	/**
	 * Email the customer a confirmation and the shop a notice.
	 *
	 * @param WC_Order $order  Order.
	 * @param array    $items  Chosen items.
	 * @param string   $reason Reason.
	 * @param int      $id     Request id.
	 * @return void
	 */
	private function notify( $order, $items, $reason, $id ) {
		$site  = wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES );
		$lines = array();
		foreach ( $items as $i ) {
			$lines[] = '- ' . $i['name'] . ' × ' . $i['qty'];
		}
		$body = array();
		/* translators: %s: order number */
		$body[] = sprintf( __( 'Withdrawal from the contract for order %s', 'flexible-minimum-order' ), $order->get_order_number() );
		$body[] = '';
		$body[] = __( 'Items:', 'flexible-minimum-order' );
		$body   = array_merge( $body, $lines );
		if ( '' !== trim( $reason ) ) {
			$body[] = '';
			/* translators: %s: the reason the customer gave */
			$body[] = sprintf( __( 'Reason: %s', 'flexible-minimum-order' ), $reason );
		}
		$body[] = '';
		/* translators: %s: date and time the request was submitted */
		$body[] = sprintf( __( 'Submitted: %s', 'flexible-minimum-order' ), date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) );

		if ( get_option( 'flexmior_wd_email_customer', 1 ) && is_email( $order->get_billing_email() ) ) {
			/* translators: 1: site name, 2: order number */
			$subject = sprintf( __( '[%1$s] Withdrawal received for order %2$s', 'flexible-minimum-order' ), $site, $order->get_order_number() );
			$intro   = (string) get_option( 'flexmior_wd_email_text', '' );
			$text    = '' !== $intro ? $intro : __( 'We have received your withdrawal from the contract. We will be in touch about the refund.', 'flexible-minimum-order' );
			wp_mail( $order->get_billing_email(), $subject, $text . "\n\n" . implode( "\n", $body ) );
		}

		if ( get_option( 'flexmior_wd_email_admin', 1 ) ) {
			$to = get_option( 'flexmior_wd_email_to', '' );
			$to = is_email( $to ) ? $to : get_option( 'admin_email' );
			if ( is_email( $to ) ) {
				/* translators: 1: site name, 2: order number */
				$subject = sprintf( __( '[%1$s] Withdrawal request for order %2$s', 'flexible-minimum-order' ), $site, $order->get_order_number() );
				$admin   = array_merge(
					$body,
					array(
						'',
						$order->get_edit_order_url(),
					)
				);
				wp_mail( $to, $subject, implode( "\n", $admin ) );
			}
		}
	}

	// ── Lookup helpers ────────────────────────────────────────────────────────

	/**
	 * Resolve an order from a customer-supplied number and email.
	 *
	 * @param string $number Order number as the customer sees it.
	 * @param string $email  Billing email.
	 * @return WC_Order|null
	 */
	private function find_order( $number, $email ) {
		$number = trim( $number );
		if ( '' === $number || ! is_email( $email ) ) {
			return null;
		}

		/**
		 * Resolve a displayed order number to an order id, for shops using a
		 * custom numbering plugin. Return 0 to fall back to the plain id.
		 *
		 * @param int    $order_id Resolved id (0 by default).
		 * @param string $number   The number the customer typed.
		 */
		$order_id = (int) apply_filters( 'flexmior_withdrawal_resolve_order_number', 0, $number );
		if ( ! $order_id ) {
			$order_id = absint( preg_replace( '/[^0-9]/', '', $number ) );
		}
		if ( ! $order_id ) {
			return null;
		}

		$order = wc_get_order( $order_id );
		if ( ! $order instanceof WC_Order ) {
			return null;
		}
		// Compare the number as shown, so "#1234" and custom formats still match.
		$shown = (string) $order->get_order_number();
		if ( ltrim( $shown, '#' ) !== ltrim( $number, '#' ) && (string) $order_id !== ltrim( $number, '#' ) ) {
			return null;
		}
		if ( strtolower( (string) $order->get_billing_email() ) !== strtolower( $email ) ) {
			return null;
		}
		return $order;
	}

	/**
	 * Whether this visitor has made too many failed lookups.
	 *
	 * @return bool
	 */
	private function is_rate_limited() {
		return (int) get_transient( $this->attempt_key() ) >= 8;
	}

	/**
	 * Note a failed lookup.
	 *
	 * @return void
	 */
	private function count_attempt() {
		$key = $this->attempt_key();
		set_transient( $key, (int) get_transient( $key ) + 1, 15 * MINUTE_IN_SECONDS );
	}

	/**
	 * Per-visitor key for the attempt counter.
	 *
	 * @return string
	 */
	private function attempt_key() {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		return 'flexmior_wd_try_' . md5( $ip );
	}

	// ── Admin: the request on the order screen ────────────────────────────────

	/**
	 * Register the order metabox on both classic and HPOS order screens.
	 *
	 * @return void
	 */
	public function add_order_metabox() {
		$screen = class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' )
			&& wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
				? wc_get_page_screen_id( 'shop-order' )
				: 'shop_order';

		add_meta_box(
			'flexmior-withdrawal',
			__( 'Withdrawal from contract', 'flexible-minimum-order' ),
			array( $this, 'render_order_metabox' ),
			$screen,
			'side',
			'default'
		);
	}

	/**
	 * Show the request (if any) beside the order.
	 *
	 * @param mixed $post_or_order Post or order object.
	 * @return void
	 */
	public function render_order_metabox( $post_or_order ) {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( is_object( $post_or_order ) ? $post_or_order->ID : 0 );
		if ( ! $order ) {
			return;
		}
		$req = self::request_for_order( $order->get_id() );
		if ( ! $req ) {
			$deadline = $this->deadline( $order );
			echo '<p style="margin:0;color:#646970;">';
			if ( $this->is_eligible( $order ) && $deadline ) {
				printf(
					/* translators: %s: date */
					esc_html__( 'No withdrawal requested. The customer may withdraw until %s.', 'flexible-minimum-order' ),
					esc_html( date_i18n( get_option( 'date_format' ), $deadline ) )
				);
			} else {
				esc_html_e( 'No withdrawal requested.', 'flexible-minimum-order' );
			}
			echo '</p>';
			return;
		}

		$statuses = self::statuses();
		$items    = json_decode( (string) $req->items, true );
		$items    = is_array( $items ) ? $items : array();
		?>
		<p style="margin-top:0;">
			<strong><?php echo esc_html( $statuses[ $req->status ] ?? $req->status ); ?></strong><br>
			<span style="color:#646970;"><?php echo esc_html( get_date_from_gmt( $req->requested_at, get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ) ); ?></span>
		</p>
		<ul style="margin:0 0 10px;padding-left:18px;">
			<?php foreach ( $items as $i ) : ?>
				<li><?php echo esc_html( ( $i['name'] ?? '' ) . ' × ' . ( $i['qty'] ?? 1 ) ); ?></li>
			<?php endforeach; ?>
		</ul>
		<?php if ( '' !== trim( (string) $req->reason ) ) : ?>
			<p style="margin:0 0 10px;"><em><?php echo esc_html( $req->reason ); ?></em></p>
		<?php endif; ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=flexible-minimum-order-withdrawal' ) ); ?>" class="button button-small">
			<?php esc_html_e( 'Manage requests', 'flexible-minimum-order' ); ?>
		</a>
		<?php
	}

	// ── Assets ────────────────────────────────────────────────────────────────

	/**
	 * Enqueue the front-end assets once.
	 *
	 * @return void
	 */
	private function enqueue() {
		if ( self::$assets_done ) {
			return;
		}
		self::$assets_done = true;

		wp_enqueue_style( 'flexmior-withdrawal', FLEXMIOR_PLUGIN_URL . 'assets/withdrawal.css', array(), FLEXMIOR_VERSION );
		wp_enqueue_script( 'flexmior-withdrawal', FLEXMIOR_PLUGIN_URL . 'assets/withdrawal.js', array( 'jquery' ), FLEXMIOR_VERSION, true );
		wp_localize_script(
			'flexmior-withdrawal',
			'flexmiorWd',
			array(
				'ajax'      => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'flexmior_wd' ),
				'error'     => __( 'Something went wrong. Please try again.', 'flexible-minimum-order' ),
				'working'   => __( 'Please wait…', 'flexible-minimum-order' ),
				'pickOne'   => __( 'Please select at least one item.', 'flexible-minimum-order' ),
				'orderLbl'  => __( 'Order', 'flexible-minimum-order' ),
				'placedLbl' => __( 'Placed', 'flexible-minimum-order' ),
				'totalLbl'  => __( 'Total', 'flexible-minimum-order' ),
				'untilLbl'  => __( 'You may withdraw until', 'flexible-minimum-order' ),
				'qtyLbl'    => __( 'Quantity', 'flexible-minimum-order' ),
				'withdraw'  => __( 'Withdrawing', 'flexible-minimum-order' ),
			)
		);
	}
}
