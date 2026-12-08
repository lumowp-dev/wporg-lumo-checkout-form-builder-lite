<?php
/**
 * Settings Page View
 *
 * @package WCFEP_Lite
 */

defined( 'ABSPATH' ) || exit;

settings_errors( 'wcfep_messages' );
?>

<div class="wcfep-settings-wrap wcfep-app" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">

	<?php
	/**
	 * Notices under the settings header. The free edition uses this for the upgrade note.
	 */
	do_action( 'wcfep/settings_after_header' );
	?>

	<!-- Import Modal -->
	<div id="wcfep-import-modal" class="wcfep-modal" style="display: none;">
		<div class="wcfep-modal-overlay"></div>
		<div class="wcfep-modal-content">
			<div class="wcfep-modal-header">
				<span class="wcfep-detail-1 dashicons dashicons-upload" ></span>
				<h2><?php esc_html_e( 'Import Checkout Fields', 'lumo-checkout-form-builder-lite' ); ?></h2>
			</div>
			<div class="wcfep-modal-body">
				<p  class="wcfep-detail-2">
					<?php esc_html_e( 'Upload a JSON file exported from another site to import all field configurations.', 'lumo-checkout-form-builder-lite' ); ?>
				</p>
				
				<div id="wcfep-import-dropzone"  class="wcfep-detail-3">
					<span class="dashicons dashicons-cloud-upload" style="font-size: 48px; color: #6366f1; display: block; margin-bottom: 10px;"></span>
					<p  class="wcfep-detail-4">
						<?php esc_html_e( 'Drag & Drop JSON file here or click to browse', 'lumo-checkout-form-builder-lite' ); ?>
					</p>
					<input type="file" id="wcfep-import-file" accept=".json" style="display: none;">
				</div>

				<div id="wcfep-import-preview" style="display: none; margin-top: 15px; padding: 15px; background: #eef2ff; border: 1px solid #c7d2fe; border-radius: 8px;">
					<h4  class="wcfep-detail-5">
						<span class="wcfep-detail-6 dashicons dashicons-yes-alt" ></span>
						<?php esc_html_e( 'File Ready to Import', 'lumo-checkout-form-builder-lite' ); ?>
					</h4>
					<div id="wcfep-import-info"  class="wcfep-detail-7"></div>
				</div>

				<div id="wcfep-import-error" style="display: none; margin-top: 15px; padding: 12px; background: #fef2f2; border-left: 4px solid #ef4444; border-radius: 0 6px 6px 0;">
					<strong  class="wcfep-detail-8">
						<span class="wcfep-detail-9 dashicons dashicons-warning" ></span>
						<?php esc_html_e( 'Import Error:', 'lumo-checkout-form-builder-lite' ); ?>
					</strong>
					<p id="wcfep-import-error-message"  class="wcfep-detail-10"></p>
				</div>

				<div  class="wcfep-detail-11">
					<strong  class="wcfep-detail-12"><?php esc_html_e( 'Important:', 'lumo-checkout-form-builder-lite' ); ?></strong>
					<ul  class="wcfep-detail-13">
						<li><?php esc_html_e( 'Importing will REPLACE all current fields', 'lumo-checkout-form-builder-lite' ); ?></li>
						<li><?php esc_html_e( 'Make sure to export current fields before importing', 'lumo-checkout-form-builder-lite' ); ?></li>
						<li><?php esc_html_e( 'Only JSON files exported from this plugin are supported', 'lumo-checkout-form-builder-lite' ); ?></li>
					</ul>
				</div>
			</div>
			<div class="wcfep-modal-footer">
				<button type="button" id="wcfep-import-cancel" class="button button-secondary button-large">
					<?php esc_html_e( 'Cancel', 'lumo-checkout-form-builder-lite' ); ?>
				</button>
				<button type="button" id="wcfep-import-confirm" class="wcfep-detail-14 button button-primary button-large" disabled >
					<span class="wcfep-detail-15 dashicons dashicons-upload" ></span>
					<?php esc_html_e( 'Import Fields', 'lumo-checkout-form-builder-lite' ); ?>
				</button>
			</div>
		</div>
	</div>

	<!-- Reset Confirmation Modal -->
	<div id="wcfep-reset-modal" class="wcfep-modal" style="display: none;">
		<div class="wcfep-modal-overlay"></div>
		<div class="wcfep-modal-content">
			<div class="wcfep-modal-header">
				<span class="wcfep-detail-16 dashicons dashicons-warning" ></span>
				<h2><?php esc_html_e( 'Reset to WooCommerce Defaults?', 'lumo-checkout-form-builder-lite' ); ?></h2>
			</div>
			<div class="wcfep-modal-body">
				<p  class="wcfep-detail-17">
					<?php esc_html_e( 'This action will permanently delete ALL custom fields and restore only WooCommerce default checkout fields.', 'lumo-checkout-form-builder-lite' ); ?>
				</p>
				<div  class="wcfep-detail-18">
					<strong  class="wcfep-detail-19"><?php esc_html_e( 'Warning:', 'lumo-checkout-form-builder-lite' ); ?></strong>
					<ul  class="wcfep-detail-20">
						<li><?php esc_html_e( 'All custom fields will be deleted', 'lumo-checkout-form-builder-lite' ); ?></li>
						<li><?php esc_html_e( 'All field customizations will be lost', 'lumo-checkout-form-builder-lite' ); ?></li>
						<li><?php esc_html_e( 'This action cannot be undone', 'lumo-checkout-form-builder-lite' ); ?></li>
					</ul>
				</div>
				<p  class="wcfep-detail-21">
					<?php esc_html_e( 'Type "RESET" in the box below to confirm:', 'lumo-checkout-form-builder-lite' ); ?>
				</p>
				<input type="text" id="wcfep-reset-confirm-input" class="wcfep-detail-22 widefat" placeholder="RESET" >
			</div>
			<div class="wcfep-modal-footer">
				<button type="button" id="wcfep-reset-cancel" class="button button-secondary button-large">
					<?php esc_html_e( 'Cancel', 'lumo-checkout-form-builder-lite' ); ?>
				</button>
				<form method="post" action="" style="display: inline-block;">
					<?php wp_nonce_field( 'wcfep_reset_fields' ); ?>
					<button type="submit" name="wcfep_reset_fields" id="wcfep-reset-confirm" class="button button-primary button-large" disabled>
						<span class="wcfep-detail-23 dashicons dashicons-image-rotate" ></span>
						<?php esc_html_e( 'Reset to Default', 'lumo-checkout-form-builder-lite' ); ?>
					</button>
				</form>
			</div>
		</div>
	</div>

	<!-- Onboarding Tour Modal -->
	<div id="wcfep-tour-overlay" class="wcfep-tour-overlay" style="display: none;">
		<div class="wcfep-tour-backdrop"></div>
		
		<div class="wcfep-tour-modal">
			<div class="wcfep-tour-header">
				<div class="wcfep-tour-progress">
					<div class="wcfep-tour-progress-bar">
						<div class="wcfep-detail-24 wcfep-tour-progress-fill" ></div>
					</div>
					<span class="wcfep-tour-step-indicator"><?php esc_html_e( 'Step', 'lumo-checkout-form-builder-lite' ); ?> <span id="wcfep-tour-current">1</span> / <span id="wcfep-tour-total">6</span></span>
				</div>
				<button type="button" class="wcfep-tour-close" aria-label="<?php esc_attr_e( 'Close tour', 'lumo-checkout-form-builder-lite' ); ?>">
					<span class="dashicons dashicons-no-alt"></span>
				</button>
			</div>
			
			<div class="wcfep-tour-body">
				<!-- Step 1: Welcome -->
				<div class="wcfep-tour-step active" data-step="1">
					<div class="wcfep-tour-step-icon wcfep-tour-icon-welcome">
						<span class="dashicons dashicons-superhero-alt"></span>
					</div>
					<h3 class="wcfep-tour-step-title"><?php esc_html_e( 'Welcome to Checkout Form Builder!', 'lumo-checkout-form-builder-lite' ); ?></h3>
					<p class="wcfep-tour-step-desc"><?php esc_html_e( 'This powerful plugin lets you fully customize your WooCommerce checkout. Add, edit, remove, and reorder fields with an intuitive drag & drop interface.', 'lumo-checkout-form-builder-lite' ); ?></p>
					<div class="wcfep-tour-highlight">
						<span class="dashicons dashicons-yes-alt"></span>
						<span><?php esc_html_e( 'Works with both Classic and Block Checkout modes!', 'lumo-checkout-form-builder-lite' ); ?></span>
					</div>
					<div class="wcfep-tour-tips">
						<div class="wcfep-tour-tip">
							<span class="dashicons dashicons-yes-alt"></span>
							<span><?php esc_html_e( 'Drag & drop to reorder fields', 'lumo-checkout-form-builder-lite' ); ?></span>
						</div>
						<div class="wcfep-tour-tip">
							<span class="dashicons dashicons-yes-alt"></span>
							<span><?php esc_html_e( 'Resize fields to half or full width', 'lumo-checkout-form-builder-lite' ); ?></span>
						</div>
					</div>
				</div>

				<!-- Step 2: Field Sections -->
				<div class="wcfep-tour-step" data-step="2">
					<div class="wcfep-tour-step-icon wcfep-tour-icon-sections">
						<span class="dashicons dashicons-layout"></span>
					</div>
					<h3 class="wcfep-tour-step-title"><?php esc_html_e( 'Field Sections', 'lumo-checkout-form-builder-lite' ); ?></h3>
					<p class="wcfep-tour-step-desc"><?php esc_html_e( 'Your checkout is organized into three main sections. Use the left sidebar to switch between them.', 'lumo-checkout-form-builder-lite' ); ?></p>
					<div class="wcfep-tour-sections">
						<div class="wcfep-tour-section-item">
							<span class="dashicons dashicons-id-alt"></span>
							<div>
								<strong><?php esc_html_e( 'Billing Fields', 'lumo-checkout-form-builder-lite' ); ?></strong>
								<span><?php esc_html_e( 'Customer billing information', 'lumo-checkout-form-builder-lite' ); ?></span>
							</div>
						</div>
						<div class="wcfep-tour-section-item">
							<span class="dashicons dashicons-car"></span>
							<div>
								<strong><?php esc_html_e( 'Shipping Fields', 'lumo-checkout-form-builder-lite' ); ?></strong>
								<span><?php esc_html_e( 'Delivery address details', 'lumo-checkout-form-builder-lite' ); ?></span>
							</div>
						</div>
						<div class="wcfep-tour-section-item">
							<span class="dashicons dashicons-edit-page"></span>
							<div>
								<strong><?php esc_html_e( 'Additional Fields', 'lumo-checkout-form-builder-lite' ); ?></strong>
								<span><?php esc_html_e( 'Order notes & custom fields', 'lumo-checkout-form-builder-lite' ); ?></span>
							</div>
						</div>
					</div>
				</div>
				
				<!-- Step 3: Field Types -->
				<div class="wcfep-tour-step" data-step="3">
					<div class="wcfep-tour-step-icon wcfep-tour-icon-types">
						<span class="dashicons dashicons-forms"></span>
					</div>
					<h3 class="wcfep-tour-step-title"><?php esc_html_e( 'Available Field Types', 'lumo-checkout-form-builder-lite' ); ?></h3>
					<p class="wcfep-tour-step-desc"><?php esc_html_e( 'Choose from a variety of field types to collect exactly the information you need.', 'lumo-checkout-form-builder-lite' ); ?></p>
					<div class="wcfep-tour-field-types">
						<span class="wcfep-tour-field-badge"><?php esc_html_e( 'Text', 'lumo-checkout-form-builder-lite' ); ?></span>
						<span class="wcfep-tour-field-badge"><?php esc_html_e( 'Textarea', 'lumo-checkout-form-builder-lite' ); ?></span>
						<span class="wcfep-tour-field-badge"><?php esc_html_e( 'Select', 'lumo-checkout-form-builder-lite' ); ?></span>
						<span class="wcfep-tour-field-badge"><?php esc_html_e( 'Checkbox', 'lumo-checkout-form-builder-lite' ); ?></span>
						<span class="wcfep-tour-field-badge"><?php esc_html_e( 'Radio', 'lumo-checkout-form-builder-lite' ); ?></span>
					</div>
					<div class="wcfep-detail-25 wcfep-tour-tips" >
						<div class="wcfep-tour-tip">
							<span class="dashicons dashicons-lightbulb"></span>
							<span><?php esc_html_e( 'Click "Add Field" at the bottom to create new fields', 'lumo-checkout-form-builder-lite' ); ?></span>
						</div>
					</div>
				</div>
				
				<!-- Step 4: Field Actions -->
				<div class="wcfep-tour-step" data-step="4">
					<div class="wcfep-tour-step-icon wcfep-tour-icon-actions">
						<span class="dashicons dashicons-admin-tools"></span>
					</div>
					<h3 class="wcfep-tour-step-title"><?php esc_html_e( 'Field Actions', 'lumo-checkout-form-builder-lite' ); ?></h3>
					<p class="wcfep-tour-step-desc"><?php esc_html_e( 'Each field has action buttons on the right side for quick operations.', 'lumo-checkout-form-builder-lite' ); ?></p>
					<div class="wcfep-tour-actions-list">
						<div class="wcfep-tour-action-item">
							<span class="dashicons dashicons-visibility"></span>
							<div>
								<strong><?php esc_html_e( 'Toggle', 'lumo-checkout-form-builder-lite' ); ?></strong>
								<span><?php esc_html_e( 'Enable or disable field', 'lumo-checkout-form-builder-lite' ); ?></span>
							</div>
						</div>
						<div class="wcfep-tour-action-item">
							<span class="dashicons dashicons-edit"></span>
							<div>
								<strong><?php esc_html_e( 'Edit', 'lumo-checkout-form-builder-lite' ); ?></strong>
								<span><?php esc_html_e( 'Open field settings', 'lumo-checkout-form-builder-lite' ); ?></span>
							</div>
						</div>
						<div class="wcfep-tour-action-item">
							<span class="dashicons dashicons-admin-page"></span>
							<div>
								<strong><?php esc_html_e( 'Copy', 'lumo-checkout-form-builder-lite' ); ?></strong>
								<span><?php esc_html_e( 'Duplicate field', 'lumo-checkout-form-builder-lite' ); ?></span>
							</div>
						</div>
						<div class="wcfep-tour-action-item">
							<span class="wcfep-detail-26 dashicons dashicons-trash" ></span>
							<div>
								<strong><?php esc_html_e( 'Delete', 'lumo-checkout-form-builder-lite' ); ?></strong>
								<span><?php esc_html_e( 'Remove field', 'lumo-checkout-form-builder-lite' ); ?></span>
							</div>
						</div>
					</div>
				</div>
				
				<!-- Step 6: Settings & Save -->
				<div class="wcfep-tour-step" data-step="6">
					<div class="wcfep-tour-step-icon wcfep-tour-icon-save">
						<span class="dashicons dashicons-saved"></span>
					</div>
					<h3 class="wcfep-tour-step-title"><?php esc_html_e( 'Settings & Save', 'lumo-checkout-form-builder-lite' ); ?></h3>
					<p class="wcfep-tour-step-desc"><?php esc_html_e( 'Configure global options and backup your fields in the General Settings tab.', 'lumo-checkout-form-builder-lite' ); ?></p>
					<div class="wcfep-tour-tips">
						<div class="wcfep-tour-tip">
							<span class="dashicons dashicons-admin-generic"></span>
							<span><?php esc_html_e( 'Access General Settings from the left sidebar', 'lumo-checkout-form-builder-lite' ); ?></span>
						</div>
						<div class="wcfep-tour-tip">
							<span class="dashicons dashicons-download"></span>
							<span><?php esc_html_e( 'Export fields to backup your configuration', 'lumo-checkout-form-builder-lite' ); ?></span>
						</div>
						<div class="wcfep-tour-tip">
							<span class="dashicons dashicons-upload"></span>
							<span><?php esc_html_e( 'Import fields from another site', 'lumo-checkout-form-builder-lite' ); ?></span>
						</div>
						<div class="wcfep-tour-tip">
							<span class="dashicons dashicons-saved"></span>
							<span><?php esc_html_e( 'Always click "Save Changes" after making changes', 'lumo-checkout-form-builder-lite' ); ?></span>
						</div>
					</div>
					<div class="wcfep-tour-highlight wcfep-tour-highlight-success">
						<span class="dashicons dashicons-yes-alt"></span>
						<span><?php esc_html_e( 'You are ready to customize your checkout!', 'lumo-checkout-form-builder-lite' ); ?></span>
					</div>
				</div>
			</div>
			
			<div class="wcfep-tour-footer">
				<button type="button" class="wcfep-tour-btn wcfep-tour-btn-skip" id="wcfep-tour-skip">
					<?php esc_html_e( 'Skip Tour', 'lumo-checkout-form-builder-lite' ); ?>
				</button>
				<div class="wcfep-tour-nav">
					<button type="button" class="wcfep-tour-btn wcfep-tour-btn-prev" id="wcfep-tour-prev" disabled>
						<span class="dashicons dashicons-arrow-left-alt2"></span>
						<?php esc_html_e( 'Previous', 'lumo-checkout-form-builder-lite' ); ?>
					</button>
					<button type="button" class="wcfep-tour-btn wcfep-tour-btn-next" id="wcfep-tour-next">
						<?php esc_html_e( 'Next', 'lumo-checkout-form-builder-lite' ); ?>
						<span class="dashicons dashicons-arrow-right-alt2"></span>
					</button>
					<button type="button" class="wcfep-tour-btn wcfep-tour-btn-finish" id="wcfep-tour-finish" style="display: none;">
						<span class="dashicons dashicons-yes"></span>
						<?php esc_html_e( 'Start Building!', 'lumo-checkout-form-builder-lite' ); ?>
					</button>
				</div>
			</div>
		</div>
	</div>

	<!-- Main Container with Vertical Navigation -->
	<div class="wcfep-admin-container">
		<form method="post" action="" class="wcfep-form wcfep-admin-layout">
			<?php wp_nonce_field( 'wcfep_save_fields' ); ?>

			<?php require WCFEP_LITE_PATH . 'templates/admin/form-builder.php'; ?>

		</form>
	</div>
</div>
