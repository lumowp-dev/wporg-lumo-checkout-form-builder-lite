<?php
/**
 * Email Integration - Display custom fields in WooCommerce emails
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Frontend;

defined( 'ABSPATH' ) || exit;

/**
 * EmailIntegration class
 */
class EmailIntegration {
	/**
	 * Constructor
	 */
	public function __construct() {
		add_action( 'woocommerce_email_customer_details', array( $this, 'display_custom_fields_in_email' ), 30, 4 );
		add_action( 'woocommerce_email_order_meta', array( $this, 'display_additional_fields_in_email' ), 10, 4 );
		add_action( 'woocommerce_order_details_after_order_table', array( $this, 'display_fields_in_order_details' ), 20 );
	}

	/**
	 * Display custom fields in customer emails
	 *
	 * @param \WC_Order $order         Order object.
	 * @param bool      $sent_to_admin Whether the email is sent to admin.
	 * @param bool      $plain_text    Whether the email is plain text.
	 * @param \WC_Email $email         Email object.
	 */
	public function display_custom_fields_in_email( $order, $sent_to_admin, $plain_text, $email ) {
		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		if ( empty( $saved_fields ) ) {
			return;
		}

		$custom_fields = $this->get_custom_fields_for_email( $order, $saved_fields );

		if ( empty( $custom_fields ) ) {
			return;
		}

		if ( $plain_text ) {
			$this->display_plain_text_fields( $custom_fields );
		} else {
			$this->display_html_fields( $custom_fields );
		}
	}

	/**
	 * Display additional custom fields in order meta section
	 *
	 * @param \WC_Order $order         Order object.
	 * @param bool      $sent_to_admin Whether the email is sent to admin.
	 * @param bool      $plain_text    Whether the email is plain text.
	 * @param \WC_Email $email         Email object.
	 */
	public function display_additional_fields_in_email( $order, $sent_to_admin, $plain_text, $email ) {
		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		if ( empty( $saved_fields['additional'] ) ) {
			return;
		}

		$additional_fields = array();

		foreach ( $saved_fields['additional'] as $field ) {
			$field_key = str_replace( ' ', '_', (string) ( $field['settings']['name'] ?? '' ) );
				if ( '' === $field_key || 'account_password' === $field_key || 'password' === ( $field['settings']['type'] ?? 'text' ) ) {
					continue;
				}

			// Skip default order comment field.
			if ( 'order_comments' === $field_key ) {
				continue;
			}

			$value = $order->get_meta( $field_key );

			if ( ! empty( $value ) || '0' === $value || 0 === $value ) {
				$label = isset( $field['settings']['label'] ) ? $field['settings']['label'] : $field_key;
				if ( is_array( $value ) ) {
					$value = implode( ', ', array_map( 'sanitize_text_field', array_filter( $value, 'is_scalar' ) ) );
				}
				$additional_fields[] = array(
					'label' => $label,
					'value' => $value,
				);
			}
		}

		if ( ! empty( $additional_fields ) ) {
			if ( $plain_text ) {
				echo "\n" . esc_html__( 'Additional Information:', 'lumo-checkout-form-builder-lite' ) . "\n\n";
				foreach ( $additional_fields as $custom_field ) {
					echo esc_html( $custom_field['label'] ) . ': ' . esc_html( $custom_field['value'] ) . "\n";
				}
			} else {
				echo '<h2>' . esc_html__( 'Additional Information', 'lumo-checkout-form-builder-lite' ) . '</h2>';
				echo '<table cellspacing="0" cellpadding="6" style="width: 100%; border: 1px solid #eee;" border="1" bordercolor="#eee">';
				foreach ( $additional_fields as $custom_field ) {
					echo '<tr>';
					echo '<th scope="row" style="text-align:left; border: 1px solid #eee;">' . esc_html( $custom_field['label'] ) . '</th>';
					echo '<td style="text-align:left; border: 1px solid #eee;">' . wp_kses_post( $custom_field['value'] ) . '</td>';
					echo '</tr>';
				}
				echo '</table>';
			}
		}
	}

	/**
	 * Get custom fields for email display
	 *
	 * @param \WC_Order $order        Order object.
	 * @param array     $saved_fields Saved fields configuration.
	 * @return array
	 */
	private function get_custom_fields_for_email( $order, $saved_fields ) {
		$custom_fields = array();

		foreach ( array( 'billing', 'shipping' ) as $section ) {
			if ( empty( $saved_fields[ $section ] ) ) {
				continue;
			}

			foreach ( $saved_fields[ $section ] as $field ) {
				$field_key = str_replace( ' ', '_', (string) ( $field['settings']['name'] ?? '' ) );
				if ( '' === $field_key || 'account_password' === $field_key || 'password' === ( $field['settings']['type'] ?? 'text' ) ) {
					continue;
				}

				// Skip default WooCommerce fields.
				if ( $this->is_default_wc_field( $field_key ) ) {
					continue;
				}

				$value = $order->get_meta( $field_key );

				if ( ! empty( $value ) || '0' === $value || 0 === $value ) {
					$label = isset( $field['settings']['label'] ) ? $field['settings']['label'] : $field_key;

					// Handle file upload fields.
					if ( 'file' === $field['settings']['type'] ) {
						$value = $this->get_file_download_link( $value, $order->get_id() );
					}

					if ( is_array( $value ) ) {
						$value = implode( ', ', array_map( 'sanitize_text_field', array_filter( $value, 'is_scalar' ) ) );
					}

					$custom_fields[] = array(
						'label' => $label,
						'value' => $value,
					);
				}
			}
		}

		return $custom_fields;
	}

