<?php
/**
 * Admin capability helpers.
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves who may manage this plugin in wp-admin.
 */
final class Capabilities {

	/**
	 * Whether WooCommerce is loaded.
	 *
	 * Call only after plugins_loaded (or from admin_menu / AJAX / page callbacks).
	 * Checking during this plugin's file load is always too early: the slug sorts
	 * before woocommerce/, so the WooCommerce class does not exist yet.
	 *
	 * @return bool
	 */
	public static function is_woocommerce_active(): bool {
		return class_exists( 'WooCommerce', false );
	}

	/**
	 * Capability used to register admin screens.
	 *
	 * Shop managers get manage_woocommerce when WooCommerce is active.
	 * Administrators keep access via manage_options when it is not, so they
	 * see a real dependency message instead of WordPress's permission screen.
	 *
	 * @param string $context Caller context.
	 * @return string
	 */
	public static function required( string $context = 'settings' ): string {
		$capability = self::is_woocommerce_active() ? 'manage_woocommerce' : 'manage_options';

		/**
		 * Filter: wcfep/capability. Capability required for a given admin context.
		 *
		 * @param string $capability Capability name.
		 * @param string $context    Caller context.
		 */
		return (string) apply_filters( 'wcfep/capability', $capability, $context );
	}

	/**
	 * Whether the current user may manage this plugin.
	 *
	 * @param string $context Caller context.
	 * @return bool
	 */
	public static function current_user_can_manage( string $context = 'settings' ): bool {
		if ( current_user_can( self::required( $context ) ) ) {
			return true;
		}

		return current_user_can( 'manage_options' );
	}
}
