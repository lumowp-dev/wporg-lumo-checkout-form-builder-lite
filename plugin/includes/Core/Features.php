<?php
/**
 * Feature registry for the free edition.
 *
 * This copy includes the builder, order details, emails and the checkout block.
 * File upload, extra field types, product fields and conditional rules are not part of this plugin.
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Feature flags for the tools this edition ships.
 */
class Features {

	/**
	 * Whether a feature in this edition is switched on.
	 *
	 * @param string $feature Feature id.
	 * @return bool
	 */
	public static function enabled( string $feature ): bool {
		$feature = sanitize_key( $feature );
		$all     = self::all();

		if ( ! isset( $all[ $feature ] ) ) {
			return false;
		}

		/**
		 * Filter one feature flag.
		 *
		 * @param bool   $on      Current state.
		 * @param string $feature Feature id.
		 */
		return (bool) apply_filters( 'wcfep/feature_enabled', (bool) $all[ $feature ], $feature );
	}

	/**
	 * Default flags for this edition.
	 *
	 * @return array<string, bool>
	 */
	public static function defaults(): array {
		return array(
			'builder'     => true,
			'order_meta'  => true,
			'emails'      => true,
			'blocks'      => true,
			'persistence' => true,
		);
	}

	/**
	 * Filtered registry.
	 *
	 * @return array<string, bool>
	 */
	public static function all(): array {
		$defaults = self::defaults();
		$filtered = apply_filters( 'wcfep/features', $defaults );
		if ( ! is_array( $filtered ) ) {
			$filtered = $defaults;
		}

		$out = array();
		foreach ( $defaults as $id => $on ) {
			$out[ $id ] = ! empty( $filtered[ $id ] );
		}

		return $out;
	}

	/**
	 * Slugs of the field types this plugin can save and render.
	 *
	 * @return string[]
	 */
	public static function basic_type_slugs(): array {
		return array( 'text', 'email', 'tel', 'textarea', 'select', 'checkbox', 'radio' );
	}

	/**
	 * Field types shown in the builder.
	 *
	 * @return array<string, string>
	 */
	public static function allowed_field_types(): array {
		$base = array(
			'text'     => __( 'Text', 'lumo-checkout-form-builder-lite' ),
			'email'    => __( 'Email', 'lumo-checkout-form-builder-lite' ),
			'tel'      => __( 'Tel', 'lumo-checkout-form-builder-lite' ),
			'textarea' => __( 'Textarea', 'lumo-checkout-form-builder-lite' ),
			'select'   => __( 'Select', 'lumo-checkout-form-builder-lite' ),
			'checkbox' => __( 'Checkbox (single)', 'lumo-checkout-form-builder-lite' ),
			'radio'    => __( 'Radio', 'lumo-checkout-form-builder-lite' ),
		);

		/**
		 * Filter the field type list shown in the builder.
		 *
		 * Unknown types are removed after the filter.
		 *
		 * @param array<string, string> $base Type slug => label.
		 */
		$filtered = apply_filters( 'wcfep/field_types', $base );
		if ( ! is_array( $filtered ) ) {
			return $base;
		}

		$safe = array();
		foreach ( $filtered as $slug => $label ) {
			$slug = sanitize_key( (string) $slug );
			if ( isset( $base[ $slug ] ) ) {
				$safe[ $slug ] = sanitize_text_field( (string) $label );
			}
		}

		return $safe;
	}

	/**
	 * Whether a field type is one this plugin renders.
	 *
	 * @param string $type Field type slug.
	 * @return bool
	 */
	public static function is_type_allowed( string $type ): bool {
		return in_array( sanitize_key( $type ), self::basic_type_slugs(), true );
	}

