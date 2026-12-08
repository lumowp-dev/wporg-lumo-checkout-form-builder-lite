/**
 * Form Builder Vue.js Application
 *
 * @package WCFEP
 */

var GridLayout = VueGridLayout.GridLayout;
var GridItem = {
	extends: VueGridLayout.GridItem,
	data: function() { return { widthResizeOrigin: null }; },
	computed: {
		widthHandleOnLeft: function() {
			var fromStart = this.widthResizeOrigin ? this.widthResizeOrigin.fromStart : this.x >= 6;
			return this.renderRtl !== fromStart;
		},
		classObj: function() {
			var classes = VueGridLayout.GridItem.computed.classObj.call(this);
			classes['wcfep-width-handle-start'] = this.renderRtl !== this.widthHandleOnLeft;
			return classes;
		},
		resizableHandleClass: function() {
			return 'vue-resizable-handle' + (this.widthHandleOnLeft ? ' vue-rtl-resizable-handle' : '');
		}
	},
	watch: {
		widthHandleOnLeft: function() { this.tryMakeResizable(); }
	},
	methods: {
		tryMakeResizable: function() {
			VueGridLayout.GridItem.methods.tryMakeResizable.call(this);
			if (!this.interactObj || !this.resizable || this.static) return;
			// A stable selector also matches RTL's two-class handle after Vue renders.
			// Use the inner edge for column two, so it can grow inside the canvas.
			var handle = '.vue-resizable-handle';
			this.interactObj.resizable({
				preserveAspectRatio: false,
				edges: { left: this.widthHandleOnLeft ? handle : false, right: this.widthHandleOnLeft ? false : handle, top: false, bottom: false }
			});
		},
		handleResize: function(event) {
			if (this.static) return;
			if (event.type === 'resizestart') {
				this.widthResizeOrigin = { x: this.x, right: this.x + this.w, fromStart: this.x >= 6, left: this.widthHandleOnLeft };
				this.previousW = this.w;
				this.isResizing = true;
				this.resizing = { width: this.calcPosition(0, 0, this.w, 1).width, height: this.rowHeight };
			}
			var origin = this.widthResizeOrigin;
			if (!origin) return;
			if (event.type === 'resizemove') {
				var delta = Number(event.dx) || 0;
				var min = this.calcPosition(0, 0, this.minW, 1).width;
				var max = this.calcPosition(0, 0, Math.min(this.cols, this.maxW), 1).width;
				this.resizing.width = Math.max(min, Math.min(max, this.resizing.width + (origin.left ? -delta : delta)));
			}
			// The vendor calcWH caps width at cols - x, trapping column-two fields.
			var width = Math.round((this.resizing.width + this.margin[0]) / (this.calcColWidth() + this.margin[0]));
			width = Math.max(this.minW, Math.min(this.maxW, this.cols, width));
			if (event.type === 'resizeend') width = width <= 9 ? 6 : 12;
			var x = origin.fromStart ? Math.max(0, origin.right - width) : Math.min(origin.x, this.cols - width);
			var row = this.$parent.layout.find(function(item) { return String(item.i) === String(this.i); }, this);
			if (!row) return;
			row.x = x;
			this.innerX = x;
			this.innerW = width;
			this.$emit('resize', this.i, 1, width, this.rowHeight, this.resizing.width);
			if (event.type === 'resizeend') {
				this.isResizing = false;
				this.resizing = null;
			}
			this.eventBus.$emit('resizeEvent', event.type, this.i, x, this.innerY, 1, width);
			if (event.type === 'resizeend') {
				this.widthResizeOrigin = null;
				this.$emit('resized', this.i, 1, width, this.rowHeight, this.calcPosition(0, 0, width, 1).width);
			}
		}
	}
};

