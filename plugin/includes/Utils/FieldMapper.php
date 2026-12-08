<?php
/**
 * Field Mapper Utility
 *
 * Maps custom field names to WooCommerce standard fields
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Utils;

defined( 'ABSPATH' ) || exit;

/**
 * Field Mapper Class
 */
class FieldMapper {

	/**
	 * Get WooCommerce standard field mappings
	 *
	 * @return array
	 */
	public static function get_standard_fields() {
		return array(
			// Billing Fields.
			'billing_first_name' => array(
				'label'   => __( 'First Name', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'billing',
			),
			'billing_last_name'  => array(
				'label'   => __( 'Last Name', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'billing',
			),
			'billing_company'    => array(
				'label'   => __( 'Company', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'billing',
			),
			'billing_address_1'  => array(
				'label'   => __( 'Address Line 1', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'billing',
			),
			'billing_address_2'  => array(
				'label'   => __( 'Address Line 2', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'billing',
			),
			'billing_city'       => array(
				'label'   => __( 'City', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'billing',
			),
			'billing_state'      => array(
				'label'   => __( 'State / County', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'billing',
			),
			'billing_postcode'   => array(
				'label'   => __( 'Postcode / ZIP', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'billing',
			),
			'billing_country'    => array(
				'label'   => __( 'Country', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'select',
				'section' => 'billing',
			),
			'billing_email'      => array(
				'label'   => __( 'Email', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'email',
				'section' => 'billing',
			),
			'billing_phone'      => array(
				'label'   => __( 'Phone', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'tel',
				'section' => 'billing',
			),

			// Shipping Fields.
			'shipping_first_name' => array(
				'label'   => __( 'First Name (Shipping)', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'shipping',
			),
			'shipping_last_name'  => array(
				'label'   => __( 'Last Name (Shipping)', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'shipping',
			),
			'shipping_company'    => array(
				'label'   => __( 'Company (Shipping)', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'shipping',
			),
			'shipping_address_1'  => array(
				'label'   => __( 'Address Line 1 (Shipping)', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'shipping',
			),
			'shipping_address_2'  => array(
				'label'   => __( 'Address Line 2 (Shipping)', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'shipping',
			),
			'shipping_city'       => array(
				'label'   => __( 'City (Shipping)', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'shipping',
			),
			'shipping_state'      => array(
				'label'   => __( 'State / County (Shipping)', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'shipping',
			),
			'shipping_postcode'   => array(
				'label'   => __( 'Postcode / ZIP (Shipping)', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'shipping',
			),
			'shipping_country'    => array(
				'label'   => __( 'Country (Shipping)', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'select',
				'section' => 'shipping',
			),

			'shipping_phone'      => array(
				'label'   => __( 'Phone (Shipping)', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'tel',
				'section' => 'shipping',
			),

			// Account Fields.
			'account_username'   => array(
				'label'   => __( 'Account Username', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'text',
				'section' => 'additional',
			),
			'account_password'   => array(
				'label'   => __( 'Account Password', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'password',
				'section' => 'additional',
			),

			// Order Fields.
			'order_comments'     => array(
				'label'   => __( 'Order Notes', 'lumo-checkout-form-builder-lite' ),
				'type'    => 'textarea',
				'section' => 'additional',
			),
		);
	}

	/**
	 * Check if field is a WooCommerce standard field
	 *
	 * @param string $field_key Field key.
	 * @return bool
	 */
	public static function is_standard_field( $field_key ) {
		$standard_fields = self::get_standard_fields();
		return isset( $standard_fields[ $field_key ] );
	}

	/**
	 * Detect if a field name matches a standard WooCommerce field
	 * Only stable WooCommerce field names are storage aliases
	 *
	 * @param string $field_name  Field name from form builder.
	 * @param string $field_label Field label.
	 * @param string $section     Field section (billing/shipping/additional).
	 * @return string|false WooCommerce field key or false
	 */
	public static function detect_standard_field( $field_name, $field_label, $section ) {
		$standard_fields = self::get_standard_fields();

		// First: Check exact field name match.
		$normalized_name = str_replace( ' ', '_', strtolower( $field_name ) );
		
		foreach ( $standard_fields as $wc_field_key => $wc_field_data ) {
			if ( $normalized_name === $wc_field_key ) {
				return $wc_field_key;
			}
		}

		// Labels are presentation, not storage identities. A custom label such as
		// "Company registration" must never overwrite the native company/address.
		return false;
	}

	/**
	 * Save value to appropriate WooCommerce field or order meta
	 *
	 * @param \WC_Order $order      Order object.
	 * @param string    $field_key  Field key.
	 * @param string    $field_name Field name from form builder.
	 * @param string    $field_label Field label.
	 * @param string    $section    Field section.
	 * @param mixed     $value      Field value.
	 */
	public static function save_field_value( $order, $field_key, $field_name, $field_label, $section, $value ) {
		// Try to detect if this is a standard WooCommerce field.
		$wc_field_key = self::detect_standard_field( $field_name, $field_label, $section );

		if ( $wc_field_key ) {
			// This is a standard field - save to order properties.
			switch ( $wc_field_key ) {
				case 'billing_first_name':
					$order->set_billing_first_name( $value );
					break;
				case 'billing_last_name':
					$order->set_billing_last_name( $value );
					break;
				case 'billing_company':
					$order->set_billing_company( $value );
					break;
				case 'billing_address_1':
					$order->set_billing_address_1( $value );
					break;
				case 'billing_address_2':
					$order->set_billing_address_2( $value );
					break;
				case 'billing_city':
					$order->set_billing_city( $value );
					break;
				case 'billing_state':
					$order->set_billing_state( $value );
					break;
				case 'billing_postcode':
					$order->set_billing_postcode( $value );
					break;
				case 'billing_country':
					$order->set_billing_country( $value );
					break;
				case 'billing_email':
					$order->set_billing_email( $value );
					break;
				case 'billing_phone':
					$order->set_billing_phone( $value );
					break;
				case 'shipping_first_name':
					$order->set_shipping_first_name( $value );
					break;
				case 'shipping_last_name':
					$order->set_shipping_last_name( $value );
					break;
				case 'shipping_company':
					$order->set_shipping_company( $value );
					break;
				case 'shipping_address_1':
					$order->set_shipping_address_1( $value );
					break;
				case 'shipping_address_2':
					$order->set_shipping_address_2( $value );
					break;
				case 'shipping_city':
					$order->set_shipping_city( $value );
					break;
				case 'shipping_state':
					$order->set_shipping_state( $value );
					break;
				case 'shipping_postcode':
					$order->set_shipping_postcode( $value );
					break;
				case 'shipping_phone':
					if ( method_exists( $order, 'set_shipping_phone' ) ) {
						$order->set_shipping_phone( $value );
					} else {
						// Preserve the existing custom-meta identity on older WooCommerce objects.
						$order->update_meta_data( $field_key, $value );
					}
					break;
				case 'shipping_country':
					$order->set_shipping_country( $value );
					break;
				case 'account_username':
					$order->update_meta_data( '_account_username', $value );
					break;
				case 'account_password':
					// WooCommerce owns account creation; never duplicate passwords in order meta.
					return;
				case 'order_comments':
					$order->set_customer_note( $value );
					break;
				default:
					// Fallback to meta.
					$order->update_meta_data( $field_key, $value );
					break;
			}
		} else {
			// Custom field - save to order meta.
			$order->update_meta_data( $field_key, $value );
		}
	}
}

