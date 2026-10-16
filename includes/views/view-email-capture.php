<?php
/**
 * View: email_capture_page_html — Email Capture settings.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

$fmo_providers = Flexmior_Feature_Email_Capture::providers();
$fmo_feature   = new Flexmior_Feature_Email_Capture();

// Where addresses can come from.
$fmo_sources = array(
	'form'        => __( 'Signup form (shortcode)', 'flexible-minimum-order' ),
	'price_alert' => __( 'Price-drop alerts (Price Tracking)', 'flexible-minimum-order' ),
	'quick_order' => __( 'Quick Order submissions', 'flexible-minimum-order' ),
	'advent'      => __( 'Advent Calendar', 'flexible-minimum-order' ),
);

// ── Save ──────────────────────────────────────────────────────────────────────
if ( isset( $_POST['flexmior_save_email'] ) ) {
	if ( isset( $_POST['flexmior_email_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_email_nonce'] ) ), 'flexmior_save_email' ) ) {

		foreach ( $fmo_providers as $pid => $provider ) {
			update_option( 'flexmior_email_' . $pid . '_enabled', isset( $_POST[ 'enable_' . $pid ] ) ? 1 : 0 );
			foreach ( array_keys( $provider->fields() ) as $key ) {
				$posted = isset( $_POST[ $pid . '_' . $key ] ) ? sanitize_text_field( wp_unslash( $_POST[ $pid . '_' . $key ] ) ) : '';
				// An untouched masked field posts back the mask; keep the stored value.
				if ( '' !== $posted && false === strpos( $posted, '•' ) ) {
					update_option( $provider->option_name( $key ), $posted );
				}
			}
		}

		foreach ( array_keys( $fmo_sources ) as $skey ) {
			update_option( 'flexmior_email_source_' . $skey, isset( $_POST[ 'source_' . $skey ] ) ? 1 : 0 );
		}

		update_option( 'flexmior_email_double_optin', isset( $_POST['flexmior_email_double_optin'] ) ? 1 : 0 );
		update_option( 'flexmior_email_ask_name', isset( $_POST['flexmior_email_ask_name'] ) ? 1 : 0 );
		update_option( 'flexmior_email_form_title', sanitize_text_field( wp_unslash( $_POST['flexmior_email_form_title'] ?? '' ) ) );
		update_option( 'flexmior_email_form_text', sanitize_textarea_field( wp_unslash( $_POST['flexmior_email_form_text'] ?? '' ) ) );
		update_option( 'flexmior_email_form_button', sanitize_text_field( wp_unslash( $_POST['flexmior_email_form_button'] ?? '' ) ) );
		update_option( 'flexmior_email_form_thanks', sanitize_text_field( wp_unslash( $_POST['flexmior_email_form_thanks'] ?? '' ) ) );
		update_option( 'flexmior_email_consent_text', sanitize_text_field( wp_unslash( $_POST['flexmior_email_consent_text'] ?? '' ) ) );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'flexible-minimum-order' ) . '</p></div>';
	}
}

// ── Manual actions ────────────────────────────────────────────────────────────
if ( isset( $_POST['flexmior_email_run_sync'] ) && isset( $_POST['flexmior_email_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_email_nonce'] ) ), 'flexmior_save_email' ) ) {
	$fmo_result = $fmo_feature->process_queue();
	echo '<div class="notice notice-info is-dismissible"><p>' . esc_html(
		sprintf(
			/* translators: 1: number delivered, 2: number failed */
			__( 'Sync run: %1$d delivered, %2$d still pending.', 'flexible-minimum-order' ),
			$fmo_result['sent'],
			$fmo_result['failed']
		)
	) . '</p></div>';
}

// ── Stats ─────────────────────────────────────────────────────────────────────
global $wpdb;
$fmo_table = Flexmior_Feature_Email_Capture::table();
$fmo_have  = ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $fmo_table ) ) === $fmo_table );

$fmo_total   = 0;
$fmo_pending = 0;
$fmo_failed  = 0;
$fmo_recent  = array();
if ( $fmo_have ) {
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$fmo_total   = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$fmo_table`" );
	$fmo_pending = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$fmo_table` WHERE status = 'pending'" );
	$fmo_failed  = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `$fmo_table` WHERE status = 'failed'" );
	$fmo_recent  = $wpdb->get_results( "SELECT * FROM `$fmo_table` ORDER BY id DESC LIMIT 20" );
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}
?>