	/**
	 * Builder payload. Only the field types this plugin renders are returned.
	 *
	 * @param mixed $saved Saved wcfep_checkout_fields value.
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function fields_for_editor( $saved ): array {
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return array();
		}

		$out = array();
		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			$out[ $section ] = array();
			if ( empty( $saved[ $section ] ) || ! is_array( $saved[ $section ] ) ) {
				continue;
			}
			foreach ( $saved[ $section ] as $field ) {
				$clean = self::sanitize_field_row( $field );
				if ( ! empty( $clean ) ) {
					$out[ $section ][] = $clean;
				}
			}
		}

		return $out;
	}

	/**
	 * Sanitize a posted field collection before it is stored.
	 *
	 * @param array<string, mixed> $incoming Posted field collection.
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function sanitize_saved_fields( array $incoming ): array {
		$previous = get_option( 'wcfep_checkout_fields', array() );
		$previous = is_array( $previous ) ? $previous : array();
		$out = array();
		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			$out[ $section ] = array();
			$rows = isset( $incoming[ $section ] ) && is_array( $incoming[ $section ] ) ? $incoming[ $section ] : array();
			$old_rows = isset( $previous[ $section ] ) && is_array( $previous[ $section ] ) ? $previous[ $section ] : array();
			$old_by_name = array();
			foreach ( $old_rows as $old ) {
				if ( is_array( $old ) && isset( $old['settings']['name'] ) && is_string( $old['settings']['name'] ) ) {
					$old_by_name[ $old['settings']['name'] ] = $old;
				}
			}
			foreach ( $rows as $field ) {
				$clean = self::sanitize_field_row( $field );
				if ( empty( $clean ) ) {
					continue;
				}
				$name = $clean['settings']['name'];
				$old = $old_by_name[ $name ] ?? null;
				if ( is_array( $old ) && ! self::is_type_allowed( (string) ( $old['settings']['type'] ?? 'text' ) ) ) {
					// A free-edition request cannot replace a stored paid-only field.
					continue;
				}
				if ( is_array( $old ) ) {
					// Preserve existing settings that this edition cannot edit. Never accept
					// new paid-only settings from the submitted free-edition payload.
					$clean['settings'] = array_merge( $old['settings'], $clean['settings'] );
					if ( isset( $old['conditionals'] ) && is_array( $old['conditionals'] ) ) {
						$clean['conditionals'] = $old['conditionals'];
					}
				}
				$out[ $section ][] = $clean;
			}
			foreach ( $old_rows as $old ) {
				if ( ! is_array( $old ) || empty( $old['settings'] ) || ! is_array( $old['settings'] ) ) {
					continue;
				}
				if ( ! self::is_type_allowed( (string) ( $old['settings']['type'] ?? 'text' ) ) ) {
					$out[ $section ][] = $old;
				}
			}
		}
		return $out;
	}

	/**
	 * Keep one builder row, with only the settings this edition uses.
	 *
	 * @param mixed $field Posted or stored field row.
	 * @return array<string, mixed>
	 */
	private static function sanitize_field_row( $field ): array {
		if ( ! is_array( $field ) || empty( $field['settings'] ) || ! is_array( $field['settings'] ) ) {
			return array();
		}

		$settings = $field['settings'];
		$type     = isset( $settings['type'] ) ? sanitize_key( (string) $settings['type'] ) : 'text';
		if ( ! self::is_type_allowed( $type ) ) {
			return array();
		}

		$name = isset( $settings['name'] ) ? sanitize_key( str_replace( ' ', '_', (string) $settings['name'] ) ) : '';
		if ( '' === $name ) {
			return array();
		}

		$classes = array();
		if ( isset( $settings['class'] ) && is_array( $settings['class'] ) ) {
			foreach ( $settings['class'] as $class_name ) {
				$class_name = sanitize_html_class( (string) $class_name );
				if ( '' !== $class_name ) {
					$classes[] = $class_name;
				}
			}
		}

		$options = array();
		if ( in_array( $type, array( 'select', 'radio' ), true ) && isset( $settings['options'] ) && is_array( $settings['options'] ) ) {
			foreach ( $settings['options'] as $option ) {
				if ( ! is_array( $option ) ) {
					continue;
				}
				$value = isset( $option['value'] ) ? sanitize_text_field( (string) $option['value'] ) : '';
				$label = isset( $option['label'] ) ? sanitize_text_field( (string) $option['label'] ) : '';
				if ( '' === $value && '' === $label ) {
					continue;
				}
				$options[] = array(
					'value' => $value,
					'label' => $label,
				);
			}
		}

		$default = isset( $settings['default'] ) ? (string) $settings['default'] : '';
		$default = ( 'textarea' === $type ) ? sanitize_textarea_field( $default ) : sanitize_text_field( $default );

		$phone_format = '';
		if ( 'tel' === $type && isset( $settings['phone_format'] ) ) {
			$phone_format = (string) preg_replace( '/[^0-9#+\-\/\(\) ]/', '', (string) $settings['phone_format'] );
		}

		$width = \WCFEP_Lite\Utils\FieldLayout::width( $field );
		$width = ( $width <= 6 ) ? 6 : 12;
		$x     = isset( $field['x'] ) ? absint( $field['x'] ) : 0;
		$x     = ( 12 === $width || $x < 6 ) ? 0 : 6;

		$row_id = isset( $field['i'] ) ? sanitize_text_field( (string) $field['i'] ) : $name;

		return array(
			'x'        => $x,
			'y'        => isset( $field['y'] ) ? absint( $field['y'] ) : 0,
			'w'        => $width,
			'h'        => 1,
			'i'        => $row_id,
			'settings' => array(
				'name'                => $name,
				'label'               => isset( $settings['label'] ) ? sanitize_text_field( (string) $settings['label'] ) : '',
				'type'                => $type,
				'field_type'          => $type,
				'required'            => ! empty( $settings['required'] ),
				'enabled'             => ! array_key_exists( 'enabled', $settings ) || ! empty( $settings['enabled'] ),
				'placeholder'         => isset( $settings['placeholder'] ) ? sanitize_text_field( (string) $settings['placeholder'] ) : '',
				'default'             => $default,
				'section'             => in_array( isset( $settings['section'] ) ? sanitize_key( (string) $settings['section'] ) : '', array( 'billing', 'shipping', 'additional' ), true )
					? sanitize_key( (string) $settings['section'] )
					: 'billing',
				'priority'            => isset( $settings['priority'] ) ? absint( $settings['priority'] ) : 10,
				'class'               => $classes,
				'options'             => $options,
				'phone_format'        => $phone_format,
				'disable_persistence' => ! empty( $settings['disable_persistence'] ),
			),
		);
	}

	/**
	 * Full edition product page.
	 *
	 * @return string
	 */
	public static function upgrade_url(): string {
		$url = 'https://lumowp.com/';

		return (string) apply_filters( 'wcfep/upgrade_url', $url );
	}
}
