/**
 * Synantix Checkout Fields for WooCommerce — Visual Checkout Studio App
 * Crafted from scratch by Synantix Labs
 */
(function () {
	'use strict';

	// Translation helpers. The script depends on "wp-i18n"; the fallbacks only
	// keep the UI usable (in English) if that dependency is ever missing.
	const wpI18n = (window.wp && window.wp.i18n) || {
		__: function (text) {
			return text;
		},
		_n: function (single, plural, number) {
			return number === 1 ? single : plural;
		},
		sprintf: function (format) {
			const args = Array.prototype.slice.call(arguments, 1);
			let i = 0;
			return String(format).replace(/%(?:(\d+)\$)?[sd]/g, function (m, pos) {
				const v = pos ? args[parseInt(pos, 10) - 1] : args[i++];
				return v == null ? '' : String(v);
			});
		},
	};
	const { __, _n, sprintf } = wpI18n;

	const DATA = window.CCWC_STUDIO_DATA || {};
	const root = document.getElementById('ccwc-studio-root');
	if (!root) return;

	const PRO_INFO_URL = DATA.proUrl || 'https://synantixlabs.com/software/synantix-checkout-fields/';

	const initialPrefs = (DATA.settings && DATA.settings.preferences) || {};

	const state = {
		settings: deepClone(DATA.settings || { fields: {}, custom_sections: [], preferences: {} }),
		activeTab: 'billing',
		search: '',
		filterMode: 'all',
		showPreview: true,
		showGuide: !initialPrefs.hide_guide,
		isDirty: false,
		isSaving: false,
		drawer: null,
		dragIndex: null,
	};

	function deepClone(obj) {
		return JSON.parse(JSON.stringify(obj));
	}

	function escHtml(str) {
		return String(str == null ? '' : str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	function hasProHook(name) {
		return !!(window.CCWC_PRO_HOOKS && typeof window.CCWC_PRO_HOOKS[name] === 'function');
	}

	function genericError() {
		return __('Something went wrong while saving. Please try again.', 'synantix-checkout-fields');
	}

	function slugifyKey(label) {
		return (
			'ccwc_' +
			String(label || 'field')
				.toLowerCase()
				.normalize('NFD')
				.replace(/[\u0300-\u036f]/g, '')
				.replace(/[^a-z0-9]+/g, '_')
				.replace(/^_+|_+$/g, '')
				.slice(0, 32)
		);
	}

	function showToast(message, type) {
		const existing = document.querySelector('.ccwc-toast');
		if (existing) existing.remove();
		const el = document.createElement('div');
		el.className = 'ccwc-toast is-' + (type || 'success');
		el.textContent = message;
		document.body.appendChild(el);
		setTimeout(function () {
			if (el.parentNode) el.remove();
		}, 3400);
	}

	function markDirty() {
		state.isDirty = true;
		render();
	}

	function getSections() {
		const base = deepClone(DATA.sections || []);
		const custom = state.settings.custom_sections || [];
		custom.forEach(function (sec) {
			if (!base.some(function (b) { return b.id === sec.id; })) {
				base.push({
					id: sec.id,
					label: sec.title || sec.id,
					icon: 'layers',
					is_core: false,
				});
			}
		});
		return base;
	}

	function getSectionFields(sectionId) {
		if (!state.settings.fields) state.settings.fields = {};
		if (!Array.isArray(state.settings.fields[sectionId])) {
			state.settings.fields[sectionId] = [];
		}
		return state.settings.fields[sectionId];
	}

	function getAllFieldOptionsForConditions() {
		const list = [];
		getSections().forEach(function (sec) {
			getSectionFields(sec.id).forEach(function (f) {
				if (f.type !== 'heading' && f.type !== 'html') {
					list.push({ key: f.key, label: f.label || f.key, section: sec.label, type: f.type, options: f.options || [] });
				}
			});
		});
		return list;
	}

	function postAjax(action, extraParams) {
		const formData = new FormData();
		formData.append('action', action);
		formData.append('nonce', DATA.nonce);
		Object.keys(extraParams || {}).forEach(function (k) {
			formData.append(k, extraParams[k]);
		});
		return fetch(DATA.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: formData,
		}).then(function (r) {
			return r.json();
		});
	}

	function saveSettings() {
		if (state.isSaving) return;
		state.isSaving = true;
		render();

		postAjax('ccwc_save_settings', {
			payload: JSON.stringify(state.settings),
		})
			.then(function (res) {
				state.isSaving = false;
				if (res && res.success) {
					state.settings = res.data.settings;
					state.isDirty = false;
					showToast(__('Changes saved and published to your checkout.', 'synantix-checkout-fields'), 'success');
				} else {
					showToast((res && res.data && res.data.message) || genericError(), 'error');
				}
				render();
			})
			.catch(function () {
				state.isSaving = false;
				showToast(genericError(), 'error');
				render();
			});
	}

	function resetSection(sectionId) {
		const message = sectionId === 'all'
			? __('Restore every section to the default WooCommerce fields? All custom fields will be removed.', 'synantix-checkout-fields')
			: __('Restore the default WooCommerce fields for this section? Custom fields in this section will be removed.', 'synantix-checkout-fields');
		if (!window.confirm(message)) return;
		postAjax('ccwc_reset_defaults', { section: sectionId }).then(function (res) {
			if (res && res.success) {
				state.settings = res.data.settings;
				state.isDirty = false;
				showToast(res.data.message, 'success');
				render();
			} else {
				showToast(genericError(), 'error');
			}
		}).catch(function () {
			showToast(genericError(), 'error');
		});
	}

	function syncWcFields() {
		postAjax('ccwc_sync_wc_fields', {}).then(function (res) {
			if (res && res.success) {
				state.settings = res.data.settings;
				state.isDirty = false;
				showToast(res.data.message, 'success');
				render();
			} else {
				showToast(genericError(), 'error');
			}
		}).catch(function () {
			showToast(genericError(), 'error');
		});
	}

	function renderHeader() {
		const tierBadge = DATA.isPro
			? ' <span class="ccwc-tier-pill is-pro">' + escHtml(__('Pro', 'synantix-checkout-fields')) + '</span>'
			: '';

		const dirtyPill = state.isDirty
			? '<span class="ccwc-status-dot is-dirty">' + escHtml(__('Unsaved changes', 'synantix-checkout-fields')) + '</span>'
			: '<span class="ccwc-status-dot is-clean">' + escHtml(__('Published', 'synantix-checkout-fields')) + '</span>';

		return (
			'<div class="ccwc-header">' +
			'  <div class="ccwc-brand">' +
			'    <div class="ccwc-brand-logo">CC</div>' +
			'    <div>' +
			'      <h1 class="ccwc-brand-title">Synantix Checkout Fields for WooCommerce' + tierBadge + '</h1>' +
			'      <p class="ccwc-brand-sub">' + escHtml(__('Manage WooCommerce checkout fields and rules', 'synantix-checkout-fields')) + ' · <strong>Synantix Labs</strong></p>' +
			'    </div>' +
			'  </div>' +
			'  <div class="ccwc-header-actions">' +
			dirtyPill +
			'    <button type="button" class="ccwc-btn ' + (state.showGuide ? 'is-active' : '') + '" data-action="toggle-guide" title="' + escHtml(__('Show or hide the quick start guide', 'synantix-checkout-fields')) + '">' +
			escHtml(__('Quick guide', 'synantix-checkout-fields')) +
			'    </button>' +
			'    <button type="button" class="ccwc-btn ' + (state.showPreview ? 'is-active' : '') + '" data-action="toggle-preview">' +
			escHtml(__('Preview', 'synantix-checkout-fields')) +
			'    </button>' +
			'    <a href="' + escHtml(DATA.checkoutUrl) + '" target="_blank" rel="noopener noreferrer" class="ccwc-btn">' + escHtml(__('View checkout', 'synantix-checkout-fields')) + ' ↗</a>' +
			'    <button type="button" class="ccwc-btn ccwc-btn-primary" data-action="save-all" ' + (state.isSaving ? 'disabled' : '') + '>' +
			escHtml(state.isSaving ? __('Saving…', 'synantix-checkout-fields') : __('Save changes', 'synantix-checkout-fields')) +
			'    </button>' +
			'  </div>' +
			'</div>'
		);
	}

	function renderBeginnerGuide() {
		if (!state.showGuide) return '';
		return (
			'<div class="ccwc-guide-banner">' +
			'  <div class="ccwc-guide-top">' +
			'    <h2>' + escHtml(__('New to editing your checkout? Get started in 4 steps', 'synantix-checkout-fields')) + '</h2>' +
			'    <button type="button" class="ccwc-btn ccwc-btn-ghost ccwc-btn-sm" data-action="toggle-guide">' + escHtml(__('Hide guide', 'synantix-checkout-fields')) + '</button>' +
			'  </div>' +
			'  <div class="ccwc-guide-steps">' +
			'    <div class="ccwc-guide-step">' +
			'      <strong>' + escHtml(__('1. Pick what to edit', 'synantix-checkout-fields')) + '</strong> ' +
			escHtml(__('Use the tabs below to switch between Billing (customer details), Shipping and Order notes.', 'synantix-checkout-fields')) +
			'    </div>' +
			'    <div class="ccwc-guide-step">' +
			'      <strong>' + escHtml(__('2. Reorder and set widths', 'synantix-checkout-fields')) + '</strong> ' +
			escHtml(__('Drag a field by its ⠿ handle to reorder it. Use "50% L" and "50% R" to place two fields on the same row.', 'synantix-checkout-fields')) +
			'    </div>' +
			'    <div class="ccwc-guide-step">' +
			'      <strong>' + escHtml(__('3. Enable, hide or edit', 'synantix-checkout-fields')) + '</strong> ' +
			escHtml(__('Turn off the "Active" switch to hide a field you don\'t need, or click "Edit" to change its text and rules.', 'synantix-checkout-fields')) +
			'    </div>' +
			'    <div class="ccwc-guide-step">' +
			'      <strong>' + escHtml(__('4. Save and test', 'synantix-checkout-fields')) + '</strong> ' +
			escHtml(__('Click "Save changes" at the top, then follow the checklist in the Help tab to test your store.', 'synantix-checkout-fields')) +
			'    </div>' +
			'  </div>' +
			'</div>'
		);
	}

	function renderBlockWarning() {
		if (!DATA.usesBlockCheck) return '';
		return (
			'<div class="ccwc-alert ccwc-alert-warning">' +
			'  <div>' +
			'    <strong>' + escHtml(__('Notice: your checkout page uses the WooCommerce Checkout block.', 'synantix-checkout-fields')) + '</strong><br>' +
			escHtml(__('To display custom fields and conditional rules, use the classic checkout (the [woocommerce_checkout] shortcode) or your theme\'s classic checkout template.', 'synantix-checkout-fields')) +
			'  </div>' +
			'</div>'
		);
	}

	function showSectionsTab() {
		return hasProHook('renderSectionsTab') || !!DATA.isProInstalled;
	}

	function renderTabsBar() {
		const sections = getSections();
		let html = '<div class="ccwc-tabs-bar"><div class="ccwc-tabs">';

		sections.forEach(function (sec) {
			const count = getSectionFields(sec.id).filter(function (f) { return f.enabled !== false; }).length;
			const active = state.activeTab === sec.id ? 'is-active' : '';
			html +=
				'<button type="button" class="ccwc-tab ' + active + '" data-action="switch-tab" data-tab="' + escHtml(sec.id) + '">' +
				escHtml(sec.label) +
				' <span class="ccwc-tab-count">' + count + '</span>' +
				'</button>';
		});

		if (showSectionsTab()) {
			html +=
				'<button type="button" class="ccwc-tab ' + (state.activeTab === '_sections' ? 'is-active' : '') + '" data-action="switch-tab" data-tab="_sections">' +
				escHtml(__('Custom sections', 'synantix-checkout-fields')) +
				'</button>';
		}

		html +=
			'<button type="button" class="ccwc-tab ' + (state.activeTab === '_presets' ? 'is-active' : '') + '" data-action="switch-tab" data-tab="_presets">' +
			escHtml(__('Templates', 'synantix-checkout-fields')) +
			'</button>';

		html +=
			'<button type="button" class="ccwc-tab ' + (state.activeTab === '_help' ? 'is-active' : '') + '" data-action="switch-tab" data-tab="_help">' +
			escHtml(__('Help', 'synantix-checkout-fields')) +
			'</button>';

		html +=
			'<button type="button" class="ccwc-tab ' + (state.activeTab === '_tools' ? 'is-active' : '') + '" data-action="switch-tab" data-tab="_tools">' +
			escHtml(__('Import / Export', 'synantix-checkout-fields')) +
			'</button>';

		if (DATA.isProInstalled || !DATA.isPro) {
			html +=
				'<button type="button" class="ccwc-tab ' + (state.activeTab === '_license' ? 'is-active' : '') + '" data-action="switch-tab" data-tab="_license">' +
				escHtml(DATA.isProInstalled ? __('Pro license', 'synantix-checkout-fields') : __('Pro', 'synantix-checkout-fields')) +
				'</button>';
		}

		html += '</div></div>';
		return html;
	}

	function renderFieldListPanel(sectionId) {
		const fields = getSectionFields(sectionId);
		const q = state.search.trim().toLowerCase();
		const types = DATA.fieldTypes || {};

		const filtered = fields
			.map(function (f, idx) {
				return { field: f, index: idx };
			})
			.filter(function (entry) {
				const f = entry.field;
				if (state.filterMode === 'active' && !f.enabled) return false;
				if (state.filterMode === 'custom' && f.is_core) return false;
				if (q) {
					const hay = ((f.label || '') + ' ' + (f.key || '') + ' ' + (f.type || '')).toLowerCase();
					if (hay.indexOf(q) === -1) return false;
				}
				return true;
			});

		let rowsHtml = '';
		if (!filtered.length) {
			rowsHtml =
				'<div class="ccwc-empty-state">' +
				'<p>' + escHtml(__('No fields match your filter.', 'synantix-checkout-fields')) + '</p>' +
				'<button type="button" class="ccwc-btn ccwc-btn-primary" data-action="new-field">' + escHtml(__('+ Add a field', 'synantix-checkout-fields')) + '</button>' +
				'</div>';
		} else {
			filtered.forEach(function (entry) {
				const f = entry.field;
				const idx = entry.index;
				const typeInfo = types[f.type] || { label: f.type };
				const hasConditions = f.conditions && f.conditions.enabled && (f.conditions.rules || []).length > 0;
				const hasFee = f.fee && f.fee.enabled && parseFloat(f.fee.amount) !== 0;

				const isEssential = Array.isArray(DATA.essentialKeys) && DATA.essentialKeys.indexOf(f.key) !== -1;

				rowsHtml +=
					'<div class="ccwc-field-row ' + (!f.enabled ? 'is-disabled' : '') + '" draggable="true" data-index="' + idx + '">' +
					'  <div class="ccwc-field-left">' +
					'    <span class="ccwc-drag-handle" title="' + escHtml(__('Drag to reorder', 'synantix-checkout-fields')) + '">⠿</span>' +
					'    <div class="ccwc-field-info">' +
					'      <div class="ccwc-field-title-line">' +
					'        <span class="ccwc-field-label">' + escHtml(f.label || f.key) + '</span>' +
					'        <span class="ccwc-field-key">' + escHtml(f.key) + '</span>' +
					'        <span class="ccwc-badge ccwc-badge-type">' + escHtml(typeInfo.label || f.type) + '</span>' +
					(f.is_core ? '<span class="ccwc-badge ccwc-badge-core">' + escHtml(__('WooCommerce core', 'synantix-checkout-fields')) + '</span>' : '') +
					(isEssential ? '<span class="ccwc-badge ccwc-badge-essential" title="' + escHtml(__('Used by WooCommerce and courier/shipping plugins to create shipping labels', 'synantix-checkout-fields')) + '">' + escHtml(__('Needed for shipping', 'synantix-checkout-fields')) + '</span>' : '') +
					(hasConditions ? '<span class="ccwc-badge ccwc-badge-logic">' + escHtml(__('Conditional', 'synantix-checkout-fields')) + '</span>' : '') +
					(hasFee ? '<span class="ccwc-badge ccwc-badge-fee">+' + escHtml(DATA.currencySymbol + f.fee.amount) + '</span>' : '') +
					'      </div>' +
					'    </div>' +
					'  </div>' +
					'  <div class="ccwc-field-controls">' +
					'    <div class="ccwc-width-group" title="' + escHtml(__('Width on the checkout (50% left / 50% right / 100% full width)', 'synantix-checkout-fields')) + '">' +
					'      <button type="button" class="ccwc-width-btn ' + (f.width === 'half-first' ? 'is-active' : '') + '" data-action="set-width" data-index="' + idx + '" data-width="half-first">' + escHtml(__('50% L', 'synantix-checkout-fields')) + '</button>' +
					'      <button type="button" class="ccwc-width-btn ' + (f.width === 'half-last' ? 'is-active' : '') + '" data-action="set-width" data-index="' + idx + '" data-width="half-last">' + escHtml(__('50% R', 'synantix-checkout-fields')) + '</button>' +
					'      <button type="button" class="ccwc-width-btn ' + (f.width === 'full' ? 'is-active' : '') + '" data-action="set-width" data-index="' + idx + '" data-width="full">100%</button>' +
					'    </div>' +
					(f.type !== 'heading' && f.type !== 'html'
						? '<label class="ccwc-switch-wrap" title="' + escHtml(__('Required to place an order', 'synantix-checkout-fields')) + '">' +
						  '  <input type="checkbox" class="ccwc-switch-input" data-action="toggle-required" data-index="' + idx + '" ' + (f.required ? 'checked' : '') + '>' +
						  '  <span class="ccwc-switch"></span><span>' + escHtml(__('Required', 'synantix-checkout-fields')) + '</span>' +
						  '</label>'
						: '') +
					'    <label class="ccwc-switch-wrap" title="' + escHtml(__('Show or hide this field on the checkout', 'synantix-checkout-fields')) + '">' +
					'      <input type="checkbox" class="ccwc-switch-input" data-action="toggle-enabled" data-index="' + idx + '" ' + (f.enabled ? 'checked' : '') + '>' +
					'      <span class="ccwc-switch"></span><span>' + escHtml(__('Active', 'synantix-checkout-fields')) + '</span>' +
					'    </label>' +
					'    <div class="ccwc-row-actions">' +
					'      <button type="button" class="ccwc-btn ccwc-btn-ghost ccwc-btn-sm" data-action="edit-field" data-index="' + idx + '" title="' + escHtml(__('Edit field settings', 'synantix-checkout-fields')) + '">' + escHtml(__('Edit', 'synantix-checkout-fields')) + '</button>' +
					'      <button type="button" class="ccwc-btn ccwc-btn-ghost ccwc-btn-sm" data-action="duplicate-field" data-index="' + idx + '" title="' + escHtml(__('Duplicate field', 'synantix-checkout-fields')) + '">' + escHtml(__('Duplicate', 'synantix-checkout-fields')) + '</button>' +
					(!f.is_core
						? '<button type="button" class="ccwc-btn ccwc-btn-danger-ghost ccwc-btn-sm" data-action="delete-field" data-index="' + idx + '" title="' + escHtml(__('Delete field', 'synantix-checkout-fields')) + '">' + escHtml(__('Delete', 'synantix-checkout-fields')) + '</button>'
						: '') +
					'    </div>' +
					'  </div>' +
					'</div>';
			});
		}

		const isCoreSec = ['billing', 'shipping', 'order'].indexOf(sectionId) !== -1;

		return (
			'<div class="ccwc-panel">' +
			'  <div class="ccwc-toolbar">' +
			'    <div class="ccwc-search-box">' +
			'      <span class="ccwc-search-icon" aria-hidden="true">⌕</span>' +
			'      <input type="text" class="ccwc-search-input" id="ccwc-search-input" placeholder="' + escHtml(__('Search fields by label or key…', 'synantix-checkout-fields')) + '" aria-label="' + escHtml(__('Search fields', 'synantix-checkout-fields')) + '" value="' + escHtml(state.search) + '">' +
			'    </div>' +
			'    <div class="ccwc-toolbar-right">' +
			'      <select class="ccwc-select" id="ccwc-filter-mode" style="width:auto;" aria-label="' + escHtml(__('Filter fields', 'synantix-checkout-fields')) + '">' +
			'        <option value="all" ' + (state.filterMode === 'all' ? 'selected' : '') + '>' + escHtml(__('All fields', 'synantix-checkout-fields')) + '</option>' +
			'        <option value="active" ' + (state.filterMode === 'active' ? 'selected' : '') + '>' + escHtml(__('Active only', 'synantix-checkout-fields')) + '</option>' +
			'        <option value="custom" ' + (state.filterMode === 'custom' ? 'selected' : '') + '>' + escHtml(__('Custom only', 'synantix-checkout-fields')) + '</option>' +
			'      </select>' +
			(isCoreSec
				? '<button type="button" class="ccwc-btn" data-action="sync-wc" title="' + escHtml(__('Detect new fields added by WooCommerce or other plugins (such as courier plugins) without removing yours', 'synantix-checkout-fields')) + '">' + escHtml(__('Sync with WooCommerce', 'synantix-checkout-fields')) + '</button>' +
				  '<button type="button" class="ccwc-btn" data-action="reset-section" data-section="' + escHtml(sectionId) + '">' + escHtml(__('Restore defaults', 'synantix-checkout-fields')) + '</button>'
				: '') +
			'      <button type="button" class="ccwc-btn ccwc-btn-primary" data-action="new-field">' + escHtml(__('+ Add field', 'synantix-checkout-fields')) + '</button>' +
			'    </div>' +
			'  </div>' +
			'  <div class="ccwc-field-list" id="ccwc-field-list">' +
			rowsHtml +
			'  </div>' +
			'</div>'
		);
	}

	function renderPreviewPane(sectionId) {
		if (!state.showPreview) return '';
		const fields = getSectionFields(sectionId).filter(function (f) { return f.enabled !== false; });

		let gridHtml = '';
		if (!fields.length) {
			gridHtml = '<p style="color:#64748b;font-size:13px;">' + escHtml(__('There are no active fields in this section.', 'synantix-checkout-fields')) + '</p>';
		} else {
			gridHtml = '<div class="ccwc-preview-form-grid">';
			fields.forEach(function (f) {
				const realIndex = getSectionFields(sectionId).indexOf(f);
				const halfClass = f.width === 'half-first' || f.width === 'half-last' ? 'is-half' : '';

				if (f.type === 'hidden') return;

				if (f.type === 'heading') {
					gridHtml +=
						'<div class="ccwc-pv-field" data-action="edit-field" data-index="' + realIndex + '">' +
						'  <div class="ccwc-pv-heading">' + escHtml(f.label || __('Section heading', 'synantix-checkout-fields')) + '</div>' +
						'</div>';
					return;
				}
				if (f.type === 'html') {
					gridHtml +=
						'<div class="ccwc-pv-field" data-action="edit-field" data-index="' + realIndex + '">' +
						'  <div class="ccwc-pv-html">' + escHtml(f.label ? f.label + ': ' : '') + escHtml(f.html_content || f.description || __('Information block', 'synantix-checkout-fields')) + '</div>' +
						'</div>';
					return;
				}

				const reqHtml = f.required ? '<span class="ccwc-pv-req">*</span>' : '';
				let controlHtml = '';
				if (f.type === 'textarea') {
					controlHtml = '<div class="ccwc-pv-input is-textarea">' + escHtml(f.placeholder || '') + '</div>';
				} else if (f.type === 'select' || f.type === 'country' || f.type === 'state' || f.type === 'multiselect') {
					const firstOpt = (f.options && f.options[0] && f.options[0].label) || f.placeholder || __('Select…', 'synantix-checkout-fields');
					controlHtml = '<div class="ccwc-pv-input" style="justify-content:space-between;"><span>' + escHtml(firstOpt) + '</span><span>▾</span></div>';
				} else if (f.type === 'radio') {
					const opts = (f.options && f.options.length
						? f.options
						: [{ label: __('Option 1', 'synantix-checkout-fields') }, { label: __('Option 2', 'synantix-checkout-fields') }]
					).slice(0, 3);
					controlHtml = '<div style="display:flex;gap:12px;font-size:12px;padding:6px 0;">' +
						opts.map(function (o) { return '<span>◉ ' + escHtml(o.label) + '</span>'; }).join('') +
						'</div>';
				} else if (f.type === 'checkbox') {
					controlHtml = '<div style="font-size:12.5px;padding:6px 0;">☑ ' + escHtml(f.label || f.key) + reqHtml + '</div>';
				} else {
					controlHtml = '<div class="ccwc-pv-input">' + escHtml(f.placeholder || '') + '</div>';
				}

				gridHtml +=
					'<div class="ccwc-pv-field ' + halfClass + '" data-action="edit-field" data-index="' + realIndex + '" title="' + escHtml(__('Click to edit', 'synantix-checkout-fields')) + '">' +
					(f.type !== 'checkbox' ? '<span class="ccwc-pv-label">' + escHtml(f.label || f.key) + reqHtml + '</span>' : '') +
					controlHtml +
					'</div>';
			});
			gridHtml += '</div>';
		}

		return (
			'<div class="ccwc-panel ccwc-preview-pane">' +
			'  <div class="ccwc-toolbar">' +
			'    <strong>' + escHtml(__('Live preview', 'synantix-checkout-fields')) + '</strong>' +
			'    <span style="font-size:11.5px;color:#64748b;">' + escHtml(__('Click any field to edit it', 'synantix-checkout-fields')) + '</span>' +
			'  </div>' +
			'  <div class="ccwc-preview-body">' + gridHtml + '</div>' +
			'</div>'
		);
	}

	function renderProOnlyNotice(message) {
		return (
			'<div class="ccwc-helper-callout">' +
			escHtml(message) +
			'</div>'
		);
	}

	function renderCustomSectionsTab() {
		if (hasProHook('renderSectionsTab')) {
			return window.CCWC_PRO_HOOKS.renderSectionsTab(state, { escHtml: escHtml });
		}
		return (
			'<div class="ccwc-panel" style="padding:32px;">' +
			renderProOnlyNotice(__('Custom sections are provided by Synantix Checkout Fields Pro. Activate your Pro license to use them.', 'synantix-checkout-fields')) +
			'</div>'
		);
	}

	function renderPresetsTab() {
		let html = '<div class="ccwc-panel"><div class="ccwc-toolbar"><strong>' + escHtml(__('Templates and quick setups', 'synantix-checkout-fields')) + '</strong></div><div class="ccwc-cards-grid">';

		html +=
			'<div class="ccwc-preset-card">' +
			'  <div>' +
			'    <h3>' + escHtml(__('Minimal checkout', 'synantix-checkout-fields')) + '</h3>' +
			'    <p>' + escHtml(__('Hides secondary billing fields (company, address line 2 and postcode) so customers can check out faster.', 'synantix-checkout-fields')) + '</p>' +
			'  </div>' +
			'  <button type="button" class="ccwc-btn ccwc-btn-primary" data-action="apply-free-preset" data-preset="minimal_cl">' + escHtml(__('Apply template', 'synantix-checkout-fields')) + '</button>' +
			'</div>';

		if (hasProHook('renderPresets')) {
			html += window.CCWC_PRO_HOOKS.renderPresets(state, { escHtml: escHtml });
		}

		html += '</div></div>';
		return html;
	}

	function renderHelpTab() {
		return (
			'<div class="ccwc-panel">' +
			'  <div class="ccwc-toolbar">' +
			'    <strong>' + escHtml(__('Help and testing checklist', 'synantix-checkout-fields')) + '</strong>' +
			'    <div style="display:flex;gap:8px;">' +
			'      <a href="' + escHtml(DATA.checkoutUrl) + '" target="_blank" rel="noopener noreferrer" class="ccwc-btn ccwc-btn-sm">' + escHtml(__('Open checkout', 'synantix-checkout-fields')) + ' ↗</a>' +
			'      <a href="' + escHtml(DATA.ordersUrl) + '" target="_blank" rel="noopener noreferrer" class="ccwc-btn ccwc-btn-sm">' + escHtml(__('View orders', 'synantix-checkout-fields')) + ' ↗</a>' +
			'    </div>' +
			'  </div>' +
			'  <div class="ccwc-help-section">' +
			'    <div class="ccwc-help-card">' +
			'      <h3>' + escHtml(__('How to check that everything works', 'synantix-checkout-fields')) + '</h3>' +
			'      <ol>' +
			'        <li>' + escHtml(__('Save your changes using the button at the top right. The status indicator should read "Published".', 'synantix-checkout-fields')) + '</li>' +
			'        <li>' + escHtml(__('Add any product to the cart and go to your checkout page.', 'synantix-checkout-fields')) + '</li>' +
			'        <li>' + escHtml(__('Confirm that hidden fields no longer appear and that the field order and widths (50% / 100%) look right.', 'synantix-checkout-fields')) + '</li>' +
			'        <li>' + escHtml(__('Leave a required field empty and try to place the order to confirm that the error message appears.', 'synantix-checkout-fields')) + '</li>' +
			'        <li>' + escHtml(__('Place a test order and check under WooCommerce > Orders that the values were saved in the "Additional fields (Checkout Fields)" box.', 'synantix-checkout-fields')) + '</li>' +
			'      </ol>' +
			'    </div>' +
			'    <div class="ccwc-help-card">' +
			'      <h3>' + escHtml(__('Frequently asked questions', 'synantix-checkout-fields')) + '</h3>' +
			'      <ul>' +
			'        <li><strong>' + escHtml(__('Will turning off a core field (e.g. Postcode) break WooCommerce?', 'synantix-checkout-fields')) + '</strong><br>' +
			escHtml(__('No. The "Active" switch simply hides the field and stops requiring it at checkout. You can turn it back on at any time.', 'synantix-checkout-fields')) + '</li>' +
			'        <li><strong>' + escHtml(__('How do I place two fields side by side?', 'synantix-checkout-fields')) + '</strong><br>' +
			escHtml(__('Set the first field to "50% L" (left) and the field right after it to "50% R" (right).', 'synantix-checkout-fields')) + '</li>' +
			'        <li><strong>' + escHtml(__('What is the "Field key (meta key)"?', 'synantix-checkout-fields')) + '</strong><br>' +
			escHtml(__('It is the unique identifier stored with the order (no spaces, e.g. billing_vat_number). If you are not sure, keep the key that is generated automatically.', 'synantix-checkout-fields')) + '</li>' +
			'      </ul>' +
			'    </div>' +
			'  </div>' +
			'</div>'
		);
	}

	function renderToolsTab() {
		return (
			'<div class="ccwc-panel" style="padding:24px;">' +
			'  <h2 style="margin-top:0;">' + escHtml(__('Export / import settings', 'synantix-checkout-fields')) + '</h2>' +
			'  <p style="color:#64748b;font-size:13px;">' + escHtml(__('Back up your current fields to a JSON file, for example to move your fields from a staging site to your live store.', 'synantix-checkout-fields')) + '</p>' +
			'  <div style="display:flex;gap:12px;margin:18px 0 24px;flex-wrap:wrap;">' +
			'    <button type="button" class="ccwc-btn ccwc-btn-primary" data-action="export-json">' + escHtml(__('Download JSON backup', 'synantix-checkout-fields')) + '</button>' +
			'    <label class="ccwc-btn" style="cursor:pointer;">' + escHtml(__('Import JSON file', 'synantix-checkout-fields')) +
			'      <input type="file" id="ccwc-import-file" accept=".json,application/json" style="display:none;">' +
			'    </label>' +
			'    <button type="button" class="ccwc-btn ccwc-btn-danger-ghost" data-action="reset-section" data-section="all">' + escHtml(__('Restore all sections to WooCommerce defaults', 'synantix-checkout-fields')) + '</button>' +
			'  </div>' +
			'</div>'
		);
	}

	function renderLicenseTab() {
		if (hasProHook('renderLicenseTab')) {
			return window.CCWC_PRO_HOOKS.renderLicenseTab(DATA, { escHtml: escHtml });
		}
		return (
			'<div class="ccwc-panel" style="padding:32px;">' +
			'  <div class="ccwc-helper-callout" style="max-width:680px;margin:0 auto;">' +
			'    <p style="margin-top:0;"><strong>Synantix Checkout Fields Pro</strong></p>' +
			'    <p>' + escHtml(__('Synantix Checkout Fields Pro is a separate add-on that extends this plugin with conditional logic, per-field fees, additional field types and custom checkout sections. Everything in this plugin keeps working without it.', 'synantix-checkout-fields')) + '</p>' +
			'    <p style="margin-bottom:0;"><a href="' + escHtml(PRO_INFO_URL) + '" target="_blank" rel="noopener noreferrer">' + escHtml(__('Learn more about Synantix Checkout Fields Pro', 'synantix-checkout-fields')) + ' ↗</a></p>' +
			'  </div>' +
			'</div>'
		);
	}

	function getDrawerTabs() {
		const tabs = [
			{ id: 'general', label: __('General', 'synantix-checkout-fields') },
			{ id: 'layout', label: __('Layout and orders', 'synantix-checkout-fields') },
			{ id: 'validation', label: __('Validation', 'synantix-checkout-fields') },
		];
		if (hasProHook('renderConditionsTab') || DATA.isProInstalled) {
			tabs.push({ id: 'conditions', label: __('Conditions', 'synantix-checkout-fields') });
		}
		if (hasProHook('renderFeeTab') || DATA.isProInstalled) {
			tabs.push({ id: 'fee', label: __('Fee / price', 'synantix-checkout-fields') });
		}
		return tabs;
	}

	function renderDrawer() {
		if (!state.drawer) return '';
		const d = state.drawer;
		const f = d.field;
		const types = DATA.fieldTypes || {};
		const typeMeta = types[f.type] || {};
		const isProLocked = typeMeta.is_pro && !DATA.isPro;

		let tabsHtml = '<div class="ccwc-drawer-tabs">';
		getDrawerTabs().forEach(function (t) {
			tabsHtml +=
				'<button type="button" class="ccwc-drawer-tab ' + (d.activeTab === t.id ? 'is-active' : '') + '" data-action="drawer-tab" data-dtab="' + t.id + '">' +
				escHtml(t.label) +
				'</button>';
		});
		tabsHtml += '</div>';

		let bodyHtml = '';
		if (d.activeTab === 'general') {
			let typeOpts = '';
			if (f.type && !types[f.type]) {
				/* translators: %s: field type identifier registered by another plugin. */
				typeOpts += '<option value="' + escHtml(f.type) + '" selected>' + escHtml(sprintf(__('%s (external plugin)', 'synantix-checkout-fields'), f.type)) + '</option>';
			}
			Object.keys(types).forEach(function (tk) {
				const tm = types[tk];
				if (tm.system_only && tk !== f.type) return;
				const locked = tm.is_pro && !DATA.isPro;
				const optLabel = locked
					/* translators: %s: field type name. */
					? sprintf(__('%s (Pro)', 'synantix-checkout-fields'), tm.label)
					: tm.label;
				// Pro-only types cannot be picked in the free version; the current
				// value stays selectable so existing fields are not silently changed.
				const disabledAttr = locked && f.type !== tk ? ' disabled' : '';
				typeOpts += '<option value="' + escHtml(tk) + '" ' + (f.type === tk ? 'selected' : '') + disabledAttr + '>' + escHtml(optLabel) + '</option>';
			});

			const isSystemType = ['country', 'state', 'city'].indexOf(f.type) !== -1 || (f.type && !types[f.type]);

			bodyHtml +=
				'<div class="ccwc-helper-callout">' +
				'  <strong>' + escHtml(__('Tip:', 'synantix-checkout-fields')) + '</strong> ' +
				escHtml(__('The label is what customers see at checkout. When you are done, click "Apply to field" and then "Save changes".', 'synantix-checkout-fields')) +
				'</div>' +
				'<div class="ccwc-form-row-2">' +
				'  <div class="ccwc-form-group">' +
				'    <label class="ccwc-form-label" for="ccwc-d-label">' + escHtml(__('Label', 'synantix-checkout-fields')) + '</label>' +
				'    <input type="text" class="ccwc-input" id="ccwc-d-label" value="' + escHtml(f.label) + '" placeholder="' + escHtml(__('e.g. VAT number or Company name', 'synantix-checkout-fields')) + '">' +
				'  </div>' +
				'  <div class="ccwc-form-group">' +
				'    <label class="ccwc-form-label" for="ccwc-d-key">' + escHtml(__('Field key (meta key)', 'synantix-checkout-fields')) + '</label>' +
				'    <input type="text" class="ccwc-input" id="ccwc-d-key" value="' + escHtml(f.key) + '" ' + (f.is_core || d.mode === 'edit' ? 'readonly style="background:#f1f5f9;"' : '') + '>' +
				(f.is_core
					? '<p class="ccwc-form-hint">' + escHtml(__('Core WooCommerce field: you can hide or rename it, but not delete it.', 'synantix-checkout-fields')) + '</p>'
					: '<p class="ccwc-form-hint">' + escHtml(__('Unique identifier saved with the order (no spaces).', 'synantix-checkout-fields')) + '</p>') +
				'  </div>' +
				'</div>' +
				'<div class="ccwc-form-group">' +
				'  <label class="ccwc-form-label" for="ccwc-d-type">' + escHtml(__('Field type', 'synantix-checkout-fields')) + '</label>' +
				'  <select class="ccwc-select" id="ccwc-d-type" ' + (isSystemType ? 'disabled' : '') + '>' +
				typeOpts +
				'  </select>' +
				(isSystemType ? '<p class="ccwc-form-hint">' + escHtml(__('This field type is controlled by WooCommerce or by a shipping plugin (for example, a region or city selector).', 'synantix-checkout-fields')) + '</p>' : '') +
				'</div>';

			if (isProLocked) {
				bodyHtml += renderProOnlyNotice(__('This field type requires Synantix Checkout Fields Pro and will not be shown at checkout without it.', 'synantix-checkout-fields'));
			}

			if (f.type === 'html') {
				bodyHtml +=
					'<div class="ccwc-form-group">' +
					'  <label class="ccwc-form-label" for="ccwc-d-html">' + escHtml(__('HTML content / information text', 'synantix-checkout-fields')) + '</label>' +
					'  <textarea class="ccwc-textarea" id="ccwc-d-html" rows="4">' + escHtml(f.html_content || '') + '</textarea>' +
					'</div>';
			} else if (f.type !== 'heading') {
				bodyHtml +=
					'<div class="ccwc-form-row-2">' +
					'  <div class="ccwc-form-group">' +
					'    <label class="ccwc-form-label" for="ccwc-d-placeholder">' + escHtml(__('Placeholder (example text)', 'synantix-checkout-fields')) + '</label>' +
					'    <input type="text" class="ccwc-input" id="ccwc-d-placeholder" value="' + escHtml(f.placeholder || '') + '" placeholder="' + escHtml(__('e.g. GB123456789', 'synantix-checkout-fields')) + '">' +
					'  </div>' +
					'  <div class="ccwc-form-group">' +
					'    <label class="ccwc-form-label" for="ccwc-d-default">' + escHtml(__('Default value', 'synantix-checkout-fields')) + '</label>' +
					'    <input type="text" class="ccwc-input" id="ccwc-d-default" value="' + escHtml(f.default || '') + '">' +
					'  </div>' +
					'</div>';
			}

			bodyHtml +=
				'<div class="ccwc-form-group">' +
				'  <label class="ccwc-form-label" for="ccwc-d-description">' + escHtml(__('Help text (shown below the field)', 'synantix-checkout-fields')) + '</label>' +
				'  <input type="text" class="ccwc-input" id="ccwc-d-description" value="' + escHtml(f.description || '') + '" placeholder="' + escHtml(__('e.g. Enter your VAT number without spaces', 'synantix-checkout-fields')) + '">' +
				'</div>';

			if (typeMeta.has_options) {
				const opts = f.options || [];
				bodyHtml += '<div class="ccwc-form-group"><label class="ccwc-form-label">' + escHtml(__('Choices', 'synantix-checkout-fields')) + '</label><div class="ccwc-options-editor">';
				opts.forEach(function (o, oi) {
					bodyHtml +=
						'<div class="ccwc-option-item">' +
						'  <input type="text" class="ccwc-input ccwc-opt-val" data-oi="' + oi + '" placeholder="' + escHtml(__('Internal value (e.g. invoice)', 'synantix-checkout-fields')) + '" aria-label="' + escHtml(__('Internal value', 'synantix-checkout-fields')) + '" value="' + escHtml(o.value) + '">' +
						'  <input type="text" class="ccwc-input ccwc-opt-lbl" data-oi="' + oi + '" placeholder="' + escHtml(__('Text shown to customers', 'synantix-checkout-fields')) + '" aria-label="' + escHtml(__('Choice label', 'synantix-checkout-fields')) + '" value="' + escHtml(o.label) + '">' +
						'  <button type="button" class="ccwc-btn ccwc-btn-danger-ghost ccwc-btn-sm" data-action="remove-option" data-oi="' + oi + '" title="' + escHtml(__('Remove choice', 'synantix-checkout-fields')) + '" aria-label="' + escHtml(__('Remove choice', 'synantix-checkout-fields')) + '">✕</button>' +
						'</div>';
				});
				bodyHtml += '<button type="button" class="ccwc-btn ccwc-btn-sm" data-action="add-option">' + escHtml(__('+ Add choice', 'synantix-checkout-fields')) + '</button></div></div>';
			}
		} else if (d.activeTab === 'layout') {
			bodyHtml +=
				'<div class="ccwc-helper-callout">' +
				'  <strong>' + escHtml(__('Column layout:', 'synantix-checkout-fields')) + '</strong> ' +
				escHtml(__('To place two fields side by side, set the first one to "50% left column" and the next one to "50% right column".', 'synantix-checkout-fields')) +
				'</div>' +
				'<div class="ccwc-form-group">' +
				'  <label class="ccwc-form-label" for="ccwc-d-width">' + escHtml(__('Width on the form', 'synantix-checkout-fields')) + '</label>' +
				'  <select class="ccwc-select" id="ccwc-d-width">' +
				'    <option value="half-first" ' + (f.width === 'half-first' ? 'selected' : '') + '>' + escHtml(__('50% left column (form-row-first)', 'synantix-checkout-fields')) + '</option>' +
				'    <option value="half-last" ' + (f.width === 'half-last' ? 'selected' : '') + '>' + escHtml(__('50% right column (form-row-last)', 'synantix-checkout-fields')) + '</option>' +
				'    <option value="full" ' + (f.width === 'full' ? 'selected' : '') + '>' + escHtml(__('100% full width (form-row-wide)', 'synantix-checkout-fields')) + '</option>' +
				'  </select>' +
				'</div>' +
				'<div class="ccwc-form-group">' +
				'  <label class="ccwc-form-label" for="ccwc-d-class">' + escHtml(__('Additional CSS classes (optional)', 'synantix-checkout-fields')) + '</label>' +
				'  <input type="text" class="ccwc-input" id="ccwc-d-class" value="' + escHtml((f.class || []).join(' ')) + '" placeholder="' + escHtml(__('e.g. my-custom-class', 'synantix-checkout-fields')) + '">' +
				'</div>' +
				'<div class="ccwc-form-group">' +
				'  <label class="ccwc-form-label">' + escHtml(__('Where to show this value after purchase', 'synantix-checkout-fields')) + '</label>' +
				'  <div style="display:flex;flex-direction:column;gap:8px;margin-top:6px;">' +
				'    <label><input type="checkbox" id="ccwc-d-show-order" ' + (f.show_in_order !== false ? 'checked' : '') + '> ' + escHtml(__('Show in the order details (WooCommerce admin)', 'synantix-checkout-fields')) + '</label>' +
				'    <label><input type="checkbox" id="ccwc-d-show-email" ' + (f.show_in_email !== false ? 'checked' : '') + '> ' + escHtml(__('Include in order emails', 'synantix-checkout-fields')) + '</label>' +
				'    <label><input type="checkbox" id="ccwc-d-show-thankyou" ' + (f.show_in_thankyou !== false ? 'checked' : '') + '> ' + escHtml(__('Show on the thank-you page and in My Account', 'synantix-checkout-fields')) + '</label>' +
				'  </div>' +
				'</div>';
		} else if (d.activeTab === 'validation') {
			bodyHtml +=
				'<div class="ccwc-helper-callout">' +
				'  <strong>' + escHtml(__('Validation rules:', 'synantix-checkout-fields')) + '</strong> ' +
				escHtml(__('If a required field is hidden by a conditional rule, it will not block the customer from placing the order.', 'synantix-checkout-fields')) +
				'</div>' +
				'<div class="ccwc-form-group">' +
				'  <label><input type="checkbox" id="ccwc-d-required" ' + (f.required ? 'checked' : '') + '> <strong>' + escHtml(__('Required field', 'synantix-checkout-fields')) + '</strong> ' + escHtml(__('(customers must fill it in to place the order)', 'synantix-checkout-fields')) + '</label>' +
				'</div>' +
				'<div class="ccwc-form-group">' +
				'  <label><input type="checkbox" id="ccwc-d-enabled" ' + (f.enabled !== false ? 'checked' : '') + '> <strong>' + escHtml(__('Active field', 'synantix-checkout-fields')) + '</strong> ' + escHtml(__('(visible at checkout)', 'synantix-checkout-fields')) + '</label>' +
				'</div>';

			if (f.type === 'number') {
				const ca = f.custom_attrs || {};
				bodyHtml +=
					'<div class="ccwc-form-row-2">' +
					'  <div class="ccwc-form-group"><label class="ccwc-form-label" for="ccwc-d-min">' + escHtml(__('Minimum value', 'synantix-checkout-fields')) + '</label><input type="number" class="ccwc-input" id="ccwc-d-min" value="' + escHtml(ca.min || '') + '"></div>' +
					'  <div class="ccwc-form-group"><label class="ccwc-form-label" for="ccwc-d-max">' + escHtml(__('Maximum value', 'synantix-checkout-fields')) + '</label><input type="number" class="ccwc-input" id="ccwc-d-max" value="' + escHtml(ca.max || '') + '"></div>' +
					'</div>';
			}

			if (window.CCWC_PRO_HOOKS && window.CCWC_PRO_HOOKS.renderValidationExtra) {
				bodyHtml += window.CCWC_PRO_HOOKS.renderValidationExtra(f, { escHtml: escHtml });
			}
		} else if (d.activeTab === 'conditions') {
			if (window.CCWC_PRO_HOOKS && window.CCWC_PRO_HOOKS.renderConditionsTab) {
				bodyHtml += window.CCWC_PRO_HOOKS.renderConditionsTab(f, getAllFieldOptionsForConditions(), { escHtml: escHtml });
			} else {
				bodyHtml += renderProOnlyNotice(__('Conditional logic is provided by Synantix Checkout Fields Pro.', 'synantix-checkout-fields'));
			}
		} else if (d.activeTab === 'fee') {
			if (window.CCWC_PRO_HOOKS && window.CCWC_PRO_HOOKS.renderFeeTab) {
				bodyHtml += window.CCWC_PRO_HOOKS.renderFeeTab(f, DATA, { escHtml: escHtml });
			} else {
				bodyHtml += renderProOnlyNotice(__('Field fees are provided by Synantix Checkout Fields Pro.', 'synantix-checkout-fields'));
			}
		}

		const drawerTitle = d.mode === 'new'
			? __('New field', 'synantix-checkout-fields')
			/* translators: %s: field label or key. */
			: sprintf(__('Edit: %s', 'synantix-checkout-fields'), f.label || f.key);

		return (
			'<div class="ccwc-drawer-backdrop" id="ccwc-drawer-backdrop">' +
			'  <div class="ccwc-drawer" role="dialog" aria-modal="true" aria-label="' + escHtml(drawerTitle) + '">' +
			'    <div class="ccwc-drawer-header">' +
			'      <h3 class="ccwc-drawer-title">' + escHtml(drawerTitle) + '</h3>' +
			'      <button type="button" class="ccwc-btn ccwc-btn-ghost" data-action="close-drawer" title="' + escHtml(__('Close (Esc)', 'synantix-checkout-fields')) + '" aria-label="' + escHtml(__('Close', 'synantix-checkout-fields')) + '">✕</button>' +
			'    </div>' +
			tabsHtml +
			'    <div class="ccwc-drawer-body">' + bodyHtml + '</div>' +
			'    <div class="ccwc-drawer-footer">' +
			'      <button type="button" class="ccwc-btn" data-action="close-drawer">' + escHtml(__('Cancel', 'synantix-checkout-fields')) + '</button>' +
			'      <button type="button" class="ccwc-btn ccwc-btn-primary" data-action="apply-drawer">' + escHtml(__('Apply to field', 'synantix-checkout-fields')) + '</button>' +
			'    </div>' +
			'  </div>' +
			'</div>'
		);
	}

	function syncDrawerInputsToDraft() {
		if (!state.drawer) return;
		const f = state.drawer.field;
		const tab = state.drawer.activeTab;

		if (tab === 'general') {
			const lbl = document.getElementById('ccwc-d-label');
			const key = document.getElementById('ccwc-d-key');
			const type = document.getElementById('ccwc-d-type');
			const ph = document.getElementById('ccwc-d-placeholder');
			const def = document.getElementById('ccwc-d-default');
			const desc = document.getElementById('ccwc-d-description');
			const htmlEl = document.getElementById('ccwc-d-html');

			if (lbl) f.label = lbl.value;
			if (key && state.drawer.mode === 'new') f.key = key.value.replace(/[^a-z0-9_]/gi, '_').toLowerCase();
			if (type) f.type = type.value;
			if (ph) f.placeholder = ph.value;
			if (def) f.default = def.value;
			if (desc) f.description = desc.value;
			if (htmlEl) f.html_content = htmlEl.value;

			const valEls = document.querySelectorAll('.ccwc-opt-val');
			const lblEls = document.querySelectorAll('.ccwc-opt-lbl');
			if (valEls.length) {
				const newOpts = [];
				valEls.forEach(function (el, i) {
					newOpts.push({
						value: el.value,
						label: lblEls[i] ? lblEls[i].value : el.value,
					});
				});
				f.options = newOpts;
			}
		} else if (tab === 'layout') {
			const w = document.getElementById('ccwc-d-width');
			const cls = document.getElementById('ccwc-d-class');
			const so = document.getElementById('ccwc-d-show-order');
			const se = document.getElementById('ccwc-d-show-email');
			const st = document.getElementById('ccwc-d-show-thankyou');
			if (w) f.width = w.value;
			if (cls) f.class = cls.value.split(/\s+/).filter(Boolean);
			if (so) f.show_in_order = so.checked;
			if (se) f.show_in_email = se.checked;
			if (st) f.show_in_thankyou = st.checked;
		} else if (tab === 'validation') {
			const req = document.getElementById('ccwc-d-required');
			const en = document.getElementById('ccwc-d-enabled');
			const min = document.getElementById('ccwc-d-min');
			const max = document.getElementById('ccwc-d-max');
			if (req) f.required = req.checked;
			if (en) f.enabled = en.checked;
			if (!f.custom_attrs) f.custom_attrs = {};
			if (min) f.custom_attrs.min = min.value;
			if (max) f.custom_attrs.max = max.value;
			if (window.CCWC_PRO_HOOKS && window.CCWC_PRO_HOOKS.syncValidationExtra) {
				window.CCWC_PRO_HOOKS.syncValidationExtra(f);
			}
		} else if (tab === 'conditions' && window.CCWC_PRO_HOOKS && window.CCWC_PRO_HOOKS.syncConditionsTab) {
			window.CCWC_PRO_HOOKS.syncConditionsTab(f);
		} else if (tab === 'fee' && window.CCWC_PRO_HOOKS && window.CCWC_PRO_HOOKS.syncFeeTab) {
			window.CCWC_PRO_HOOKS.syncFeeTab(f);
		}
	}

	function render() {
		if (state.activeTab === '_sections' && !showSectionsTab()) {
			state.activeTab = 'billing';
		}

		let mainContent = '';
		if (state.activeTab === '_sections') {
			mainContent = renderCustomSectionsTab();
		} else if (state.activeTab === '_presets') {
			mainContent = renderPresetsTab();
		} else if (state.activeTab === '_help') {
			mainContent = renderHelpTab();
		} else if (state.activeTab === '_tools') {
			mainContent = renderToolsTab();
		} else if (state.activeTab === '_license') {
			mainContent = renderLicenseTab();
		} else {
			mainContent =
				'<div class="ccwc-workspace ' + (state.showPreview ? 'with-preview' : '') + '">' +
				renderFieldListPanel(state.activeTab) +
				renderPreviewPane(state.activeTab) +
				'</div>';
		}

		root.innerHTML =
			renderHeader() +
			renderBeginnerGuide() +
			renderBlockWarning() +
			renderTabsBar() +
			mainContent +
			renderDrawer();

		bindEvents();
	}

	function bindEvents() {
		const searchInput = document.getElementById('ccwc-search-input');
		if (searchInput) {
			searchInput.addEventListener('input', function (e) {
				const pos = e.target.selectionStart;
				state.search = e.target.value;
				render();
				const next = document.getElementById('ccwc-search-input');
				if (next) {
					next.focus();
					next.setSelectionRange(pos, pos);
				}
			});
		}

		const filterSelect = document.getElementById('ccwc-filter-mode');
		if (filterSelect) {
			filterSelect.addEventListener('change', function (e) {
				state.filterMode = e.target.value;
				render();
			});
		}

		const importInput = document.getElementById('ccwc-import-file');
		if (importInput) {
			importInput.addEventListener('change', function (e) {
				const file = e.target.files[0];
				if (!file) return;
				const reader = new FileReader();
				reader.onload = function (ev) {
					postAjax('ccwc_import_settings', { payload: ev.target.result }).then(function (res) {
						if (res && res.success) {
							state.settings = res.data.settings;
							state.isDirty = false;
							showToast(res.data.message, 'success');
							render();
						} else {
							showToast((res && res.data && res.data.message) || genericError(), 'error');
						}
					}).catch(function () {
						showToast(genericError(), 'error');
					});
				};
				reader.readAsText(file);
			});
		}

		const dLabel = document.getElementById('ccwc-d-label');
		const dKey = document.getElementById('ccwc-d-key');
		if (dLabel && dKey && state.drawer && state.drawer.mode === 'new') {
			dLabel.addEventListener('input', function () {
				if (!state.drawer.keyEditedManually) {
					dKey.value = slugifyKey(dLabel.value);
				}
			});
			dKey.addEventListener('input', function () {
				state.drawer.keyEditedManually = true;
			});
		}

		const dType = document.getElementById('ccwc-d-type');
		if (dType && state.drawer) {
			dType.addEventListener('change', function () {
				syncDrawerInputsToDraft();
				state.drawer.field.type = dType.value;
				if ((dType.value === 'select' || dType.value === 'radio' || dType.value === 'multiselect') && (!state.drawer.field.options || !state.drawer.field.options.length)) {
					state.drawer.field.options = [
						{ value: 'option_1', label: __('Option 1', 'synantix-checkout-fields') },
						{ value: 'option_2', label: __('Option 2', 'synantix-checkout-fields') },
					];
				}
				render();
			});
		}

		const backdrop = document.getElementById('ccwc-drawer-backdrop');
		if (backdrop) {
			backdrop.addEventListener('click', function (e) {
				if (e.target === backdrop) {
					state.drawer = null;
					render();
				}
			});
		}

		const rows = root.querySelectorAll('.ccwc-field-row');
		rows.forEach(function (row) {
			row.addEventListener('dragstart', function (e) {
				state.dragIndex = parseInt(row.getAttribute('data-index'), 10);
				row.classList.add('is-dragging');
				e.dataTransfer.effectAllowed = 'move';
			});
			row.addEventListener('dragend', function () {
				row.classList.remove('is-dragging');
				root.querySelectorAll('.ccwc-field-row').forEach(function (r) { r.classList.remove('is-drag-over'); });
			});
			row.addEventListener('dragover', function (e) {
				e.preventDefault();
				row.classList.add('is-drag-over');
			});
			row.addEventListener('dragleave', function () {
				row.classList.remove('is-drag-over');
			});
			row.addEventListener('drop', function (e) {
				e.preventDefault();
				const toIdx = parseInt(row.getAttribute('data-index'), 10);
				const fromIdx = state.dragIndex;
				if (fromIdx === null || fromIdx === toIdx) return;
				const list = getSectionFields(state.activeTab);
				const moved = list.splice(fromIdx, 1)[0];
				list.splice(toIdx, 0, moved);
				state.dragIndex = null;
				markDirty();
			});
		});

		if (window.CCWC_PRO_HOOKS && window.CCWC_PRO_HOOKS.bindDynamicEvents) {
			window.CCWC_PRO_HOOKS.bindDynamicEvents(root, state, {
				render: render,
				markDirty: markDirty,
				showToast: showToast,
				postAjax: postAjax,
				saveSettings: saveSettings,
				DATA: DATA,
			});
		}
	}

	document.addEventListener('keydown', function (e) {
		if (e.key === 'Escape' && state.drawer) {
			state.drawer = null;
			render();
		}
	});

	root.addEventListener('click', function (e) {
		const target = e.target.closest('[data-action]');
		if (!target) return;
		const action = target.getAttribute('data-action');

		switch (action) {
			case 'toggle-guide':
				state.showGuide = !state.showGuide;
				if (!state.settings.preferences) state.settings.preferences = {};
				state.settings.preferences.hide_guide = !state.showGuide;
				render();
				break;
			case 'toggle-preview':
				state.showPreview = !state.showPreview;
				render();
				break;
			case 'save-all':
				saveSettings();
				break;
			case 'switch-tab':
				state.activeTab = target.getAttribute('data-tab');
				render();
				break;
			case 'set-width': {
				const idx = parseInt(target.getAttribute('data-index'), 10);
				const w = target.getAttribute('data-width');
				getSectionFields(state.activeTab)[idx].width = w;
				markDirty();
				break;
			}
			case 'edit-field': {
				const idx = parseInt(target.getAttribute('data-index'), 10);
				const field = getSectionFields(state.activeTab)[idx];
				state.drawer = {
					mode: 'edit',
					section: state.activeTab,
					index: idx,
					field: deepClone(field),
					activeTab: 'general',
				};
				render();
				break;
			}
			case 'new-field': {
				state.drawer = {
					mode: 'new',
					section: state.activeTab,
					index: -1,
					keyEditedManually: false,
					field: {
						key: 'ccwc_field_' + Date.now().toString().slice(-4),
						section: state.activeTab,
						type: 'text',
						label: __('New field', 'synantix-checkout-fields'),
						placeholder: '',
						default: '',
						description: '',
						required: false,
						enabled: true,
						width: 'full',
						class: [],
						options: [],
						is_core: false,
						show_in_email: true,
						show_in_order: true,
						show_in_thankyou: true,
						conditions: { enabled: false, match: 'all', rules: [] },
						fee: { enabled: false, type: 'fixed', amount: 0, label: '', taxable: false },
					},
					activeTab: 'general',
				};
				render();
				break;
			}
			case 'duplicate-field': {
				const idx = parseInt(target.getAttribute('data-index'), 10);
				const list = getSectionFields(state.activeTab);
				const copy = deepClone(list[idx]);
				copy.is_core = false;
				copy.key = copy.key + '_copy_' + Date.now().toString().slice(-3);
				/* translators: %s: label of the field being duplicated. */
				copy.label = sprintf(__('%s (copy)', 'synantix-checkout-fields'), copy.label || copy.key);
				list.splice(idx + 1, 0, copy);
				markDirty();
				break;
			}
			case 'delete-field': {
				const idx = parseInt(target.getAttribute('data-index'), 10);
				const list = getSectionFields(state.activeTab);
				if (list[idx] && list[idx].is_core) return;
				if (!window.confirm(__('Delete this custom field?', 'synantix-checkout-fields'))) return;
				list.splice(idx, 1);
				markDirty();
				break;
			}
			case 'drawer-tab':
				syncDrawerInputsToDraft();
				state.drawer.activeTab = target.getAttribute('data-dtab');
				render();
				break;
			case 'close-drawer':
				state.drawer = null;
				render();
				break;
			case 'apply-drawer': {
				syncDrawerInputsToDraft();
				const d = state.drawer;
				if (!d.field.key) {
					showToast(__('The field key cannot be empty.', 'synantix-checkout-fields'), 'error');
					return;
				}
				const list = getSectionFields(d.section);
				if (d.mode === 'new') {
					if (list.some(function (x) { return x.key === d.field.key; })) {
						d.field.key = d.field.key + '_' + Date.now().toString().slice(-3);
					}
					list.push(d.field);
				} else {
					list[d.index] = d.field;
				}
				state.drawer = null;
				markDirty();
				break;
			}
			case 'add-option':
				syncDrawerInputsToDraft();
				if (!state.drawer.field.options) state.drawer.field.options = [];
				state.drawer.field.options.push({ value: 'new_option', label: __('New choice', 'synantix-checkout-fields') });
				render();
				break;
			case 'remove-option': {
				syncDrawerInputsToDraft();
				const oi = parseInt(target.getAttribute('data-oi'), 10);
				state.drawer.field.options.splice(oi, 1);
				render();
				break;
			}
			case 'sync-wc':
				syncWcFields();
				break;
			case 'reset-section':
				resetSection(target.getAttribute('data-section'));
				break;
			case 'export-json': {
				const blob = new Blob([JSON.stringify(state.settings, null, 2)], { type: 'application/json' });
				const a = document.createElement('a');
				a.href = URL.createObjectURL(blob);
				a.download = 'checkout-control-backup.json';
				a.click();
				setTimeout(function () {
					URL.revokeObjectURL(a.href);
				}, 1000);
				break;
			}
			case 'apply-free-preset': {
				const billing = getSectionFields('billing');
				let hidden = 0;
				billing.forEach(function (f) {
					if (['billing_company', 'billing_address_2', 'billing_postcode'].indexOf(f.key) !== -1) {
						if (f.enabled !== false) hidden++;
						f.enabled = false;
					}
				});
				state.activeTab = 'billing';
				markDirty();
				showToast(
					sprintf(
						/* translators: %d: number of fields hidden by the template. */
						_n(
							'Minimal template applied: %d field hidden. Remember to save your changes.',
							'Minimal template applied: %d fields hidden. Remember to save your changes.',
							hidden,
							'synantix-checkout-fields'
						),
						hidden
					),
					'success'
				);
				break;
			}
		}
	});

	root.addEventListener('change', function (e) {
		const target = e.target;
		const action = target.getAttribute('data-action');
		if (!action) return;
		const idx = parseInt(target.getAttribute('data-index'), 10);

		if (action === 'toggle-enabled') {
			const fld = getSectionFields(state.activeTab)[idx];
			fld.enabled = target.checked;
			if (!target.checked && Array.isArray(DATA.essentialKeys) && DATA.essentialKeys.indexOf(fld.key) !== -1) {
				showToast(
					/* translators: %s: field label. */
					sprintf(__('Heads up: "%s" is usually required by WooCommerce and courier plugins to create shipping labels.', 'synantix-checkout-fields'), fld.label || fld.key),
					'error'
				);
			}
			markDirty();
		} else if (action === 'toggle-required') {
			getSectionFields(state.activeTab)[idx].required = target.checked;
			markDirty();
		}
	});

	// The Pro add-on registers window.CCWC_PRO_HOOKS in a script that loads after
	// this one, so the first render waits for the DOM to be ready.
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', render);
	} else {
		render();
	}
})();
