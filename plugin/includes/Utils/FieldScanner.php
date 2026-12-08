<?php
/**
 * Field Scanner - Scan WooCommerce default checkout fields
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Utils;

defined( 'ABSPATH' ) || exit;

/**
 * FieldScanner class
 */
class FieldScanner {
	/**
	 * Get default WooCommerce checkout fields
	 *
	 * @return array
	 */
	public static function get_default_fields() {
		if ( ! function_exists( 'WC' ) || ! WC()->checkout() ) {
			return array();
		}

		$checkout = WC()->checkout();
		$fields   = array(
			'billing'    => array(),
			'shipping'   => array(),
			'additional' => array(),
		);

		// Billing Fields.
		$billing_fields = $checkout->get_checkout_fields( 'billing' );
		if ( is_array( $billing_fields ) ) {
			$y_index = 0;
			foreach ( $billing_fields as $key => $field ) {
				$fields['billing'][] = self::convert_to_builder_format( $key, $field, 'billing', $y_index );
				$y_index++;
			}
		}

		// Shipping Fields.
		$shipping_fields = $checkout->get_checkout_fields( 'shipping' );
		if ( is_array( $shipping_fields ) ) {
			$y_index = 0;
			foreach ( $shipping_fields as $key => $field ) {
				$fields['shipping'][] = self::convert_to_builder_format( $key, $field, 'shipping', $y_index );
				$y_index++;
			}
		}

		// Additional Fields (Order).
		$order_fields = $checkout->get_checkout_fields( 'order' );
		if ( is_array( $order_fields ) ) {
			$y_index = 0;
			foreach ( $order_fields as $key => $field ) {
				$fields['additional'][] = self::convert_to_builder_format( $key, $field, 'additional', $y_index );
				$y_index++;
			}
		}

		return $fields;
	}

	/**
	 * Convert WooCommerce field format to Grid Layout format
	 *
	 * @param string $key     Field key.
	 * @param array  $field   Field data.
	 * @param string $section Section name.
	 * @param int    $y_index Y position.
	 * @return array
	 */
	private static function convert_to_builder_format( $key, $field, $section, $y_index ) {
		// Convert options from WC format to builder format.
		$options = array();
		if ( isset( $field['options'] ) && is_array( $field['options'] ) ) {
			foreach ( $field['options'] as $value => $label ) {
				$options[] = array(
					'value' => $value,
					'label' => $label,
				);
			}
		}

		return array(
			'x'            => 0,
			'y'            => $y_index,
			'w'            => 12,
			'h'            => 1,
			'i'            => $key,
			'settings'     => array(
				'name'           => $key,
				'label'          => isset( $field['label'] ) ? $field['label'] : '',
				'type'           => self::map_wc_type_to_builder( isset( $field['type'] ) ? $field['type'] : 'text' ),
				'field_type'     => isset( $field['type'] ) ? $field['type'] : 'text',
				'required'       => ! empty( $field['required'] ),
				'placeholder'    => isset( $field['placeholder'] ) ? $field['placeholder'] : '',
				'default'        => isset( $field['default'] ) ? $field['default'] : '',
				'enabled'        => true,
				'section'        => $section,
				'priority'       => isset( $field['priority'] ) ? $field['priority'] : 10,
				'class'          => isset( $field['class'] ) ? $field['class'] : array(),
				'options'        => $options,
			),
		);
	}

	/**
	 * Map WooCommerce field type to builder type
	 *
	 * @param string $wc_type WooCommerce field type.
	 * @return string
	 */
	private static function map_wc_type_to_builder( $wc_type ) {
		$map = array(
			'text'     => 'text',
			'email'    => 'email',
			'tel'      => 'tel',
			'textarea' => 'textarea',
			'select'   => 'select',
			'checkbox' => 'checkbox',
			'radio'    => 'radio',
			'country'  => 'select',
			'state'    => 'select',
		);

		return isset( $map[ $wc_type ] ) ? $map[ $wc_type ] : 'text';
	}
}

