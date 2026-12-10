<?php
/**
 * Checkout Fields Manager - Frontend
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * CheckoutFields class
 */
class CheckoutFields {
	/**
	 * Constructor
	 */
	public function __construct() {
		new \WCFEP_Lite\Integration\CoreFieldVisibility();
		add_filter( 'woocommerce_checkout_fields', array( $this, 'modify_checkout_fields' ), 999 );
		add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'save_custom_fields' ), 10, 2 );
		add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'display_custom_fields_in_admin' ), 10, 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_scripts' ) );
		add_action( 'wp_enqueue_scripts', array( '\WCFEP_Lite\Utils\FieldLayout', 'enqueue' ), 30 );
		add_filter( 'woocommerce_form_field_radio', array( $this, 'render_radio_field' ), 10, 4 );

				// Validate custom fields (email, tel, etc).
		add_action( 'woocommerce_after_checkout_validation', array( $this, 'validate_custom_fields' ), 10, 2 );
	}


	/**
	 * Modify checkout fields
	 *
	 * @param array $fields Checkout fields.
	 * @return array
	 */
	public function modify_checkout_fields( $fields ) {
		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		if ( empty( $saved_fields ) ) {
			return $fields;
		}

		$native_fields = $fields;
		// Clear existing fields.
		$fields['billing']  = array();
		$fields['shipping'] = array();
		$fields['order']    = array();

		// Rebuild from saved fields.
		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			if ( empty( $saved_fields[ $section ] ) ) {
				continue;
			}

			$wc_section = 'additional' === $section ? 'order' : $section;

			// Sort fields by 'y' position first, then by 'x' position.
			$section_fields = $saved_fields[ $section ];
			usort(
				$section_fields,
				function( $a, $b ) {
					$y_a = isset( $a['y'] ) ? intval( $a['y'] ) : 0;
					$y_b = isset( $b['y'] ) ? intval( $b['y'] ) : 0;

					// First sort by row (y position).
					if ( $y_a !== $y_b ) {
						return $y_a - $y_b;
					}

					// Then sort by column (x position) within same row.
					$x_a = isset( $a['x'] ) ? intval( $a['x'] ) : 0;
					$x_b = isset( $b['x'] ) ? intval( $b['x'] ) : 0;
					return $x_a - $x_b;
				}
			);

			$priority = 10; // Start priority.
			foreach ( $section_fields as $field ) {
				if ( empty( $field['settings']['enabled'] ) ) {
					continue;
				}

				// Sanitize field key (replace spaces with underscores).
				$field_key     = str_replace( ' ', '_', $field['settings']['name'] );
				$field_type    = isset( $field['settings']['type'] ) ? $field['settings']['type'] : 'text';
				$field_options = isset( $field['settings']['options'] ) ? $field['settings']['options'] : array();

				if ( ! \WCFEP_Lite\Core\Features::is_type_allowed( $field_type ) ) {
					continue;
				}

				// Get width class based on grid width (w property).
				$width_class = $this->get_width_class( $field, $section_fields );

				// Build WooCommerce field config.
				$wc_field = array(
					'label'       => isset( $field['settings']['label'] ) ? $field['settings']['label'] : '',
					'required'    => ! empty( $field['settings']['required'] ),
					'type'        => $field_type,
					'placeholder' => isset( $field['settings']['placeholder'] ) ? $field['settings']['placeholder'] : '',
					'default'     => isset( $field['settings']['default'] ) ? $field['settings']['default'] : '',
					'priority'    => $priority,
					'class'       => $width_class,
				);

				$native = $native_fields[ $wc_section ][ $field_key ] ?? array();
				$native_type = is_string( $native['type'] ?? null ) ? $native['type'] : '';
				$owned_types = array_merge( \WCFEP_Lite\Core\Features::basic_type_slugs(), array( 'file', 'multiselect', 'checkboxes', 'number', 'date', 'time', 'password', 'hidden', 'national_id' ) );
				$provider_type = '' !== $native_type && ! in_array( $native_type, $owned_types, true )
					&& false !== has_filter( 'woocommerce_form_field_' . $native_type );
				// Registered provider controls must retain their data and rendering contract.
				if ( in_array( $native_type, array( 'country', 'state' ), true ) || $provider_type ) {
					$field_type = $native_type;
					$wc_field['type'] = $field_type;
					unset( $wc_field['default'] );
				}
				// Replace native sizing while keeping address refresh and provider selectors.
				$native_classes = array_diff( (array) ( $native['class'] ?? array() ), array( 'form-row-first', 'form-row-last', 'form-row-wide' ) );
				$wc_field['class'] = array_values( array_unique( array_merge( $native_classes, $wc_field['class'] ) ) );
				$wc_field = array_replace( $native, $wc_field );

				$priority += 10; // Increment priority for next field.

				// Add options for select, radio, checkbox fields.
				if ( in_array( $field_type, array( 'select', 'radio' ), true ) && ! empty( $field_options ) ) {
					$formatted_options = array();
					foreach ( $field_options as $option ) {
						if ( isset( $option['value'] ) && isset( $option['label'] ) ) {
							$formatted_options[ $option['value'] ] = $option['label'];
						}
					}
					$wc_field['options'] = $formatted_options;
				}

			// Initialize custom_attributes array if not exists.
			if ( ! isset( $wc_field['custom_attributes'] ) ) {
				$wc_field['custom_attributes'] = array();
			}

			// Add phone format mask for tel fields.
			if ( 'tel' === $field_type && ! empty( $field['settings']['phone_format'] ) ) {
				$wc_field['custom_attributes']['data-phone-format'] = esc_attr( $field['settings']['phone_format'] );
			}

			// Add disable persistence data attribute.
			if ( ! empty( $field['settings']['disable_persistence'] ) ) {
				$wc_field['custom_attributes']['data-disable-persistence'] = 'true';
			}

				$fields[ $wc_section ][ $field_key ] = $wc_field;
			}
		}

		// A native billing country is required by current WooCommerce even for
		// digital orders. Removing it from a saved layout must not strand checkout.
		$country_settings = \WCFEP_Lite\Integration\CoreFieldVisibility::native_field_settings();
		$country_groups = array( 'billing' );
		if ( WC()->cart && WC()->cart->needs_shipping() ) {
			$country_groups[] = 'shipping';
		}
		foreach ( $country_groups as $group ) {
			$key = $group . '_country';
			$country = $native_fields[ $group ][ $key ] ?? array();
			if ( empty( $country ) && WC()->countries ) {
				$address = WC()->countries->get_address_fields( WC()->countries->get_base_country(), $group . '_' );
				$country = $address[ $key ] ?? array();
			}
			if ( empty( $country ) ) {
				continue;
			}
			if ( ! isset( $fields[ $group ][ $key ] ) ) {
				$fields[ $group ][ $key ] = $country;
			}
			$fields[ $group ][ $key ]['type'] = 'country';
			$fields[ $group ][ $key ]['required'] = ! empty( $country['required'] );
			unset( $fields[ $group ][ $key ]['default'] );
			if ( isset( $country_settings[ $key ] ) && ! $country_settings[ $key ]['configured_enabled'] ) {
				$fields[ $group ][ $key ]['custom_attributes']['data-wcfep-country-hidden'] = '1';
			}
		}

		// Do not hide the data WooCommerce needs to calculate a physical
		// delivery. Shipping-to-billing copies these exact native field names.
		if ( WC()->cart && WC()->cart->needs_shipping() && 'yes' === get_option( 'woocommerce_shipping_cost_requires_address' ) ) {
			foreach ( array( 'billing', 'shipping' ) as $group ) {
				foreach ( array( 'address_1', 'city', 'state', 'postcode' ) as $address_key ) {
					$key = $group . '_' . $address_key;
					$native = $native_fields[ $group ][ $key ] ?? array();
					if ( ! empty( $native['required'] ) ) {
						// Preserve the saved presentation while retaining native delivery validation.
						$fields[ $group ][ $key ] = array_replace( $native, $fields[ $group ][ $key ] ?? array() );
						$fields[ $group ][ $key ]['required'] = true;
						$fields[ $group ][ $key ]['type'] = $native['type'] ?? 'text';
						if ( isset( $native['validate'] ) ) {
							$fields[ $group ][ $key ]['validate'] = $native['validate'];
						}
					}
				}
			}
		}

		return $fields;
	}

	/**
	 * Get CSS class based on field width (w property from grid layout)
	 * Only two options: Half (6) or Full (12)
	 *
	 * @param array $field         Current field.
	 * @param array $section_fields All fields in the section.
	 * @return array CSS classes.
	 */
	private function get_width_class( $field, $section_fields ) {
		$w = \WCFEP_Lite\Utils\FieldLayout::width( $field );
		$x = isset( $field['x'] ) ? intval( $field['x'] ) : 0;

		// Snap width to 6 or 12.
		$w = ( $w <= 6 ) ? 6 : 12;

		// Default classes array.
		$classes = array( 'wcfep-layout-field', $w === 6 ? 'wcfep-width-half' : 'wcfep-width-full' );

		// Full width.
		if ( 12 === $w ) {
			$classes[] = 'form-row-wide';
			return $classes;
		}

		// Half width - determine if first or last based on x position.
		if ( $x >= 6 ) {
			$classes[] = 'form-row-last';
		} else {
			$classes[] = 'form-row-first';
		}

		return $classes;
	}


	/**
	 * Save custom fields to order meta (HPOS compatible)
	 *
	 * @param int   $order_id Order ID.
	 * @param array $data     Posted data.
	 */
	public function save_custom_fields( $order_id, $data ) {
		$order = wc_get_order( $order_id );

		if ( ! $order ) {
			return;
		}

		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		if ( empty( $saved_fields ) ) {
			return;
		}

		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			if ( empty( $saved_fields[ $section ] ) ) {
				continue;
			}

			foreach ( $saved_fields[ $section ] as $field ) {
				if ( empty( $field['settings']['enabled'] ) ) {
					continue;
				}
				// Sanitize field key (replace spaces with underscores).
				$field_key  = str_replace( ' ', '_', $field['settings']['name'] );
				$field_type = isset( $field['settings']['type'] ) ? $field['settings']['type'] : 'text';
				if ( 'password' === $field_type || 'account_password' === $field_key ) {
					continue;
				}

				if ( ! \WCFEP_Lite\Core\Features::is_type_allowed( $field_type ) ) {
					continue;
				}

				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				if ( isset( $_POST[ $field_key ] ) ) {
					// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					$value = wp_unslash( $_POST[ $field_key ] );

					if ( is_array( $value ) ) {
						$value = implode( ', ', array_map( 'sanitize_text_field', $value ) );
					} else {
						// Handle single value fields.
						switch ( $field_type ) {
							case 'textarea':
								$value = sanitize_textarea_field( $value );
								break;
							case 'email':
								$value = sanitize_email( $value );
								break;
							default:
								$value = sanitize_text_field( $value );
								break;
						}
					}

					// Use Field Mapper to save to correct location (standard WC field or meta).
					\WCFEP_Lite\Utils\FieldMapper::save_field_value(
						$order,
						$field_key,
						$field['settings']['name'],
						isset( $field['settings']['label'] ) ? $field['settings']['label'] : '',
						$section,
						$value
					);
				}
			}
		}

		// Save the order.
		$order->save();
	}

	/**
	 * Display custom fields in admin order page
	 *
	 * @param \WC_Order $order Order object.
	 */
	public function display_custom_fields_in_admin( $order ) {
		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		if ( empty( $saved_fields ) ) {
			return;
		}

		$has_custom_fields = false;

		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			if ( empty( $saved_fields[ $section ] ) ) {
				continue;
			}

			foreach ( $saved_fields[ $section ] as $field ) {
				// Sanitize field key (replace spaces with underscores).
				$field_key  = str_replace( ' ', '_', $field['settings']['name'] );
				$field_type = isset( $field['settings']['type'] ) ? (string) $field['settings']['type'] : 'text';

				if ( ! \WCFEP_Lite\Core\Features::is_type_allowed( $field_type ) ) {
					continue;
				}

				// Skip default WooCommerce fields.
				if ( strpos( $field_key, 'billing_' ) === 0 || strpos( $field_key, 'shipping_' ) === 0 ) {
					$default_fields = array( 'first_name', 'last_name', 'company', 'address_1', 'address_2', 'city', 'state', 'postcode', 'country', 'email', 'phone' );
					$field_suffix   = str_replace( array( 'billing_', 'shipping_' ), '', $field_key );

					if ( in_array( $field_suffix, $default_fields, true ) ) {
						continue;
					}
				}

				$value = $order->get_meta( $field_key );

				if ( ! empty( $value ) ) {
					if ( ! $has_custom_fields ) {
						echo '<h3>' . esc_html__( 'Custom Checkout Fields', 'lumo-checkout-form-builder-lite' ) . '</h3>';
						$has_custom_fields = true;
					}

					echo '<p><strong>' . esc_html( isset( $field['settings']['label'] ) ? $field['settings']['label'] : $field_key ) . ':</strong><br>';
					echo esc_html( $value ) . '</p>';
				}
			}
		}
	}

	/**
	 * Validate custom fields (email, tel, number, etc)
	 *
	 * @param array    $data   Posted data.
	 * @param WP_Error $errors Validation errors.
	 */
	public function validate_custom_fields( $data, $errors ) {
		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		if ( empty( $saved_fields ) ) {
			return;
		}

		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			if ( empty( $saved_fields[ $section ] ) ) {
				continue;
			}

			foreach ( $saved_fields[ $section ] as $field ) {
				if ( empty( $field['settings']['enabled'] ) ) {
					continue;
				}

				// Sanitize field key (replace spaces with underscores).
				$field_key  = str_replace( ' ', '_', $field['settings']['name'] );
				$field_type = isset( $field['settings']['type'] ) ? $field['settings']['type'] : 'text';

				if ( ! \WCFEP_Lite\Core\Features::is_type_allowed( $field_type ) ) {
					continue;
				}

				$field_label = isset( $field['settings']['label'] ) ? $field['settings']['label'] : $field_key;
				$field_value = isset( $data[ $field_key ] ) ? $data[ $field_key ] : '';

				// Skip empty non-required fields.
				if ( empty( $field_value ) ) {
					continue;
				}

				// Email validation.
				if ( 'email' === $field_type ) {
					if ( ! is_email( $field_value ) ) {
						$errors->add(
							$field_key . '_validation',
							sprintf(
								/* translators: %s: field label */
								__( '%s is not a valid email address.', 'lumo-checkout-form-builder-lite' ),
								'<strong>' . esc_html( $field_label ) . '</strong>'
							)
						);
					}
				}

				// Phone validation.
				if ( 'tel' === $field_type ) {
					if ( ! \WC_Validation::is_phone( $field_value ) ) {
						$errors->add(
							$field_key . '_validation',
							sprintf(
								/* translators: %s: field label */
								__( '%s is not a valid phone number.', 'lumo-checkout-form-builder-lite' ),
								'<strong>' . esc_html( $field_label ) . '</strong>'
							)
						);
					}
				}

			}
		}
	}


	/**
	 * Enqueue frontend scripts
	 */
	public function enqueue_frontend_scripts() {
		if ( ! is_checkout() ) {
			return;
		}

		$dependencies = array( 'jquery' );
		if ( wp_script_is( 'wc-address-i18n', 'enqueued' ) ) {
			$dependencies[] = 'wc-address-i18n';
		}
		wp_enqueue_script(
			'wcfep-checkout',
			WCFEP_LITE_URL . 'assets/js/frontend/checkout.js',
			$dependencies,
			WCFEP_LITE_VERSION,
			true
		);

		// Localize script for AJAX.
		wp_localize_script(
			'wcfep-checkout',
			'wcfepCheckout',
			array(
				'native_fields'     => \WCFEP_Lite\Integration\CoreFieldVisibility::native_field_settings(),
				'ajax_url'          => admin_url( 'admin-ajax.php' ),
				'checkout_nonce'    => wp_create_nonce( 'wcfep-checkout-nonce' ),
				'persist_enabled'   => \WCFEP_Lite\Core\Features::enabled( 'persistence' ),
				'persist_debounce'  => 1000,
			)
		);

		wp_enqueue_style( 'dashicons' );

		wp_enqueue_style(
			'wcfep-checkout',
			WCFEP_LITE_URL . 'assets/css/frontend/checkout.css',
			array( 'dashicons' ),
			WCFEP_LITE_VERSION
		);
	}



	/**
	 * Render radio field (radio buttons with options)
	 *
	 * @param string $field      Field HTML.
	 * @param string $key        Field key.
	 * @param array  $args       Field arguments.
	 * @param string $value      Field value.
	 * @return string
	 */
	public function render_radio_field( $field, $key, $args, $value ) {
		$options = isset( $args['options'] ) ? $args['options'] : array();

		if ( empty( $options ) ) {
			return $field;
		}

		$required      = ! empty( $args['required'] ) ? ' <abbr class="required" title="required">*</abbr>' : '';
		$label         = ! empty( $args['label'] ) ? $args['label'] : '';
		$label_class   = ! empty( $args['label_class'] ) ? implode( ' ', $args['label_class'] ) : '';
		$field_class   = ! empty( $args['class'] ) ? implode( ' ', $args['class'] ) : '';
		$custom_attrs  = isset( $args['custom_attributes'] ) ? $args['custom_attributes'] : array();
		$attr_string   = '';

		foreach ( $custom_attrs as $attr_key => $attr_value ) {
			$attr_string .= ' ' . esc_attr( $attr_key ) . '="' . esc_attr( $attr_value ) . '"';
		}

	ob_start();
	?>
	<p class="form-row <?php echo esc_attr( $field_class ); ?>" id="<?php echo esc_attr( $key ); ?>_field" data-priority="<?php echo esc_attr( isset( $args['priority'] ) ? $args['priority'] : '' ); ?>">
		<?php if ( $label ) : ?>
			<label class="<?php echo esc_attr( $label_class ); ?>">
				<?php echo esc_html( $label ); ?><?php echo wp_kses_post( $required ); ?>
			</label>
		<?php endif; ?>
		<span class="woocommerce-input-wrapper">
			<?php foreach ( $options as $option_key => $option_text ) : ?>
				<?php
				$radio_id = $key . '_' . sanitize_title( $option_key );
				$checked  = checked( $value, $option_key, false );
				?>
				<label class="radio" style="display: block; margin-bottom: 5px;">
					<input type="radio" 
						   name="<?php echo esc_attr( $key ); ?>" 
						   id="<?php echo esc_attr( $radio_id ); ?>" 
						   value="<?php echo esc_attr( $option_key ); ?>" 
						   class="input-radio" 
						   <?php echo $checked; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
					<?php echo esc_html( $option_text ); ?>
				</label>
			<?php endforeach; ?>
		</span>
	</p>
		<?php
		return ob_get_clean();
	}

}

