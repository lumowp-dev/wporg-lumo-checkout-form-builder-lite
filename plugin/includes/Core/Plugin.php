<?php
/**
 * Main Plugin Class
 *
 * @package WCFEP_Lite
 */

namespace WCFEP_Lite\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Main Plugin Class
 */
class Plugin {
	/**
	 * Single instance
	 *
	 * @var Plugin
	 */
	private static $instance = null;

	/**
	 * Get instance
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->load_textdomain();
		$this->init_hooks();
		// After all plugins load so WooCommerce exists. This file sorts before woocommerce/.
		add_action( 'plugins_loaded', array( $this, 'check_dependencies' ), 11 );
		add_action( 'plugins_loaded', array( $this, 'load_plugin_features' ), 20 );
	}

	/**
	 * Check dependencies after plugins_loaded.
	 *
	 * @return void
	 */
	public function check_dependencies() {
		if ( Capabilities::is_woocommerce_active() ) {
			return;
		}

		add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
	}

	/**
	 * WooCommerce missing notice
	 */
	public function woocommerce_missing_notice() {
		?>
		<div class="notice notice-error">
			<p>
				<?php
				/* translators: %s: Plugin name */
				echo wp_kses_post( sprintf( __( '<strong>%s</strong> requires WooCommerce to be installed and activated.', 'lumo-checkout-form-builder-lite' ), 'Lumo Checkout Form Builder Lite' ) );
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Load textdomain
	 * WordPress 4.6+ loads translations automatically from /languages folder
	 */
	private function load_textdomain() {
		// WordPress loads translations automatically since version 4.6+.
		// No need to call load_plugin_textdomain().
	}

	/**
	 * Init hooks
	 */
	private function init_hooks() {
		add_action( 'admin_init', array( $this, 'maybe_redirect_legacy_menu_slug' ), 1 );
		// Submenu is registered from main plugin file (wcfep_register_lumo_wp_submenu) so Lumo WP always gets the entry like other Lumo plugins.
		// After the Lumo WP menu is built. Avoid an empty parent slug, which can break the admin menu.
		add_action( 'admin_menu', array( $this, 'register_hidden_welcome_page' ), 102 );
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_assets' ) );
		add_action( 'admin_init', array( $this, 'suppress_admin_notices' ), 1000 );
		add_action( 'admin_init', array( $this, 'maybe_redirect_to_welcome' ) );
		add_action( 'wp_ajax_wcfep_scan_default_fields', array( $this, 'ajax_scan_default_fields' ) );
		add_action( 'wp_ajax_wcfep_create_classic_checkout', array( $this, 'ajax_create_classic_checkout' ) );
		add_action( 'wp_ajax_wcfep_dismiss_block_notice', array( $this, 'ajax_dismiss_block_notice' ) );
		add_action( 'wp_ajax_wcfep_save_general_settings', array( $this, 'ajax_save_general_settings' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WCFEP_LITE_FILE ), array( $this, 'plugin_action_links' ) );

		// Ensure Block Checkout CSS is loaded on checkout pages.
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_block_checkout_styles' ) );
	}

	/**
	 * Enqueue Block Checkout CSS on checkout pages
	 */
	public function enqueue_block_checkout_styles() {
		// Check if this is the checkout page (multiple methods for compatibility).
		$is_checkout = false;

		// Method 1: WooCommerce function.
		if ( function_exists( 'is_checkout' ) && is_checkout() ) {
			$is_checkout = true;
		}

		// Method 2: Check page ID directly.
		if ( ! $is_checkout && function_exists( 'wc_get_page_id' ) ) {
			$checkout_page_id = wc_get_page_id( 'checkout' );
			if ( $checkout_page_id > 0 && is_page( $checkout_page_id ) ) {
				$is_checkout = true;
			}
		}

		// Method 3: Check for WooCommerce checkout block.
		if ( ! $is_checkout && is_singular() ) {
			global $post;
			if ( $post && has_block( 'woocommerce/checkout', $post ) ) {
				$is_checkout = true;
			}
		}

		if ( ! $is_checkout ) {
			return;
		}

		// Enqueue dashicons and our block checkout CSS.
		wp_enqueue_style( 'dashicons' );
		wp_enqueue_style(
			'wcfep-checkout-blocks-frontend',
			WCFEP_LITE_URL . 'assets/css/blocks/checkout-frontend.css',
			array( 'dashicons' ),
			WCFEP_LITE_VERSION
		);
	}

	/**
	 * Load WooCommerce-dependent features after all plugins are loaded (fixes load order vs WooCommerce).
	 *
	 * @return void
	 */
	public function load_plugin_features(): void {
		static $loaded = false;
		if ( $loaded ) {
			return;
		}

		if ( ! Capabilities::is_woocommerce_active() ) {
			return;
		}

		$loaded = true;

		/**
		 * Fires before this edition registers its modules.
		 *
		 * Pro-only modules hook here and bail when their feature flag is off.
		 */
		do_action( 'wcfep/boot' );

		if ( Features::enabled( 'order_meta' ) ) {
			new \WCFEP_Lite\Admin\OrderMetaBox();
		}

		new \WCFEP_Lite\Frontend\CheckoutFields();
		new \WCFEP_Lite\Frontend\EmailIntegration();

		if ( Features::enabled( 'blocks' ) ) {
			new \WCFEP_Lite\Integration\BlockCheckout();
			$this->register_block_integration();
		}

		if ( Features::enabled( 'persistence' ) ) {
			new \WCFEP_Lite\Utils\FieldPersistence();
		}
	}

	/**
	 * Register Block Integration with WooCommerce Blocks
	 */
	private function register_block_integration() {
		add_action(
			'woocommerce_blocks_checkout_block_registration',
			function( $integration_registry ) {
				$integration_registry->register( new \WCFEP_Lite\Integration\BlockIntegration() );
			}
		);
	}

	/**
	 * Redirect old admin page slug (pre–8.15) to the Lumo-prefixed slug used under Lumo WP.
	 *
	 * @return void
	 */
	public function maybe_redirect_legacy_menu_slug() {
		if ( ! is_admin() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = sanitize_text_field( wp_unslash( $_GET['page'] ) );
		if ( 'wc-checkout-field-editor' !== $page ) {
			return;
		}

		if ( ! Capabilities::current_user_can_manage( 'legacy_redirect' ) ) {
			return;
		}

		wp_safe_redirect( admin_url( 'admin.php?page=' . \WCFEP_LITE_PLUGIN_SLUG ) );
		exit;
	}

	/**
	 * Register the welcome screen URL without showing a sidebar item.
	 *
	 * @return void
	 */
	public function register_hidden_welcome_page() {
		// Parent options.php keeps the screen off the sidebar while leaving it
		// registered under admin_page_wcfep-welcome. Removing a Lumo WP submenu
		// after add_submenu_page made WordPress treat the URL as unauthorized.
		add_submenu_page(
			'options.php',
			__( 'Welcome to Lumo Checkout Form Builder', 'lumo-checkout-form-builder-lite' ),
			__( 'Welcome', 'lumo-checkout-form-builder-lite' ),
			Capabilities::required( 'welcome' ),
			'wcfep-welcome',
			array( $this, 'render_welcome_page' )
		);
	}

	/**
	 * Render admin page
	 */
	public function render_admin_page() {
		$controller = new \WCFEP_Lite\Admin\Controllers\SettingsController();
		$controller->render();
	}

	/**
	 * Render welcome page
	 */
	public function render_welcome_page() {
		if ( ! Capabilities::current_user_can_manage( 'welcome' ) ) {
			wp_die( esc_html__( 'You do not have sufficient permissions to access this page.', 'lumo-checkout-form-builder-lite' ) );
		}

		// Include welcome view.
		$view_file = WCFEP_LITE_PATH . 'templates/admin/welcome.php';
		if ( file_exists( $view_file ) ) {
			include $view_file;
		}
	}

	/**
	 * Maybe redirect to welcome page on first visit
	 */
	public function maybe_redirect_to_welcome() {
		if ( ! get_transient( 'wcfep_activation_redirect' ) ) {
			return;
		}

		delete_transient( 'wcfep_activation_redirect' );

		if ( wp_doing_ajax() || is_network_admin() ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['activate-multi'] ) ) {
			return;
		}

		if ( ! Capabilities::current_user_can_manage( 'welcome' ) ) {
			return;
		}

		if ( get_option( 'wcfep_welcome_shown' ) ) {
			return;
		}

		update_option( 'wcfep_welcome_shown', true );

		$target = Capabilities::is_woocommerce_active() ? 'wcfep-welcome' : \WCFEP_LITE_PLUGIN_SLUG;
		wp_safe_redirect( admin_url( 'admin.php?page=' . $target ) );
		exit;
	}

	/**
	 * Suppress admin notices on plugin pages
	 */
	public function suppress_admin_notices() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';

		if ( \WCFEP_LITE_PLUGIN_SLUG !== $page && 'wcfep-welcome' !== $page ) {
			return;
		}

		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
	}

