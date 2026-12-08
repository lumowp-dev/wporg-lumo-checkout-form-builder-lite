<?php
/**
 * Form Builder Vue Template
 *
 * @package WCFEP_Lite
 */

defined( 'ABSPATH' ) || exit;
?>

<div id="wcfep_form_builder" class="wcfep-form-builder" v-cloak>
	<!-- Navigation Rail (Left Sidebar) -->
	<aside class="wcfep-sidebar"><div class="wcfep-brand"><span class="wcfep-brand-name"><span class="wcfep-brand-word">lum<span class="wcfep-brand-o">o<a class="wcfep-brand-wp" href="https://lumowp.com/" target="_blank" rel="noopener noreferrer" aria-label="Lumo WP"><span class="wcfep-brand-wp-face"><span>W</span><span>P</span></span><span class="wcfep-brand-sparks" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></span></a></span></span><span class="wcfep-brand-dot">.</span></span></div><strong class="wcfep-product-name">Checkout Field Editor</strong><p class="wcfep-side-copy"><?php esc_html_e('Build a better checkout.', 'lumo-checkout-form-builder-lite'); ?></p><nav class="wcfep-nav-rail">
		<a href="#billing" class="wcfep-nav-item" @click.prevent="switchSection('billing')" :class="{'active': currentSection === 'billing'}">
			<span class="dashicons dashicons-id-alt"></span>
			<div class="wcfep-nav-label">
				<?php esc_html_e( 'Billing Fields', 'lumo-checkout-form-builder-lite' ); ?>
				<div class="wcfep-nav-meta"><?php esc_html_e( 'Customer info', 'lumo-checkout-form-builder-lite' ); ?></div>
			</div>
		</a>
		<a href="#shipping" class="wcfep-nav-item" @click.prevent="switchSection('shipping')" :class="{'active': currentSection === 'shipping'}">
			<span class="dashicons dashicons-car"></span>
			<div class="wcfep-nav-label">
				<?php esc_html_e( 'Shipping Fields', 'lumo-checkout-form-builder-lite' ); ?>
				<div class="wcfep-nav-meta"><?php esc_html_e( 'Delivery address', 'lumo-checkout-form-builder-lite' ); ?></div>
			</div>
		</a>
		<a href="#additional" class="wcfep-nav-item" @click.prevent="switchSection('additional')" :class="{'active': currentSection === 'additional'}">
			<span class="dashicons dashicons-edit-page"></span>
			<div class="wcfep-nav-label">
				<?php esc_html_e( 'Additional Fields', 'lumo-checkout-form-builder-lite' ); ?>
				<div class="wcfep-nav-meta"><?php esc_html_e( 'Order notes & extras', 'lumo-checkout-form-builder-lite' ); ?></div>
			</div>
		</a>
		
		<div class="wcfep-nav-divider"></div>
		
		<a href="#settings" class="wcfep-nav-item" @click.prevent="switchSection('settings')" :class="{'active': currentSection === 'settings'}">
			<span class="dashicons dashicons-admin-generic"></span>
			<div class="wcfep-nav-label">
				<?php esc_html_e( 'General Settings', 'lumo-checkout-form-builder-lite' ); ?>
				<div class="wcfep-nav-meta"><?php esc_html_e( 'Plugin options', 'lumo-checkout-form-builder-lite' ); ?></div>
			</div>
		</a>
		<a href="#pro" class="wcfep-nav-item wcfep-nav-item-pro" @click.prevent="switchSection('pro')" :class="{'active': currentSection === 'pro'}">
			<span class="dashicons dashicons-star-filled"></span>
			<div class="wcfep-nav-label">
				<?php esc_html_e( 'Full Edition', 'lumo-checkout-form-builder-lite' ); ?>
				<div class="wcfep-nav-meta"><?php esc_html_e( 'Extra tools', 'lumo-checkout-form-builder-lite' ); ?></div>
			</div>
		</a>
	</nav><div class="wcfep-side-version">Lumo WP · <?php echo esc_html(WCFEP_LITE_VERSION); ?></div></aside>

	<!-- Main Content Area -->
	<main class="wcfep-main-content"><header class="wcfep-topbar"><span class="wcfep-breadcrumb" dir="ltr">Lumo WP / <strong>Checkout Fields</strong></span><div class="wcfep-header-actions">
					<button type="button" id="wcfep-start-tour" class="wcfep-btn wcfep-btn-tour">
						<span class="dashicons dashicons-welcome-learn-more"></span>
						<?php esc_html_e( 'Setup Guide', 'lumo-checkout-form-builder-lite' ); ?>
					</button>
					<button type="button" id="wcfep-header-save-btn" v-show="currentSection !== 'pro'" class="wcfep-btn wcfep-btn-save">
						<span class="dashicons dashicons-saved"></span>
						<?php esc_html_e( 'Save Changes', 'lumo-checkout-form-builder-lite' ); ?>
					</button>
				</div></header>
		<div class="wcfep-content-header"><span class="wcfep-eyebrow">Lumo Checkout Field Editor Lite</span>
			<h2 class="wcfep-content-title">
				<span v-if="currentSection === 'billing'"><?php esc_html_e( 'Billing Fields', 'lumo-checkout-form-builder-lite' ); ?></span>
				<span v-if="currentSection === 'shipping'"><?php esc_html_e( 'Shipping Fields', 'lumo-checkout-form-builder-lite' ); ?></span>
				<span v-if="currentSection === 'additional'"><?php esc_html_e( 'Additional Fields', 'lumo-checkout-form-builder-lite' ); ?></span>
				<span v-if="currentSection === 'settings'"><?php esc_html_e( 'General Settings', 'lumo-checkout-form-builder-lite' ); ?></span>
				<span v-if="currentSection === 'pro'"><?php esc_html_e( 'Full Edition', 'lumo-checkout-form-builder-lite' ); ?></span>
			</h2>
			<p class="wcfep-content-desc">
				<span v-if="currentSection === 'billing'"><?php esc_html_e( 'Manage billing information fields shown at checkout', 'lumo-checkout-form-builder-lite' ); ?></span>
				<span v-if="currentSection === 'shipping'"><?php esc_html_e( 'Manage shipping address fields shown at checkout', 'lumo-checkout-form-builder-lite' ); ?></span>
				<span v-if="currentSection === 'additional'"><?php esc_html_e( 'Manage additional fields like order notes and custom fields', 'lumo-checkout-form-builder-lite' ); ?></span>
				<span v-if="currentSection === 'settings'"><?php esc_html_e( 'Configure general plugin options and preferences', 'lumo-checkout-form-builder-lite' ); ?></span>
				<span v-if="currentSection === 'pro'"><?php esc_html_e( 'Four tools from the full edition, each shown the way it works at checkout', 'lumo-checkout-form-builder-lite' ); ?></span>
			</p>
		</div>
		
		<!-- General Settings Section -->
		<div class="wcfep-settings-section" v-if="currentSection === 'settings'">
			<?php
			$wcfep_general_settings  = get_option( 'wcfep_general_settings', array() );
			$wcfep_hide_block_notice = ! empty( $wcfep_general_settings['hide_block_notice'] );
			?>
			<div class="wcfep-settings-card">
				<div class="wcfep-settings-card-header">
					<span class="dashicons dashicons-visibility"></span>
					<h3><?php esc_html_e( 'Admin Notices', 'lumo-checkout-form-builder-lite' ); ?></h3>
				</div>
				<div class="wcfep-settings-card-body">
					<div class="wcfep-setting-row">
						<div class="wcfep-setting-info">
							<label for="wcfep_hide_block_notice" class="wcfep-setting-label">
								<?php esc_html_e( 'Hide Block Checkout Notice', 'lumo-checkout-form-builder-lite' ); ?>
							</label>
							<p class="wcfep-setting-desc">
								<?php esc_html_e( 'When enabled, the admin notice about Block Checkout limitations will be hidden from the checkout page for all administrators.', 'lumo-checkout-form-builder-lite' ); ?>
							</p>
						</div>
						<div class="wcfep-setting-control">
							<label class="wcfep-toggle">
								<input type="checkbox" id="wcfep_hide_block_notice" name="wcfep_hide_block_notice" value="1" <?php checked( $wcfep_hide_block_notice ); ?>>
								<span class="wcfep-toggle-slider"></span>
							</label>
						</div>
					</div>
				</div>
			</div>
			
			<div class="wcfep-settings-card">
				<div class="wcfep-settings-card-header">
					<span class="dashicons dashicons-info-outline"></span>
					<h3><?php esc_html_e( 'About Block Checkout Notice', 'lumo-checkout-form-builder-lite' ); ?></h3>
				</div>
				<div class="wcfep-settings-card-body">
					<div class="wcfep-info-box">
						<p>
							<?php esc_html_e( 'Turning a field off here removes it from classic checkout and from the checkout block. Country stays on the block, because WooCommerce uses it to load the address form.', 'lumo-checkout-form-builder-lite' ); ?>
						</p>
						<p  class="wcfep-detail-27">
							<?php esc_html_e( 'For full control over all fields, use Classic Checkout with the shortcode:', 'lumo-checkout-form-builder-lite' ); ?>
							<code>[woocommerce_checkout]</code>
						</p>
					</div>
				</div>
			</div>
			
			<!-- Create Classic Checkout Card -->
			<div class="wcfep-settings-card wcfep-settings-card-highlight">
				<div class="wcfep-settings-card-header wcfep-settings-card-header-success">
					<span class="dashicons dashicons-yes-alt"></span>
					<h3><?php esc_html_e( 'Quick Setup: Classic Checkout', 'lumo-checkout-form-builder-lite' ); ?></h3>
				</div>
				<div class="wcfep-settings-card-body">
					<p class="wcfep-detail-28 wcfep-setting-desc" >
						<?php esc_html_e( 'Click the button below to automatically create a Classic Checkout page and set it as the default WooCommerce checkout. This gives you full control over all checkout fields.', 'lumo-checkout-form-builder-lite' ); ?>
					</p>
					<div class="wcfep-create-classic-wrapper">
						<button type="button" class="wcfep-btn wcfep-btn-success" id="wcfep-create-classic-admin">
							<span class="dashicons dashicons-plus-alt"></span>
							<?php esc_html_e( 'Create Classic Checkout Page', 'lumo-checkout-form-builder-lite' ); ?>
						</button>
						<div id="wcfep-create-classic-result-admin" class="wcfep-create-result" style="display: none;"></div>
					</div>
					<?php
					// Check current checkout page
					$wcfep_checkout_page_id = get_option( 'woocommerce_checkout_page_id' );
					if ( $wcfep_checkout_page_id ) {
						$wcfep_checkout_page = get_post( $wcfep_checkout_page_id );
						if ( $wcfep_checkout_page ) {
							$wcfep_is_classic = false !== strpos( $wcfep_checkout_page->post_content, '[woocommerce_checkout]' );
							?>
							<div class="wcfep-current-checkout-info">
								<span class="wcfep-checkout-status <?php echo esc_attr( $wcfep_is_classic ? 'is-classic' : 'is-block' ); ?>">
									<?php if ( $wcfep_is_classic ) : ?>
										<span class="dashicons dashicons-yes"></span>
										<?php esc_html_e( 'Currently using Classic Checkout', 'lumo-checkout-form-builder-lite' ); ?>
									<?php else : ?>
										<span class="dashicons dashicons-warning"></span>
										<?php esc_html_e( 'Currently using Block Checkout', 'lumo-checkout-form-builder-lite' ); ?>
									<?php endif; ?>
								</span>
								<a href="<?php echo esc_url( get_permalink( $wcfep_checkout_page_id ) ); ?>" target="_blank" class="wcfep-view-checkout-link">
									<?php esc_html_e( 'View Checkout', 'lumo-checkout-form-builder-lite' ); ?>
									<span class="dashicons dashicons-external"></span>
								</a>
							</div>
							<?php
						}
					}
					?>
				</div>
			</div>

			<!-- Import/Export Settings Card -->
			<div class="wcfep-settings-card">
				<div class="wcfep-settings-card-header">
					<span class="dashicons dashicons-database"></span>
					<h3><?php esc_html_e( 'Import & Export', 'lumo-checkout-form-builder-lite' ); ?></h3>
				</div>
				<div class="wcfep-settings-card-body">
					<div class="wcfep-setting-row">
						<div class="wcfep-setting-info">
							<label class="wcfep-setting-label">
								<?php esc_html_e( 'Export Fields', 'lumo-checkout-form-builder-lite' ); ?>
							</label>
							<p class="wcfep-setting-desc">
								<?php esc_html_e( 'Download all checkout field configurations as a JSON file. Use this to backup your settings or transfer to another site.', 'lumo-checkout-form-builder-lite' ); ?>
							</p>
						</div>
						<div class="wcfep-setting-control">
							<button type="button" id="wcfep-export-btn" class="wcfep-btn wcfep-btn-secondary">
								<span class="dashicons dashicons-download"></span>
								<?php esc_html_e( 'Export', 'lumo-checkout-form-builder-lite' ); ?>
							</button>
						</div>
					</div>
					<div class="wcfep-setting-row">
						<div class="wcfep-setting-info">
							<label class="wcfep-setting-label">
								<?php esc_html_e( 'Import Fields', 'lumo-checkout-form-builder-lite' ); ?>
							</label>
							<p class="wcfep-setting-desc">
								<?php esc_html_e( 'Upload a JSON file exported from this plugin to restore or transfer field configurations.', 'lumo-checkout-form-builder-lite' ); ?>
							</p>
						</div>
						<div class="wcfep-setting-control">
							<button type="button" id="wcfep-import-btn" class="wcfep-btn wcfep-btn-secondary">
								<span class="dashicons dashicons-upload"></span>
								<?php esc_html_e( 'Import', 'lumo-checkout-form-builder-lite' ); ?>
							</button>
						</div>
					</div>
					<div class="wcfep-setting-row">
						<div class="wcfep-setting-info">
							<label class="wcfep-setting-label">
								<?php esc_html_e( 'Reset to Default', 'lumo-checkout-form-builder-lite' ); ?>
							</label>
							<p class="wcfep-setting-desc">
								<?php esc_html_e( 'Remove all custom fields and restore WooCommerce default checkout fields. This action cannot be undone.', 'lumo-checkout-form-builder-lite' ); ?>
							</p>
						</div>
						<div class="wcfep-setting-control">
							<button type="button" id="wcfep-reset-btn" class="wcfep-btn wcfep-btn-danger">
								<span class="dashicons dashicons-image-rotate"></span>
								<?php esc_html_e( 'Reset', 'lumo-checkout-form-builder-lite' ); ?>
							</button>
						</div>
					</div>
				</div>
			</div>
			
			<div class="wcfep-settings-actions">
				<button type="button" class="wcfep-btn wcfep-btn-save" id="wcfep-save-general-settings">
					<span class="dashicons dashicons-saved"></span>
					<?php esc_html_e( 'Save Settings', 'lumo-checkout-form-builder-lite' ); ?>
				</button>
				<span class="wcfep-settings-saved-msg" style="display: none;">
					<span class="dashicons dashicons-yes-alt"></span>
					<?php esc_html_e( 'Settings saved!', 'lumo-checkout-form-builder-lite' ); ?>
				</span>
			</div>
		</div>

		<div class="wcfep-settings-section wcfep-pro-section" v-if="currentSection === 'pro'">
			<?php $wcfep_upgrade_url = \WCFEP_Lite\Core\Features::upgrade_url(); ?>
			<div class="wcfep-edition">
				<header class="wcfep-edition-lead">
					<div>
						<h3><?php esc_html_e( 'What the full edition adds', 'lumo-checkout-form-builder-lite' ); ?></h3>
						<p><?php esc_html_e( 'This plugin keeps billing, shipping and the basic field types. The full edition adds the four tools below. Deactivate this plugin, activate the full edition, and the fields you already saved stay in place.', 'lumo-checkout-form-builder-lite' ); ?></p>
					</div>
					<a class="wcfep-btn wcfep-pro-cta" href="<?php echo esc_url( $wcfep_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'See the full edition', 'lumo-checkout-form-builder-lite' ); ?>
					</a>
				</header>

				<div class="wcfep-edition-grid">
					<article class="wcfep-feature">
						<div class="wcfep-stage wcfep-stage-product" aria-hidden="true">
							<div class="wcfep-cart is-in">
								<span class="dashicons dashicons-cart"></span>
								<div class="wcfep-cart-name">
									<strong><?php esc_html_e( 'Candle duo', 'lumo-checkout-form-builder-lite' ); ?></strong>
									<em><?php esc_html_e( 'In the cart', 'lumo-checkout-form-builder-lite' ); ?></em>
								</div>
								<div class="wcfep-cart-field">
									<span><?php esc_html_e( 'Engraving', 'lumo-checkout-form-builder-lite' ); ?></span>
									<b><?php esc_html_e( 'Happy birthday', 'lumo-checkout-form-builder-lite' ); ?></b>
								</div>
							</div>
							<div class="wcfep-cart">
								<span class="dashicons dashicons-cart"></span>
								<div class="wcfep-cart-name">
									<strong><?php esc_html_e( 'Mug', 'lumo-checkout-form-builder-lite' ); ?></strong>
									<em><?php esc_html_e( 'Not in this order', 'lumo-checkout-form-builder-lite' ); ?></em>
								</div>
							</div>
						</div>
						<div class="wcfep-feature-copy">
							<h3><?php esc_html_e( 'A question for one product', 'lumo-checkout-form-builder-lite' ); ?></h3>
							<p><?php esc_html_e( 'The extra field appears only when that product is in the cart. Other orders never see it.', 'lumo-checkout-form-builder-lite' ); ?></p>
						</div>
					</article>

					<article class="wcfep-feature">
						<div class="wcfep-stage wcfep-stage-file" aria-hidden="true">
							<div class="wcfep-drop">
								<span class="dashicons dashicons-upload"></span>
								<span class="wcfep-drop-label"><?php esc_html_e( 'Attach a file', 'lumo-checkout-form-builder-lite' ); ?></span>
								<div class="wcfep-filechip">
									<span class="dashicons dashicons-media-document"></span>
									<strong>logo.png</strong>
								</div>
							</div>
							<div class="wcfep-orderline">
								<span class="dashicons dashicons-yes-alt"></span>
								<div>
									<strong><?php esc_html_e( 'Order 1042', 'lumo-checkout-form-builder-lite' ); ?></strong>
									<em><?php esc_html_e( 'Same file, on the order', 'lumo-checkout-form-builder-lite' ); ?></em>
								</div>
								<b>logo.png</b>
							</div>
						</div>
						<div class="wcfep-feature-copy">
							<h3><?php esc_html_e( 'A file that stays with the order', 'lumo-checkout-form-builder-lite' ); ?></h3>
							<p><?php esc_html_e( 'The customer attaches a file at checkout. You open that file from the order screen.', 'lumo-checkout-form-builder-lite' ); ?></p>
						</div>
					</article>

					<article class="wcfep-feature">
						<div class="wcfep-stage wcfep-stage-types" aria-hidden="true">
							<div class="wcfep-control">
								<span><?php esc_html_e( 'Delivery date', 'lumo-checkout-form-builder-lite' ); ?></span>
								<b><i class="dashicons dashicons-calendar-alt"></i> 12 May</b>
							</div>
							<div class="wcfep-control">
								<span><?php esc_html_e( 'Time window', 'lumo-checkout-form-builder-lite' ); ?></span>
								<b><i class="dashicons dashicons-clock"></i> 14:30</b>
							</div>
							<div class="wcfep-control">
								<span><?php esc_html_e( 'Quantity', 'lumo-checkout-form-builder-lite' ); ?></span>
								<b class="is-step"><i>-</i><strong>2</strong><i>+</i></b>
							</div>
							<div class="wcfep-control is-wide">
								<span><?php esc_html_e( 'Extras', 'lumo-checkout-form-builder-lite' ); ?></span>
								<b class="is-checks">
									<i class="is-on"></i> <?php esc_html_e( 'Gift wrap', 'lumo-checkout-form-builder-lite' ); ?>
									<i class="is-on"></i> <?php esc_html_e( 'Card', 'lumo-checkout-form-builder-lite' ); ?>
								</b>
							</div>
						</div>
						<div class="wcfep-feature-copy">
							<h3><?php esc_html_e( 'More ways to ask', 'lumo-checkout-form-builder-lite' ); ?></h3>
							<p><?php esc_html_e( 'National ID, date, time, number, password, hidden, multi-select and a group of checkboxes sit beside the types you already use.', 'lumo-checkout-form-builder-lite' ); ?></p>
						</div>
					</article>

					<article class="wcfep-feature">
						<div class="wcfep-stage wcfep-stage-rule" aria-hidden="true">
							<div class="wcfep-rule-if">
								<span><?php esc_html_e( 'This is a gift', 'lumo-checkout-form-builder-lite' ); ?></span>
								<b><?php esc_html_e( 'Yes', 'lumo-checkout-form-builder-lite' ); ?></b>
							</div>
							<span class="wcfep-rule-link"></span>
							<div class="wcfep-rule-then">
								<span><?php esc_html_e( 'Gift message', 'lumo-checkout-form-builder-lite' ); ?></span>
								<b><?php esc_html_e( 'Write a short note', 'lumo-checkout-form-builder-lite' ); ?></b>
							</div>
						</div>
						<div class="wcfep-feature-copy">
							<h3><?php esc_html_e( 'A field that appears only when it applies', 'lumo-checkout-form-builder-lite' ); ?></h3>
							<p><?php esc_html_e( 'If the customer says this is a gift, the message field appears. If they say no, that field stays off the form.', 'lumo-checkout-form-builder-lite' ); ?></p>
						</div>
					</article>
				</div>
			</div>
		</div>

		<!-- Grid Layout -->
		<div class="wcfep-fields-section" v-if="currentSection === 'billing' || currentSection === 'shipping' || currentSection === 'additional'">
			<grid-layout class="wcfep-form-canvas" v-if="!showEditor"
						 :layout="currentLayout"
						 :col-num="12"
						 :row-height="48"
						 :margin="[5, 5]"
						 :is-draggable="true"
						 :is-resizable="true"
						 :vertical-compact="true"
						 :use-css-transforms="true"
						 @layout-updated="updateLayout"
			>
				<grid-item class="wcfep-form-canvas__field"
						   v-for="(item, index) in currentLayout"
						   :key="item.i"
						   :x="item.x"
						   :y="item.y"
						   :w="item.w"
						   :h="item.h"
						   :i="item.i"
						   :max-h="1"
                           :min-w="6"
                           :max-w="12"
				>
					<div class="wcfep-form-canvas__field-content">
						<div class="wcfep-form-canvas__field-start">
							<div class="wcfep-form-canvas__field-label">
								<span class="wcfep-form-canvas__field-name" :id="'wcfep-field-label-' + currentSection + '-' + index" dir="auto" :title="item.settings.label || item.settings.name">{{ item.settings.label || item.settings.name }}</span>
								<span class="wcfep-form-canvas__field-type">Type: {{ item.settings.type }}</span>
							</div>
						</div>
						<div class="wcfep-form-canvas__field-end">
							<button type="button" class="wcfep-form-canvas__field-toggle" :aria-describedby="'wcfep-field-label-' + currentSection + '-' + index" :aria-pressed="!!item.settings.enabled" 
								 :class="{'is-disabled': !item.settings.enabled}"
								 @click="toggleField(item, index)"
								 :title="item.settings.enabled ? <?php echo esc_attr( wp_json_encode( __( 'Disable field', 'lumo-checkout-form-builder-lite' ) ) ); ?> : <?php echo esc_attr( wp_json_encode( __( 'Enable field', 'lumo-checkout-form-builder-lite' ) ) ); ?>"
								 :aria-label="item.settings.enabled ? <?php echo esc_attr( wp_json_encode( __( 'Disable field', 'lumo-checkout-form-builder-lite' ) ) ); ?> : <?php echo esc_attr( wp_json_encode( __( 'Enable field', 'lumo-checkout-form-builder-lite' ) ) ); ?>">
								<span class="dashicons" :class="item.settings.enabled ? 'dashicons-visibility' : 'dashicons-hidden'"></span>
								<span class="wcfep-form-canvas__field-tooltip" v-text="item.settings.enabled ? <?php echo esc_attr( wp_json_encode( __( 'Disable field', 'lumo-checkout-form-builder-lite' ) ) ); ?> : <?php echo esc_attr( wp_json_encode( __( 'Enable field', 'lumo-checkout-form-builder-lite' ) ) ); ?>"></span>
							</button>
							<button type="button" class="wcfep-form-canvas__field-edit" :aria-describedby="'wcfep-field-label-' + currentSection + '-' + index" aria-label="<?php esc_attr_e( 'Edit field', 'lumo-checkout-form-builder-lite' ); ?>" @click="editField(item, index)">
								<span class="dashicons dashicons-edit"></span>
								<span class="wcfep-form-canvas__field-tooltip"><?php esc_html_e( 'Edit field', 'lumo-checkout-form-builder-lite' ); ?></span>
							</button>
							<button type="button" class="wcfep-form-canvas__field-copy" :aria-describedby="'wcfep-field-label-' + currentSection + '-' + index" aria-label="<?php esc_attr_e( 'Copy field', 'lumo-checkout-form-builder-lite' ); ?>" @click="copyField(item, index)">
								<svg width="16" height="16" viewBox="0 0 16 16" xmlns="http://www.w3.org/2000/svg">
									<path d="M13.401 14.5362V4.35745H5.47721V14.5362H13.401ZM13.401 2.92766C13.7848 2.92766 14.1234 3.07518 14.4169 3.37021C14.7104 3.64255 14.8571 3.97163 14.8571 4.35745V14.5362C14.8571 14.922 14.7104 15.2624 14.4169 15.5574C14.1234 15.8525 13.7848 16 13.401 16H5.47721C5.09344 16 4.75482 15.8525 4.46134 15.5574C4.16787 15.2624 4.02113 14.922 4.02113 14.5362V4.35745C4.02113 3.97163 4.16787 3.64255 4.46134 3.37021C4.75482 3.07518 5.09344 2.92766 5.47721 2.92766H13.401ZM11.2338 0V1.46383H2.56504V11.6426H1.14282V1.46383C1.14282 1.07801 1.27827 0.737589 1.54917 0.442553C1.84265 0.147518 2.18127 0 2.56504 0H11.2338Z"/>
								</svg>
								<span class="wcfep-form-canvas__field-tooltip"><?php esc_html_e( 'Copy field', 'lumo-checkout-form-builder-lite' ); ?></span>
							</button>
							<button type="button" class="wcfep-form-canvas__field-remove" :aria-describedby="'wcfep-field-label-' + currentSection + '-' + index" aria-label="<?php esc_attr_e( 'Delete field', 'lumo-checkout-form-builder-lite' ); ?>" @click="removeField(item, index)" title="<?php esc_attr_e( 'Delete field', 'lumo-checkout-form-builder-lite' ); ?>">
								<span class="dashicons dashicons-trash"></span>
								<span class="wcfep-form-canvas__field-tooltip"><?php esc_html_e( 'Delete field', 'lumo-checkout-form-builder-lite' ); ?></span>
							</button>
						</div>
					</div>
				</grid-item>
			</grid-layout>

			<!-- Actions -->
			<div class="wcfep-form-canvas__actions" v-if="!showEditor">
				<div class="wcfep-form-canvas__buttons">
					<button type="button" class="wcfep-form-canvas__add" @click="addField()">
						<span class="dashicons dashicons-plus-alt2"></span>
						<?php esc_html_e( 'Add Field', 'lumo-checkout-form-builder-lite' ); ?>
					</button>
				</div>
			</div>
		</div>

		<!-- Hidden textarea for save -->
		<div class="wcfep-form-canvas__result">
			<textarea name="wcfep_fields_data">{{ resultJSON }}</textarea>
		</div>
	</main>

	<!-- Field Editor Modal -->
	<div class="wcfep-form-editor" v-if="showEditor">
		<div class="wcfep-form-editor__box">
			<div class="wcfep-form-editor__header">
				<span class="dashicons dashicons-edit"></span>
				<span class="wcfep-form-editor__title"><?php esc_html_e( 'Edit Field', 'lumo-checkout-form-builder-lite' ); ?>:</span>
				<span class="wcfep-form-editor__field-name" dir="ltr" :title="currentItem.settings.name">{{ currentItem.settings.name }}</span>
			</div>
			<div class="wcfep-form-editor__body">
