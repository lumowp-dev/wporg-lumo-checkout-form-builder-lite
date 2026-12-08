<?php
/**
 * Block Integration - Register and enqueue block assets
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Integration;

use Automattic\WooCommerce\Blocks\Integrations\IntegrationInterface;

defined( 'ABSPATH' ) || exit;

/**
 * BlockIntegration class - Implements WooCommerce Blocks Integration Interface
 */
class BlockIntegration implements IntegrationInterface {
	/**
	 * The name of the integration.
	 *
	 * @return string
	 */
	public function get_name() {
		return 'wcfep-checkout-fields';
	}

	/**
	 * When called invokes any initialization/setup for the integration.
	 */
	public function initialize() {
		$this->register_frontend_scripts();
		$this->register_editor_scripts();
	}

	/**
	 * Register frontend scripts
	 */
	private function register_frontend_scripts() {
		// V2: Direct DOM injection approach.
		$script_path = '/assets/js/blocks/checkout-frontend-v2.js';
		$script_url  = WCFEP_LITE_URL . $script_path;

		wp_register_script(
			'wcfep-checkout-blocks-frontend',
			$script_url,
			array( 'wc-blocks-checkout', 'wc-blocks-data-store', 'wp-data' ),
			WCFEP_LITE_VERSION,
			true
		);

		wp_register_style(
			'wcfep-checkout-blocks-frontend',
			WCFEP_LITE_URL . 'assets/css/blocks/checkout-frontend.css',
			array( 'dashicons' ),
			WCFEP_LITE_VERSION
		);
	}

	/**
	 * Register editor scripts
	 */
	private function register_editor_scripts() {
		$script_path       = '/assets/js/blocks/checkout-editor.js';
		$script_url        = WCFEP_LITE_URL . $script_path;
		$script_asset_path = WCFEP_LITE_PATH . 'assets/js/blocks/checkout-editor.asset.php';
		$script_asset      = file_exists( $script_asset_path )
			? require $script_asset_path
			: array(
				'dependencies' => array(),
				'version'      => WCFEP_LITE_VERSION,
			);

		wp_register_script(
			'wcfep-checkout-blocks-editor',
			$script_url,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);
	}

	/**
	 * Returns an array of script handles to enqueue in the frontend context.
	 *
	 * @return string[]
	 */
	public function get_script_handles() {
		// Localize here, not during init, so translations and the cart are available.
		wp_localize_script(
			'wcfep-checkout-blocks-frontend',
			'wcfepBlockIntegrationData',
			$this->get_script_data()
		);

		return array( 'wcfep-checkout-blocks-frontend' );
	}

	/**
	 * Returns an array of script handles to enqueue in the editor context.
	 *
	 * @return string[]
	 */
	public function get_editor_script_handles() {
		return array( 'wcfep-checkout-blocks-editor' );
	}

	/**
	 * Returns an array of style handles to enqueue in the frontend context.
	 *
	 * @return string[]
	 */
	public function get_style_handles() {
		return array( 'wcfep-checkout-blocks-frontend' );
	}

