<?php
/** Checkout width presentation shared by classic and block checkout. */
namespace WCFEP_Lite\Utils;
defined( 'ABSPATH' ) || exit;

class FieldLayout {
	/** Normalize stored grid widths without accepting malformed input. */
	public static function width( $field ): int {
		$value = $field['w'] ?? 12;
		return is_numeric( $value ) && (float) $value > 0 && (float) $value <= 6 ? 6 : 12;
	}

	/** Native block fields keep React ownership; only their CSS sizing changes. */
	public static function block_css( $sections ): string {
		if ( ! is_array( $sections ) ) return '';
		$css = '';
		$keys = array( 'first_name', 'last_name', 'company', 'country', 'address_1', 'address_2', 'city', 'state', 'postcode', 'phone' );
		foreach ( array( 'billing', 'shipping', 'additional' ) as $section ) {
			foreach ( (array) ( $sections[ $section ] ?? array() ) as $field ) {
				if ( ! is_array( $field ) || empty( $field['settings']['enabled'] ) ) continue;
				$name = $field['settings']['name'] ?? '';
				if ( 'billing_email' === $name ) {
					$css .= self::size_rule( '.wc-block-checkout__contact-fields .wc-block-components-address-form__email', $field );
				}
				if ( 'order_comments' === $name ) {
					$css .= self::size_rule( '.wc-block-checkout__add-note .wc-block-components-textarea', $field );
				}
				foreach ( $keys as $key ) {
					if ( $name !== $section . '_' . $key ) continue;
					$selector = '.wc-block-checkout__form .wc-block-checkout__' . $section . '-fields .wc-block-components-address-form .' . 'wc-block-components-address-form__' . $key;
					$css .= self::size_rule( $selector, $field );
				}
			}
		}
		return $css;
	}

	/** Generate widths from fixed selectors and normalized numeric values only. */
	private static function size_rule( string $selector, array $field ): string {
		$width = self::width( $field ) === 6 ? 'calc(50% - 6px)' : '100%';
		return $selector . '{flex:0 0 ' . $width . '!important;width:' . $width . '!important;max-width:' . $width . '!important;min-width:0;box-sizing:border-box;}'
			. '@media(max-width:600px){' . $selector . '{flex-basis:100%!important;width:100%!important;max-width:100%!important;}}';
	}

	/** Load only on checkout; no settings or field values are modified. */
	public static function enqueue(): void {
		if ( ! function_exists( 'is_checkout' ) || ! is_checkout() || is_order_received_page() ) return;
		wp_enqueue_style( 'wcfep-field-layout', WCFEP_LITE_URL . 'assets/css/frontend/field-layout.css', array(), WCFEP_LITE_VERSION );
		$css = self::block_css( get_option( 'wcfep_checkout_fields', array() ) );
		if ( $css !== '' ) wp_add_inline_style( 'wcfep-field-layout', $css );
	}
}