	/** Show submitted values on the authorized customer order/thank-you summary. */
	public function display_fields_in_order_details( $order ) {
		$rows = array();
		$saved = get_option( 'wcfep_checkout_fields', array() );
		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			foreach ( $saved[ $section ] ?? array() as $field ) {
				$key = str_replace( ' ', '_', (string) ( $field['settings']['name'] ?? '' ) );
				if ( '' === $key || 'account_password' === $key || 'password' === ( $field['settings']['type'] ?? 'text' ) ||
					'order_comments' === $key || $this->is_default_wc_field( $key ) ) {
					continue;
				}
				$value = $order->get_meta( $key );
				if ( ! empty( $value ) || '0' === $value || 0 === $value ) {
					$rows[] = array( 'label' => $field['settings']['label'] ?? $key, 'value' => self::summary_text( $value ) );
				}
			}
		}

		if ( ! $rows ) {
			return;
		}
		echo '<section class="woocommerce-order-details wcfep-order-custom-fields"><h2 class="woocommerce-order-details__title">';
		echo esc_html__( 'Custom Checkout Fields', 'lumo-checkout-form-builder-lite' );
		echo '</h2><table class="woocommerce-table shop_table"><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr><th scope="row">' . esc_html( $row['label'] ) . '</th><td>' . nl2br( esc_html( $row['value'] ) ) . '</td></tr>';
		}
		echo '</tbody></table></section>';
	}

	/** File names and multi-choice values remain text in a customer-facing summary. */
	private static function summary_text( $value ): string {
		return is_array( $value ) ? implode( ', ', array_map( 'sanitize_text_field', array_filter( $value, 'is_scalar' ) ) ) : ( is_scalar( $value ) ? (string) $value : '' );
	}

	/**
	 * Check if field is a default WooCommerce field
	 *
	 * @param string $field_key Field key.
	 * @return bool
	 */
	private function is_default_wc_field( $field_key ) {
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
		);

		return in_array( $field_key, $default_fields, true );
	}

	/**
	 * Get file download link(s) for admin (supports single file or array)
	 *
	 * @param string|array $filename Filename or array of filenames.
	 * @param int          $order_id Order ID.
	 * @return string
	 */
	private function get_file_download_link( $filename, $order_id ) {
		$admin_url = admin_url( 'admin-ajax.php' );
		$nonce     = wp_create_nonce( 'wcfep_download_file' );

		// Handle array of files (multiple upload).
		if ( is_array( $filename ) ) {
			$links = array();
			foreach ( $filename as $single_file ) {
				$links[] = sprintf(
					'<a href="%s" target="_blank">%s</a>',
					esc_url( add_query_arg( array(
						'action'   => 'wcfep_download_file',
						'filename' => rawurlencode( $single_file ),
						'order_id' => $order_id,
						'nonce'    => $nonce,
					), $admin_url ) ),
					esc_html( $single_file )
				);
			}
			return implode( '<br>', $links );
		}

		// Single file.
		return sprintf(
			'<a href="%s" target="_blank">%s</a>',
			esc_url( add_query_arg( array(
				'action'   => 'wcfep_download_file',
				'filename' => rawurlencode( $filename ),
				'order_id' => $order_id,
				'nonce'    => $nonce,
			), $admin_url ) ),
			esc_html__( 'Download File', 'lumo-checkout-form-builder-lite' )
		);
	}

	/**
	 * Display custom fields in plain text format
	 *
	 * @param array $custom_fields Custom fields data.
	 */
	private function display_plain_text_fields( $custom_fields ) {
		echo "\n" . esc_html__( 'Custom Fields:', 'lumo-checkout-form-builder-lite' ) . "\n\n";

		foreach ( $custom_fields as $custom_field ) {
			echo esc_html( $custom_field['label'] ) . ': ' . esc_html( $custom_field['value'] ) . "\n";
		}
	}

	/**
	 * Display custom fields in HTML format
	 *
	 * @param array $custom_fields Custom fields data.
	 */
	private function display_html_fields( $custom_fields ) {
		?>
		<h2><?php esc_html_e( 'Custom Fields', 'lumo-checkout-form-builder-lite' ); ?></h2>
		<table cellspacing="0" cellpadding="6" style="width: 100%; border: 1px solid #eee;" border="1" bordercolor="#eee">
			<?php foreach ( $custom_fields as $custom_field ) : ?>
				<tr>
					<th scope="row" style="text-align:left; border: 1px solid #eee;"><?php echo esc_html( $custom_field['label'] ); ?></th>
					<td style="text-align:left; border: 1px solid #eee;"><?php echo wp_kses_post( $custom_field['value'] ); ?></td>
				</tr>
			<?php endforeach; ?>
		</table>
		<?php
	}
}

