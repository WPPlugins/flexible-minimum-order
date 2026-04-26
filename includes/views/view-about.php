<?php
/**
 * View: about_page_html
 *
 * Rendered inside Flexmior_Settings_Page::about_page_html().
 * The $this-> reference is valid because this file is require()d from within
 * the corresponding method context.
 *
 * @package Flexible_Minimum_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

	// Проверяваме дали потребителят има права.
if ( ! current_user_can( 'manage_options' ) ) {
	return;
}
?>
	<div class="wrap fmo-admin-about">
		<div class="fmo-about-hero">
			<h1 class="fmo-about-title"><?php esc_html_e( '100% Free WordPress Plugin', 'flexible-minimum-order' ); ?></h1>
			<p class="fmo-about-subtitle">
				<?php esc_html_e( 'ShopBoost – WooCommerce Toolkit is a completely free plugin that provides essential tools to boost your WooCommerce store performance. No hidden costs, no premium versions, no subscriptions - just a powerful, free toolkit for your business.', 'flexible-minimum-order' ); ?>
			</p>
		</div>

		<div class="fmo-about-features">
			<h2 class="fmo-section-title"><?php esc_html_e( 'Plugin Features', 'flexible-minimum-order' ); ?></h2>
			<p class="fmo-section-subtitle"><?php esc_html_e( 'Everything you need to manage minimum order amounts effectively', 'flexible-minimum-order' ); ?></p>
			
			<div class="fmo-features-grid">
				<div class="fmo-feature-card">
					<div class="fmo-feature-icon">🎯</div>
					<h3 class="fmo-feature-title"><?php esc_html_e( 'Minimum Order Amount', 'flexible-minimum-order' ); ?></h3>
					<p class="fmo-feature-description"><?php esc_html_e( 'Set a minimum order amount to increase your average order value and reduce small orders.', 'flexible-minimum-order' ); ?></p>
				</div>
				
				<div class="fmo-feature-card">
					<div class="fmo-feature-icon">📦</div>
					<h3 class="fmo-feature-title"><?php esc_html_e( 'Category-based Minimum Amount', 'flexible-minimum-order' ); ?></h3>
					<p class="fmo-feature-description"><?php esc_html_e( 'Set different minimum amounts for different product categories to maximize profits for specific product types.', 'flexible-minimum-order' ); ?></p>
				</div>
				
				<div class="fmo-feature-card">
					<div class="fmo-feature-icon">🌍</div>
					<h3 class="fmo-feature-title"><?php esc_html_e( 'Multi-language Support', 'flexible-minimum-order' ); ?></h3>
					<p class="fmo-feature-description"><?php esc_html_e( 'Fully translated to English with Bulgarian translation included. Easy to translate to other languages.', 'flexible-minimum-order' ); ?></p>
				</div>
				
				<div class="fmo-feature-card">
					<div class="fmo-feature-icon">🔒</div>
					<h3 class="fmo-feature-title"><?php esc_html_e( 'Secure & Safe', 'flexible-minimum-order' ); ?></h3>
					<p class="fmo-feature-description"><?php esc_html_e( 'Built with security in mind. All inputs are validated and outputs are escaped to protect your site.', 'flexible-minimum-order' ); ?></p>
				</div>
				
				<div class="fmo-feature-card">
					<div class="fmo-feature-icon">⚡</div>
					<h3 class="fmo-feature-title"><?php esc_html_e( 'High Performance', 'flexible-minimum-order' ); ?></h3>
					<p class="fmo-feature-description"><?php esc_html_e( 'Optimized for speed and performance. Compatible with WooCommerce HPOS and all caching plugins.', 'flexible-minimum-order' ); ?></p>
				</div>
				
				<div class="fmo-feature-card">
					<div class="fmo-feature-icon">🎨</div>
					<h3 class="fmo-feature-title"><?php esc_html_e( 'User Friendly', 'flexible-minimum-order' ); ?></h3>
					<p class="fmo-feature-description"><?php esc_html_e( 'Simple and intuitive admin interface. Enable/disable functionality with one click.', 'flexible-minimum-order' ); ?></p>
				</div>
			</div>
		</div>

		<div class="fmo-about-developer">
			<h2 class="fmo-section-title"><?php esc_html_e( 'About the Developer', 'flexible-minimum-order' ); ?></h2>
			<p class="fmo-section-subtitle"><?php esc_html_e( 'wpsupporting', 'flexible-minimum-order' ); ?></p>
			<p class="fmo-developer-description">
				<?php esc_html_e( 'I create high-quality, free WordPress plugins to help businesses grow. This plugin was created to solve a real problem that many WooCommerce store owners face.', 'flexible-minimum-order' ); ?>
			</p>
			<div class="fmo-developer-actions">
				<a href="https://wpsupporting.com" target="_blank" class="fmo-btn fmo-btn-primary">
					<?php esc_html_e( 'Visit Website', 'flexible-minimum-order' ); ?>
				</a>
				<a href="https://wpsupporting.com/contact" target="_blank" class="fmo-btn fmo-btn-secondary">
					<?php esc_html_e( 'Contact Me', 'flexible-minimum-order' ); ?>
				</a>
			</div>

			<div class="fmo-support-box">
				<div class="fmo-support-box-icon">🎫</div>
				<div class="fmo-support-box-content">
					<h3 class="fmo-support-box-title"><?php esc_html_e( 'Need Help? Open a Support Ticket', 'flexible-minimum-order' ); ?></h3>
					<p class="fmo-support-box-text">
						<?php esc_html_e( 'For bug reports, questions, or feature requests — visit the support portal. You need to register a free account before submitting a ticket. Registration is 100% free and takes less than a minute.', 'flexible-minimum-order' ); ?>
					</p>
					<a href="https://wpsupporting.com/support" target="_blank" class="fmo-btn fmo-btn-primary">
						<?php esc_html_e( 'Go to Support', 'flexible-minimum-order' ); ?>
					</a>
					<p class="fmo-support-box-note">
						🔑 <?php esc_html_e( 'Register a free account → Log in → Submit a ticket. 100% free, no credit card required.', 'flexible-minimum-order' ); ?>
					</p>
				</div>
			</div>
		</div>

	</div>

	<?php
