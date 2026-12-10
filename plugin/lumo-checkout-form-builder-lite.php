<?php
/**
 * Plugin Name: Checkout Field Editor (Checkout Manager) for WooCommerce - Lumo Lite
 * Plugin URI: https://lumowp.com/
 * Description: Edit WooCommerce checkout fields with a drag and drop builder. Billing, shipping and additional fields, plus the basic field types.
 * Version: 1.4.6
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Lumo WP Group
 * Author URI: https://lumowp.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: lumo-checkout-form-builder-lite
 * Domain Path: /languages
 * Requires Plugins: woocommerce
 * WC requires at least: 8.0
 * WC tested up to: 10.9
 *
 * @package WCFEP_Lite
 */

defined( 'ABSPATH' ) || exit;

/**
 * The full edition stores the same checkout fields, so only one copy may run.
 *
 * @return bool
 */
function wcfep_lite_full_edition_active() {
	if ( defined( 'WCFEP_IS_PRO' ) || class_exists( 'WCFEP\\Core\\Plugin', false ) ) {
		return true;
	}

	$plugins = (array) get_option( 'active_plugins', array() );
	if ( is_multisite() ) {
		$plugins = array_merge( $plugins, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	}

	foreach ( $plugins as $plugin ) {
		if ( strpos( (string) $plugin, 'lumo-wc-checkout-field-editor/' ) === 0 ) {
			return true;
		}
	}

	return false;
}

/**
 * Explain why this copy is idle.
 *
 * @return void
 */
function wcfep_lite_idle_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}

	echo '<div class="notice notice-warning"><p>'
		. esc_html__( 'Lumo Checkout Form Builder Lite is idle because the full edition is active. Keep only one of them active.', 'lumo-checkout-form-builder-lite' )
		. '</p></div>';
}

if ( wcfep_lite_full_edition_active() ) {
	add_action( 'admin_notices', 'wcfep_lite_idle_notice' );
	return;
}

define( 'WCFEP_LITE_VERSION', '1.4.6' );
define( 'WCFEP_LITE_FILE', __FILE__ );
define( 'WCFEP_LITE_PATH', plugin_dir_path( __FILE__ ) );
define( 'WCFEP_LITE_URL', plugins_url( '/', __FILE__ ) );
define( 'WCFEP_LITE_PLUGIN_SLUG', 'lumo-checkout-form-builder-lite' );
define( 'WCFEP_LITE_IS_PRO', false );

require_once WCFEP_LITE_PATH . 'includes/Core/Loader.php';

\WCFEP_Lite\Core\Plugin::instance();

/**
 * Short note under the settings header. Pro-only tools stay in the full edition.
 *
 * @return void
 */
function wcfep_lite_upgrade_notice() {
	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$url = \WCFEP_Lite\Core\Features::upgrade_url();
	echo '<div class="notice notice-info"><p>';
	echo esc_html__( 'This free edition edits billing, shipping and additional checkout fields with the basic field types. File upload, date and time, conditional rules and product-specific fields are in the full edition.', 'lumo-checkout-form-builder-lite' );
	echo ' <a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">';
	echo esc_html__( 'See the full edition', 'lumo-checkout-form-builder-lite' );
	echo '</a></p></div>';
}

add_action( 'wcfep/settings_after_header', 'wcfep_lite_upgrade_notice' );

add_filter(
	'wcfep/plugin_title',
	static function () {
		return __( 'Lumo Checkout Form Builder Lite', 'lumo-checkout-form-builder-lite' );
	}
);

/**
 * Register the settings screen under Lumo WP.
 *
 * @return void
 */
function wcfep_lite_register_lumo_wp_submenu() {
	\WCFEP_Lite\Admin\WpMenu::add_submenu(
		array(
			'page_title' => __( 'Checkout Form Builder Lite', 'lumo-checkout-form-builder-lite' ),
			'menu_title' => __( 'Checkout Form Builder Lite', 'lumo-checkout-form-builder-lite' ),
			'capability' => \WCFEP_Lite\Core\Capabilities::required( 'menu' ),
			'menu_slug'  => WCFEP_LITE_PLUGIN_SLUG,
			'callback'   => static function () {
				\WCFEP_Lite\Core\Plugin::instance()->render_admin_page();
			},
		)
	);
}

add_action( 'admin_menu', 'wcfep_lite_register_lumo_wp_submenu', 5 );

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
		}
	}
);

register_activation_hook( __FILE__, array( 'WCFEP_Lite\\Core\\Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'WCFEP_Lite\\Core\\Plugin', 'deactivate' ) );
