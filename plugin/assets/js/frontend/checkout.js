/**
 * Frontend Checkout Conditional Logic Handler
 *
 * @package WCFEP
 */

(function($) {
	'use strict';

	// WooCommerce reapplies a shared country locale after rendering both address forms.
	// Restore each address's own builder settings without replacing its native inputs.
	var nativePresentationTimer;
	function applyNativeFieldPresentation() {
		var config = window.wcfepCheckout && window.wcfepCheckout.native_fields;
		if (!config || !$('form.checkout').length) return;
		Object.keys(config).forEach(function(name) {
			var settings = config[name];
			var $row = $('#' + name + '_field');
			if (!$row.length || !$row.closest('form.checkout').length) return;
			var $input = $row.find('[name="' + name + '"]').first();
			if (!$input.length) return;
			if (settings.key === 'country') {
				// Keep the selected country available to totals, shipping and checkout validation.
				var hasCountry = typeof $input.val() === 'string' && /^[A-Z]{2}$/.test($input.val());
				$row.toggleClass('wcfep-native-country-hidden', settings.configured_enabled === false && hasCountry);
			}
			if (typeof settings.priority === 'number') {
				$row.data('priority', settings.priority).attr('data-priority', settings.priority);
			}
			var $ownLabel = $row.children('label').first();
			if (typeof settings.label === 'string' && settings.label) {
				var textNode = $ownLabel.contents().filter(function() { return this.nodeType === 3 && this.nodeValue.trim(); }).get(0);
				if (textNode) textNode.nodeValue = settings.label + ' ';
			}
			if (typeof settings.placeholder === 'string') {
				$input.attr('placeholder', settings.placeholder).attr('data-placeholder', settings.placeholder);
				$row.find('.select2-selection__placeholder').text(settings.placeholder);
			}
			if (settings.protected) return;
			var required = !!settings.enabled && !!settings.required;
			if (settings.key === 'state' && $input.attr('type') === 'hidden') required = false;
			$input.prop('required', required).attr('aria-required', String(required));
			$input.data('wcfep-original-required', required);
			$row.data('wcfep-original-validate-required', required).toggleClass('validate-required', required);
			var $label = $row.children('label').first();
			if (required) {
				$label.find('.optional').remove();
				if (!$label.find('.required').length) $('<span class="required" aria-hidden="true">*</span>').appendTo($label);
			} else {
				$label.find('.required').remove();
				$row.removeClass('woocommerce-invalid-required-field');
				if (!$label.find('.optional').length) {
					var optional = window.wc_address_i18n_params && window.wc_address_i18n_params.i18n_optional_text || 'optional';
					$('<span class="optional">').text('(' + optional + ')').appendTo($label);
				}
			}
		});
		$('form.checkout .woocommerce-billing-fields__field-wrapper, form.checkout .woocommerce-shipping-fields__field-wrapper').each(function() {
			var $wrapper = $(this);
			var rows = $wrapper.children('.form-row').get();
			var sorted = rows.slice().sort(function(a, b) {
				return (parseInt($(a).data('priority'), 10) || 0) - (parseInt($(b).data('priority'), 10) || 0);
			});
			if (sorted.some(function(row, index) { return row !== rows[index]; })) $(sorted).detach().appendTo($wrapper);
		});
		if (window.wcfepCheckout.conditional_logic !== false && typeof WCFEP_Conditional === 'object') WCFEP_Conditional.handleConditionalLogic();
	}
	$(function() {
		applyNativeFieldPresentation();
		$(document.body).on('country_to_state_changing.wcfepNative country_to_state_changed.wcfepNative updated_checkout.wcfepNative', function() {
			applyNativeFieldPresentation();
			clearTimeout(nativePresentationTimer);
			nativePresentationTimer = setTimeout(applyNativeFieldPresentation, 0);
		});
	});


	var WCFEP_PhoneMask = {
		init: function() {
			var self = this;
			$('input[data-phone-format]').each(function() {
				var $input = $(this);
				var format = $input.data('phone-format');
				
				if (format) {
					// Set placeholder from format
					if (!$input.attr('placeholder')) {
						$input.attr('placeholder', format);
					}
					
					// Apply mask on input
					$input.on('input', function(e) {
						self.applyMask($input, format);
					});
					
					// Apply mask on paste
					$input.on('paste', function(e) {
						setTimeout(function() {
							self.applyMask($input, format);
						}, 10);
					});
				}
			});
		},

		applyMask: function($input, format) {
			var value = $input.val();
			var cleanValue = value.replace(/\D/g, ''); // Remove all non-digits
			var formattedValue = '';
			var digitIndex = 0;

			// Loop through format and apply digits
			for (var i = 0; i < format.length && digitIndex < cleanValue.length; i++) {
				if (format[i] === '#') {
					formattedValue += cleanValue[digitIndex];
					digitIndex++;
				} else {
					// Add separator only if we have more digits
					if (digitIndex < cleanValue.length) {
						formattedValue += format[i];
					}
				}
			}

			// Set formatted value
			$input.val(formattedValue);
		}
	};

	// Real-time Email Validation
	var WCFEP_EmailValidation = {
		init: function() {
			var self = this;
			
			// Find all email fields
			$('input[type="email"]').each(function() {
				var $input = $(this);
				
				// Add validation on input (real-time)
				$input.on('input blur', function() {
					self.validateEmail($input);
				});
				
				// Remove error on focus
				$input.on('focus', function() {
					self.removeError($input);
				});
			});
		},

		validateEmail: function($input) {
			var value = $input.val().trim();
			var $wrapper = $input.closest('.form-row');
			
			// Remove previous error
			this.removeError($input);
			
			// Skip if empty (required validation will handle it)
			if (value === '') {
				return;
			}
			
			// Email regex pattern
			var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
			
			if (!emailPattern.test(value)) {
				// Invalid email
				$wrapper.addClass('woocommerce-invalid');
				$input.addClass('wcfep-invalid-email');
				
				// Add error message
				if ($wrapper.find('.wcfep-email-error').length === 0) {
					var errorMsg = $('<span class="wcfep-email-error" style="color: #dc3232; font-size: 12px; display: block; margin-top: 5px;">' +
						'<span class="dashicons dashicons-warning" style="font-size: 14px; width: 14px; height: 14px; vertical-align: middle;"></span> ' +
						'Please enter a valid email address.' +
						'</span>');
					$wrapper.append(errorMsg);
				}
			} else {
				// Valid email
				$wrapper.removeClass('woocommerce-invalid');
				$wrapper.addClass('woocommerce-validated');
				$input.removeClass('wcfep-invalid-email');
				$input.addClass('wcfep-valid-email');
			}
		},

		removeError: function($input) {
			var $wrapper = $input.closest('.form-row');
			$wrapper.removeClass('woocommerce-invalid woocommerce-validated');
			$input.removeClass('wcfep-invalid-email wcfep-valid-email');
			$wrapper.find('.wcfep-email-error').remove();
		}
	};

	// Field Persistence - Auto-save global fields to customer session
	var WCFEP_FieldPersistence = {
		debounceTimers: {},

		init: function() {
			// Check if persistence is enabled
			if (!wcfepCheckout.persist_enabled) {
				return;
			}

			var self = this;

			// Attach change handlers to all checkout fields
			$(document.body).on('change input', '.woocommerce-checkout input, .woocommerce-checkout select, .woocommerce-checkout textarea', function() {
				var $field = $(this);
				var fieldName = $field.attr('name');

				// Skip if no name
				if (!fieldName) {
					return;
				}

				// Skip WooCommerce default fields (they have their own persistence)
				var skipFields = [
					'billing_first_name',
					'billing_last_name',
					'billing_company',
					'billing_country',
					'billing_address_1',
					'billing_address_2',
					'billing_city',
					'billing_state',
					'billing_postcode',
					'billing_phone',
					'billing_email',
					'shipping_first_name',
					'shipping_last_name',
					'shipping_company',
					'shipping_country',
					'shipping_address_1',
					'shipping_address_2',
					'shipping_city',
					'shipping_state',
					'shipping_postcode',
					'ship_to_different_address',
					'order_comments'
				];

				if (skipFields.indexOf(fieldName) !== -1) {
					return;
				}

				// Check if persistence is disabled for this field
				if ($field.data('disable-persistence')) {
					return;
				}

				// Debounce save
				self.debounceSave(fieldName, $field);
			});
		},

		debounceSave: function(fieldName, $field) {
			var self = this;

			// Clear previous timer
			if (this.debounceTimers[fieldName]) {
				clearTimeout(this.debounceTimers[fieldName]);
			}

			// Set new timer
			this.debounceTimers[fieldName] = setTimeout(function() {
				self.saveField(fieldName, $field);
			}, wcfepCheckout.persist_debounce || 1000);
		},

		saveField: function(fieldName, $field) {
			var value = this.getFieldValue($field);

			// Don't save empty values
			if (value === '' || value === null || (Array.isArray(value) && value.length === 0)) {
				return;
			}

			// Send AJAX request
			$.ajax({
				url: wcfepCheckout.ajax_url,
				type: 'POST',
				data: {
					action: 'wcfep_save_field',
					nonce: wcfepCheckout.checkout_nonce,
					field: fieldName,
					value: value
				}
			});
		},

		getFieldValue: function($field) {
			var fieldName = $field.attr('name');

			// Handle checkboxes (multiple values)
			if (fieldName && fieldName.indexOf('[]') !== -1) {
				var values = [];
				$('input[name="' + fieldName + '"]:checked').each(function() {
					values.push($(this).val());
				});
				return values;
			}

			// Handle single checkbox
			if ($field.attr('type') === 'checkbox') {
				return $field.is(':checked') ? '1' : '0';
			}

			// Handle radio buttons
			if ($field.attr('type') === 'radio') {
				return $('input[name="' + fieldName + '"]:checked').val() || '';
			}

			// Handle select (including multiselect)
			if ($field.is('select')) {
				var val = $field.val();
				return val !== null ? val : '';
			}

			// Default: return value
			return $field.val() || '';
		}
	};

	$(document).ready(function() {
		WCFEP_PhoneMask.init();
		WCFEP_EmailValidation.init();
		WCFEP_FieldPersistence.init();
	});

	// Re-init after AJAX update
	$(document.body).on('updated_checkout', function() {
		WCFEP_PhoneMask.init();
		WCFEP_EmailValidation.init();
	});

})(jQuery);

