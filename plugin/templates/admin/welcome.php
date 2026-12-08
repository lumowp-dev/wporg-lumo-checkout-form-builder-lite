<?php
/**
 * Welcome Page Template
 *
 * First-time installation welcome screen
 *
 * @package WCFEP_Lite\Admin\Views
 * @since 8.7.0
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="wcfep-welcome-wrap">
	<div class="wcfep-welcome-container">
		<!-- Left Side: Features -->
		<div class="wcfep-welcome-content">
			<div class="wcfep-welcome-header">
				<span class="wcfep-welcome-badge"><?php esc_html_e( 'Welcome to', 'lumo-checkout-form-builder-lite' ); ?></span>
				<h1 class="wcfep-welcome-title">Lumo Checkout Form Builder</h1>
				<p class="wcfep-welcome-subtitle"><?php esc_html_e( 'Rearrange billing, shipping and additional checkout fields with a drag and drop builder.', 'lumo-checkout-form-builder-lite' ); ?></p>
			</div>

			<div class="wcfep-welcome-features">
				<div class="wcfep-feature-item">
					<div class="wcfep-feature-icon wcfep-feature-icon-purple">
						<span class="dashicons dashicons-move"></span>
					</div>
					<div class="wcfep-feature-text">
						<h3><?php esc_html_e( 'Drag & Drop Builder', 'lumo-checkout-form-builder-lite' ); ?></h3>
						<p><?php esc_html_e( 'Easily reorder and organize your checkout fields with intuitive drag and drop interface.', 'lumo-checkout-form-builder-lite' ); ?></p>
					</div>
				</div>

				<div class="wcfep-feature-item">
					<div class="wcfep-feature-icon wcfep-feature-icon-green">
						<span class="dashicons dashicons-plus-alt2"></span>
					</div>
					<div class="wcfep-feature-text">
						<h3><?php esc_html_e( 'Custom Fields', 'lumo-checkout-form-builder-lite' ); ?></h3>
						<p><?php esc_html_e( 'Add text, email, phone, textarea, select, checkbox and radio fields.', 'lumo-checkout-form-builder-lite' ); ?></p>
					</div>
				</div>

				<div class="wcfep-feature-item">
					<div class="wcfep-feature-icon wcfep-feature-icon-blue">
						<span class="dashicons dashicons-randomize"></span>
					</div>
					<div class="wcfep-feature-text">
						<h3><?php esc_html_e( 'Billing and Shipping', 'lumo-checkout-form-builder-lite' ); ?></h3>
						<p><?php esc_html_e( 'Edit the billing, shipping and additional sections on the same screen.', 'lumo-checkout-form-builder-lite' ); ?></p>
					</div>
				</div>

				<div class="wcfep-feature-item">
					<div class="wcfep-feature-icon wcfep-feature-icon-orange">
						<span class="dashicons dashicons-products"></span>
					</div>
					<div class="wcfep-feature-text">
						<h3><?php esc_html_e( 'Orders and Emails', 'lumo-checkout-form-builder-lite' ); ?></h3>
						<p><?php esc_html_e( 'Custom field values show on the order screen and in WooCommerce emails.', 'lumo-checkout-form-builder-lite' ); ?></p>
					</div>
				</div>

				<div class="wcfep-feature-item">
					<div class="wcfep-feature-icon wcfep-feature-icon-pink">
						<span class="dashicons dashicons-block-default"></span>
					</div>
					<div class="wcfep-feature-text">
						<h3><?php esc_html_e( 'Block Checkout Support', 'lumo-checkout-form-builder-lite' ); ?></h3>
						<p><?php esc_html_e( 'Full compatibility with WooCommerce Block Checkout and Classic Checkout.', 'lumo-checkout-form-builder-lite' ); ?></p>
					</div>
				</div>

				<div class="wcfep-feature-item">
					<div class="wcfep-feature-icon wcfep-feature-icon-cyan">
						<span class="dashicons dashicons-upload"></span>
					</div>
					<div class="wcfep-feature-text">
						<h3><?php esc_html_e( 'Show or Hide', 'lumo-checkout-form-builder-lite' ); ?></h3>
						<p><?php esc_html_e( 'Turn a field off and it leaves both classic checkout and the checkout block.', 'lumo-checkout-form-builder-lite' ); ?></p>
					</div>
				</div>
			</div>

			<div class="wcfep-welcome-actions">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . WCFEP_LITE_PLUGIN_SLUG ) ); ?>" class="wcfep-welcome-btn wcfep-welcome-btn-primary">
					<span class="dashicons dashicons-arrow-right-alt"></span>
					<?php esc_html_e( 'Start Customizing', 'lumo-checkout-form-builder-lite' ); ?>
				</a>
				<a href="https://lumowp.com/" target="_blank" class="wcfep-welcome-btn wcfep-welcome-btn-secondary">
					<?php esc_html_e( 'Visit Lumo WP', 'lumo-checkout-form-builder-lite' ); ?>
				</a>
			</div>
		</div>

		<!-- Right Side: Mascot Image -->
		<div class="wcfep-welcome-image">
			<img src="<?php echo esc_url( WCFEP_LITE_URL . 'assets/img/int.webp' ); ?>" alt="Lumo Checkout Form Builder">
		</div>
	</div>

	<div class="wcfep-welcome-footer">
		<p><?php esc_html_e( 'Made with', 'lumo-checkout-form-builder-lite' ); ?> <span class="wcfep-heart">&hearts;</span> <?php esc_html_e( 'by', 'lumo-checkout-form-builder-lite' ); ?> <a href="https://lumowp.com" target="_blank">Lumo WP Group</a></p>
	</div>
</div>