var WCFEPFormBuilder = new Vue({
	el: '#wcfep_form_builder',
	components: {
		GridLayout: GridLayout,
		GridItem: GridItem,
	},
	data: {
		currentSection: 'billing',
		layout: {
			billing: [],
			shipping: [],
			additional: []
		},
		result: {
			billing: [],
			shipping: [],
			additional: []
		},
		index: 1,
		showEditor: false,
		currentItem: {},
		currentIndex: false,
		fieldTypes: WCFEPSettings.field_types,
	},
	mounted: function() {
		this.loadFields();
	},
	computed: {
		currentLayout: function() {
			return this.layout[this.currentSection] || [];
		},
		resultJSON: function() {
			return JSON.stringify(this.result);
		},
		availableFields: function() {
			var fields = [];
			var allSections = ['billing', 'shipping', 'additional'];
			for (var i = 0; i < allSections.length; i++) {
				var section = allSections[i];
				if (this.layout[section]) {
					this.layout[section].forEach(function(item) {
						if (item.settings && item.settings.name) {
							fields.push(item.settings.name);
						}
					});
				}
			}
			return fields;
		}
	},
	methods: {
		generateFieldName: function() {
			// Generate random string: field_XXXXXX (X = random alphanumeric)
			var chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
			var random = '';
			for (var i = 0; i < 8; i++) {
				random += chars.charAt(Math.floor(Math.random() * chars.length));
			}
			return 'field_' + random;
		},
		loadFields: function() {
			var savedFields = WCFEPSettings.saved_fields;
			if (savedFields && Object.keys(savedFields).length > 0) {
				this.layout = JSON.parse(JSON.stringify(savedFields));
				this.result = JSON.parse(JSON.stringify(savedFields));
				this.updateIndex();
			} else {
				this.scanDefaultFields();
			}
		},
		updateIndex: function() {
			var maxIndex = 0;
			var allSections = ['billing', 'shipping', 'additional'];
			for (var s = 0; s < allSections.length; s++) {
				var section = allSections[s];
				if (this.layout[section]) {
					for (var i = 0; i < this.layout[section].length; i++) {
						var itemIndex = parseInt(this.layout[section][i].i) || 0;
						if (itemIndex > maxIndex) {
							maxIndex = itemIndex;
						}
					}
				}
			}
			this.index = maxIndex + 1;
		},
		scanDefaultFields: function() {
			var self = this;
			jQuery.ajax({
				url: ajaxurl,
				type: 'POST',
				data: {
					action: 'wcfep_scan_default_fields',
					nonce: WCFEPSettings.nonce
				},
				success: function(response) {
					if (response.success && response.data) {
						self.layout = response.data;
						self.result = JSON.parse(JSON.stringify(response.data));
						self.updateIndex();
					}
				}
			});
		},
		addField: function() {
			var maxY = 0;
			var currY = 0;

			for (var i = 0; i < this.currentLayout.length; i++) {
				currY = this.currentLayout[i].y;
				if (currY > maxY) {
					maxY = currY;
				}
			}
			maxY++;

		var newItem = {
			x: 0,
			y: maxY,
			w: 12,
			h: 1,
			i: String(this.index),
			settings: {
				name: this.generateFieldName(),
				label: 'Custom Field',
				type: 'text',
				field_type: 'text',
				required: false,
				enabled: true,
				placeholder: '',
				default: '',
				section: this.currentSection,
				priority: 10,
				class: [],
				options: [],
				phone_format: ''
			}
		};

		this.index++;
		this.layout[this.currentSection].push(newItem);
		this.result[this.currentSection].push(newItem);
	},
	editField: function(item, index) {
		this.currentItem = JSON.parse(JSON.stringify(item));
		this.currentIndex = index;
		
		this.showEditor = true;
	},
	copyField: function(item, index) {
		var copyItem = JSON.parse(JSON.stringify(item));
		copyItem.settings.name = this.generateFieldName();
		copyItem.settings.label = copyItem.settings.label + ' (Copy)';
		copyItem.y++;
		copyItem.i = String(this.index);

		for (var i = index + 1; i < this.result[this.currentSection].length; i++) {
			var y = this.result[this.currentSection][i].y + 1;
			this.layout[this.currentSection][i].y = y;
			this.result[this.currentSection][i].y = y;
		}

		this.index++;
		this.layout[this.currentSection].splice(index + 1, 0, copyItem);
		this.result[this.currentSection].splice(index + 1, 0, copyItem);
	},
	isOptionsField: function(type) {
		// Only fields with multiple options need the options list
		// Single checkbox is just yes/no, doesn't need options
		return ['select', 'radio'].indexOf(type) !== -1;
	},
	addOption: function() {
		if (!this.currentItem.settings.options) {
			this.$set(this.currentItem.settings, 'options', []);
		}
		this.currentItem.settings.options.push({
			value: '',
			label: ''
		});
	},
	deleteOption: function(index) {
		if (confirm('Are you sure you want to delete this option?')) {
			this.currentItem.settings.options.splice(index, 1);
		}
	},
	autoGenerateValue: function(index) {
		// Auto-generate value from label
		if (!this.currentItem.settings.options[index]) {
			return;
		}
		var label = this.currentItem.settings.options[index].label || '';
		
		// Strategy: Use label as-is for value (properly escaped)
		// This ensures Persian/Arabic/Unicode text works correctly
		var value = label
			.trim()                           // Trim whitespace
			.replace(/\s+/g, '_');            // Replace spaces with underscores
		
		// If still empty after trimming, generate a unique value
		if (!value) {
			value = 'option_' + Math.random().toString(36).substring(2, 8);
		}
		
		this.$set(this.currentItem.settings.options[index], 'value', value);
	},
	applyFieldChanges: function() {
		if (false === this.currentIndex) {
			return;
		}

		if (this.currentItem.settings && this.currentItem.settings.type) {
			this.currentItem.settings.field_type = this.currentItem.settings.type;
		}

		this.currentItem.w = Number(this.currentItem.w) <= 6 ? 6 : 12;
		this.currentItem.x = this.currentItem.w === 12 ? 0 : (Number(this.currentItem.x) >= 6 ? 6 : 0);
		this.result[this.currentSection].splice(this.currentIndex, 1, JSON.parse(JSON.stringify(this.currentItem)));
		this.layout[this.currentSection].splice(this.currentIndex, 1, JSON.parse(JSON.stringify(this.currentItem)));

		this.currentItem = {};
		this.currentIndex = false;
		this.showEditor = false;
	},
	cancelFieldChanges: function() {
		this.currentItem = {};
		this.currentIndex = false;
		this.showEditor = false;
	},
	removeField: function(item, index) {
		if (!confirm(WCFEPSettings.confirm_message)) {
			return;
		}

		this.layout[this.currentSection].splice(index, 1);
		this.result[this.currentSection].splice(index, 1);
	},
	toggleField: function(item, index) {
		var currentState = item.settings.enabled;
		this.layout[this.currentSection][index].settings.enabled = !currentState;
		this.result[this.currentSection][index].settings.enabled = !currentState;
		this.$forceUpdate();
	},
	updateLayout: function(newLayout) {
		// Keep live resize measurements; snapping here cancels the user's drag.
		if (!Array.isArray(newLayout) || !this.result[this.currentSection]) return;
		this.result[this.currentSection] = JSON.parse(JSON.stringify(newLayout));
	},
	switchSection: function(section) {
		this.applyFieldChanges();
		this.currentSection = section;
	},
	currentWidth: function(width) {
		// Only two options: Half (6) or Full (12)
		if (width <= 6) {
			return 'Half';
		}
		return 'Full';
	}
}
});