<div class="wcfep-form-editor__row">
 <label class="wcfep-form-editor__row-label" for="wcfep-field-width"><?php esc_html_e( 'Field width', 'lumo-checkout-form-builder-lite' ); ?></label>
 <div class="wcfep-form-editor__row-control">
  <select id="wcfep-field-width" v-model.number="currentItem.w">
   <option :value="12"><?php esc_html_e( 'Full width (100%)', 'lumo-checkout-form-builder-lite' ); ?></option>
   <option :value="6"><?php esc_html_e( 'Half width (50%)', 'lumo-checkout-form-builder-lite' ); ?></option>
  </select>
  <p class="description"><?php esc_html_e( 'Applies to classic and block checkout. Fields stack on small screens.', 'lumo-checkout-form-builder-lite' ); ?></p>
 </div>
</div>


			<!-- Type -->
			<div class="wcfep-form-editor__row">
				<div class="wcfep-form-editor__row-label"><?php esc_html_e( 'Type:', 'lumo-checkout-form-builder-lite' ); ?></div>
				<div class="wcfep-form-editor__row-control">
					<select v-model="currentItem.settings.type">
						<option v-for="(typeLabel, typeVal) in fieldTypes" :value="typeVal">{{ typeLabel }}</option>
					</select>
				</div>
			</div>

			<!-- Label -->
			<div class="wcfep-form-editor__row">
				<div class="wcfep-form-editor__row-label"><?php esc_html_e( 'Label:', 'lumo-checkout-form-builder-lite' ); ?></div>
				<div class="wcfep-form-editor__row-control">
					<input type="text" v-model="currentItem.settings.label">
				</div>
			</div>

			<!-- Name (readonly, auto-generated) -->
			<div class="wcfep-form-editor__row">
				<div class="wcfep-form-editor__row-label"><?php esc_html_e( 'Field Name:', 'lumo-checkout-form-builder-lite' ); ?></div>
				<div class="wcfep-form-editor__row-control">
					<input type="text" v-model="currentItem.settings.name" readonly  class="wcfep-detail-29">
					<small style="display: block; margin-top: 5px; color: #666;">
						<?php esc_html_e( 'Auto-generated field name (cannot be changed)', 'lumo-checkout-form-builder-lite' ); ?>
					</small>
				</div>
			</div>

			<!-- Placeholder -->
			<div class="wcfep-form-editor__row">
				<div class="wcfep-form-editor__row-label"><?php esc_html_e( 'Placeholder:', 'lumo-checkout-form-builder-lite' ); ?></div>
				<div class="wcfep-form-editor__row-control">
					<input type="text" v-model="currentItem.settings.placeholder">
				</div>
			</div>

			<!-- Phone Format Mask (for tel fields only) -->
			<div class="wcfep-form-editor__row" v-if="currentItem.settings.type === 'tel'">
				<div class="wcfep-form-editor__row-label"><?php esc_html_e( 'Phone Format:', 'lumo-checkout-form-builder-lite' ); ?></div>
				<div class="wcfep-form-editor__row-control">
					<input type="text" v-model="currentItem.settings.phone_format" placeholder="09##-###-####">
					<small style="display: block; margin-top: 5px; color: #666;">
						<?php esc_html_e( 'Define phone format using # for digits. Example: 09##-###-#### or +98-###-###-####', 'lumo-checkout-form-builder-lite' ); ?>
					</small>
					<div  class="wcfep-detail-30">
						<strong  class="wcfep-detail-31"><?php esc_html_e( 'Format Guide:', 'lumo-checkout-form-builder-lite' ); ?></strong>
						<ul  class="wcfep-detail-32">
							<li><code  class="wcfep-detail-33">#</code> = <?php esc_html_e( 'Digit (0-9)', 'lumo-checkout-form-builder-lite' ); ?></li>
							<li><code  class="wcfep-detail-34">-</code>, <code  class="wcfep-detail-35">/</code>, <code  class="wcfep-detail-36">space</code> = <?php esc_html_e( 'Separator', 'lumo-checkout-form-builder-lite' ); ?></li>
							<li><code  class="wcfep-detail-37">+</code>, <code  class="wcfep-detail-38">(</code>, <code  class="wcfep-detail-39">)</code> = <?php esc_html_e( 'Optional prefix/suffix', 'lumo-checkout-form-builder-lite' ); ?></li>
						</ul>
						<div  class="wcfep-detail-40">
							<strong><?php esc_html_e( 'Examples:', 'lumo-checkout-form-builder-lite' ); ?></strong> 
							<code  class="wcfep-detail-41">09##-###-####</code>
							<code  class="wcfep-detail-42">+98 ### ### ####</code>
							<code  class="wcfep-detail-43">(###) ###-####</code>
						</div>
					</div>
				</div>
			</div>

			<!-- Required -->
			<div class="wcfep-form-editor__row">
				<div class="wcfep-form-editor__row-label"><?php esc_html_e( 'Required:', 'lumo-checkout-form-builder-lite' ); ?></div>
				<div class="wcfep-form-editor__row-control">
					<input type="checkbox" v-model="currentItem.settings.required">
				</div>
			</div>

			<!-- Enabled -->
			<div class="wcfep-form-editor__row">
				<div class="wcfep-form-editor__row-label"><?php esc_html_e( 'Enabled:', 'lumo-checkout-form-builder-lite' ); ?></div>
				<div class="wcfep-form-editor__row-control">
					<input type="checkbox" v-model="currentItem.settings.enabled">
				</div>
			</div>

			<!-- Disable Persistence -->
			<div class="wcfep-form-editor__row">
				<div class="wcfep-form-editor__row-label">
					<?php esc_html_e( 'Disable Auto-Save:', 'lumo-checkout-form-builder-lite' ); ?>
					<span style="display: block; font-size: 11px; font-weight: normal; color: #666; margin-top: 3px;">
						<?php esc_html_e( 'Do NOT remember this field', 'lumo-checkout-form-builder-lite' ); ?>
					</span>
				</div>
				<div class="wcfep-form-editor__row-control">
					<input type="checkbox" v-model="currentItem.settings.disable_persistence">
					<div  class="wcfep-detail-44">
						<div style="display: flex; align-items: start; gap: 8px;">
							<span class="wcfep-detail-45 dashicons dashicons-warning" ></span>
							<div>
								<strong style="color: #d63638; font-size: 13px; display: block; margin-bottom: 5px;">
									<?php esc_html_e( 'Privacy & Security Option', 'lumo-checkout-form-builder-lite' ); ?>
								</strong>
								<p  class="wcfep-detail-46">
									<?php esc_html_e( 'When enabled, this field will NOT be saved between page refreshes. Use this for sensitive or temporary data that should not be remembered.', 'lumo-checkout-form-builder-lite' ); ?>
								</p>
								<div  class="wcfep-detail-47">
									<strong><?php esc_html_e( 'Use cases:', 'lumo-checkout-form-builder-lite' ); ?></strong>
									<ul  class="wcfep-detail-48">
										<li><?php esc_html_e( 'Credit card or payment information', 'lumo-checkout-form-builder-lite' ); ?></li>
										<li><?php esc_html_e( 'Verification codes (CAPTCHA, OTP)', 'lumo-checkout-form-builder-lite' ); ?></li>
										<li><?php esc_html_e( 'Gift messages or special notes', 'lumo-checkout-form-builder-lite' ); ?></li>
										<li><?php esc_html_e( 'Sensitive personal data (ID, Passport)', 'lumo-checkout-form-builder-lite' ); ?></li>
									</ul>
								</div>
							</div>
						</div>
					</div>
				</div>
			</div>

			<!-- Default Value -->
			<div class="wcfep-form-editor__row">
				<div class="wcfep-form-editor__row-label"><?php esc_html_e( 'Default Value:', 'lumo-checkout-form-builder-lite' ); ?></div>
				<div class="wcfep-form-editor__row-control">
					<input type="text" v-model="currentItem.settings.default">
				</div>
			</div>

			<!-- Options List (for select and radio) -->
			<div class="wcfep-form-editor__row" v-if="isOptionsField(currentItem.settings.type)">
				<div class="wcfep-form-editor__row-label">
					<?php esc_html_e( 'Options List:', 'lumo-checkout-form-builder-lite' ); ?>
					<span style="display: block; font-size: 11px; font-weight: normal; color: #666; margin-top: 3px;">
						<?php esc_html_e( 'Value is auto-generated from label', 'lumo-checkout-form-builder-lite' ); ?>
					</span>
				</div>
				<div class="wcfep-form-editor__row-control">
					<div class="wcfep-form-repeater">
						<div class="wcfep-form-repeater__items">
							<div class="wcfep-form-repeater__item" v-for="(option, index) in currentItem.settings.options" :key="index">
								<div class="wcfep-form-repeater__item-number">
									<span class="wcfep-option-number">{{ index + 1 }}</span>
								</div>
								<div class="wcfep-form-repeater__item-input wcfep-form-repeater__item-input--full">
									<input type="text" 
										   v-model="currentItem.settings.options[index].label"
										   @input="autoGenerateValue(index)"
										   :placeholder="'<?php esc_attr_e( 'Option label (e.g., Red, Blue, Green)', 'lumo-checkout-form-builder-lite' ); ?>'">
									<small v-if="currentItem.settings.options[index].value" style="display: block; margin-top: 3px; color: #999; font-size: 11px;">
										Value: <code  class="wcfep-detail-49">{{ currentItem.settings.options[index].value }}</code>
									</small>
								</div>
								<div class="wcfep-form-repeater__item-delete">
									<span class="dashicons dashicons-dismiss" @click="deleteOption(index)"></span>
								</div>
							</div>
						</div>
						<button type="button" class="button" @click="addOption">
							<span class="wcfep-detail-50 dashicons dashicons-plus-alt" ></span>
							<?php esc_html_e( 'Add Option', 'lumo-checkout-form-builder-lite' ); ?>
						</button>
					</div>
				</div>
			</div>
			</div>
			<div class="wcfep-form-editor__actions">
				<button type="button" class="wcfep-btn wcfep-btn-secondary" @click="cancelFieldChanges">
					<?php esc_html_e( 'Cancel', 'lumo-checkout-form-builder-lite' ); ?>
				</button>
				<button type="button" class="wcfep-btn wcfep-btn-save" @click="applyFieldChanges">
					<span class="dashicons dashicons-saved"></span>
					<?php esc_html_e( 'Apply Changes', 'lumo-checkout-form-builder-lite' ); ?>
				</button>
			</div>
		</div>
	</div>

	<!-- Hidden input to store JSON data for form submission -->
	<input type="hidden" name="wcfep_fields_data" :value="resultJSON">
</div>
