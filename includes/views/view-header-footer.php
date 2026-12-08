<?php
/**
 * View: header_footer_page_html
 *
 * Rendered inside Flexmior_Settings_Page::header_footer_page_html().
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( 'manage_options' ) ) {
	return;
}

/*
 * Writing a tracking snippet means writing a <script> block, so this screen
 * stores what is typed without filtering it. That is only safe while the people
 * who can type it are the people WordPress already trusts with raw HTML, which
 * is what unfiltered_html means: a single-site administrator has it, a network
 * site's administrator does not (only the super admin does).
 */
$fmo_hf_can_edit = current_user_can( 'unfiltered_html' );

if ( isset( $_POST['flexmior_save_header_footer'] ) ) {
	if ( ! isset( $_POST['flexmior_header_footer_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['flexmior_header_footer_nonce'] ) ), 'flexmior_save_header_footer' ) ) {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Security check failed. Please try again.', 'flexible-minimum-order' ) . '</p></div>';
	} elseif ( ! $fmo_hf_can_edit ) {
		echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'You do not have permission to save code on this site.', 'flexible-minimum-order' ) . '</p></div>';
	} else {
		// Stored verbatim on purpose — see the note above. wp_unslash only undoes
		// the slashes WordPress adds to $_POST; nothing is filtered away.
		$fmo_hf_fields = array(
			'flexmior_hf_head'   => 'flexmior_hf_head',
			'flexmior_hf_body'   => 'flexmior_hf_body',
			'flexmior_hf_footer' => 'flexmior_hf_footer',
		);
		foreach ( $fmo_hf_fields as $fmo_hf_field => $fmo_hf_option ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Raw markup by design; only users with unfiltered_html reach this branch.
			$fmo_hf_value = isset( $_POST[ $fmo_hf_field ] ) ? trim( (string) wp_unslash( $_POST[ $fmo_hf_field ] ) ) : '';
			update_option( $fmo_hf_option, $fmo_hf_value );
		}
		update_option( 'flexmior_hf_hide_admins', isset( $_POST['flexmior_hf_hide_admins'] ) ? 1 : 0 );
		// Assume the theme is fine again; the next storefront page view says otherwise
		// if it is not. Without this a warning would outlive the code that caused it.
		update_option( 'flexmior_hf_body_ok', 1 );

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Settings saved.', 'flexible-minimum-order' ) . '</p></div>';
	}
}

