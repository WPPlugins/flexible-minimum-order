<?php
/**
 * View: withdrawal_page_html — Withdrawal from contract settings + requests.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

$fmo_wd       = new Flexmior_Feature_Withdrawal();
$fmo_wd_table = Flexmior_Feature_Withdrawal::table();
$fmo_wd_stats = Flexmior_Feature_Withdrawal::statuses();

// ── Save settings ─────────────────────────────────────────────────────────────
if ( isset( $_POST['flexmior_save_wd'] ) && isset( $_POST['flexmior_wd_nonce'] )
	&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_wd_nonce'] ) ), 'flexmior_save_wd' ) ) {

	update_option( 'flexmior_wd_days', max( 1, (int) ( $_POST['wd_days'] ?? 14 ) ) );

	$fmo_basis = sanitize_key( wp_unslash( $_POST['wd_basis'] ?? 'completed' ) );
	update_option( 'flexmior_wd_basis', in_array( $fmo_basis, array( 'completed', 'created' ), true ) ? $fmo_basis : 'completed' );

	$fmo_statuses = isset( $_POST['wd_statuses'] ) && is_array( $_POST['wd_statuses'] )
		? array_map( 'sanitize_key', wp_unslash( $_POST['wd_statuses'] ) )
		: array();
	update_option( 'flexmior_wd_statuses', $fmo_statuses ? array_values( $fmo_statuses ) : array( 'processing', 'completed' ) );

	update_option( 'flexmior_wd_page', absint( $_POST['wd_page'] ?? 0 ) );
	update_option( 'flexmior_wd_require_reason', isset( $_POST['wd_require_reason'] ) ? 1 : 0 );
	update_option( 'flexmior_wd_myaccount', isset( $_POST['wd_myaccount'] ) ? 1 : 0 );
	update_option( 'flexmior_wd_email_link', isset( $_POST['wd_email_link'] ) ? 1 : 0 );
	update_option( 'flexmior_wd_email_admin', isset( $_POST['wd_email_admin'] ) ? 1 : 0 );
	update_option( 'flexmior_wd_email_customer', isset( $_POST['wd_email_customer'] ) ? 1 : 0 );

	$fmo_to = sanitize_email( wp_unslash( $_POST['wd_email_to'] ?? '' ) );
	update_option( 'flexmior_wd_email_to', is_email( $fmo_to ) ? $fmo_to : '' );

	update_option( 'flexmior_wd_title', sanitize_text_field( wp_unslash( $_POST['wd_title'] ?? '' ) ) );
	update_option( 'flexmior_wd_intro', sanitize_textarea_field( wp_unslash( $_POST['wd_intro'] ?? '' ) ) );
	update_option( 'flexmior_wd_thanks', sanitize_textarea_field( wp_unslash( $_POST['wd_thanks'] ?? '' ) ) );
	update_option( 'flexmior_wd_email_text', sanitize_textarea_field( wp_unslash( $_POST['wd_email_text'] ?? '' ) ) );

	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'flexible-minimum-order' ) . '</p></div>';
}

// ── Update request statuses ───────────────────────────────────────────────────
if ( isset( $_POST['flexmior_wd_update'] ) && isset( $_POST['flexmior_wd_nonce'] )
	&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_wd_nonce'] ) ), 'flexmior_save_wd' ) ) {

	global $wpdb;
	$fmo_changed = 0;
	$fmo_posted  = isset( $_POST['status'] ) && is_array( $_POST['status'] ) ? wp_unslash( $_POST['status'] ) : array();
	foreach ( $fmo_posted as $fmo_id => $fmo_status ) {
		$fmo_id     = absint( $fmo_id );
		$fmo_status = sanitize_key( $fmo_status );
		if ( ! $fmo_id || ! array_key_exists( $fmo_status, $fmo_wd_stats ) ) {
			continue;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update( $fmo_wd_table, array( 'status' => $fmo_status, 'updated_at' => current_time( 'mysql', true ) ), array( 'id' => $fmo_id ) );
		$fmo_changed++;
	}

	$fmo_delete = isset( $_POST['delete'] ) && is_array( $_POST['delete'] ) ? array_map( 'absint', wp_unslash( $_POST['delete'] ) ) : array();
	foreach ( $fmo_delete as $fmo_id ) {
		if ( $fmo_id ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->delete( $fmo_wd_table, array( 'id' => $fmo_id ) );
		}
	}
	echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Requests updated.', 'flexible-minimum-order' ) . '</p></div>';
}

// ── Data ──────────────────────────────────────────────────────────────────────
global $wpdb;
// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$fmo_requests = (array) $wpdb->get_results( "SELECT * FROM `$fmo_wd_table` ORDER BY id DESC LIMIT 100" );
$fmo_counts   = (array) $wpdb->get_results( "SELECT status, COUNT(*) n FROM `$fmo_wd_table` GROUP BY status", OBJECT_K );
// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

$fmo_wd_page = (int) get_option( 'flexmior_wd_page', 0 );
$fmo_wd_url  = $fmo_wd->page_url();
?>
<div class="wrap fmo-admin fmo-wdadmin">
	<h1><?php esc_html_e( 'Withdrawal from contract', 'flexible-minimum-order' ); ?></h1>
	<p class="fmo-wdadmin-intro"><?php esc_html_e( 'Lets a customer formally withdraw from a distance purchase — the right EU and Bulgarian consumer law gives online buyers. The order is identified by its number and the email used at checkout, so it works for guests too. A request is recorded against the order and you are notified; no money moves on its own.', 'flexible-minimum-order' ); ?></p>

	<?php if ( ! $fmo_wd_page || ! $fmo_wd_url ) : ?>
		<div class="notice notice-warning inline" style="margin:0 0 18px;padding:10px 14px;">
			<p style="margin:0;"><?php esc_html_e( 'Pick the page that holds the form below — the My Account button and the email links need it to know where to send customers.', 'flexible-minimum-order' ); ?></p>
		</div>
	<?php endif; ?>

	<!-- Requests -->
	<div class="fmo-wdadmin-panel">
		<h2><?php esc_html_e( 'Requests', 'flexible-minimum-order' ); ?></h2>
		<?php if ( $fmo_counts ) : ?>
			<p class="fmo-wdadmin-counts">
				<?php foreach ( $fmo_wd_stats as $fmo_k => $fmo_lbl ) : ?>
					<span class="fmo-wd-pill fmo-wd-pill-<?php echo esc_attr( $fmo_k ); ?>">
						<?php echo esc_html( $fmo_lbl ); ?>: <strong><?php echo esc_html( isset( $fmo_counts[ $fmo_k ] ) ? $fmo_counts[ $fmo_k ]->n : 0 ); ?></strong>
					</span>
				<?php endforeach; ?>
			</p>
		<?php endif; ?>

		<?php if ( ! $fmo_requests ) : ?>
			<p class="fmo-wdadmin-empty"><?php esc_html_e( 'No withdrawal requests yet.', 'flexible-minimum-order' ); ?></p>
		<?php else : ?>
			<form method="post">
				<?php wp_nonce_field( 'flexmior_save_wd', 'flexmior_wd_nonce' ); ?>
				<table class="fmo-wdadmin-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'When', 'flexible-minimum-order' ); ?></th>
							<th><?php esc_html_e( 'Order', 'flexible-minimum-order' ); ?></th>
							<th><?php esc_html_e( 'Customer', 'flexible-minimum-order' ); ?></th>
							<th><?php esc_html_e( 'Items', 'flexible-minimum-order' ); ?></th>
							<th><?php esc_html_e( 'Reason', 'flexible-minimum-order' ); ?></th>
							<th><?php esc_html_e( 'Status', 'flexible-minimum-order' ); ?></th>
							<th><?php esc_html_e( 'Delete', 'flexible-minimum-order' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $fmo_requests as $fmo_r ) :
							$fmo_items = json_decode( (string) $fmo_r->items, true );
							$fmo_items = is_array( $fmo_items ) ? $fmo_items : array();
							$fmo_order = wc_get_order( (int) $fmo_r->order_id );
							?>
							<tr>
								<td><?php echo esc_html( get_date_from_gmt( $fmo_r->requested_at, 'M j, Y H:i' ) ); ?></td>
								<td>
									<?php if ( $fmo_order ) : ?>
										<a href="<?php echo esc_url( $fmo_order->get_edit_order_url() ); ?>">#<?php echo esc_html( $fmo_r->order_number ); ?></a>
									<?php else : ?>
										#<?php echo esc_html( $fmo_r->order_number ); ?>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( $fmo_r->email ); ?></td>
								<td>
									<ul class="fmo-wdadmin-items">
										<?php foreach ( $fmo_items as $fmo_i ) : ?>
											<li><?php echo esc_html( ( $fmo_i['name'] ?? '' ) . ' × ' . ( $fmo_i['qty'] ?? 1 ) ); ?></li>
										<?php endforeach; ?>
									</ul>
								</td>
								<td class="fmo-wdadmin-reason"><?php echo '' !== trim( (string) $fmo_r->reason ) ? esc_html( $fmo_r->reason ) : '—'; ?></td>
								<td>
									<select name="status[<?php echo esc_attr( $fmo_r->id ); ?>]">
										<?php foreach ( $fmo_wd_stats as $fmo_k => $fmo_lbl ) : ?>
											<option value="<?php echo esc_attr( $fmo_k ); ?>" <?php selected( $fmo_r->status, $fmo_k ); ?>><?php echo esc_html( $fmo_lbl ); ?></option>
										<?php endforeach; ?>
									</select>
								</td>
								<td><input type="checkbox" name="delete[]" value="<?php echo esc_attr( $fmo_r->id ); ?>"></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p><button type="submit" name="flexmior_wd_update" value="1" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save changes', 'flexible-minimum-order' ); ?></button></p>
			</form>
		<?php endif; ?>
	</div>

	<!-- Settings -->
	<form method="post" class="fmo-wdadmin-panel">
		<?php wp_nonce_field( 'flexmior_save_wd', 'flexmior_wd_nonce' ); ?>
		<h2><?php esc_html_e( 'Settings', 'flexible-minimum-order' ); ?></h2>

		<h3><?php esc_html_e( 'When a withdrawal is allowed', 'flexible-minimum-order' ); ?></h3>
		<div class="fmo-wdadmin-fields">
			<label><?php esc_html_e( 'Days to withdraw', 'flexible-minimum-order' ); ?>
				<input type="number" name="wd_days" min="1" max="365" value="<?php echo esc_attr( $fmo_wd->window_days() ); ?>">
				<small><?php esc_html_e( 'EU law gives 14 days as a minimum.', 'flexible-minimum-order' ); ?></small>
			</label>
			<label><?php esc_html_e( 'Counted from', 'flexible-minimum-order' ); ?>
				<?php $fmo_basis_now = (string) get_option( 'flexmior_wd_basis', 'completed' ); ?>
				<select name="wd_basis">
					<option value="completed" <?php selected( $fmo_basis_now, 'completed' ); ?>><?php esc_html_e( 'Order completion date (closest to delivery)', 'flexible-minimum-order' ); ?></option>
					<option value="created" <?php selected( $fmo_basis_now, 'created' ); ?>><?php esc_html_e( 'Order date', 'flexible-minimum-order' ); ?></option>
				</select>
				<small><?php esc_html_e( 'Falls back to the order date when an order was never marked complete.', 'flexible-minimum-order' ); ?></small>
			</label>
		</div>

		<p class="fmo-wdadmin-label"><?php esc_html_e( 'Order statuses a withdrawal can start from', 'flexible-minimum-order' ); ?></p>
		<div class="fmo-wdadmin-statuses">
			<?php
			$fmo_chosen = $fmo_wd->allowed_statuses();
			foreach ( wc_get_order_statuses() as $fmo_key => $fmo_label ) :
				$fmo_slug = str_replace( 'wc-', '', $fmo_key );
				?>
				<label>
					<input type="checkbox" name="wd_statuses[]" value="<?php echo esc_attr( $fmo_slug ); ?>" <?php checked( in_array( $fmo_slug, $fmo_chosen, true ) ); ?>>
					<span><?php echo esc_html( $fmo_label ); ?></span>
				</label>
			<?php endforeach; ?>
		</div>

		<h3><?php esc_html_e( 'Where customers find it', 'flexible-minimum-order' ); ?></h3>
		<div class="fmo-wdadmin-fields">
			<label><?php esc_html_e( 'Page holding the form', 'flexible-minimum-order' ); ?>
				<?php
				// Rendered by core, but passed through wp_kses so the output is
				// provably limited to the select/option markup it should be.
				echo wp_kses(
					wp_dropdown_pages(
						array(
							'name'              => 'wd_page',
							'selected'          => $fmo_wd_page,
							'show_option_none'  => __( '— Select a page —', 'flexible-minimum-order' ),
							'option_none_value' => '0',
							'echo'              => false,
						)
					),
					array(
						'select' => array(
							'name'  => array(),
							'id'    => array(),
							'class' => array(),
						),
						'option' => array(
							'value'    => array(),
							'selected' => array(),
							'class'    => array(),
						),
					)
				);
				?>
				<small><?php esc_html_e( 'Put the shortcode below on that page.', 'flexible-minimum-order' ); ?></small>
			</label>
			<div class="fmo-wdadmin-code">
				<span><?php esc_html_e( 'Shortcode', 'flexible-minimum-order' ); ?></span>
				<code>[flexmior_withdrawal]</code>
				<?php if ( $fmo_wd_url ) : ?>
					<a href="<?php echo esc_url( $fmo_wd_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open the page', 'flexible-minimum-order' ); ?></a>
				<?php endif; ?>
			</div>
		</div>
		<div class="fmo-wdadmin-checks">
			<label><input type="checkbox" name="wd_myaccount" value="1" <?php checked( (bool) get_option( 'flexmior_wd_myaccount', 1 ) ); ?>> <?php esc_html_e( 'Show a "Withdraw from contract" button in My Account → Orders', 'flexible-minimum-order' ); ?></label>
			<label><input type="checkbox" name="wd_email_link" value="1" <?php checked( (bool) get_option( 'flexmior_wd_email_link', 1 ) ); ?>> <?php esc_html_e( 'Add a link to WooCommerce order emails', 'flexible-minimum-order' ); ?></label>
			<label><input type="checkbox" name="wd_require_reason" value="1" <?php checked( (bool) get_option( 'flexmior_wd_require_reason', 0 ) ); ?>> <?php esc_html_e( 'Require a reason', 'flexible-minimum-order' ); ?></label>
		</div>
		<p class="fmo-wdadmin-note"><?php esc_html_e( 'A customer does not have to give a reason to withdraw, so requiring one is usually best left off.', 'flexible-minimum-order' ); ?></p>

		<h3><?php esc_html_e( 'Notifications', 'flexible-minimum-order' ); ?></h3>
		<div class="fmo-wdadmin-checks">
			<label><input type="checkbox" name="wd_email_customer" value="1" <?php checked( (bool) get_option( 'flexmior_wd_email_customer', 1 ) ); ?>> <?php esc_html_e( 'Email the customer a confirmation', 'flexible-minimum-order' ); ?></label>
			<label><input type="checkbox" name="wd_email_admin" value="1" <?php checked( (bool) get_option( 'flexmior_wd_email_admin', 1 ) ); ?>> <?php esc_html_e( 'Email the shop a notification', 'flexible-minimum-order' ); ?></label>
		</div>
		<div class="fmo-wdadmin-fields">
			<label><?php esc_html_e( 'Send shop notifications to', 'flexible-minimum-order' ); ?>
				<input type="email" name="wd_email_to" value="<?php echo esc_attr( (string) get_option( 'flexmior_wd_email_to', '' ) ); ?>" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
			</label>
		</div>

		<h3><?php esc_html_e( 'Wording', 'flexible-minimum-order' ); ?></h3>
		<div class="fmo-wdadmin-fields fmo-wdadmin-wide">
			<label><?php esc_html_e( 'Heading on the page', 'flexible-minimum-order' ); ?>
				<input type="text" name="wd_title" value="<?php echo esc_attr( (string) get_option( 'flexmior_wd_title', '' ) ); ?>" placeholder="<?php esc_attr_e( 'Withdraw from contract', 'flexible-minimum-order' ); ?>">
			</label>
			<label><?php esc_html_e( 'Intro text', 'flexible-minimum-order' ); ?>
				<textarea name="wd_intro" rows="2" placeholder="<?php esc_attr_e( 'Enter your order number and the email you used to start a withdrawal.', 'flexible-minimum-order' ); ?>"><?php echo esc_textarea( (string) get_option( 'flexmior_wd_intro', '' ) ); ?></textarea>
			</label>
			<label><?php esc_html_e( 'Message after submitting', 'flexible-minimum-order' ); ?>
				<textarea name="wd_thanks" rows="2" placeholder="<?php esc_attr_e( 'Your withdrawal has been submitted. We have emailed you a confirmation and the shop has been notified.', 'flexible-minimum-order' ); ?>"><?php echo esc_textarea( (string) get_option( 'flexmior_wd_thanks', '' ) ); ?></textarea>
			</label>
			<label><?php esc_html_e( 'Customer confirmation email — opening line', 'flexible-minimum-order' ); ?>
				<textarea name="wd_email_text" rows="2" placeholder="<?php esc_attr_e( 'We have received your withdrawal from the contract. We will be in touch about the refund.', 'flexible-minimum-order' ); ?>"><?php echo esc_textarea( (string) get_option( 'flexmior_wd_email_text', '' ) ); ?></textarea>
			</label>
		</div>

		<p><button type="submit" name="flexmior_save_wd" value="1" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save settings', 'flexible-minimum-order' ); ?></button></p>
	</form>
</div>

<style>
.fmo-wdadmin { max-width: none; width: 100%; padding-right: 20px; box-sizing: border-box; }
.fmo-wdadmin h1 { font-size: 26px; font-weight: 700; color: #111827; margin: 0 0 4px; }
.fmo-wdadmin-intro { font-size: 14px; color: #6b7280; margin: 0 0 20px; max-width: 900px; line-height: 1.6; }
.fmo-wdadmin-panel { background: #fff; border: 1px solid #e5e7eb; border-radius: 14px; padding: 24px; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
.fmo-wdadmin-panel h2 { margin: 0 0 10px; font-size: 18px; font-weight: 600; color: #111827; }
.fmo-wdadmin-panel h3 { margin: 24px 0 10px; font-size: 14px; font-weight: 600; color: #111827; }
.fmo-wdadmin-empty { font-size: 13.5px; color: #9ca3af; padding: 10px 0; }
.fmo-wdadmin-note { font-size: 12.5px; color: #6b7280; margin: 8px 0 0; }
.fmo-wdadmin-label { font-size: 14px; font-weight: 600; color: #111827; margin: 24px 0 10px; }

.fmo-wdadmin-counts { display: flex; gap: 8px; flex-wrap: wrap; margin: 0 0 14px; }
.fmo-wd-pill { font-size: 12px; padding: 4px 11px; border-radius: 20px; background: #f3f4f6; color: #374151; }
.fmo-wd-pill-new { background: #fdf3e0; color: #9a6a00; }
.fmo-wd-pill-accepted { background: #d4edda; color: #155724; }
.fmo-wd-pill-rejected { background: #fbe9ea; color: #b02a37; }

.fmo-wdadmin-table { width: 100%; border-collapse: collapse; margin-top: 6px; }
.fmo-wdadmin-table thead th { text-align: left; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: .03em; color: #6b7280; padding: 0 12px 10px; border-bottom: 1px solid #e5e7eb; }
.fmo-wdadmin-table tbody td { font-size: 13.5px; color: #111827; padding: 12px; border-bottom: 1px solid #f0f1f3; vertical-align: top; }
.fmo-wdadmin-table tbody tr:hover { background: #fafbfc; }
.fmo-wdadmin-items { margin: 0; padding-left: 16px; }
.fmo-wdadmin-items li { margin: 0 0 2px; }
.fmo-wdadmin-reason { max-width: 280px; color: #4b5563; }

.fmo-wdadmin-fields { display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px 20px; }
.fmo-wdadmin-wide { grid-template-columns: repeat(auto-fit, minmax(380px, 1fr)); }
.fmo-wdadmin-fields label { display: flex; flex-direction: column; font-size: 13px; font-weight: 600; color: #111827; gap: 6px; }
.fmo-wdadmin-fields input[type="number"], .fmo-wdadmin-fields input[type="email"], .fmo-wdadmin-fields input[type="text"],
.fmo-wdadmin-fields select, .fmo-wdadmin-fields textarea {
	font-weight: 400; border: 1px solid #e5e7eb; border-radius: 10px; padding: 9px 11px;
	font-size: 13.5px; color: #111827; background: #fff; max-width: 100%;
}
.fmo-wdadmin-fields small { font-weight: 400; font-size: 11.5px; color: #6b7280; }
.fmo-wdadmin-code { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; font-size: 13px; font-weight: 600; color: #111827; }
.fmo-wdadmin-code code { background: #f3f4f6; border: 1px solid #e5e7eb; border-radius: 6px; padding: 7px 10px; font-weight: 400; }

.fmo-wdadmin-statuses { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 6px 16px; padding: 14px; border: 1px solid #e5e7eb; border-radius: 12px; background: #fafbfc; }
.fmo-wdadmin-statuses label, .fmo-wdadmin-checks label { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #111827; margin: 0; font-weight: 400; }
.fmo-wdadmin-checks { display: flex; flex-direction: column; gap: 8px; }
</style>
