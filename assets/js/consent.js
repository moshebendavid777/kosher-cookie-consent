(function () {
	'use strict';

	var config = window.kosherConsentConfig || {};
	var doc = document;
	var state = {
		consent: null,
		lastActiveElement: null
	};

	function getConfigCategories() {
		return config.categories || {};
	}

	function normalizeConsent(consent) {
		var categories = getConfigCategories();
		var normalized = {};
		var key;

		consent = consent && typeof consent === 'object' ? consent : {};

		for (key in categories) {
			if (!Object.prototype.hasOwnProperty.call(categories, key)) {
				continue;
			}

			if (categories[key].required) {
				normalized[key] = true;
				continue;
			}

			if (!categories[key].enabled) {
				normalized[key] = false;
				continue;
			}

			normalized[key] = Boolean(consent[key]);
		}

		return normalized;
	}

	function buildConsentForOptionalCategories(granted) {
		var categories = getConfigCategories();
		var consent = {};
		var key;

		for (key in categories) {
			if (!Object.prototype.hasOwnProperty.call(categories, key)) {
				continue;
			}

			if (categories[key].required) {
				consent[key] = true;
			} else if (categories[key].enabled) {
				consent[key] = Boolean(granted);
			}
		}

		return normalizeConsent(consent);
	}

	function readCookie(name) {
		var prefix = name + '=';
		var parts = doc.cookie ? doc.cookie.split('; ') : [];
		var i;

		for (i = 0; i < parts.length; i += 1) {
			if (parts[i].indexOf(prefix) === 0) {
				return decodeURIComponent(parts[i].slice(prefix.length));
			}
		}

		return '';
	}

	function writeCookie(name, value, days) {
		var maxAge = Number(days || 365) * 24 * 60 * 60;
		doc.cookie = name + '=' + encodeURIComponent(value) + '; path=/; max-age=' + maxAge + '; SameSite=Lax';
	}

	function getStorageKey() {
		return (config.cookieName || 'kosher_consent') + '_preferences';
	}

	function readStoredConsent() {
		try {
			if (!window.localStorage) {
				return '';
			}

			return window.localStorage.getItem(getStorageKey()) || '';
		} catch (error) {
			return '';
		}
	}

	function writeStoredConsent(value) {
		try {
			if (!window.localStorage) {
				return;
			}

			window.localStorage.setItem(getStorageKey(), value);
		} catch (error) {
			return;
		}
	}

	function getBannerElement() {
		return doc.getElementById('kosher-cookie-banner');
	}

	function getModalElement() {
		return doc.getElementById('kosher-cookie-modal');
	}

	function getFocusableElements(container) {
		if (!container) {
			return [];
		}

		return Array.prototype.slice.call(
			container.querySelectorAll(
				'a[href], area[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
			)
		).filter(function (element) {
			return element.offsetParent !== null || element === doc.activeElement;
		});
	}

	function syncModalToggles(consent) {
		var modal = getModalElement();
		var inputs;

		if (!modal) {
			return;
		}

		inputs = modal.querySelectorAll('[data-kosher-toggle]');

		Array.prototype.forEach.call(inputs, function (input) {
			var category = input.getAttribute('data-kosher-toggle');
			input.checked = Boolean(consent[category]);
		});
	}

	function showBanner() {
		var banner = getBannerElement();

		if (banner) {
			banner.classList.add('is-active');
			banner.setAttribute('aria-hidden', 'false');
		}
	}

	function hideBanner() {
		var banner = getBannerElement();

		if (banner) {
			banner.classList.remove('is-active');
			banner.setAttribute('aria-hidden', 'true');
		}
	}

	function openModal() {
		var modal = getModalElement();
		var focusable;

		if (!modal) {
			return;
		}

		state.lastActiveElement = doc.activeElement;
		modal.classList.add('is-active');
		modal.setAttribute('aria-hidden', 'false');
		doc.documentElement.classList.add('kosher-modal-open');

		focusable = getFocusableElements(modal);

		if (focusable.length) {
			focusable[0].focus();
		}
	}

	function closeModal() {
		var modal = getModalElement();

		if (!modal) {
			return;
		}

		modal.classList.remove('is-active');
		modal.setAttribute('aria-hidden', 'true');
		doc.documentElement.classList.remove('kosher-modal-open');

		if (state.lastActiveElement && typeof state.lastActiveElement.focus === 'function') {
			state.lastActiveElement.focus();
		}
	}

	function updateGoogleConsentMode(consent) {
		if (typeof window.gtag !== 'function') {
			return;
		}

		window.gtag('consent', 'update', {
			ad_storage: consent.marketing ? 'granted' : 'denied',
			ad_user_data: consent.marketing ? 'granted' : 'denied',
			ad_personalization: consent.marketing ? 'granted' : 'denied',
			analytics_storage: consent.analytics ? 'granted' : 'denied',
			functionality_storage: 'granted',
			security_storage: 'granted'
		});
	}

	function copyScriptAttributes(source, target) {
		Array.prototype.forEach.call(source.attributes, function (attribute) {
			var name = attribute.name;

			if (
				name === 'type' ||
				name === 'data-category' ||
				name === 'data-kosher-category' ||
				name === 'data-kosher-loaded' ||
				name === 'data-kosher-original-type'
			) {
				return;
			}

			target.setAttribute(name, attribute.value);
		});
	}

	function shouldLoadScript(consent, categories) {
		if (!categories.length) {
			return false;
		}

		return categories.some(function (category) {
			if (category === 'necessary') {
				return true;
			}

			return Boolean(consent[category]);
		});
	}

	function activateScript(script) {
		var replacement = doc.createElement('script');
		var originalType = script.getAttribute('data-kosher-original-type');

		copyScriptAttributes(script, replacement);

		if (originalType) {
			replacement.type = originalType;
		}

		if (script.src && !script.hasAttribute('async') && originalType !== 'module') {
			replacement.async = false;
		}

		if (script.textContent) {
			replacement.text = script.textContent;
		}

		script.setAttribute('data-kosher-loaded', '1');
		script.parentNode.replaceChild(replacement, script);
	}

	function kosher_loadScriptsByCategory(consentOrCategories) {
		var consent = Array.isArray(consentOrCategories) ? state.consent : normalizeConsent(consentOrCategories);
		var scripts = doc.querySelectorAll('script[type="text/plain"][data-category]:not([data-kosher-loaded="1"])');

		doc.dispatchEvent(new CustomEvent('kosher:beforeScriptsLoad', { detail: { consent: consent } }));

		Array.prototype.forEach.call(scripts, function (script) {
			var categories = (script.getAttribute('data-category') || '')
				.split(/[\s,]+/)
				.map(function (value) {
					return value.trim();
				})
				.filter(Boolean);

			if (shouldLoadScript(consent, categories)) {
				activateScript(script);
			}
		});
	}

	function postConsentLog(consent) {
		if (!config.ajaxUrl || !config.nonce || typeof window.fetch !== 'function') {
			return;
		}

		window.fetch(config.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
			},
			body: new URLSearchParams({
				action: 'kosher_save_consent',
				nonce: config.nonce,
				consent: JSON.stringify(consent)
			}).toString()
		}).catch(function () {
			return null;
		});
	}

	function kosher_setConsent(consent, options) {
		var normalized = normalizeConsent(consent);
		var settings = options || {};
		var serialized = JSON.stringify(normalized);

		state.consent = normalized;
		writeCookie(config.cookieName || 'kosher_consent', serialized, config.cookieDays || 365);
		writeStoredConsent(serialized);

		if (settings.log !== false) {
			postConsentLog(normalized);
		}

		return normalized;
	}

	function kosher_getConsent() {
		var value = readCookie(config.cookieName || 'kosher_consent');

		if (!value) {
			value = readStoredConsent();
		}

		if (!value) {
			return null;
		}

		try {
			return normalizeConsent(JSON.parse(value));
		} catch (error) {
			return null;
		}
	}

	function kosher_applyConsent(consent, options) {
		var settings = options || {};
		var normalized = normalizeConsent(consent);

		if (settings.persist !== false) {
			normalized = kosher_setConsent(normalized, settings);
		} else {
			state.consent = normalized;
		}

		hideBanner();
		syncModalToggles(normalized);
		updateGoogleConsentMode(normalized);
		kosher_loadScriptsByCategory(normalized);

		doc.dispatchEvent(new CustomEvent('kosher:consentApplied', { detail: { consent: normalized } }));

		return normalized;
	}

	function collectModalConsent() {
		var modal = getModalElement();
		var consent = buildConsentForOptionalCategories(false);

		if (!modal) {
			return consent;
		}

		Array.prototype.forEach.call(modal.querySelectorAll('[data-kosher-toggle]'), function (input) {
			var category = input.getAttribute('data-kosher-toggle');
			consent[category] = Boolean(input.checked);
		});

		return normalizeConsent(consent);
	}

	function handleDocumentClick(event) {
		var trigger = event.target.closest('[data-kosher-action]');
		var consent;

		if (!trigger) {
			return;
		}

		switch (trigger.getAttribute('data-kosher-action')) {
			case 'accept-all':
				consent = buildConsentForOptionalCategories(true);
				kosher_applyConsent(consent, { persist: true, log: true });
				closeModal();
				break;
			case 'reject-all':
				consent = buildConsentForOptionalCategories(false);
				kosher_applyConsent(consent, { persist: true, log: true });
				closeModal();
				break;
			case 'open-modal':
				syncModalToggles(state.consent || buildConsentForOptionalCategories(false));
				openModal();
				break;
			case 'close-modal':
				closeModal();
				break;
			case 'save-preferences':
				consent = collectModalConsent();
				kosher_applyConsent(consent, { persist: true, log: true });
				closeModal();
				break;
			default:
				break;
		}
	}

	function handleKeydown(event) {
		var modal = getModalElement();
		var focusable;
		var first;
		var last;

		if (!modal || !modal.classList.contains('is-active')) {
			return;
		}

		if (event.key === 'Escape') {
			closeModal();
			return;
		}

		if (event.key !== 'Tab') {
			return;
		}

		focusable = getFocusableElements(modal);

		if (!focusable.length) {
			return;
		}

		first = focusable[0];
		last = focusable[focusable.length - 1];

		if (event.shiftKey && doc.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && doc.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	}

	function init() {
		var existingConsent = kosher_getConsent();

		doc.addEventListener('click', handleDocumentClick);
		doc.addEventListener('keydown', handleKeydown);

		if (existingConsent) {
			kosher_applyConsent(existingConsent, { persist: false, log: false });
			return;
		}

		state.consent = buildConsentForOptionalCategories(false);
		syncModalToggles(state.consent);
		showBanner();
		updateGoogleConsentMode(state.consent);
	}

	window.kosher_setConsent = kosher_setConsent;
	window.kosher_getConsent = kosher_getConsent;
	window.kosher_loadScriptsByCategory = kosher_loadScriptsByCategory;
	window.kosher_applyConsent = kosher_applyConsent;

	if (doc.readyState === 'loading') {
		doc.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
}());