	/**
	 * Admin assets
	 *
	 * @param string $hook Current hook.
	 */
	public function admin_assets( $hook ) {
		$is_welcome = ( false !== strpos( $hook, 'wcfep-welcome' ) );

		// Load assets on main settings page and welcome page.
		if ( \WCFEP_Lite\Admin\WpMenu::get_hook_suffix( \WCFEP_LITE_PLUGIN_SLUG ) !== $hook && ! $is_welcome ) {
			return;
		}

		// For welcome page, only load base styles.
		if ( $is_welcome ) {
			wp_enqueue_style( 'dashicons' );
			wp_enqueue_style(
				'wcfep-welcome',
				WCFEP_LITE_URL . 'assets/css/admin/welcome.css',
				array( 'dashicons' ),
				WCFEP_LITE_VERSION
			);
			return;
		}

		// Dashicons.
		wp_enqueue_style( 'dashicons' );

		// Vue.js.
		wp_enqueue_script(
			'wcfep-vue',
			WCFEP_LITE_URL . 'assets/lib/vue.min.js',
			array(),
			'2.6.14',
			true
		);

		// Vue Grid Layout.
		wp_enqueue_script(
			'wcfep-vue-grid-layout',
			WCFEP_LITE_URL . 'assets/lib/vue-grid-layout.min.js',
			array( 'wcfep-vue' ),
			'2.3.7',
			true
		);

		// Form Builder JS.
		wp_enqueue_script(
			'wcfep-form-builder',
			WCFEP_LITE_URL . 'assets/js/admin/form-builder.js',
			array( 'jquery', 'wcfep-vue', 'wcfep-vue-grid-layout' ),
			WCFEP_LITE_VERSION,
			true
		);

		wp_enqueue_style( 'wcfep-admin-base', WCFEP_LITE_URL . 'assets/css/admin/settings-app.css', array(), WCFEP_LITE_VERSION );

		wp_enqueue_style(
			'wcfep-full-edition',
			WCFEP_LITE_URL . 'assets/css/admin/full-edition.css',
			array( 'wcfep-admin-base' ),
			WCFEP_LITE_VERSION
		);

		// Localize script.
		$saved_fields = get_option( 'wcfep_checkout_fields', array() );

		wp_localize_script(
			'wcfep-form-builder',
			'WCFEPSettings',
			array(
				'nonce'             => wp_create_nonce( 'wcfep_nonce' ),
				'saved_fields'      => Features::fields_for_editor( $saved_fields ),
				'export_success' => __( 'Fields exported successfully!', 'lumo-checkout-form-builder-lite' ),
				'field_types'     => Features::allowed_field_types(),
				'confirm_message' => __( 'Are you sure you want to delete this field?', 'lumo-checkout-form-builder-lite' ),
			)
		);
	}