	/**
	 * An array of key, value pairs of data made available to the block on the client side.
	 *
	 * @return array
	 */
	public function get_script_data() {
		$saved_fields = get_option( 'wcfep_checkout_fields', array() );
		$custom_fields = array();
		$persisted_values = array(); // Store persisted field values.

		// 1. Add global custom fields
		if ( ! empty( $saved_fields ) ) {
			// Flatten all fields from all sections.
			foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
				if ( empty( $saved_fields[ $section ] ) ) {
					continue;
				}

				// Sort fields by y then x position.
				$section_fields = $saved_fields[ $section ];
				usort(
					$section_fields,
					function( $a, $b ) {
						$y_a = isset( $a['y'] ) ? intval( $a['y'] ) : 0;
						$y_b = isset( $b['y'] ) ? intval( $b['y'] ) : 0;
						if ( $y_a !== $y_b ) {
							return $y_a - $y_b;
						}
						$x_a = isset( $a['x'] ) ? intval( $a['x'] ) : 0;
						$x_b = isset( $b['x'] ) ? intval( $b['x'] ) : 0;
						return $x_a - $x_b;
					}
				);

				foreach ( $section_fields as $field ) {
					if ( empty( $field['settings']['enabled'] ) ) {
						continue;
					}

					// IMPORTANT: Use the same normalization as CheckoutFields::modify_checkout_fields()
					$field_key = str_replace( ' ', '_', $field['settings']['name'] );
					$field_type = isset( $field['settings']['type'] ) ? (string) $field['settings']['type'] : 'text';

					if ( ! \WCFEP_Lite\Core\Features::is_type_allowed( $field_type ) ) {
						continue;
					}
					
					// Skip default WooCommerce fields.
					$default_fields = array(
						'billing_first_name',
						'billing_last_name',
						'billing_company',
						'billing_country',
						'billing_address_1',
						'billing_address_2',
						'billing_city',
						'billing_state',
						'billing_postcode',
						'billing_phone',
						'billing_email',
						'shipping_first_name',
						'shipping_last_name',
						'shipping_company',
						'shipping_country',
						'shipping_phone',
						'shipping_address_1',
						'shipping_address_2',
						'shipping_city',
						'shipping_state',
						'shipping_postcode',
						'order_comments',
					);

					if ( in_array( $field_key, $default_fields, true ) ) {
						continue;
					}

				// Get width class for this field.
				$width_class = $this->get_field_width_class( $field, $section_fields );

				$field_data = array(
					'label'              => isset( $field['settings']['label'] ) ? $field['settings']['label'] : '',
					'type'               => $field_type,
					'required'           => ! empty( $field['settings']['required'] ),
					'placeholder'        => isset( $field['settings']['placeholder'] ) ? $field['settings']['placeholder'] : '',
					'default'            => isset( $field['settings']['default'] ) ? $field['settings']['default'] : '',
					'options'            => isset( $field['settings']['options'] ) ? $field['settings']['options'] : array(),
					'section'            => $section,
					'disable_persistence' => ! empty( $field['settings']['disable_persistence'] ),
					'x'                  => isset( $field['x'] ) ? intval( $field['x'] ) : 0,
					'y'                  => isset( $field['y'] ) ? intval( $field['y'] ) : 0,
					'w'                  => isset( $field['w'] ) ? intval( $field['w'] ) : 12,
					'width_class'        => $width_class,
				);

				$custom_fields[ $field_key ] = $field_data;
				
				// Get persisted value from WC session (for global fields only).
				if ( WC()->session ) {
					$persisted_value = WC()->session->get( '_wcfep_' . $field_key );
					
					if ( ! empty( $persisted_value ) ) {
						$persisted_values[ $field_key ] = $persisted_value;
					}
				}
				}
			}
		}

		// Check if notice was dismissed forever.
		$notice_dismissed = false;
		if ( current_user_can( 'manage_options' ) ) {
			$notice_dismissed = get_user_meta( get_current_user_id(), 'wcfep_block_notice_dismissed', true ) === '1';
			
			// Also check global setting.
			$global_settings = get_option( 'wcfep_general_settings', array() );
			if ( ! empty( $global_settings['hide_block_notice'] ) ) {
				$notice_dismissed = true;
			}
		}

		return array(
			'customFields'           => $custom_fields,
			'nativeFields'           => CoreFieldVisibility::native_field_settings(),
			'persistedValues'        => $persisted_values,
			'ajaxUrl'                => admin_url( 'admin-ajax.php' ),
			'checkoutNonce'          => wp_create_nonce( 'wcfep-checkout-nonce' ),
			'persistEnabled'         => \WCFEP_Lite\Core\Features::enabled( 'persistence' ),
			'persistDebounce'        => 1000, // 1 second debounce.
			'isAdmin'                => current_user_can( 'manage_options' ),
			'classicShortcode'       => '[woocommerce_checkout]',
			'createClassicNonce'     => wp_create_nonce( 'wcfep_create_classic_checkout' ),
			'createClassicBtnText'   => __( 'Create Classic Checkout For Me!', 'lumo-checkout-form-builder-lite' ),
			'createClassicCreating'  => __( 'Creating...', 'lumo-checkout-form-builder-lite' ),
			'dismissNoticeNonce'     => wp_create_nonce( 'wcfep_dismiss_block_notice' ),
			'noticeDismissedForever' => $notice_dismissed,
			'hideOrderNotes'         => CoreFieldVisibility::hides_order_notes(),
		);
	}

	/**
	 * Get CSS class based on field width (w property from grid layout)
	 * Only two options: Half (6) or Full (12)
	 *
	 * @param array $field         Current field.
	 * @param array $section_fields All fields in the section (unused but kept for API compatibility).
	 * @return string CSS class.
	 */
	private function get_field_width_class( $field, $section_fields ) {
		$w = \WCFEP_Lite\Utils\FieldLayout::width( $field );
		$x = isset( $field['x'] ) ? intval( $field['x'] ) : 0;

		// Snap width to 6 or 12.
		$w = ( $w <= 6 ) ? 6 : 12;

		// Full width.
		if ( 12 === $w ) {
			return 'wide';
		}

		// Half width - determine if first or last based on x position.
		if ( $x >= 6 ) {
			return 'last';
		}

		return 'first';
	}

}