<style>
.fmo-em-grid { display: flex; gap: 24px; flex-wrap: wrap; align-items: flex-start; margin-top: 24px; }
.fmo-em-col { flex: 1; min-width: 320px; display: flex; flex-direction: column; gap: 20px; }
.fmo-em-prov { border: 1px solid #e2e4e7; border-radius: 10px; padding: 14px; margin-bottom: 12px; }
.fmo-em-prov.is-on { border-color: #2271b1; background: #f6fbff; }
.fmo-em-prov-head { display: flex; align-items: center; gap: 10px; margin-bottom: 4px; }
.fmo-em-prov-head strong { font-size: 14px; }
.fmo-em-prov-body { margin-top: 10px; }
.fmo-em-prov-body label { display: block; font-size: 12px; color: #3c434a; margin-top: 8px; }
.fmo-em-prov-body input { width: 100%; }
.fmo-em-prov-body .help { font-size: 11px; color: #646970; margin-top: 2px; line-height: 1.5; }
.fmo-em-badge { margin-left: auto; font-size: 11px; padding: 2px 8px; border-radius: 999px; background: #f0f0f1; color: #646970; }
.fmo-em-link { font-size: 11px; text-decoration: none; white-space: nowrap; }
.fmo-em-link span { font-size: 10px; }
.fmo-em-badge.ready { background: #d4edda; color: #155724; }
.fmo-em-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; }
.fmo-em-stat { border: 1px solid #e2e4e7; border-radius: 10px; padding: 12px; text-align: center; }
.fmo-em-stat b { display: block; font-size: 22px; color: #1d2327; }
.fmo-em-stat span { font-size: 11px; color: #646970; }
.fmo-em-table { width: 100%; border-collapse: collapse; margin-top: 12px; }
.fmo-em-table th, .fmo-em-table td { text-align: left; padding: 7px 8px; border-bottom: 1px solid #f0f0f1; font-size: 12px; }
.fmo-em-status { font-size: 11px; padding: 1px 7px; border-radius: 8px; }
.fmo-em-status.synced { background: #d4edda; color: #155724; }
.fmo-em-status.pending { background: #fff3cd; color: #856404; }
.fmo-em-status.failed { background: #f8d7da; color: #721c24; }
.fmo-em-shortcode { background: #f6f7f7; border: 1px solid #dcdcde; border-radius: 6px; padding: 8px 12px; font-family: monospace; display: inline-block; }
</style>

<div class="wrap fmo-admin">
	<div class="fmo-header">
		<h1 class="fmo-title"><?php esc_html_e( 'Email Capture', 'flexible-minimum-order' ); ?></h1>
		<p class="fmo-subtitle"><?php esc_html_e( 'Collect email addresses across the store and send them to your mailing list. Every address is saved here first and delivered in the background, so a slow or failing service never blocks a customer — and never loses an address.', 'flexible-minimum-order' ); ?></p>
	</div>

	<form method="post" action="">
		<?php wp_nonce_field( 'flexmior_save_email', 'flexmior_email_nonce' ); ?>

		<div class="fmo-settings-container">
			<div class="fmo-em-grid">

				<div class="fmo-em-col">
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Mailing list services', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<p class="fmo-section-subtitle" style="margin-top:0;">
								<?php esc_html_e( 'Switch on the service you already use. If you have none, the links below open each one — you only need an account and the two values asked for here.', 'flexible-minimum-order' ); ?>
							</p>
							<?php foreach ( $fmo_providers as $pid => $provider ) : ?>
								<?php $on = (bool) get_option( 'flexmior_email_' . $pid . '_enabled', 0 ); ?>
								<div class="fmo-em-prov <?php echo $on ? 'is-on' : ''; ?>">
									<div class="fmo-em-prov-head">
										<input type="checkbox" name="enable_<?php echo esc_attr( $pid ); ?>" value="1" <?php checked( $on ); ?>>
										<strong><?php echo esc_html( $provider->label() ); ?></strong>
										<?php if ( '' !== $provider->site_url() ) : ?>
										<a class="fmo-em-link" href="<?php echo esc_url( $provider->site_url() ); ?>" target="_blank" rel="noopener noreferrer">
											<?php
											printf(
												/* translators: %s: name of the email marketing service, e.g. Mailchimp. */
												esc_html__( 'Open %s', 'flexible-minimum-order' ),
												esc_html( $provider->label() )
											);
											?>
											<span aria-hidden="true">&#8599;</span>
										</a>
										<?php endif; ?>
										<span class="fmo-em-badge <?php echo $provider->is_configured() ? 'ready' : ''; ?>">
											<?php echo $provider->is_configured() ? esc_html__( 'configured', 'flexible-minimum-order' ) : esc_html__( 'not set up', 'flexible-minimum-order' ); ?>
										</span>
									</div>
									<div class="fmo-em-prov-body">
										<?php foreach ( $provider->fields() as $key => $field ) : ?>
											<?php $val = $provider->setting( $key ); ?>
											<label>
												<?php echo esc_html( $field['label'] ); ?>
												<input type="text" name="<?php echo esc_attr( $pid . '_' . $key ); ?>"
													value="<?php echo esc_attr( '' !== $val && 'api_key' === $key ? str_repeat( '•', 8 ) . substr( $val, -4 ) : $val ); ?>"
													autocomplete="off" spellcheck="false">
											</label>
											<p class="help">
												<?php echo esc_html( $field['help'] ); ?>
												<?php if ( ! empty( $field['url'] ) ) : ?>
													<a class="fmo-em-link" href="<?php echo esc_url( $field['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Where to find it', 'flexible-minimum-order' ); ?> <span aria-hidden="true">&#8599;</span></a>
												<?php endif; ?>
											</p>
										<?php endforeach; ?>
									</div>
								</div>
							<?php endforeach; ?>

							<label class="fmo-checkbox-label" style="margin-top:10px;">
								<input type="checkbox" name="flexmior_email_double_optin" value="1" <?php checked( (bool) get_option( 'flexmior_email_double_optin', 0 ) ); ?>>
								<span class="fmo-checkbox-text">
									<strong><?php esc_html_e( 'Double opt-in', 'flexible-minimum-order' ); ?></strong>
									<small><?php esc_html_e( 'Where the service supports it, new contacts are added as pending until they confirm by email.', 'flexible-minimum-order' ); ?></small>
								</span>
							</label>
						</div>
					</div>

					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Where to collect from', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<p class="fmo-section-subtitle" style="margin-top:0;">
								<?php esc_html_e( 'Each source is off until you switch it on, so addresses given for one purpose are never added to a mailing list without a decision.', 'flexible-minimum-order' ); ?>
							</p>
							<?php foreach ( $fmo_sources as $skey => $slabel ) : ?>
								<label class="fmo-checkbox-label">
									<?php $fmo_src_default = ( 'form' === $skey ) ? 1 : 0; // The signup form captures by default; implicit sources are opt-in. ?>
									<input type="checkbox" name="source_<?php echo esc_attr( $skey ); ?>" value="1" <?php checked( (bool) get_option( 'flexmior_email_source_' . $skey, $fmo_src_default ) ); ?>>
									<span class="fmo-checkbox-text"><?php echo esc_html( $slabel ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
					</div>
				</div>

				<div class="fmo-em-col">
					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Signup form', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<p><?php esc_html_e( 'Place the form anywhere with:', 'flexible-minimum-order' ); ?></p>
							<p><span class="fmo-em-shortcode">[flexmior_subscribe]</span></p>

							<div class="fmo-field" style="margin-top:12px;">
								<label class="fmo-field-label"><?php esc_html_e( 'Heading', 'flexible-minimum-order' ); ?></label>
								<input type="text" name="flexmior_email_form_title" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'flexmior_email_form_title', '' ) ); ?>">
							</div>
							<div class="fmo-field" style="margin-top:10px;">
								<label class="fmo-field-label"><?php esc_html_e( 'Intro text', 'flexible-minimum-order' ); ?></label>
								<textarea name="flexmior_email_form_text" class="large-text" rows="2"><?php echo esc_textarea( (string) get_option( 'flexmior_email_form_text', '' ) ); ?></textarea>
							</div>
							<div class="fmo-field" style="margin-top:10px;">
								<label class="fmo-field-label"><?php esc_html_e( 'Button label', 'flexible-minimum-order' ); ?></label>
								<input type="text" name="flexmior_email_form_button" value="<?php echo esc_attr( (string) get_option( 'flexmior_email_form_button', '' ) ); ?>" placeholder="<?php esc_attr_e( 'Subscribe', 'flexible-minimum-order' ); ?>">
							</div>
							<div class="fmo-field" style="margin-top:10px;">
								<label class="fmo-field-label"><?php esc_html_e( 'Thank-you message', 'flexible-minimum-order' ); ?></label>
								<input type="text" name="flexmior_email_form_thanks" class="regular-text" value="<?php echo esc_attr( (string) get_option( 'flexmior_email_form_thanks', '' ) ); ?>">
							</div>
							<div class="fmo-field" style="margin-top:10px;">
								<label class="fmo-field-label"><?php esc_html_e( 'Consent text', 'flexible-minimum-order' ); ?></label>
								<input type="text" name="flexmior_email_consent_text" class="large-text" value="<?php echo esc_attr( (string) get_option( 'flexmior_email_consent_text', '' ) ); ?>" placeholder="<?php esc_attr_e( 'I agree to receive marketing emails', 'flexible-minimum-order' ); ?>">
								<p class="help" style="font-size:11px;color:#646970;margin-top:4px;"><?php esc_html_e( 'Leave empty to omit the checkbox. Filling it in makes ticking the box mandatory and records the wording with each address.', 'flexible-minimum-order' ); ?></p>
							</div>
							<label class="fmo-checkbox-label" style="margin-top:10px;">
								<input type="checkbox" name="flexmior_email_ask_name" value="1" <?php checked( (bool) get_option( 'flexmior_email_ask_name', 0 ) ); ?>>
								<span class="fmo-checkbox-text"><?php esc_html_e( 'Ask for a name as well', 'flexible-minimum-order' ); ?></span>
							</label>
						</div>
					</div>

					<div class="fmo-card">
						<h2 class="fmo-card-title"><?php esc_html_e( 'Collected addresses', 'flexible-minimum-order' ); ?></h2>
						<div class="fmo-card-body">
							<?php if ( ! $fmo_have ) : ?>
								<p><?php esc_html_e( 'The storage table will be created when the feature is switched on.', 'flexible-minimum-order' ); ?></p>
							<?php else : ?>
								<div class="fmo-em-stats">
									<div class="fmo-em-stat"><b><?php echo esc_html( $fmo_total ); ?></b><span><?php esc_html_e( 'collected', 'flexible-minimum-order' ); ?></span></div>
									<div class="fmo-em-stat"><b><?php echo esc_html( $fmo_pending ); ?></b><span><?php esc_html_e( 'waiting to send', 'flexible-minimum-order' ); ?></span></div>
									<div class="fmo-em-stat"><b><?php echo esc_html( $fmo_failed ); ?></b><span><?php esc_html_e( 'failed', 'flexible-minimum-order' ); ?></span></div>
								</div>

								<p style="margin-top:12px;">
									<button type="submit" name="flexmior_email_run_sync" class="button"><?php esc_html_e( 'Send pending now', 'flexible-minimum-order' ); ?></button>
								</p>

								<?php if ( $fmo_recent ) : ?>
									<table class="fmo-em-table">
										<thead><tr>
											<th><?php esc_html_e( 'Email', 'flexible-minimum-order' ); ?></th>
											<th><?php esc_html_e( 'Source', 'flexible-minimum-order' ); ?></th>
											<th><?php esc_html_e( 'Status', 'flexible-minimum-order' ); ?></th>
										</tr></thead>
										<tbody>
										<?php foreach ( $fmo_recent as $r ) : ?>
											<tr>
												<td><?php echo esc_html( $r->email ); ?></td>
												<td><?php echo esc_html( $r->source ); ?></td>
												<td>
													<span class="fmo-em-status <?php echo esc_attr( $r->status ); ?>"><?php echo esc_html( $r->status ); ?></span>
													<?php if ( 'failed' === $r->status && $r->last_error ) : ?>
														<br><small style="color:#721c24;"><?php echo esc_html( wp_trim_words( $r->last_error, 12 ) ); ?></small>
													<?php endif; ?>
												</td>
											</tr>
										<?php endforeach; ?>
										</tbody>
									</table>
								<?php endif; ?>
							<?php endif; ?>
						</div>
					</div>
				</div>

			</div>

			<div class="fmo-actions" style="margin-top: 8px;">
				<button type="submit" name="flexmior_save_email" class="fmo-btn fmo-btn-primary"><?php esc_html_e( 'Save Settings', 'flexible-minimum-order' ); ?></button>
			</div>
		</div>
	</form>
</div>