	/**
	 * AJAX: Scan default fields
	 */
	public function ajax_scan_default_fields() {
		check_ajax_referer( 'wcfep_nonce', 'nonce' );

		if ( ! Capabilities::current_user_can_manage( 'ajax' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied', 'lumo-checkout-form-builder-lite' ) ) );
		}

		$fields = \WCFEP_Lite\Utils\FieldScanner::get_default_fields();
		wp_send_json_success( $fields );
	}

	/**
	 * AJAX: Create classic checkout page and update WooCommerce settings
	 */
	public function ajax_create_classic_checkout() {
		// Accept both nonces: the settings screen and the checkout notice.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Verified on the next lines before any data is used.
		$posted_nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
		$nonce_valid  = wp_verify_nonce( $posted_nonce, 'wcfep_create_classic_checkout' ) || wp_verify_nonce( $posted_nonce, 'wcfep_nonce' );

		if ( ! $nonce_valid ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'lumo-checkout-form-builder-lite' ) ) );
		}

		if ( ! Capabilities::current_user_can_manage( 'ajax' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied', 'lumo-checkout-form-builder-lite' ) ) );
		}

		// Check if WooCommerce is active.
		if ( ! Capabilities::is_woocommerce_active() ) {
			wp_send_json_error( array( 'message' => __( 'WooCommerce is not active', 'lumo-checkout-form-builder-lite' ) ) );
		}

		// Check if a classic checkout page already exists.
		$existing_pages = get_posts(
			array(
				'post_type'      => 'page',
				'post_status'    => 'publish',
				's'              => '[woocommerce_checkout]',
				'posts_per_page' => 1,
			)
		);

		if ( ! empty( $existing_pages ) ) {
			$existing_page = $existing_pages[0];

			// Update WooCommerce checkout page setting.
			update_option( 'woocommerce_checkout_page_id', $existing_page->ID );

			// Clear WooCommerce cache.
			if ( function_exists( 'wc_clear_notices' ) ) {
				wc_clear_notices();
			}

			wp_send_json_success(
				array(
					'message'  => __( 'Existing classic checkout page found and set as default!', 'lumo-checkout-form-builder-lite' ),
					'page_id'  => $existing_page->ID,
					'page_url' => get_permalink( $existing_page->ID ),
					'edit_url' => get_edit_post_link( $existing_page->ID, 'raw' ),
					'existing' => true,
				)
			);
		}

		// Create new classic checkout page.
		$page_data = array(
			'post_title'   => __( 'Checkout (Classic)', 'lumo-checkout-form-builder-lite' ),
			'post_content' => '[woocommerce_checkout]',
			'post_status'  => 'publish',
			'post_type'    => 'page',
			'post_author'  => get_current_user_id(),
		);

		$page_id = wp_insert_post( $page_data, true );

		if ( is_wp_error( $page_id ) ) {
			wp_send_json_error(
				array(
					/* translators: %s: Error message */
					'message' => sprintf( __( 'Failed to create page: %s', 'lumo-checkout-form-builder-lite' ), $page_id->get_error_message() ),
				)
			);
		}

		// Update WooCommerce checkout page setting.
		update_option( 'woocommerce_checkout_page_id', $page_id );

		// Clear WooCommerce cache.
		if ( function_exists( 'wc_clear_notices' ) ) {
			wc_clear_notices();
		}

		// Clear any page cache.
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}

		wp_send_json_success(
			array(
				'message'  => __( 'Classic checkout page created and set as default!', 'lumo-checkout-form-builder-lite' ),
				'page_id'  => $page_id,
				'page_url' => get_permalink( $page_id ),
				'edit_url' => get_edit_post_link( $page_id, 'raw' ),
				'existing' => false,
			)
		);
	}

	/**
	 * AJAX: Dismiss block checkout notice
	 */
	public function ajax_dismiss_block_notice() {
		check_ajax_referer( 'wcfep_dismiss_block_notice', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied', 'lumo-checkout-form-builder-lite' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$permanent = isset( $_POST['permanent'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['permanent'] ) );

		if ( $permanent ) {
			// Save to user meta.
			update_user_meta( get_current_user_id(), 'wcfep_block_notice_dismissed', '1' );
		}

		wp_send_json_success( array( 'message' => __( 'Notice dismissed', 'lumo-checkout-form-builder-lite' ) ) );
	}

	/**
	 * AJAX: Save general settings
	 */
	public function ajax_save_general_settings() {
		check_ajax_referer( 'wcfep_nonce', 'nonce' );

		if ( ! Capabilities::current_user_can_manage( 'ajax' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied', 'lumo-checkout-form-builder-lite' ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$hide_block_notice = isset( $_POST['hide_block_notice'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['hide_block_notice'] ) );

		$settings = array(
			'hide_block_notice' => $hide_block_notice,
		);

		update_option( 'wcfep_general_settings', $settings );

		// If enabling the notice again, also clear user meta for all admins.
		if ( ! $hide_block_notice ) {
			// Clear dismiss flag for all users.
			delete_metadata( 'user', 0, 'wcfep_block_notice_dismissed', '', true );
		}

		wp_send_json_success( array( 'message' => __( 'Settings saved', 'lumo-checkout-form-builder-lite' ) ) );
	}

	/**
	 * Add plugin action links
	 *
	 * @param array $links Plugin action links.
	 * @return array
	 */
	public function plugin_action_links( $links ) {
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'admin.php?page=' . \WCFEP_LITE_PLUGIN_SLUG ) ),
			esc_html__( 'Settings', 'lumo-checkout-form-builder-lite' )
		);

		array_unshift( $links, $settings_link );

		return $links;
	}

	/**
	 * Activation hook
	 */
	public static function activate() {
		set_transient( 'wcfep_activation_redirect', true, 30 );
	}

	/**
	 * Deactivation hook
	 */
	public static function deactivate() {
		// Cleanup if needed.
	}
}

