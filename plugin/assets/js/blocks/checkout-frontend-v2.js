/**
 * WooCommerce Blocks Checkout - Frontend Integration V2
 * Using Direct DOM Injection with Classic-Style File Upload
 * 
 * @package WCFEP
 */

// Wait for WooCommerce Blocks to be ready
const registerCheckoutFilters = window.wc?.blocksCheckout?.registerCheckoutFilters || window.wc?.blocksCheckout?.__experimentalRegisterCheckoutFilters;

if (registerCheckoutFilters) {
	const customFields = window.wcfepBlockIntegrationData?.customFields || {};
	const persistedValues = window.wcfepBlockIntegrationData?.persistedValues || {};
	const ajaxUrl = window.wcfepBlockIntegrationData?.ajaxUrl || '';
	const nonce = window.wcfepBlockIntegrationData?.nonce || '';
	const checkoutNonce = window.wcfepBlockIntegrationData?.checkoutNonce || '';
	const persistEnabled = window.wcfepBlockIntegrationData?.persistEnabled || false;
	const persistDebounce = window.wcfepBlockIntegrationData?.persistDebounce || 1000;
	const isAdmin = window.wcfepBlockIntegrationData?.isAdmin || false;
	const classicShortcode = window.wcfepBlockIntegrationData?.classicShortcode || '[woocommerce_checkout]';
	const createClassicNonce = window.wcfepBlockIntegrationData?.createClassicNonce || '';
	const createClassicBtnText = window.wcfepBlockIntegrationData?.createClassicBtnText || 'Create Classic Checkout For Me!';
	const createClassicCreating = window.wcfepBlockIntegrationData?.createClassicCreating || 'Creating...';
	const dismissNoticeNonce = window.wcfepBlockIntegrationData?.dismissNoticeNonce || '';
	const noticeDismissedForever = window.wcfepBlockIntegrationData?.noticeDismissedForever || false;
	const hideOrderNotes = !!window.wcfepBlockIntegrationData?.hideOrderNotes;
	
	/** Update presentation on the existing React-owned controls; never replace them or set their values. */
	const nativeFields = window.wcfepBlockIntegrationData?.nativeFields || {};
	const floatingPlaceholderWrappers = new WeakSet();
	const applyNativeFieldPresentation = () => {
		Object.keys(nativeFields).forEach(name => {
			const settings = nativeFields[name];
			const id = `${settings.section}-${settings.key}`;
			const input = document.getElementById(id) || (settings.key === 'email' ? document.getElementById('email') : null);
			if (!input) return;
			const wrapper = input.closest('.wc-block-components-text-input, .wc-block-components-combobox, .wc-block-components-country-input, .wc-block-components-select');
			const addressForm = input.closest('.wc-block-components-address-form');
			let row = wrapper;
			if (addressForm) {
				row = input;
				while (row.parentElement && row.parentElement !== addressForm) row = row.parentElement;
			}
			const label = Array.from(document.querySelectorAll('label')).find(node => node.htmlFor === input.id);
			if (label && settings.label) {
				const textNode = Array.from(label.childNodes).find(node => node.nodeType === Node.TEXT_NODE && node.textContent.trim());
				if (textNode && textNode.textContent !== settings.label) textNode.textContent = settings.label;
			}
			if (typeof settings.placeholder === 'string' && input.getAttribute('placeholder') !== settings.placeholder) input.setAttribute('placeholder', settings.placeholder);
			if (wrapper?.classList.contains('wc-block-components-text-input') && typeof settings.placeholder === 'string' && settings.placeholder.trim()) {
				floatingPlaceholderWrappers.add(wrapper);
				if (!wrapper.classList.contains('is-active')) wrapper.classList.add('is-active');
			}

			if (row && typeof settings.priority === 'number' && row.style.order !== String(settings.priority)) row.style.order = String(settings.priority);
			if (row && settings.key === 'country') {
				const cart = window.wp?.data?.select?.('wc/store/cart')?.getCartData?.();
				const country = cart?.[`${settings.section}Address`]?.country || input.value || '';
				const hideCountry = settings.configured_enabled === false && /^[A-Z]{2}$/.test(country);
				if (row.classList.contains('wcfep-native-country-hidden') !== hideCountry) row.classList.toggle('wcfep-native-country-hidden', hideCountry);
			}
			if (!settings.protected) {
				const required = !!settings.enabled && !!settings.required;
				if (input.required !== required) input.required = required;
				if (input.getAttribute('aria-required') !== String(required)) input.setAttribute('aria-required', String(required));
				if (row && row.hidden === !!settings.enabled) row.hidden = !settings.enabled;
			}
		});
	};
	applyNativeFieldPresentation();
	if (Object.keys(nativeFields).length && typeof MutationObserver === 'function') {
		let nativePresentationTimer;
		new MutationObserver(records => {
			const lostFloatingState = records.some(record => record.type === 'attributes' && floatingPlaceholderWrappers.has(record.target) && !record.target.classList.contains('is-active'));
			if (lostFloatingState) {
				applyNativeFieldPresentation();
				return;
			}
			if (!records.some(record => record.type === 'childList')) return;
			clearTimeout(nativePresentationTimer);
			nativePresentationTimer = setTimeout(applyNativeFieldPresentation, 60);
		}).observe(document.querySelector('.wc-block-checkout') || document.body, { childList: true, subtree: true, attributes: true, attributeFilter: ['class'] });
	}

	/**
	 * Dismiss admin notice (temporary or permanent)
	 */
	const dismissAdminNotice = (permanent = false) => {
		const notice = document.getElementById('wcfep-admin-block-notice');
		if (notice) {
			notice.remove();
		}
		
		// If permanent, save to user meta via AJAX
		if (permanent && dismissNoticeNonce) {
			const formData = new FormData();
			formData.append('action', 'wcfep_dismiss_block_notice');
			formData.append('nonce', dismissNoticeNonce);
			formData.append('permanent', '1');
			
			fetch(ajaxUrl, {
				method: 'POST',
				body: formData,
				credentials: 'same-origin'
			});
		}
	};
	
	/**
	 * Handle create classic checkout button click
	 */
	const handleCreateClassicCheckout = (button, resultDiv) => {
		// Disable button and show loading state
		button.disabled = true;
		button.textContent = createClassicCreating;
		button.style.opacity = '0.7';
		button.style.cursor = 'wait';
		
		// Clear previous result
		resultDiv.innerHTML = '';
		resultDiv.style.display = 'none';
		
		// Send AJAX request
		const formData = new FormData();
		formData.append('action', 'wcfep_create_classic_checkout');
		formData.append('nonce', createClassicNonce);
		
		fetch(ajaxUrl, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		})
		.then(response => response.json())
		.then(data => {
			if (data.success) {
				// Show success message with plugin styling
				resultDiv.style.cssText = `
					display: block;
					margin-top: 16px;
					padding: 16px;
					background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
					border: 1px solid #86efac;
					border-radius: 8px;
					color: #166534;
					font-size: 13px;
					font-family: 'Outfit', -apple-system, sans-serif;
				`;
				
				const existingText = data.data.existing ? 
					'An existing classic checkout page was found and has been set as the default checkout.' :
					'A new classic checkout page has been created and set as the default checkout.';
				
				resultDiv.innerHTML = `
					<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
						<span style="
							width: 24px;
							height: 24px;
							background: #22c55e;
							border-radius: 50%;
							display: flex;
							align-items: center;
							justify-content: center;
							color: #fff;
							font-size: 14px;
						">&#10003;</span>
						<strong style="color: #166534; font-size: 14px;">${data.data.message}</strong>
					</div>
					<p style="margin: 0 0 12px 0; color: #15803d;">${existingText}</p>
					<div style="display: flex; gap: 10px; flex-wrap: wrap;">
						<a href="${data.data.page_url}" target="_blank" style="
							display: inline-flex;
							align-items: center;
							gap: 6px;
							padding: 10px 18px;
							background: linear-gradient(135deg, #22c55e 0%, #16a34a 100%);
							color: #fff;
							text-decoration: none;
							border-radius: 6px;
							font-weight: 600;
							font-size: 13px;
							box-shadow: 0 2px 4px rgba(34,197,94,0.3);
							transition: all 0.2s;
						" onmouseover="this.style.transform='translateY(-1px)'" onmouseout="this.style.transform='translateY(0)'">
							<span>&#10140;</span> View Checkout Page
						</a>
						<a href="${data.data.edit_url}" target="_blank" style="
							display: inline-flex;
							align-items: center;
							gap: 6px;
							padding: 10px 18px;
							background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
							color: #fff;
							text-decoration: none;
							border-radius: 6px;
							font-weight: 600;
							font-size: 13px;
							box-shadow: 0 2px 4px rgba(99,102,241,0.3);
							transition: all 0.2s;
						" onmouseover="this.style.transform='translateY(-1px)'" onmouseout="this.style.transform='translateY(0)'">
							<span>&#9998;</span> Edit Page
						</a>
					</div>
					<p style="margin: 12px 0 0 0; font-size: 12px; color: #15803d; opacity: 0.8;">
						Refresh this page to see the classic checkout in action.
					</p>
				`;
				
				// Change button to success state
				button.innerHTML = '<span>&#10003;</span> Done!';
				button.style.background = 'linear-gradient(135deg, #22c55e 0%, #16a34a 100%)';
				button.style.boxShadow = '0 4px 6px -1px rgba(34,197,94,0.4)';
				button.style.opacity = '1';
			} else {
				// Show error message with plugin styling
				resultDiv.style.cssText = `
					display: block;
					margin-top: 16px;
					padding: 16px;
					background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
					border: 1px solid #fca5a5;
					border-radius: 8px;
					color: #991b1b;
					font-size: 13px;
					font-family: 'Outfit', -apple-system, sans-serif;
				`;
				resultDiv.innerHTML = `
					<div style="display: flex; align-items: center; gap: 8px;">
						<span style="
							width: 24px;
							height: 24px;
							background: #ef4444;
							border-radius: 50%;
							display: flex;
							align-items: center;
							justify-content: center;
							color: #fff;
							font-size: 14px;
						">&times;</span>
						<strong>Error:</strong> ${data.data.message}
					</div>
				`;
				
				// Reset button
				button.disabled = false;
				button.innerHTML = '<span style="font-size: 16px;">&#9889;</span> ' + createClassicBtnText;
				button.style.background = 'linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%)';
				button.style.boxShadow = '0 4px 6px -1px rgba(99,102,241,0.4)';
				button.style.opacity = '1';
				button.style.cursor = 'pointer';
			}
		})
		.catch(error => {
			console.error('WCFEP: Create classic checkout error:', error);
			
			// Show error message with plugin styling
			resultDiv.style.cssText = `
				display: block;
				margin-top: 16px;
				padding: 16px;
				background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);
				border: 1px solid #fca5a5;
				border-radius: 8px;
				color: #991b1b;
				font-size: 13px;
				font-family: 'Outfit', -apple-system, sans-serif;
			`;
			resultDiv.innerHTML = `
				<div style="display: flex; align-items: center; gap: 8px;">
					<span style="
						width: 24px;
						height: 24px;
						background: #ef4444;
						border-radius: 50%;
						display: flex;
						align-items: center;
						justify-content: center;
						color: #fff;
						font-size: 14px;
					">&times;</span>
					<strong>Error:</strong> Failed to create page. Please try again.
				</div>
			`;
			
			// Reset button
			button.disabled = false;
			button.innerHTML = '<span style="font-size: 16px;">&#9889;</span> ' + createClassicBtnText;
			button.style.background = 'linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%)';
			button.style.boxShadow = '0 4px 6px -1px rgba(99,102,241,0.4)';
			button.style.opacity = '1';
			button.style.cursor = 'pointer';
		});
	};
	
	/**
	 * Show admin notice about Block Checkout limitations
	 * Styled to match the plugin's admin design system (Indigo/Violet theme)
	 */
	const showAdminNotice = () => {
		if (!isAdmin) return;
		
		// Check if notice was dismissed forever
		if (noticeDismissedForever) return;
		
		// Check if notice already exists
		if (document.getElementById('wcfep-admin-block-notice')) return;
		
		// Find the checkout form
		const checkoutForm = document.querySelector('.wc-block-checkout') || 
			document.querySelector('.wp-block-woocommerce-checkout');
		
		if (!checkoutForm) return;
		
		// Create notice element with plugin's design system
		const notice = document.createElement('div');
		notice.id = 'wcfep-admin-block-notice';
		notice.style.cssText = `
			font-family: 'Outfit', -apple-system, BlinkMacSystemFont, sans-serif;
			background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
			border: 1px solid #c7d2fe;
			border-radius: 12px;
			padding: 0;
			margin-bottom: 24px;
			font-size: 14px;
			line-height: 1.6;
			color: #334155;
			box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1), 0 2px 4px -2px rgba(0,0,0,0.1);
			overflow: hidden;
		`;
		
		// Create result div for AJAX response
		const resultDivId = 'wcfep-create-classic-result';
		
		// Notice content with plugin branding
		notice.innerHTML = `
			<!-- Header with gradient -->
			<div style="
				background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
				padding: 16px 20px;
				display: flex;
				align-items: center;
				justify-content: space-between;
			">
				<div style="display: flex; align-items: center; gap: 12px;">
					<div style="
						width: 40px;
						height: 40px;
						background: rgba(255,255,255,0.2);
						border-radius: 10px;
						display: flex;
						align-items: center;
						justify-content: center;
					">
						<span style="font-size: 20px; filter: brightness(0) invert(1);">&#9888;</span>
					</div>
					<div>
						<strong style="display: block; color: #fff; font-size: 16px; font-weight: 700; letter-spacing: -0.02em;">
							Lumo Checkout Form Builder
						</strong>
						<span style="color: rgba(255,255,255,0.85); font-size: 13px;">
							Admin Notice - Block Checkout Mode
						</span>
					</div>
				</div>
				<div style="display: flex; align-items: center; gap: 8px;">
					<!-- Dismiss Forever Button -->
					<button type="button" id="wcfep-dismiss-forever-btn" style="
						background: rgba(255,255,255,0.15);
						border: 1px solid rgba(255,255,255,0.3);
						padding: 6px 12px;
						border-radius: 6px;
						font-size: 12px;
						cursor: pointer;
						color: #fff;
						display: flex;
						align-items: center;
						gap: 4px;
						transition: all 0.2s;
						font-family: 'Outfit', sans-serif;
					" title="Don't show this notice again">
						<span style="font-size: 14px;">&#10006;</span>
						Don't show again
					</button>
					<!-- Dismiss Now Button -->
					<button type="button" id="wcfep-dismiss-now-btn" style="
						background: rgba(255,255,255,0.2);
						border: none;
						width: 32px;
						height: 32px;
						border-radius: 8px;
						font-size: 18px;
						cursor: pointer;
						color: #fff;
						display: flex;
						align-items: center;
						justify-content: center;
						transition: background 0.2s;
					" title="Dismiss for now">
						&times;
					</button>
				</div>
			</div>
			
			<!-- Content -->
			<div style="padding: 20px;">
				<div style="
					background: #fff;
					border: 1px solid #e2e8f0;
					border-radius: 8px;
					padding: 16px;
					margin-bottom: 16px;
				">
					<p style="margin: 0 0 12px 0; color: #475569;">
						You are using <strong style="color: #6366f1;">WooCommerce Block Checkout</strong>. In this mode, field widths follow the builder settings. Native address field order is controlled by WooCommerce.
					</p>
					<p style="margin: 0; color: #64748b; font-size: 13px;">
						Native WooCommerce controls retain their address handling while supported field settings are applied from your saved checkout form.
					</p>
				</div>
				
				<div style="
					background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
					border: 1px solid #bbf7d0;
					border-radius: 8px;
					padding: 16px;
					margin-bottom: 16px;
				">
					<div style="display: flex; align-items: center; gap: 8px; margin-bottom: 12px;">
						<span style="
							width: 24px;
							height: 24px;
							background: #22c55e;
							border-radius: 50%;
							display: flex;
							align-items: center;
							justify-content: center;
							color: #fff;
							font-size: 14px;
						">&#10003;</span>
						<strong style="color: #166534; font-size: 14px;">Solution: Use Classic Checkout</strong>
					</div>
					<p style="margin: 0 0 12px 0; color: #15803d; font-size: 13px;">
						For full control over all fields, add this shortcode to a page:
					</p>
					<code style="
						display: inline-block;
						background: #fff;
						padding: 8px 16px;
						border-radius: 6px;
						font-family: 'SF Mono', Monaco, monospace;
						font-size: 13px;
						border: 1px solid #86efac;
						color: #166534;
						font-weight: 500;
					">${classicShortcode}</code>
				</div>
				
				<div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
					<button type="button" id="wcfep-create-classic-btn" style="
						display: inline-flex;
						align-items: center;
						gap: 8px;
						padding: 12px 24px;
						background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
						color: #fff;
						border: none;
						border-radius: 8px;
						font-family: 'Outfit', sans-serif;
						font-size: 14px;
						font-weight: 600;
						cursor: pointer;
						box-shadow: 0 4px 6px -1px rgba(99,102,241,0.4);
						transition: all 0.2s ease;
					">
						<span style="font-size: 16px;">&#9889;</span>
						${createClassicBtnText}
					</button>
					<span style="color: #94a3b8; font-size: 13px;">
						or add the shortcode manually
					</span>
				</div>
				
				<div id="${resultDivId}" style="display: none;"></div>
				
				<p style="margin: 16px 0 0 0; padding-top: 16px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #94a3b8;">
					<span style="
						display: inline-block;
						background: #a5b4fc;
						color: #3730a3;
						padding: 2px 8px;
						border-radius: 4px;
						font-size: 11px;
						font-weight: 600;
						margin-right: 6px;
					">ADMIN ONLY</span>
					This notice is only visible to administrators.
				</p>
			</div>
		`;
		
		// Insert before checkout form
		checkoutForm.parentNode.insertBefore(notice, checkoutForm);
		
		// Attach click handler to create classic checkout button
		const createBtn = document.getElementById('wcfep-create-classic-btn');
		const resultDiv = document.getElementById(resultDivId);
		
		if (createBtn && resultDiv) {
			createBtn.addEventListener('click', function() {
				handleCreateClassicCheckout(this, resultDiv);
			});
			
			// Add hover effect matching plugin style
			createBtn.addEventListener('mouseenter', function() {
				this.style.background = 'linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%)';
				this.style.transform = 'translateY(-2px)';
				this.style.boxShadow = '0 6px 12px -2px rgba(99,102,241,0.5)';
			});
			createBtn.addEventListener('mouseleave', function() {
				this.style.background = 'linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%)';
				this.style.transform = 'translateY(0)';
				this.style.boxShadow = '0 4px 6px -1px rgba(99,102,241,0.4)';
			});
		}
		
		// Attach click handlers to dismiss buttons
		const dismissForeverBtn = document.getElementById('wcfep-dismiss-forever-btn');
		const dismissNowBtn = document.getElementById('wcfep-dismiss-now-btn');
		
		if (dismissForeverBtn) {
			dismissForeverBtn.addEventListener('click', function() {
				dismissAdminNotice(true); // Permanent dismiss
			});
			dismissForeverBtn.addEventListener('mouseenter', function() {
				this.style.background = 'rgba(239,68,68,0.3)';
				this.style.borderColor = 'rgba(239,68,68,0.5)';
			});
			dismissForeverBtn.addEventListener('mouseleave', function() {
				this.style.background = 'rgba(255,255,255,0.15)';
				this.style.borderColor = 'rgba(255,255,255,0.3)';
			});
		}
		
		if (dismissNowBtn) {
			dismissNowBtn.addEventListener('click', function() {
				dismissAdminNotice(false); // Temporary dismiss
			});
			dismissNowBtn.addEventListener('mouseenter', function() {
				this.style.background = 'rgba(255,255,255,0.3)';
			});
			dismissNowBtn.addEventListener('mouseleave', function() {
				this.style.background = 'rgba(255,255,255,0.2)';
			});
		}
	};
	
	// Show admin notice after a short delay (always for admins, regardless of custom fields)
	if (isAdmin) {
		setTimeout(showAdminNotice, 800);
		setTimeout(showAdminNotice, 1500); // Retry in case page loads slowly
	}

	const suppressOrderNotes = () => {
		if (!hideOrderNotes) {
			return;
		}
		document.querySelectorAll('.wc-block-checkout__order-notes, .wp-block-woocommerce-checkout-order-note-block').forEach((node) => {
			node.setAttribute('hidden', 'hidden');
			node.style.display = 'none';
		});
	};
	if (hideOrderNotes) {
		suppressOrderNotes();
		setTimeout(suppressOrderNotes, 300);
		setTimeout(suppressOrderNotes, 1200);
	}
	
	if (Object.keys(customFields).length > 0) {
		
		// Track debounce timers for persistence
		const debounceTimers = {};
		

		/** Keep the real Checkout data store in sync; DOM names alone are not submitted by React. */
		const submittedValues = {};
		function readCheckoutField(fieldKey, field) {
			const wrapper = document.getElementById(`${fieldKey}-container`);
			const inputs = wrapper ? Array.from(wrapper.querySelectorAll('input, textarea, select')).filter(el => el.name === fieldKey || el.name === `${fieldKey}[]`) : [];
			if (!inputs.length) return null;
			if (field.type === 'checkbox') return inputs[0].checked;
			if (field.type === 'radio') return inputs.find(el => el.checked)?.value || '';
			if (field.type === 'checkboxes') return inputs.filter(el => el.checked).map(el => el.value);
			if (field.type === 'multiselect') return Array.from(inputs[0].selectedOptions || []).map(opt => opt.value);
			if (field.type === 'number') return inputs[0].value === '' ? '' : Number(inputs[0].value);
			return inputs[0].value;
		}
		function syncCheckoutField(fieldKey, field) {
			const value = readCheckoutField(fieldKey, field);
			if (value === null || field.type === 'product_info') return;
			const checkoutStore = window.wc?.wcBlocksData?.checkoutStore || 'wc/store/checkout';
			const actions = window.wp?.data?.dispatch?.(checkoutStore);
			if (typeof actions?.setExtensionData !== 'function') return;
			const serialized = JSON.stringify(value);
			if (submittedValues[fieldKey] === serialized) return;
			actions.setExtensionData('wcfep', { [fieldKey]: value });
			submittedValues[fieldKey] = serialized;
		}
		function initCheckoutTransport() {
			Object.keys(customFields).forEach(fieldKey => {
				const field = customFields[fieldKey];
				const wrapper = document.getElementById(`${fieldKey}-container`);
				if (!wrapper || field.type === 'product_info') return;
				if (!wrapper.dataset.wcfepTransport) {
					wrapper.dataset.wcfepTransport = '1';
					['input', 'change', 'wcfep:value-changed'].forEach(event => wrapper.addEventListener(event, () => syncCheckoutField(fieldKey, field)));
				}
				syncCheckoutField(fieldKey, field);
			});
		}

		// Register filters (optional - for future use)
		registerCheckoutFilters('wcfep-custom-fields', {});
		
		/**
		 * Inject custom fields into billing section
		 */
		const injectFields = () => {
			// Try multiple selectors for different WooCommerce Block versions
			let billingSection = document.querySelector('#billing-fields .wc-block-components-checkout-step__content');
			
			// Fallback selectors for newer WooCommerce versions
			if (!billingSection) {
				billingSection = document.querySelector('#billing.wc-block-components-address-form');
			}
			if (!billingSection) {
				billingSection = document.querySelector('.wc-block-components-address-form');
			}
			if (!billingSection) {
				billingSection = document.querySelector('.wp-block-woocommerce-checkout-billing-address-block');
			}
			if (!billingSection) {
				billingSection = document.querySelector('[data-block-name="woocommerce/checkout-billing-address-block"]');
			}
			
			// Debug: Log what we found
			if (typeof console !== 'undefined' && window.WP_DEBUG) {
				console.log('[WCFEP] Custom fields:', customFields);
				console.log('[WCFEP] Billing section found:', billingSection);
			}
			
			// Check if already injected
			if (!Object.keys(customFields).length) return;
			
			if (billingSection) {
				
				let globalLayout = document.getElementById('wcfep-global-fields-layout');
				if (!globalLayout) {
					globalLayout = document.createElement('div');
					globalLayout.id = 'wcfep-global-fields-layout';
					globalLayout.className = 'wcfep-custom-fields-layout';
					billingSection.appendChild(globalLayout);
				}
				Object.keys(customFields).forEach(fieldKey => {
					if (document.getElementById(`${fieldKey}-container`)) return;
					const fieldWrapper = createFieldWrapper(fieldKey, customFields[fieldKey]);
					globalLayout.appendChild(fieldWrapper);
				});

				initCheckoutTransport();
				// Initialize persistence AFTER fields are injected.
				setTimeout(() => {
					initFieldPersistence();
				}, 100);
			}
		};
		
		/**
		 * Create field wrapper with label and input
		 */
		function createFieldWrapper(fieldKey, field) {
			const fieldWrapper = document.createElement('div');
			
			// Apply width class based on field position.
			const widthClass = field.width_class || 'wide';
			fieldWrapper.className = `wcfep-field-wrapper wcfep-field-${widthClass}`;
			fieldWrapper.id = `${fieldKey}-container`;
			fieldWrapper.style.marginTop = '16px';
			
			// Create label - let CSS handle styling
			const label = document.createElement('label');
			label.htmlFor = fieldKey;
			label.className = 'wcfep-field-label';
			label.textContent = field.label;
			
			if (field.required) {
				const required = document.createElement('span');
				required.className = 'wcfep-required';
				required.style.color = '#cc1818';
				required.style.fontWeight = '700';
				required.style.marginLeft = '4px';
				required.textContent = '*';
				label.appendChild(required);
			}
			
			fieldWrapper.appendChild(label);
			
			// Create input based on type
			if (field.type === 'textarea') {
				renderTextareaField(fieldWrapper, fieldKey, field);
			} else if (field.type === 'select' || field.type === 'multiselect') {
				renderSelectField(fieldWrapper, fieldKey, field);
			} else if (field.type === 'radio') {
				renderRadioField(fieldWrapper, fieldKey, field);
			} else {
				renderTextInputField(fieldWrapper, fieldKey, field);
			}
			
			return fieldWrapper;
		}
		
	/**
	 * Render Textarea Field
	 */
	function renderTextareaField(fieldWrapper, fieldKey, field) {
		const input = document.createElement('textarea');
						input.id = fieldKey;
						input.name = fieldKey;
						input.className = 'wcfep-input';
						input.rows = 3;
		input.style.cssText = 'width: 100%; padding: 12px 16px; font-size: 14px; line-height: 1.5; border: 1px solid #949494; border-radius: 4px; background-color: #fff; box-sizing: border-box; transition: border-color 0.2s; resize: vertical; min-height: 80px;';
						if (field.required) input.required = true;
						if (field.placeholder) input.placeholder = field.placeholder;
						if (field.default !== undefined && !Array.isArray(field.default)) input.value = field.default;
						
		// Restore persisted value
		if (Object.prototype.hasOwnProperty.call(persistedValues, fieldKey)) {
			input.value = persistedValues[fieldKey];
		}
		
		addFocusEffect(input);
						fieldWrapper.appendChild(input);
	}
		
	/**
	 * Render Select Field
	 */
	function renderSelectField(fieldWrapper, fieldKey, field) {
		const input = document.createElement('select');
		if (field.type === 'multiselect') input.multiple = true;
						input.id = fieldKey;
						input.name = fieldKey;
						input.className = 'wcfep-input';
		input.style.cssText = 'width: 100%; padding: 12px 16px; font-size: 14px; line-height: 1.5; border: 1px solid #949494; border-radius: 4px; background-color: #fff; box-sizing: border-box; transition: border-color 0.2s;';
						if (field.required) input.required = true;
						
						// Add default option
						const defaultOption = document.createElement('option');
						defaultOption.value = '';
						defaultOption.textContent = 'Select...';
						input.appendChild(defaultOption);
						
						// Add options
						if (field.options && field.options.length > 0) {
							field.options.forEach(opt => {
								const option = document.createElement('option');
								option.value = opt.value;
								option.textContent = opt.label;
								input.appendChild(option);
							});
						}
		
		// Restore persisted value
		const initial = Object.prototype.hasOwnProperty.call(persistedValues, fieldKey) ? persistedValues[fieldKey] : field.default;
		if (field.type === 'multiselect') {
			const selected = Array.isArray(initial) ? initial.map(String) : (initial === undefined || initial === '' ? [] : [String(initial)]);
			Array.from(input.options).forEach(option => { option.selected = selected.includes(option.value); });
		} else if (initial !== undefined && initial !== null) {
			input.value = String(initial);
		}
		
		addFocusEffect(input);
						fieldWrapper.appendChild(input);
	}
		
	/**
	 * Render Radio Field
	 */
	function renderRadioField(fieldWrapper, fieldKey, field) {
						const radioGroup = document.createElement('div');
						radioGroup.className = 'wcfep-radio-group';
						radioGroup.style.marginTop = '8px';
		
		const persistedValue = Object.prototype.hasOwnProperty.call(persistedValues, fieldKey) ? persistedValues[fieldKey] : field.default;
						
						if (field.options && field.options.length > 0) {
							field.options.forEach((opt, index) => {
								const radioWrapper = document.createElement('div');
								radioWrapper.style.marginBottom = '8px';
								
								const radioInput = document.createElement('input');
								radioInput.type = 'radio';
								radioInput.id = `${fieldKey}_${index}`;
								radioInput.name = fieldKey;
								radioInput.value = opt.value;
								if (field.required) radioInput.required = true;
				
			// Restore persisted value
			if (persistedValue !== undefined && String(persistedValue) === String(opt.value)) {
				radioInput.checked = true;
			}
								
								const radioLabel = document.createElement('label');
								radioLabel.htmlFor = `${fieldKey}_${index}`;
								radioLabel.style.marginLeft = '8px';
								radioLabel.style.cursor = 'pointer';
								radioLabel.textContent = opt.label;
								
								radioWrapper.appendChild(radioInput);
								radioWrapper.appendChild(radioLabel);
								radioGroup.appendChild(radioWrapper);
							});
						}
						fieldWrapper.appendChild(radioGroup);
	}
		
	/**
	 * Render Text Input Field
	 */
	function renderTextInputField(fieldWrapper, fieldKey, field) {
		const input = document.createElement('input');
						input.type = field.type;
						input.id = fieldKey;
						input.name = fieldKey;
						input.className = 'wcfep-input';
		input.style.cssText = 'width: 100%; padding: 12px 16px; font-size: 14px; line-height: 1.5; border: 1px solid #949494; border-radius: 4px; background-color: #fff; box-sizing: border-box; transition: border-color 0.2s;';
						if (field.required) input.required = true;
						if (field.placeholder) input.placeholder = field.placeholder;
						if (field.default !== undefined && !Array.isArray(field.default)) input.value = field.default;
						
		// Restore persisted value
		if (Object.prototype.hasOwnProperty.call(persistedValues, fieldKey)) {
			input.value = persistedValues[fieldKey];
		}
		
		if (field.type === 'checkbox') {
			const initial = Object.prototype.hasOwnProperty.call(persistedValues, fieldKey) ? persistedValues[fieldKey] : field.default;
			input.checked = initial === true || initial === 1 || initial === '1';
			input.value = '1';
		}
		addFocusEffect(input);
		fieldWrapper.appendChild(input);
	}
		
		/**
		 * Add focus effect to input
		 */
		function addFocusEffect(input) {
						input.addEventListener('focus', function() {
							this.style.borderColor = '#007cba';
							this.style.boxShadow = '0 0 0 1px #007cba';
							this.style.outline = 'none';
						});
						input.addEventListener('blur', function() {
							this.style.borderColor = '#949494';
							this.style.boxShadow = 'none';
						});
		}
		
		/**
		 * Field Persistence - Auto-save global fields
		 */
	function initFieldPersistence() {
		if (!persistEnabled) {
			return;
		}
		
		// Attach change/input handlers to all custom fields
		Object.keys(customFields).forEach(fieldKey => {
			const field = customFields[fieldKey];
			
			// Check if persistence is disabled for this field
			if (field.disable_persistence) {
				return;
			}
			
			const fieldElement = document.getElementById(fieldKey);
			if (!fieldElement) {
				return;
			}
			
			// Add event listeners
			if (fieldElement.dataset.wcfepPersistence) return;
			fieldElement.dataset.wcfepPersistence = '1';
			fieldElement.addEventListener('change', () => debounceSaveField(fieldKey, fieldElement));
			fieldElement.addEventListener('input', () => debounceSaveField(fieldKey, fieldElement));
		});
	}
		
		/**
		 * Debounce field save
		 */
		function debounceSaveField(fieldKey, fieldElement) {
			// Clear previous timer
			if (debounceTimers[fieldKey]) {
				clearTimeout(debounceTimers[fieldKey]);
			}
			
			// Set new timer
			debounceTimers[fieldKey] = setTimeout(() => {
				saveFieldValue(fieldKey, fieldElement);
			}, persistDebounce);
		}
		
		/**
		 * Save field value via AJAX
		 */
	function saveFieldValue(fieldKey, fieldElement) {
		const value = getFieldValue(fieldElement);
		
		// Don't save empty values
		if (value === '' || value === null || (Array.isArray(value) && value.length === 0)) {
			return;
		}
		
		// Send AJAX request
		const formData = new FormData();
		formData.append('action', 'wcfep_save_field');
		formData.append('nonce', checkoutNonce);
		formData.append('field', fieldKey);
		formData.append('value', Array.isArray(value) ? JSON.stringify(value) : value);
		
		fetch(ajaxUrl, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		});
	}
		
		/**
		 * Get field value based on type
		 */
		function getFieldValue(fieldElement) {
			const fieldName = fieldElement.getAttribute('name');
			
			// Handle checkboxes (multiple values)
			if (fieldName && fieldName.includes('[]')) {
				const values = [];
				document.querySelectorAll(`input[name="${fieldName}"]:checked`).forEach(cb => {
					values.push(cb.value);
				});
				return values;
			}
			
			// Handle single checkbox
			if (fieldElement.type === 'checkbox') {
				return fieldElement.checked ? '1' : '0';
			}
			
			// Handle radio buttons
			if (fieldElement.type === 'radio') {
				const checked = document.querySelector(`input[name="${fieldName}"]:checked`);
				return checked ? checked.value : '';
			}
			
			// Handle select (including multiselect)
			if (fieldElement.tagName === 'SELECT') {
				return fieldElement.value || '';
			}
			
			// Default: return value
			return fieldElement.value || '';
		}
		
		// Try injection multiple times to catch dynamic rendering
		setTimeout(() => {
			injectFields(); // This will auto-call initFieldPersistence() after injection
		}, 500);
		setTimeout(() => {
			injectFields();
		}, 1000);
		setTimeout(() => {
			injectFields();
		}, 2000);
		
		let reinjectTimer;
		if (typeof MutationObserver === 'function') {
			new MutationObserver(() => {
				clearTimeout(reinjectTimer);
				reinjectTimer = setTimeout(injectFields, 80);
			}).observe(document.querySelector('.wc-block-checkout') || document.body, { childList: true, subtree: true });
		}
		// Also try on AJAX complete (if jQuery is available)
		if (window.jQuery) {
			jQuery(document).ajaxComplete(() => {
				setTimeout(() => {
					injectFields();
				}, 100);
			});
		}
		
	}
}