// Export/Import & Reset Modal Handlers
jQuery(document).ready(function($) {
	// ==========================================
	// HEADER SAVE BUTTON
	// ==========================================
	$('#wcfep-header-save-btn').on('click', function(e) {
		e.preventDefault();
		if (WCFEPFormBuilder.currentSection === 'settings') {
			$('#wcfep-save-general-settings').trigger('click');
			return;
		}
		// Find the main form and submit it
		var $form = $('form.wcfep-form');
		if ($form.length) {
			// Create a hidden submit button to trigger the correct action
			var $hiddenSubmit = $('<input type="hidden" name="wcfep_save_fields" value="1">');
			$form.append($hiddenSubmit);
			$form.submit();
		}
	});
	
	// ==========================================
	// EXPORT FUNCTIONALITY
	// ==========================================
	$(document).on('click', '#wcfep-export-btn', function(e) {
		e.preventDefault();
		
		// Get current fields data from Vue instance
		var fieldsData = WCFEPFormBuilder.result;
		
		// Create export object with metadata
		var exportData = {
			version: '2.1.0',
			plugin: 'lumo-wc-checkout-field-editor',
			exported_at: new Date().toISOString(),
			site_url: window.location.origin,
			fields: fieldsData
		};
		
		// Convert to JSON
		var jsonString = JSON.stringify(exportData, null, 2);
		
		// Create blob and download
		var blob = new Blob([jsonString], { type: 'application/json' });
		var url = URL.createObjectURL(blob);
		var link = document.createElement('a');
		link.href = url;
		link.download = 'checkout-fields-export-' + Date.now() + '.json';
		document.body.appendChild(link);
		link.click();
		document.body.removeChild(link);
		URL.revokeObjectURL(url);
		
		// Show success notice
		$('#wcfep-export-status').remove();
		$('<span id="wcfep-export-status" class="wcfep-export-status" role="status"></span>').text(WCFEPSettings.export_success).insertAfter(this);
	});
	
	// ==========================================
	// IMPORT FUNCTIONALITY
	// ==========================================
	var $importModal = $('#wcfep-import-modal');
	var $importFile = $('#wcfep-import-file');
	var $importDropzone = $('#wcfep-import-dropzone');
	var $importPreview = $('#wcfep-import-preview');
	var $importInfo = $('#wcfep-import-info');
	var $importError = $('#wcfep-import-error');
	var $importErrorMsg = $('#wcfep-import-error-message');
	var $importConfirm = $('#wcfep-import-confirm');
	var importedData = null;
	
	// Open import modal
	$(document).on('click', '#wcfep-import-btn', function(e) {
		e.preventDefault();
		$importModal.fadeIn(200);
		resetImportModal();
	});
	
	// Close import modal
	$('#wcfep-import-cancel, #wcfep-import-modal .wcfep-modal-overlay').on('click', function(e) {
		e.preventDefault();
		$importModal.fadeOut(200);
		resetImportModal();
	});
	
	// Dropzone click to browse
	$importDropzone.on('click', function() {
		$importFile.click();
	});
	
	// Drag & Drop handlers
	$importDropzone.on('dragover', function(e) {
		e.preventDefault();
		$(this).css({
			'border-color': '#f97316',
			'background': '#f0f7ff'
		});
	});
	
	$importDropzone.on('dragleave', function(e) {
		e.preventDefault();
		$(this).css({
			'border-color': '#ddd',
			'background': '#fafafa'
		});
	});
	
	$importDropzone.on('drop', function(e) {
		e.preventDefault();
		$(this).css({
			'border-color': '#ddd',
			'background': '#fafafa'
		});
		
		var files = e.originalEvent.dataTransfer.files;
		if (files.length > 0) {
			handleImportFile(files[0]);
		}
	});
	
	// File input change
	$importFile.on('change', function(e) {
		if (this.files.length > 0) {
			handleImportFile(this.files[0]);
		}
	});
	
	// Handle import file
	function handleImportFile(file) {
		// Reset states
		$importError.hide();
		$importPreview.hide();
		$importConfirm.prop('disabled', true);
		importedData = null;
		
		// Validate file type
		if (!file.name.endsWith('.json')) {
			showImportError('Invalid file type. Please upload a JSON file.');
			return;
		}
		
		// Read file
		var reader = new FileReader();
		reader.onload = function(e) {
			try {
				var data = JSON.parse(e.target.result);
				
				// Validate structure
				if (!validateImportData(data)) {
					return;
				}
				
				// Store data and show preview
				importedData = data;
				showImportPreview(data);
				
			} catch (error) {
				showImportError('Invalid JSON file. Please check the file format.');
			}
		};
		reader.readAsText(file);
	}
	
	// Validate import data
	function validateImportData(data) {
		// Check required fields
		if (!data.plugin || data.plugin !== 'lumo-wc-checkout-field-editor') {
			showImportError('This file was not exported from Lumo Checkout Form Builder.');
			return false;
		}
		
		if (!data.fields) {
			showImportError('Invalid export file structure. Missing fields data.');
			return false;
		}
		
		// Check sections
		if (!data.fields.billing || !data.fields.shipping || !data.fields.additional) {
			showImportError('Invalid export file. Missing required sections.');
			return false;
		}
		
		return true;
	}
	
	// Show import preview
	function showImportPreview(data) {
		var billingCount = data.fields.billing.length;
		var shippingCount = data.fields.shipping.length;
		var additionalCount = data.fields.additional.length;
		var totalCount = billingCount + shippingCount + additionalCount;
		
		var info = '<strong>Total Fields: ' + totalCount + '</strong><br>';
		info += 'Billing: ' + billingCount + ' fields<br>';
		info += 'Shipping: ' + shippingCount + ' fields<br>';
		info += 'Additional: ' + additionalCount + ' fields<br>';
		if (data.exported_at) {
			info += '<br><small>Exported: ' + new Date(data.exported_at).toLocaleString() + '</small>';
		}
		
		$importInfo.html(info);
		$importPreview.fadeIn(200);
		$importConfirm.prop('disabled', false);
	}
	
	// Show import error
	function showImportError(message) {
		$importErrorMsg.text(message);
		$importError.fadeIn(200);
		$importPreview.hide();
		$importConfirm.prop('disabled', true);
	}
	
	// Reset import modal
	function resetImportModal() {
		$importFile.val('');
		$importPreview.hide();
		$importError.hide();
		$importConfirm.prop('disabled', true);
		importedData = null;
	}
	
	// Confirm import
	$importConfirm.on('click', function() {
		if (!importedData) {
			return;
		}
		
		if (!confirm('Are you sure? This will replace ALL current fields with the imported fields.')) {
			return;
		}
		
		// Import data into Vue instance
		WCFEPFormBuilder.layout = JSON.parse(JSON.stringify(importedData.fields));
		WCFEPFormBuilder.result = JSON.parse(JSON.stringify(importedData.fields));
		
		// Force Vue to update
		WCFEPFormBuilder.$forceUpdate();
		
		// Close modal
		$importModal.fadeOut(200);
		resetImportModal();
		
		// Show success message
		alert('Fields imported successfully! Don\'t forget to click "Save Changes" to apply the imported fields.');
	});
	
	// ==========================================
	// RESET TO DEFAULT MODAL
	// ==========================================
	var $modal = $('#wcfep-reset-modal');
	var $confirmInput = $('#wcfep-reset-confirm-input');
	var $confirmBtn = $('#wcfep-reset-confirm');
	
	// Open modal
	$(document).on('click', '#wcfep-reset-btn', function(e) {
		e.preventDefault();
		$modal.fadeIn(200);
		$confirmInput.val('').focus();
		$confirmBtn.prop('disabled', true);
	});
	
	// Close modal
	$('#wcfep-reset-cancel, #wcfep-reset-modal .wcfep-modal-overlay').on('click', function(e) {
		e.preventDefault();
		$modal.fadeOut(200);
		$confirmInput.val('');
	});
	
	// Enable confirm button when "RESET" is typed
	$confirmInput.on('input', function() {
		var value = $(this).val().trim().toUpperCase();
		if (value === 'RESET') {
			$confirmBtn.prop('disabled', false);
		} else {
			$confirmBtn.prop('disabled', true);
		}
	});
	
	// ESC key to close modals
	$(document).on('keydown', function(e) {
		if (e.key === 'Escape') {
			if ($modal.is(':visible')) {
				$modal.fadeOut(200);
				$confirmInput.val('');
			}
			if ($importModal.is(':visible')) {
				$importModal.fadeOut(200);
				resetImportModal();
			}
		}
	});
	
	// ==========================================
	// GENERAL SETTINGS SAVE
	// ==========================================
	$(document).on('click', '#wcfep-save-general-settings', function(e) {
		e.preventDefault();
		
		var $btn = $(this);
		var $msg = $('.wcfep-settings-saved-msg');
		var originalText = $btn.html();
		
		// Get settings values
		var hideBlockNotice = $('#wcfep_hide_block_notice').is(':checked') ? '1' : '0';
		
		// Disable button and show loading
		$btn.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: rotation 1s linear infinite;"></span> Saving...');
		
		// AJAX request
		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'wcfep_save_general_settings',
				nonce: WCFEPSettings.nonce,
				hide_block_notice: hideBlockNotice
			},
			success: function(response) {
				if (response.success) {
					// Show success message
					$msg.fadeIn(200);
					setTimeout(function() {
						$msg.fadeOut(200);
					}, 3000);
				} else {
					alert('Error: ' + (response.data.message || 'Failed to save settings'));
				}
			},
			error: function() {
				alert('Error: Failed to save settings. Please try again.');
			},
			complete: function() {
				// Restore button
				$btn.prop('disabled', false).html(originalText);
			}
		});
	});
	
	// ==========================================
	// CREATE CLASSIC CHECKOUT (Admin Settings)
	// ==========================================
	$(document).on('click', '#wcfep-create-classic-admin', function(e) {
		e.preventDefault();
		
		var $btn = $(this);
		var $result = $('#wcfep-create-classic-result-admin');
		var originalText = $btn.html();
		
		// Disable button and show loading
		$btn.prop('disabled', true).html('<span class="dashicons dashicons-update-alt" style="animation: rotation 1s linear infinite;"></span> Creating...');
		$result.hide().removeClass('is-success is-error').html('');
		
		// AJAX request
		$.ajax({
			url: ajaxurl,
			type: 'POST',
			data: {
				action: 'wcfep_create_classic_checkout',
				nonce: WCFEPSettings.nonce
			},
			success: function(response) {
				if (response.success) {
					var data = response.data;
					var existingText = data.existing ? 
						'An existing classic checkout page was found and set as default.' :
						'A new classic checkout page was created and set as default.';
					
					$result.addClass('is-success').html(
						'<div class="wcfep-create-result-title">' +
							'<span class="dashicons dashicons-yes-alt"></span>' +
							data.message +
						'</div>' +
						'<p style="margin: 0 0 8px 0;">' + existingText + '</p>' +
						'<div class="wcfep-create-result-links">' +
							'<a href="' + data.page_url + '" target="_blank" class="wcfep-link-success">' +
								'<span class="dashicons dashicons-visibility"></span> View Checkout' +
							'</a>' +
							'<a href="' + data.edit_url + '" target="_blank" class="wcfep-link-primary">' +
								'<span class="dashicons dashicons-edit"></span> Edit Page' +
							'</a>' +
						'</div>'
					).fadeIn(200);
					
					// Update button to success state
					$btn.html('<span class="dashicons dashicons-yes"></span> Done!');
					
					// Reload page after 2 seconds to update status
					setTimeout(function() {
						location.reload();
					}, 2000);
				} else {
					$result.addClass('is-error').html(
						'<div class="wcfep-create-result-title">' +
							'<span class="dashicons dashicons-warning"></span>' +
							'Error' +
						'</div>' +
						'<p style="margin: 0;">' + (response.data.message || 'Failed to create page') + '</p>'
					).fadeIn(200);
					
					// Restore button
					$btn.prop('disabled', false).html(originalText);
				}
			},
			error: function() {
				$result.addClass('is-error').html(
					'<div class="wcfep-create-result-title">' +
						'<span class="dashicons dashicons-warning"></span>' +
						'Error' +
					'</div>' +
					'<p style="margin: 0;">Failed to create page. Please try again.</p>'
				).fadeIn(200);
				
				// Restore button
				$btn.prop('disabled', false).html(originalText);
			}
		});
	});
	
	// ==========================================
	// ONBOARDING TOUR
	// ==========================================
	var WCFEPTour = {
		tourStep: 1,
		totalSteps: 6,
		
		init: function() {
			var self = this;
			var $overlay = $('#wcfep-tour-overlay');
			var $startBtn = $('#wcfep-start-tour');
			this.totalSteps = $('.wcfep-tour-step').length || 1;
			$('#wcfep-tour-total').text(this.totalSteps);
			
			if (!$overlay.length || !$startBtn.length) {
				return;
			}
			
			// Start tour button click
			$startBtn.on('click', function(e) {
				e.preventDefault();
				self.openTour();
			});
			
			// Close tour
			$('.wcfep-tour-close, .wcfep-tour-backdrop').on('click', function() {
				self.closeTour();
			});
			
			// Skip tour
			$('#wcfep-tour-skip').on('click', function() {
				self.closeTour();
			});
			
			// Previous step
			$('#wcfep-tour-prev').on('click', function() {
				self.prevStep();
			});
			
			// Next step
			$('#wcfep-tour-next').on('click', function() {
				self.nextStep();
			});
			
			// Finish tour
			$('#wcfep-tour-finish').on('click', function() {
				self.closeTour();
			});
			
			// Keyboard navigation
			$(document).on('keydown', function(e) {
				if (!$overlay.is(':visible')) return;
				
				if (e.key === 'Escape') {
					self.closeTour();
				} else if (e.key === 'ArrowRight' && self.tourStep < self.totalSteps) {
					self.nextStep();
				} else if (e.key === 'ArrowLeft' && self.tourStep > 1) {
					self.prevStep();
				}
			});
		},
		
		openTour: function() {
			this.tourStep = 1;
			this.updateTourStep();
			$('#wcfep-tour-overlay').fadeIn(300);
			$('body').css('overflow', 'hidden');
		},
		
		closeTour: function() {
			$('#wcfep-tour-overlay').fadeOut(300);
			$('body').css('overflow', '');
		},
		
		nextStep: function() {
			if (this.tourStep < this.totalSteps) {
				this.tourStep++;
				this.updateTourStep();
			}
		},
		
		prevStep: function() {
			if (this.tourStep > 1) {
				this.tourStep--;
				this.updateTourStep();
			}
		},
		
		updateTourStep: function() {
			var step = this.tourStep;
			var total = this.totalSteps;
			
			// Update step indicator
			$('#wcfep-tour-current').text(step);
			
			// Update progress bar
			var progress = (step / total) * 100;
			$('.wcfep-tour-progress-fill').css('width', progress + '%');
			
			// Show/hide steps
			$('.wcfep-tour-step').removeClass('active').eq(step - 1).addClass('active');
			
			// Update buttons
			$('#wcfep-tour-prev').prop('disabled', step === 1);
			
			if (step === total) {
				$('#wcfep-tour-next').hide();
				$('#wcfep-tour-finish').show();
			} else {
				$('#wcfep-tour-next').show();
				$('#wcfep-tour-finish').hide();
			}
		}
	};
	
	// Initialize tour
	WCFEPTour.init();
});

