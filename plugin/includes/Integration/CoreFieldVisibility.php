<?php
/**
 * Keep default checkout fields in sync on the Checkout block.
 *
 * Classic checkout already drops a field when it is disabled in the builder.
 * The block ignores that and draws its own address form. WooCommerce hides a
 * core address field when the country locale says hidden, and it skips
 * server-side validation for that same flag. This class writes the builder's
 * enabled state into both places.
 *
 * Country data remains native. A disabled country control is hidden only when
 * it has a selected country, retaining the value needed by totals and validation.
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Integration;

defined( 'ABSPATH' ) || exit;

/**
 * Sync disabled core fields onto the Checkout block.
 */
class CoreFieldVisibility {
	/** Register once when Classic and Blocks components are both loaded. */
	private static $registered = false;

	/**
	 * Address keys the block can actually hide.
	 *
	 * @var string[]
	 */
	private const ADDRESS_KEYS = array(
		'first_name',
		'last_name',
		'company',
		'address_1',
		'address_2',
		'city',
		'state',
		'postcode',
		'phone',
		'email',
	);

	/**
	 * Register the locale and block-data hooks.
	 */
	public function __construct() {
		if ( self::$registered ) {
			return;
		}
		self::$registered = true;
		add_filter( 'woocommerce_get_country_locale', array( $this, 'hide_in_country_locales' ), 99999 );
		add_filter( 'woocommerce_get_country_locale_default', array( $this, 'hide_in_default_locale' ), 99999 );
		add_filter( 'woocommerce_form_field_args', array( $this, 'mark_hidden_country' ), 99999, 3 );
		add_filter( 'woocommerce_get_script_data', array( $this, 'patch_classic_script_data' ), 99999, 2 );
		add_action( 'woocommerce_blocks_checkout_enqueue_data', array( $this, 'patch_block_field_settings' ), 20 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'backfill_hidden_email' ), 5, 2 );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'validate_native_settings' ), 8, 2 );
	}



	/** Hide only a configured checkout country whose native value is already valid. */
	public function mark_hidden_country( $args, $key, $value ) {
		if ( ! in_array( $key, array( 'billing_country', 'shipping_country' ), true ) || empty( $args['custom_attributes']['data-wcfep-country-hidden'] ) || ! is_string( $value ) || ! function_exists( 'WC' ) || ! WC()->countries ) {
			return $args;
		}
		$countries = 'shipping_country' === $key ? WC()->countries->get_shipping_countries() : WC()->countries->get_allowed_countries();
		if ( isset( $countries[ $value ] ) ) {
			$args['class'] = array_values( array_unique( array_merge( (array) ( $args['class'] ?? array() ), array( 'wcfep-native-country-hidden' ) ) ) );
		}
		return $args;
	}

	/** Refresh serialized Classic locales after a possible early country-locale cache. */
	public function patch_classic_script_data( $params, $handle ) {
		if ( 'wc-address-i18n' !== $handle || ! is_array( $params ) || ! isset( $params['locale'] ) || ! is_string( $params['locale'] ) ) {
			return $params;
		}
		$locales = json_decode( $params['locale'], true );
		if ( ! is_array( $locales ) ) {
			$locales = json_decode( html_entity_decode( $params['locale'], ENT_QUOTES, 'UTF-8' ), true );
		}
		if ( is_array( $locales ) ) {
			$params['locale'] = wp_json_encode( $this->hide_in_country_locales( $locales ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
		}
		return $params;
	}

	/** Per-address configuration; native React controls keep their original identities. */
	public static function native_field_settings(): array {
		$saved = get_option( 'wcfep_checkout_fields', array() );
		$out = array();
		foreach ( array( 'billing', 'shipping' ) as $section ) {
			$fields = is_array( $saved[ $section ] ?? null ) ? $saved[ $section ] : array();
			usort( $fields, static function ( $a, $b ) {
				return ( (int) ( $a['y'] ?? 0 ) <=> (int) ( $b['y'] ?? 0 ) ) ?: ( (int) ( $a['x'] ?? 0 ) <=> (int) ( $b['x'] ?? 0 ) );
			} );
			$priority = 0;
			foreach ( $fields as $field ) {
				$settings = $field['settings'] ?? array();
				if ( ! empty( $settings['enabled'] ) && \WCFEP_Lite\Core\Features::is_type_allowed( $settings['type'] ?? 'text' ) ) {
					$priority += 10;
				}
				$name = str_replace( ' ', '_', (string) ( $settings['name'] ?? '' ) );
				$key = substr( $name, strlen( $section ) + 1 );
				if ( 0 !== strpos( $name, $section . '_' ) || ! in_array( $key, array_merge( self::ADDRESS_KEYS, array( 'country' ) ), true ) ) {
					continue;
				}
				$protected = in_array( $key, array( 'country', 'email' ), true ) ||
					( self::requires_native_destination() && in_array( $key, array( 'address_1', 'city', 'state', 'postcode' ), true ) );
				$out[ $name ] = array(
					'section' => $section, 'key' => $key,
					'label' => sanitize_text_field( $settings['label'] ?? '' ),
					'placeholder' => sanitize_text_field( $settings['placeholder'] ?? '' ),
					'enabled' => $protected || ! empty( $settings['enabled'] ),
					'required' => ! empty( $settings['required'] ),
					'protected' => $protected,
					'configured_enabled' => ! empty( $settings['enabled'] ),
					'priority' => max( 10, $priority ),
				);
			}
		}
		return $out;
	}

	private static function requires_native_destination(): bool {
		return function_exists( 'WC' ) && WC()->cart && WC()->cart->needs_shipping() && 'yes' === get_option( 'woocommerce_shipping_cost_requires_address' );
	}

	/** Shared locale requirements are conservative; this guard applies exact address settings. */
	public function validate_native_settings( $order, $request ): void {
		// PUT/PATCH carry partial, in-progress edits; enforce required values on final checkout only.
		if ( ! $request instanceof \WP_REST_Request || 'POST' !== $request->get_method() ) {
			return;
		}
		foreach ( self::native_field_settings() as $name => $settings ) {
			if ( $settings['protected'] || ! $settings['enabled'] || ! $settings['required'] ||
				( 'shipping' === $settings['section'] && ( ! WC()->cart || ! WC()->cart->needs_shipping() ) ) ) {
				continue;
			}
			$address = $request->get_param( $settings['section'] . '_address' );
			$value = is_array( $address ) ? ( $address[ $settings['key'] ] ?? '' ) : '';
			if ( ! is_scalar( $value ) || '' === trim( (string) $value ) ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException(
					'wcfep_native_required',
					/* translators: %s: checkout field label. */
					sprintf( esc_html__( '%s is a required field.', 'lumo-checkout-form-builder-lite' ), esc_html( $settings['label'] ?: $name ) ),
					400
				);
			}
		}
	}

	/** Address locale is shared by WooCommerce. Keep labels and optional states synchronized. */
	private function apply_configured_settings( array $fields ): array {
		$groups = array();
		foreach ( self::native_field_settings() as $settings ) {
			$groups[ $settings['key'] ][] = $settings;
		}
		foreach ( $groups as $key => $settings ) {
			if ( 'email' === $key || 'country' === $key ) {
				continue;
			}
			if ( ! isset( $fields[ $key ] ) || ! is_array( $fields[ $key ] ) ) {
				$fields[ $key ] = array();
			}
			$preferred = $settings[0];
			if ( '' !== $preferred['label'] ) {
				$fields[ $key ]['label'] = $preferred['label'];
				$fields[ $key ]['optionalLabel'] = $preferred['label'];
			}
			$fields[ $key ]['placeholder'] = $preferred['placeholder'];
			$fields[ $key ]['priority'] = $preferred['priority'];
			if ( ! $preferred['protected'] ) {
				// Different billing/shipping settings are enforced independently above.
				$fields[ $key ]['required'] = count( $settings ) === 2 && ! array_filter( $settings, static function ( $item ) { return ! $item['enabled'] || ! $item['required']; } );
			}
		}
		return $fields;
	}

	/**
	 * Core keys that are not enabled in the saved builder.
	 *
	 * A key stays visible when either the billing or the shipping copy is
	 * enabled. The block uses one field definition for both address forms.
	 *
	 * @return string[]
	 */
	public static function hidden_keys(): array {
		$saved = get_option( 'wcfep_checkout_fields', array() );
		if ( ! is_array( $saved ) || ( empty( $saved['billing'] ) && empty( $saved['shipping'] ) ) ) {
			return array();
		}

		$enabled = array();

		foreach ( array( 'billing', 'shipping' ) as $section ) {
			if ( empty( $saved[ $section ] ) || ! is_array( $saved[ $section ] ) ) {
				continue;
			}

			foreach ( $saved[ $section ] as $field ) {
				if ( empty( $field['settings']['name'] ) ) {
					continue;
				}

				$name = str_replace( ' ', '_', (string) $field['settings']['name'] );
				$key  = self::core_key_from_name( $name, $section );

				if ( '' === $key || empty( $field['settings']['enabled'] ) ) {
					continue;
				}

				$enabled[ $key ] = true;
			}
		}

		$hidden = array();
		foreach ( self::ADDRESS_KEYS as $key ) {
			// Keep native destination controls available when shipping requires an address.
			if ( function_exists( 'WC' ) && WC()->cart && WC()->cart->needs_shipping() &&
				'yes' === get_option( 'woocommerce_shipping_cost_requires_address' ) &&
				in_array( $key, array( 'address_1', 'city', 'state', 'postcode' ), true ) ) {
				continue;
			}
			if ( empty( $enabled[ $key ] ) ) {
				$hidden[] = $key;
			}
		}

		/**
		 * Core address keys to hide on the Checkout block.
		 *
		 * @param string[] $hidden Keys such as phone, city, address_2.
		 */
		// Cart availability can change after country locales are first requested.
		return array_values( array_unique( apply_filters( 'wcfep/block_hidden_core_fields', $hidden ) ) );
	}

	/**
	 * Whether the additional-section order note is turned off.
	 *
	 * @return bool
	 */
	public static function hides_order_notes(): bool {
		$saved = get_option( 'wcfep_checkout_fields', array() );
		if ( ! is_array( $saved ) || empty( $saved['additional'] ) || ! is_array( $saved['additional'] ) ) {
			return false;
		}

		foreach ( $saved['additional'] as $field ) {
			if ( empty( $field['settings']['name'] ) ) {
				continue;
			}

			$name = str_replace( ' ', '_', (string) $field['settings']['name'] );
			if ( 'order_comments' !== $name ) {
				continue;
			}

			return empty( $field['settings']['enabled'] );
		}

		return true;
	}

	/**
	 * Mark disabled fields hidden on every country locale.
	 *
	 * Country-specific entries are copied into the block's countryData, and
	 * they override defaultFields on the address form.
	 *
	 * @param array<string, array<string, array<string, mixed>>> $locales Country locales.
	 * @return array<string, array<string, array<string, mixed>>>
	 */
	public function hide_in_country_locales( $locales ) {
		if ( ! is_array( $locales ) || ( function_exists( 'WC' ) && ! WC()->cart ) ) {
			return $locales;
		}

		$hidden = self::hidden_keys();


		foreach ( $locales as $country => $fields ) {
			if ( ! is_array( $fields ) ) {
				continue;
			}
			$locales[ $country ] = $this->apply_hidden_flags( $fields, $hidden );
		}

		return $locales;
	}

	/**
	 * Mark disabled fields hidden on the default locale used for validation.
	 *
	 * @param array<string, array<string, mixed>> $locale Default locale fields.
	 * @return array<string, array<string, mixed>>
	 */
	public function hide_in_default_locale( $locale ) {
		if ( ! is_array( $locale ) || ( function_exists( 'WC' ) && ! WC()->cart ) ) {
			return $locale;
		}

		$hidden = self::hidden_keys();


		return $this->apply_hidden_flags( $locale, $hidden );
	}

	/**
	 * Write the same hidden flags into the data the Checkout block reads.
	 *
	 * defaultFields is registered before this hook and cannot be replaced
	 * through the public registry API, so the stored array is updated in place.
	 */
	public function patch_block_field_settings(): void {
		$hidden = self::hidden_keys();
		if ( ! class_exists( '\Automattic\WooCommerce\Blocks\Package' ) ) {
			return;
		}

		try {
			$registry = \Automattic\WooCommerce\Blocks\Package::container()->get( \Automattic\WooCommerce\Blocks\Assets\AssetDataRegistry::class );
			$property = new \ReflectionProperty( $registry, 'data' );
			$property->setAccessible( true );
			$data = $property->getValue( $registry );
		} catch ( \ReflectionException $exception ) {
			return;
		}

		if ( ! is_array( $data ) ) {
			return;
		}

		if ( isset( $data['defaultFields'] ) && is_array( $data['defaultFields'] ) ) {
			$data['defaultFields'] = $this->apply_configured_settings( $data['defaultFields'] );
			foreach ( $hidden as $key ) {
				if ( ! isset( $data['defaultFields'][ $key ] ) || ! is_array( $data['defaultFields'][ $key ] ) ) {
					continue;
				}
				$data['defaultFields'][ $key ]['hidden']   = true;
				$data['defaultFields'][ $key ]['required'] = false;
			}
		}

		if ( isset( $data['countryData'] ) && is_array( $data['countryData'] ) ) {
			foreach ( $data['countryData'] as $code => $country ) {
				if ( ! is_array( $country ) ) {
					continue;
				}
				if ( ! isset( $country['locale'] ) || ! is_array( $country['locale'] ) ) {
					$country['locale'] = array();
				}
				$country['locale']              = $this->apply_hidden_flags( $country['locale'], $hidden );
				$data['countryData'][ $code ] = $country;
			}
		}

		$property->setValue( $registry, $data );
	}

	/**
	 * WooCommerce refuses to place a block order without an email address.
	 *
	 * When the email field is turned off, use the logged-in account email so
	 * the order can still be placed. Guests still need an email on the form.
	 *
	 * @param \WC_Order        $order   Draft order.
	 * @param \WP_REST_Request $request Checkout request. Unused.
	 */
	public function backfill_hidden_email( $order, $request ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.FoundAfterLastUsed
		unset( $request );

		if ( ! $order instanceof \WC_Order || ! in_array( 'email', self::hidden_keys(), true ) ) {
			return;
		}

		if ( is_email( $order->get_billing_email() ) || ! is_user_logged_in() ) {
			return;
		}

		$user = wp_get_current_user();
		if ( ! $user instanceof \WP_User || ! is_email( $user->user_email ) ) {
			return;
		}

		$order->set_billing_email( $user->user_email );
	}

	/**
	 * Map a saved field name to a block address key.
	 *
	 * @param string $name    Saved field name.
	 * @param string $section billing or shipping.
	 * @return string
	 */
	private static function core_key_from_name( string $name, string $section ): string {
		foreach ( self::ADDRESS_KEYS as $key ) {
			if ( $name === $section . '_' . $key ) {
				return $key;
			}
		}

		return '';
	}

	/**
	 * Force hidden and optional on the given keys.
	 *
	 * Email is not part of the address locale. Leaving it out avoids inventing
	 * a locale entry the block would treat as an extra address input.
	 *
	 * @param array<string, mixed> $fields Locale field map.
	 * @param string[]             $hidden Keys to hide.
	 * @return array<string, mixed>
	 */
	private function apply_hidden_flags( array $fields, array $hidden ): array {
		$fields = $this->apply_configured_settings( $fields );
		foreach ( $hidden as $key ) {
			if ( 'email' === $key ) {
				continue;
			}

			$current = array();
			if ( isset( $fields[ $key ] ) && is_array( $fields[ $key ] ) ) {
				$current = $fields[ $key ];
			}

			$current['hidden']   = true;
			$current['required'] = false;
			$fields[ $key ]      = $current;
		}

		return $fields;
	}
}
