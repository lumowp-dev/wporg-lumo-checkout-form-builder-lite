<?php
/**
 * Settings Controller
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Admin\Controllers;

defined( 'ABSPATH' ) || exit;

/**
 * SettingsController class
 */
class SettingsController {
	/**
	 * Render settings page
	 */
	public function render() {
		if ( ! \WCFEP_Lite\Core\Capabilities::current_user_can_manage( 'settings' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'lumo-checkout-form-builder-lite' ) );
		}

		if ( ! \WCFEP_Lite\Core\Capabilities::is_woocommerce_active() ) {
			echo '<div class="wrap"><div class="notice notice-error"><p>';
			echo wp_kses_post(
				sprintf(
					/* translators: %s: Plugin name */
					__( '<strong>%s</strong> requires WooCommerce to be installed and activated.', 'lumo-checkout-form-builder-lite' ),
					'Lumo Checkout Form Builder Lite'
				)
			);
			echo '</p></div></div>';
			return;
		}

		// Handle reset to default. Nonce is checked before any field data is used.
		if ( isset( $_POST['wcfep_reset_fields'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			check_admin_referer( 'wcfep_reset_fields' );
			$this->reset_to_default();
			// Redirect to avoid resubmission.
			wp_safe_redirect( add_query_arg( 'reset', '1', admin_url( 'admin.php?page=' . \WCFEP_LITE_PLUGIN_SLUG ) ) );
			exit;
		}

		// Handle save. Nonce is checked before any field data is used.
		if ( isset( $_POST['wcfep_save_fields'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			check_admin_referer( 'wcfep_save_fields' );
			$this->save_fields();
			// Redirect to avoid resubmission.
			wp_safe_redirect( add_query_arg( 'saved', '1', admin_url( 'admin.php?page=' . \WCFEP_LITE_PLUGIN_SLUG ) ) );
			exit;
		}

		// Show success message if redirected after save.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['saved'] ) && '1' === $_GET['saved'] ) {
			$this->add_admin_notice( 'success', __( 'Fields saved successfully!', 'lumo-checkout-form-builder-lite' ) );
		}

		// Show reset message if redirected after reset.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['reset'] ) && '1' === $_GET['reset'] ) {
			$this->add_admin_notice( 'success', __( 'All fields have been reset to WooCommerce defaults successfully!', 'lumo-checkout-form-builder-lite' ) );
		}

		// Include view.
		include WCFEP_LITE_PATH . 'includes/Admin/Views/Settings.php';
	}

	/**
	 * Save fields
	 */
	private function save_fields() {
		check_admin_referer( 'wcfep_save_fields' );

		// The JSON string is cleaned here. Each field setting is sanitized after decode.
		$fields_data = isset( $_POST['wcfep_fields_data'] ) ? sanitize_textarea_field( wp_unslash( $_POST['wcfep_fields_data'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( '' === $fields_data ) {
			$this->add_admin_notice( 'error', __( 'No data to save.', 'lumo-checkout-form-builder-lite' ) );
			return;
		}

		$fields = json_decode( $fields_data, true );

		if ( json_last_error() !== JSON_ERROR_NONE || ! is_array( $fields ) ) {
			$this->add_admin_notice( 'error', __( 'Invalid data format.', 'lumo-checkout-form-builder-lite' ) );
			return;
		}

		update_option( 'wcfep_checkout_fields', \WCFEP_Lite\Core\Features::sanitize_saved_fields( $fields ) );
	}

	/**
	 * Reset fields to WooCommerce defaults
	 * 
	 * This will delete all custom fields and restore only WooCommerce default fields
	 */
	private function reset_to_default() {
		// Delete the custom fields option completely.
		delete_option( 'wcfep_checkout_fields' );

		// Scan and load WooCommerce default fields.
		$default_fields = \WCFEP_Lite\Utils\FieldScanner::get_default_fields();

		// Save the default fields.
		if ( ! empty( $default_fields ) ) {
			update_option( 'wcfep_checkout_fields', $default_fields );
		}
	}

	/**
	 * Add admin notice
	 *
	 * @param string $type    Notice type (success/error/warning/info).
	 * @param string $message Notice message.
	 */
	private function add_admin_notice( $type, $message ) {
		add_settings_error(
			'wcfep_messages',
			'wcfep_message',
			$message,
			$type
		);
	}
}

