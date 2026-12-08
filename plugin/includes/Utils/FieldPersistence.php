<?php
/**
 * Field Persistence - Handle field value persistence in customer session
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Utils;

defined( 'ABSPATH' ) || exit;

/**
 * FieldPersistence class
 * 
 * Handles persistence of global checkout fields in WC customer session
 * Product-specific fields are NOT persisted (intentionally)
 */
class FieldPersistence {

	/**
	 * Constructor
	 */
	public function __construct() {
		// Filter to restore field values from customer session.
		add_filter( 'woocommerce_checkout_get_value', array( $this, 'get_persisted_value' ), 10, 2 );

		// AJAX handlers for saving field values.
		add_action( 'wp_ajax_wcfep_save_field', array( $this, 'ajax_save_field' ) );
		add_action( 'wp_ajax_nopriv_wcfep_save_field', array( $this, 'ajax_save_field' ) );

		// Hook into checkout update to sync customer meta.
		add_action( 'woocommerce_checkout_update_customer', array( $this, 'sync_customer_meta' ), 10, 2 );
	}

	/**
	 * Check if field is a global field (should be persisted)
	 *
	 * @param string $field_key Field key.
	 * @return bool
	 */
	public function is_global_field( $field_key ) {
		// Only keys that belong to the saved checkout form may be stored.
		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			if ( empty( $saved_fields[ $section ] ) ) {
				continue;
			}

			foreach ( $saved_fields[ $section ] as $field ) {
				if ( empty( $field['settings']['name'] ) ) {
					continue;
				}
				
				$field_name = str_replace( ' ', '_', $field['settings']['name'] );
				
				if ( $field_name === $field_key ) {
					// Check if persistence is disabled for this field.
					if ( 'national_id' === ( $field['settings']['type'] ?? '' ) || ! empty( $field['settings']['disable_persistence'] ) ) {
						return false;
					}
					
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Get persisted field value from customer session
	 *
	 * @param mixed  $value Field value.
	 * @param string $input Field key.
	 * @return mixed
	 */
	public function get_persisted_value( $value, $input ) {
		// Only for global fields.
		if ( ! $this->is_global_field( $input ) ) {
			return $value;
		}

		// If already has a value from POST, use that.
		if ( ! empty( $_POST[ $input ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return $value;
		}

		// Try to get from WooCommerce session.
		if ( WC()->session ) {
			$persisted_value = WC()->session->get( '_wcfep_' . $input );
			
			if ( ! empty( $persisted_value ) ) {
				return $persisted_value;
			}
		}

		return $value;
	}

	/**
	 * AJAX handler to save field value to customer session
	 */
	public function ajax_save_field() {
		// Security check.
		check_ajax_referer( 'wcfep-checkout-nonce', 'nonce' );

		$field_key = isset( $_POST['field'] ) ? sanitize_text_field( wp_unslash( $_POST['field'] ) ) : '';
		$value     = isset( $_POST['value'] ) ? map_deep( wp_unslash( $_POST['value'] ), 'sanitize_textarea_field' ) : '';

		// Validate field key.
		if ( empty( $field_key ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid field', 'lumo-checkout-form-builder-lite' ) ) );
		}

		// Only save global fields.
		if ( ! $this->is_global_field( $field_key ) ) {
			wp_send_json_error( array( 'message' => __( 'This field is not persistable', 'lumo-checkout-form-builder-lite' ) ) );
		}

		// Get field settings for sanitization.
		$field_settings = $this->get_field_settings( $field_key );

		if ( ! $field_settings ) {
			wp_send_json_error( array( 'message' => __( 'Field not found', 'lumo-checkout-form-builder-lite' ) ) );
		}

		// Sanitize based on field type.
		$field_type = isset( $field_settings['type'] ) ? $field_settings['type'] : 'text';
		$value      = $this->sanitize_field_value( $value, $field_type );

		// Save to WooCommerce session (works for both logged in and guest users).
		if ( WC()->session ) {
			WC()->session->set( '_wcfep_' . $field_key, $value );
			wp_send_json_success( array( 'message' => __( 'Field saved', 'lumo-checkout-form-builder-lite' ) ) );
		} else {
			wp_send_json_error( array( 'message' => __( 'Customer session not found', 'lumo-checkout-form-builder-lite' ) ) );
		}
	}

	/**
	 * Get field settings by key
	 *
	 * @param string $field_key Field key.
	 * @return array|false
	 */
	private function get_field_settings( $field_key ) {
		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			if ( empty( $saved_fields[ $section ] ) ) {
				continue;
			}

			foreach ( $saved_fields[ $section ] as $field ) {
				$field_name = str_replace( ' ', '_', $field['settings']['name'] );
				if ( $field_name === $field_key ) {
					return $field['settings'];
				}
			}
		}

		return false;
	}

	/**
	 * Sanitize field value based on type
	 *
	 * @param mixed  $value Field value.
	 * @param string $type  Field type.
	 * @return mixed
	 */
	private function sanitize_field_value( $value, $type ) {
		if ( is_array( $value ) ) {
			return array_map( 'sanitize_text_field', $value );
		}

		switch ( $type ) {
			case 'email':
				return sanitize_email( $value );

			case 'textarea':
				return sanitize_textarea_field( $value );

			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * Sync customer meta when checkout is processed
	 *
	 * @param \WC_Customer $customer Customer object.
	 * @param array        $data     Posted data.
	 */
	public function sync_customer_meta( $customer, $data ) {
		// Clear session data after successful checkout.
		if ( WC()->session ) {
			$saved_fields = get_option( 'wcfep_checkout_fields', array() );

			if ( ! empty( $saved_fields ) ) {
				foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
					if ( empty( $saved_fields[ $section ] ) ) {
						continue;
					}

					foreach ( $saved_fields[ $section ] as $field ) {
						$field_key = str_replace( ' ', '_', $field['settings']['name'] );

						// Only for global fields.
						if ( ! $this->is_global_field( $field_key ) ) {
							continue;
						}

						// Clear from session after checkout.
						WC()->session->__unset( '_wcfep_' . $field_key );
					}
				}
			}
		}
	}

	/**
	 * Clear persisted field values (for testing or manual reset)
	 *
	 * @param string $field_key Optional. Specific field to clear, or empty to clear all.
	 */
	public function clear_persisted_values( $field_key = '' ) {
		if ( ! WC()->customer ) {
			return;
		}

		if ( ! empty( $field_key ) ) {
			// Clear specific field.
			WC()->customer->delete_meta_data( '_wcfep_' . $field_key );
		} else {
			// Clear all persisted fields.
			$saved_fields = get_option( 'wcfep_checkout_fields', array() );

			foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
				if ( empty( $saved_fields[ $section ] ) ) {
					continue;
				}

				foreach ( $saved_fields[ $section ] as $field ) {
					$field_name = str_replace( ' ', '_', $field['settings']['name'] );
					WC()->customer->delete_meta_data( '_wcfep_' . $field_name );
				}
			}
		}

		WC()->customer->save();
	}
}