$fmo_hf_head        = (string) get_option( 'flexmior_hf_head', '' );
$fmo_hf_body        = (string) get_option( 'flexmior_hf_body', '' );
$fmo_hf_footer      = (string) get_option( 'flexmior_hf_footer', '' );
$fmo_hf_hide_admins = (int) get_option( 'flexmior_hf_hide_admins', 0 );
?>
<div class="wrap fmo-admin fmo-hf">
	<h1><?php esc_html_e( 'Header & Footer Scripts', 'flexible-minimum-order' ); ?></h1>
	<p class="fmo-hf-intro"><?php esc_html_e( 'Paste the code your analytics or advertising account gives you — Google Analytics, Google Tag Manager, the Meta pixel, Clarity, a verification tag — and it goes out on every page of the storefront. Nothing here touches the WordPress admin.', 'flexible-minimum-order' ); ?></p>

	<?php if ( ! $fmo_hf_can_edit ) : ?>
		<div class="notice notice-warning inline fmo-hf-notice">
			<p><?php esc_html_e( 'You can see what is set here but not change it: saving code requires the unfiltered_html capability, which on a multisite network only a super admin has.', 'flexible-minimum-order' ); ?></p>
		</div>
	<?php endif; ?>

	<form method="post">
		<?php wp_nonce_field( 'flexmior_save_header_footer', 'flexmior_header_footer_nonce' ); ?>

		<div class="fmo-hf-panel">
			<label class="fmo-hf-label" for="flexmior_hf_head"><?php esc_html_e( 'Header', 'flexible-minimum-order' ); ?></label>
			<p class="fmo-hf-hint"><?php esc_html_e( 'Printed inside <head>, early. This is where most tracking codes belong, and the only place a site-verification tag works.', 'flexible-minimum-order' ); ?></p>
			<textarea id="flexmior_hf_head" name="flexmior_hf_head" class="fmo-hf-code" rows="8" spellcheck="false" placeholder="&lt;!-- Google tag (gtag.js) --&gt;" <?php disabled( ! $fmo_hf_can_edit ); ?>><?php echo esc_textarea( $fmo_hf_head ); ?></textarea>
		</div>

		<div class="fmo-hf-panel">
			<label class="fmo-hf-label" for="flexmior_hf_body"><?php esc_html_e( 'After the opening body tag', 'flexible-minimum-order' ); ?></label>
			<p class="fmo-hf-hint"><?php esc_html_e( 'For the second half of a Google Tag Manager container, and anything else that has to be the first thing inside the page body. Needs a theme that supports wp_body_open — nearly all do.', 'flexible-minimum-order' ); ?></p>
			<textarea id="flexmior_hf_body" name="flexmior_hf_body" class="fmo-hf-code" rows="6" spellcheck="false" placeholder="&lt;noscript&gt;&lt;iframe src=&quot;https://www.googletagmanager.com/ns.html?id=GTM-XXXXXX&quot;&gt;&lt;/iframe&gt;&lt;/noscript&gt;" <?php disabled( ! $fmo_hf_can_edit ); ?>><?php echo esc_textarea( $fmo_hf_body ); ?></textarea>
		</div>

		<?php if ( '' !== trim( $fmo_hf_body ) && ! (int) get_option( 'flexmior_hf_body_ok', 1 ) ) : ?>
			<div class="notice notice-warning inline fmo-hf-notice">
				<p><?php esc_html_e( 'Your theme never reaches wp_body_open, so the block above is not being printed on the storefront. Move that code to the Header or the Footer.', 'flexible-minimum-order' ); ?></p>
			</div>
		<?php endif; ?>

		<div class="fmo-hf-panel">
			<label class="fmo-hf-label" for="flexmior_hf_footer"><?php esc_html_e( 'Footer', 'flexible-minimum-order' ); ?></label>
			<p class="fmo-hf-hint"><?php esc_html_e( 'Printed just before the page ends. Use it for chat widgets and anything heavy you would rather not have delay the page.', 'flexible-minimum-order' ); ?></p>
			<textarea id="flexmior_hf_footer" name="flexmior_hf_footer" class="fmo-hf-code" rows="6" spellcheck="false" <?php disabled( ! $fmo_hf_can_edit ); ?>><?php echo esc_textarea( $fmo_hf_footer ); ?></textarea>
		</div>

		<div class="fmo-hf-panel fmo-hf-panel-plain">
			<label class="fmo-hf-check">
				<input type="checkbox" name="flexmior_hf_hide_admins" value="1" <?php checked( 1, $fmo_hf_hide_admins ); ?> <?php disabled( ! $fmo_hf_can_edit ); ?>>
				<span>
					<strong><?php esc_html_e( 'Leave administrators out', 'flexible-minimum-order' ); ?></strong>
					<em><?php esc_html_e( 'The code is not printed while you are logged in as an administrator, so your own visits stay out of the statistics.', 'flexible-minimum-order' ); ?></em>
					<em><?php esc_html_e( 'Leave it off if a caching plugin stores pages for logged-in users, or a page you open could be cached without the code and served that way to everyone.', 'flexible-minimum-order' ); ?></em>
				</span>
			</label>
		</div>

		<p class="fmo-hf-save">
			<button type="submit" name="flexmior_save_header_footer" value="1" class="button button-primary" <?php disabled( ! $fmo_hf_can_edit ); ?>><?php esc_html_e( 'Save changes', 'flexible-minimum-order' ); ?></button>
			<span class="fmo-hf-save-note"><?php esc_html_e( 'The code is printed exactly as you paste it. A missing closing tag here breaks the storefront, so paste the snippet whole.', 'flexible-minimum-order' ); ?></span>
		</p>
	</form>
</div>

<style>
.fmo-hf-intro { max-width: 820px; font-size: 13px; color: #4b5563; margin: 4px 0 18px; }
.fmo-hf-notice { margin: 0 0 18px; padding: 10px 14px; }
.fmo-hf-notice p { margin: 0; }
.fmo-hf-panel {
	background: #fff; border: 1px solid #e2e4e7; border-radius: 8px;
	padding: 16px 18px; margin: 0 0 16px; max-width: 980px;
}
.fmo-hf-label { display: block; font-size: 14px; font-weight: 600; color: #1d2327; }
.fmo-hf-hint { margin: 4px 0 12px; font-size: 12px; color: #646970; max-width: 760px; }
.fmo-hf-code {
	width: 100%; display: block;
	font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
	font-size: 12px; line-height: 1.6; tab-size: 2;
	background: #1d2327; color: #e5e7eb; border: 1px solid #1d2327; border-radius: 6px;
	padding: 12px 14px; resize: vertical;
}
.fmo-hf-code:focus { border-color: #2271b1; box-shadow: 0 0 0 1px #2271b1; outline: none; }
.fmo-hf-code:disabled { background: #f6f7f7; color: #646970; border-color: #dcdcde; }
.fmo-hf-panel-plain { padding: 14px 18px; }
.fmo-hf-check { display: flex; align-items: flex-start; gap: 10px; }
.fmo-hf-check input { margin-top: 2px; }
.fmo-hf-check strong { display: block; font-size: 13px; color: #1d2327; }
.fmo-hf-check em { display: block; font-size: 12px; color: #646970; font-style: normal; margin-top: 2px; }
.fmo-hf-save { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; max-width: 980px; }
.fmo-hf-save-note { font-size: 12px; color: #646970; }
@media (max-width: 782px) {
	.fmo-hf-panel { padding: 14px; }
}
</style>
