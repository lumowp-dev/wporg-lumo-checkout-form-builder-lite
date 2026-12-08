<?php
/**
 * Order Meta Box - Display custom fields in admin
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Order Meta Box Class
 */
class OrderMetaBox {

	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );
	}

	/**
	 * Styles for the order screen box.
	 *
	 * @param string $hook Current admin hook.
	 */
	public function enqueue_styles( $hook ) {
		unset( $hook );

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return;
		}

		$order_screen = class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' )
			&& wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
			? wc_get_page_screen_id( 'shop-order' )
			: 'shop_order';

		if ( $order_screen !== $screen->id ) {
			return;
		}

		wp_enqueue_style(
			'lumo-checkout-form-builder-lite-order-metabox',
			WCFEP_LITE_URL . 'assets/css/admin/order-metabox.css',
			array(),
			WCFEP_LITE_VERSION
		);
	}

	/**
	 * Add meta box
	 */
	public function add_meta_box() {
		$screen = class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' )
			&& wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
			? wc_get_page_screen_id( 'shop-order' )
			: 'shop_order';

		add_meta_box(
			'wcfep_custom_fields',
			__( 'Custom Checkout Fields', 'lumo-checkout-form-builder-lite' ),
			array( $this, 'render_meta_box' ),
			$screen,
			'normal',
			'default'
		);
	}

	/**
	 * Render meta box
	 *
	 * @param \WP_Post|\WC_Order $post_or_order Post or Order object.
	 */
	public function render_meta_box( $post_or_order ) {
		$order = $post_or_order instanceof \WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );

		if ( ! $order ) {
			return;
		}

		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		if ( empty( $saved_fields ) ) {
			echo '<p>' . esc_html__( 'No custom fields configured.', 'lumo-checkout-form-builder-lite' ) . '</p>';
			return;
		}

		$has_custom_fields = false;
		$custom_fields_data = array();

		// Collect all custom fields data.
		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			if ( empty( $saved_fields[ $section ] ) ) {
				continue;
			}

			foreach ( $saved_fields[ $section ] as $field ) {
				if ( empty( $field['settings'] ) || 'password' === ( $field['settings']['type'] ?? 'text' ) ) {
					continue;
				}

				// Skip default WooCommerce fields.
				$field_name = isset( $field['settings']['name'] ) ? $field['settings']['name'] : '';
				if ( 'account_password' === $field_name || $this->is_default_wc_field( str_replace( ' ', '_', $field_name ) ) ) {
					continue;
				}

				// Sanitize field key (replace spaces with underscores).
				$field_key = str_replace( ' ', '_', $field_name );
				$field_value = $order->get_meta( $field_key );

				if ( ! empty( $field_value ) || '0' === $field_value ) {
					$has_custom_fields = true;
					$custom_fields_data[] = array(
						'label' => isset( $field['settings']['label'] ) ? $field['settings']['label'] : $field_name,
						'value' => $field_value,
						'type'  => isset( $field['settings']['type'] ) ? $field['settings']['type'] : 'text',
						'key'   => $field_key,
						'settings' => $field['settings'],
					);
				}
			}
		}

		if ( ! $has_custom_fields ) {
			echo '<p>' . esc_html__( 'No custom field values found for this order.', 'lumo-checkout-form-builder-lite' ) . '</p>';
			return;
		}

		// Render custom fields.
		echo '<div class="wcfep-order-meta-box">';
		echo '<table class="wp-list-table widefat fixed striped">';
		echo '<thead><tr>';
		echo '<th style="width: 30%;">' . esc_html__( 'Field', 'lumo-checkout-form-builder-lite' ) . '</th>';
		echo '<th>' . esc_html__( 'Value', 'lumo-checkout-form-builder-lite' ) . '</th>';
		echo '</tr></thead>';
		echo '<tbody>';

		foreach ( $custom_fields_data as $field_data ) {
			echo '<tr>';
			echo '<td><strong>' . esc_html( $field_data['label'] ) . '</strong></td>';
			echo '<td>';

			// Display value based on field type.
			$field_text = is_array( $field_data['value'] ) ? implode( ', ', array_map( 'sanitize_text_field', $field_data['value'] ) ) : (string) $field_data['value'];
			echo nl2br( esc_html( $field_text ) );

			echo '</td>';
			echo '</tr>';
		}

		echo '</tbody>';
		echo '</table>';
		echo '</div>';

		// Add custom CSS for better styling.
	}




	/**
	 * Check if field is a default WooCommerce field
	 *
	 * @param string $field_name Field name.
	 * @return bool
	 */
	private function is_default_wc_field( $field_name ) {
		$default_fields = array(
			'billing_first_name',
			'billing_last_name',
			'billing_company',
			'billing_address_1',
			'billing_address_2',
			'billing_city',
			'billing_state',
			'billing_postcode',
			'billing_country',
			'billing_email',
			'billing_phone',
			'shipping_first_name',
			'shipping_last_name',
			'shipping_company',
			'shipping_address_1',
			'shipping_address_2',
			'shipping_city',
			'shipping_state',
			'shipping_postcode',
			'shipping_country',
			'shipping_phone',
			'order_comments',
		);

		return in_array( $field_name, $default_fields, true );
	}
}

