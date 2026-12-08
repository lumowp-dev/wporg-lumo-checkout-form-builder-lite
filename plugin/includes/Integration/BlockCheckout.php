<?php
/**
 * Block Checkout Integration
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Integration;

use Automattic\WooCommerce\StoreApi\Schemas\V1\CheckoutSchema;
use Automattic\WooCommerce\StoreApi\StoreApi;
use Automattic\WooCommerce\StoreApi\Schemas\ExtendSchema;

defined( 'ABSPATH' ) || exit;

/**
 * BlockCheckout class - Integrates with WooCommerce Block-Based Checkout
 */
class BlockCheckout {
	/**
	 * Custom fields schema
	 *
	 * @var array
	 */
	private $custom_fields = array();

	/** Values from the current authenticated request, for the response schema. */
	private $submitted_values = array();

	/**
	 * Constructor
	 */
	public function __construct() {
		// Check if WooCommerce Blocks is available.
		if ( ! class_exists( '\Automattic\WooCommerce\StoreApi\StoreApi' ) ) {
			return;
		}

		// Load custom fields.
		$this->load_custom_fields();

		// Hide core address fields the builder turned off.
		new CoreFieldVisibility();

		// Register hooks.
		if ( did_action( 'woocommerce_blocks_loaded' ) ) {
			$this->register_integrations();
		} else {
			add_action( 'woocommerce_blocks_loaded', array( $this, 'register_integrations' ) );
		}
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'update_order_meta' ), 20, 2 );
		add_action( 'woocommerce_blocks_checkout_enqueue_data', array( $this, 'enqueue_block_data' ) );
		
		// Add field validation.
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'validate_fields' ), 10, 2 );
	}

	/**
	 * Load custom fields from options
	 */
	private function load_custom_fields() {
		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		if ( empty( $saved_fields ) ) {
			return;
		}

		// Flatten all fields from all sections.
		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			if ( empty( $saved_fields[ $section ] ) ) {
				continue;
			}

			foreach ( $saved_fields[ $section ] as $field ) {
				if ( empty( $field['settings']['enabled'] ) ) {
					continue;
				}

				$field_type = isset( $field['settings']['type'] ) ? (string) $field['settings']['type'] : 'text';
				if ( ! \WCFEP_Lite\Core\Features::is_type_allowed( $field_type ) ) {
					continue;
				}

				$field_key = str_replace( ' ', '_', (string) $field['settings']['name'] );
				
				// Skip default WooCommerce fields (they're handled by core blocks).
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

				$field['section'] = $section;
				$this->custom_fields[ $field_key ] = $field;
			}
		}
	}

	/**
	 * Register StoreAPI integrations
	 */
	public function register_integrations() {
		// Extend checkout schema to include our custom fields.
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => CheckoutSchema::IDENTIFIER,
				'namespace'       => 'wcfep',
				'data_callback'   => array( $this, 'extend_checkout_data' ),
				'schema_callback' => array( $this, 'extend_checkout_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/** Schema includes product fields without treating them as global fields. */
	private function schema_fields(): array {
		$fields = $this->custom_fields;
		return $fields;
	}

	/** Read the authenticated Store API request, not PHP form-only globals. */
	private function request_values( $request ): array {
		$extensions = $request instanceof \WP_REST_Request ? $request->get_param( 'extensions' ) : array();
		return is_array( $extensions ) && isset( $extensions['wcfep'] ) && is_array( $extensions['wcfep'] ) ? $extensions['wcfep'] : array();
	}

	/** Zero is a legitimate answer; an unchecked required checkbox is not. */
	private function empty_value( $value, string $type ): bool {
		return null === $value || '' === $value || array() === $value || ( 'checkbox' === $type && in_array( $value, array( false, 0, '0' ), true ) );
	}

	/**
	 * Extend checkout data callback
	 *
	 * @return array
	 */
	public function extend_checkout_data() {
		$data = array();

		foreach ( $this->custom_fields as $field_key => $field ) {
			$field_type = isset( $field['settings']['type'] ) ? (string) $field['settings']['type'] : 'text';
			$raw        = '';

			$raw = $this->submitted_values[ $field_key ] ?? '';
			if ( ! array_key_exists( $field_key, $this->submitted_values ) && function_exists( 'WC' ) && WC()->session && 'password' !== $field_type ) {
				$raw = WC()->session->get( '_wcfep_' . $field_key, '' );
			}
			if ( 'checkbox' === $field_type ) {
				$raw = in_array( $raw, array( true, 1, '1' ), true );
			} elseif ( in_array( $field_type, array( 'checkboxes', 'multiselect' ), true ) && ! is_array( $raw ) ) {
				$raw = array();
			}

			$data[ $field_key ] = 'checkbox' === $field_type ? (bool) $raw : $this->sanitize_extension_value( $raw, $field_type );
		}

		return $data;
	}

	/**
	 * Extend checkout schema callback
	 *
	 * @return array
	 */
	public function extend_checkout_schema() {
		$schema = array();

		foreach ( $this->schema_fields() as $field_key => $field ) {
			$field_type    = isset( $field['settings']['type'] ) ? $field['settings']['type'] : 'text';
			$is_required   = ! empty( $field['settings']['required'] );

			$schema_type = ( 'checkbox' === $field_type ) ? 'boolean' : 'string';

			$property_schema = array(
				'description' => isset( $field['settings']['label'] ) ? sanitize_text_field( (string) $field['settings']['label'] ) : '',
				'type'        => array_merge( (array) $schema_type, array( 'null' ) ),
				'context'     => array( 'view', 'edit' ),
				'required'    => false,
				'arg_options' => array(
					'sanitize_callback' => static function ( $value ) use ( $field_type ) {
						return $value; // Type validation belongs to the Store API schema.
					},
				),
			);
			if ( 'array' === $schema_type ) {
				$property_schema['items'] = array( 'type' => 'string' );
			}
			$schema[ $field_key ] = $property_schema;
		}

		return $schema;
	}

	/**
	 * Sanitize field value based on type
	 *
	 * @param mixed $value Field value.
	 * @return mixed
	 */
	public function sanitize_field_value( $value ) {
		return $this->sanitize_extension_value( $value, 'text' );
	}

	/**
	 * Sanitize one Store API extension value for a known field type.
	 *
	 * @param mixed  $value Field value.
	 * @param string $type  Field type slug.
	 * @return string
	 */
	private function sanitize_extension_value( $value, string $type ): string {
		if ( is_array( $value ) ) {
			$value = implode( ', ', array_map( 'sanitize_text_field', $value ) );
		}
		$value = (string) $value;
		if ( 'email' === $type ) {
			return sanitize_email( $value );
		}
		if ( 'textarea' === $type ) {
			return sanitize_textarea_field( $value );
		}
		return sanitize_text_field( $value );
	}

	/**
	 * Validate fields during checkout
	 *
	 * @param \WC_Order $order   Order object.
	 * @param \WP_REST_Request $request Request object.
	 */
	public function validate_fields( $order, $request ) {
		// PATCH/PUT update an in-progress draft, not the complete checkout form.
		if ( $request instanceof \WP_REST_Request && 'POST' !== strtoupper( $request->get_method() ) ) {
			return;
		}
		if ( empty( $this->custom_fields ) ) {
			return;
		}

		$field_values = $this->request_values( $request );

		foreach ( $this->custom_fields as $field_key => $field ) {
			$is_required = ! empty( $field['settings']['required'] );
			$field_label = isset( $field['settings']['label'] ) ? $field['settings']['label'] : $field_key;
			$field_value = $field_values[ $field_key ] ?? '';
			$field_type = isset( $field['settings']['type'] ) ? (string) $field['settings']['type'] : 'text';

			// Required field validation.
			if ( $is_required && $this->empty_value( $field_value, $field_type ) ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
					'wcfep_required_field',
					sprintf(
						/* translators: %s: field label */
						esc_html__( '%s is a required field.', 'lumo-checkout-form-builder-lite' ),
						esc_html( $field_label )
					),
					400
				);
			}

			// Type-specific validation.
			$field_type = isset( $field['settings']['type'] ) ? $field['settings']['type'] : 'text';
			
			// Skip empty non-required fields.
			if ( $this->empty_value( $field_value, $field_type ) ) {
				continue;
			}

			// Email validation.
			if ( 'email' === $field_type && ! is_email( $field_value ) ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
					'wcfep_invalid_email',
					sprintf(
						/* translators: %s: field label */
						esc_html__( '%s is not a valid email address.', 'lumo-checkout-form-builder-lite' ),
						esc_html( $field_label )
					),
					400
				);
			}

			// Phone validation.
			if ( 'tel' === $field_type && ! \WC_Validation::is_phone( $field_value ) ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
					'wcfep_invalid_phone',
					sprintf(
						/* translators: %s: field label */
						esc_html__( '%s is not a valid phone number.', 'lumo-checkout-form-builder-lite' ),
						esc_html( $field_label )
					),
					400
				);
			}

		}
	}

	/**
	 * Update order meta with custom field values
	 *
	 * @param \WC_Order $order Order object.
	 */
	public function update_order_meta( $order, $request = null ) {
		if ( empty( $this->custom_fields ) ) {
			return;
		}

		$field_values = $this->request_values( $request );
		$this->submitted_values = $field_values;
		if ( empty( $field_values ) ) {
			return;
		}

		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		foreach ( $this->custom_fields as $field_key => $field ) {
			if ( ! isset( $field_values[ $field_key ] ) ) {
				continue;
			}

			$field_type = isset( $field['settings']['type'] ) ? (string) $field['settings']['type'] : 'text';
			if ( 'password' === $field_type || 'account_password' === $field_key ) {
				continue;
			}
			$value      = 'checkbox' === $field_type ? ( in_array( $field_values[ $field_key ], array( true, 1, '1' ), true ) ? '1' : '0' ) : $this->sanitize_extension_value( $field_values[ $field_key ], $field_type );

			// Detect section for this field.
			$field_section = 'additional';
			foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
				if ( ! empty( $saved_fields[ $section ] ) ) {
					foreach ( $saved_fields[ $section ] as $saved_field ) {
						if ( isset( $saved_field['settings']['name'] ) && $saved_field['settings']['name'] === $field['settings']['name'] ) {
							$field_section = $section;
							break 2;
						}
					}
				}
			}

			// Use Field Mapper to save to correct location (standard WC field or meta).
			\WCFEP_Lite\Utils\FieldMapper::save_field_value(
				$order,
				$field_key,
				$field['settings']['name'],
				isset( $field['settings']['label'] ) ? $field['settings']['label'] : '',
				$field_section,
				$value
			);
		}

		// The Store API saves the order after request validation has completed.
	}

	/**
	 * Enqueue data for blocks
	 */
	public function enqueue_block_data() {
		if ( empty( $this->custom_fields ) ) {
			return;
		}

		// Prepare fields data for JavaScript.
		$fields_data = array();

		foreach ( $this->custom_fields as $field_key => $field ) {
			$field_settings = $field['settings'];
			
			$fields_data[ $field_key ] = array(
				'label'       => isset( $field_settings['label'] ) ? $field_settings['label'] : '',
				'type'        => isset( $field_settings['type'] ) ? $field_settings['type'] : 'text',
				'required'    => ! empty( $field_settings['required'] ),
				'placeholder' => isset( $field_settings['placeholder'] ) ? $field_settings['placeholder'] : '',
				'default'     => isset( $field_settings['default'] ) ? $field_settings['default'] : '',
				'options'     => isset( $field_settings['options'] ) ? $field_settings['options'] : array(),
				'section'     => isset( $field_settings['section'] ) ? $field_settings['section'] : 'billing',
			);
		}

		wp_localize_script(
			'wc-blocks-checkout',
			'wcfepBlockCheckoutFields',
			array(
				'fields' => $fields_data,
			)
		);
	}

}

