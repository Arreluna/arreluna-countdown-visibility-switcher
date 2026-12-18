(function () {
	'use strict';

	var UNITS = [
		['days', 86400],
		['hours', 3600],
		['minutes', 60],
		['seconds', 1]
	];

	// One entry per started countdown: { config, expired }.
	var timers = [];

	function pad(value) {
		return String(Math.max(0, value)).padStart(2, '0');
	}

	function getExpiration(config) {
		var now = Date.now();

		if (config.mode === 'fixed') {
			return parseInt(config.fixedTimestamp, 10) || 0;
		}

		try {
			var stored = parseInt(window.localStorage.getItem(config.storageKey), 10);
			if (stored > 0) {
				return stored;
			}

			// Timers started before 1.1.0 used a key without the site identifier.
			stored = parseInt(window.localStorage.getItem(config.legacyStorageKey), 10);
			if (stored > 0) {
				window.localStorage.setItem(config.storageKey, String(stored));
				return stored;
			}

			var expiration = now + (parseInt(config.duration || 3600, 10) * 1000);
			window.localStorage.setItem(config.storageKey, String(expiration));
			return expiration;
		} catch (error) {
			return now + (parseInt(config.duration || 3600, 10) * 1000);
		}
	}

	// Drops an author-set inline "display: none" so the element can be shown,
	// but never the one set below by a countdown that has expired.
	function clearInlineNone(item) {
		if (!item.acvsHidden && item.style.getPropertyValue('display') === 'none') {
			item.style.removeProperty('display');
		}
	}

	// "After" items are hidden by the stylesheet until they get .acvs-is-visible,
	// so their own display value (flex, grid, inline-block...) is never replaced and
	// other rules that hide them, such as "hide on mobile", keep working.
	function showBeforeItems(config) {
		document.querySelectorAll('.' + config.beforeClass).forEach(clearInlineNone);
	}

	function showAfterItems(config) {
		document.querySelectorAll('.' + config.beforeClass).forEach(function (item) {
			item.acvsHidden = true;
			item.style.setProperty('display', 'none', 'important');
		});

		document.querySelectorAll('.' + config.afterClass).forEach(function (item) {
			clearInlineNone(item);
			item.classList.add('acvs-is-visible');
		});
	}

	function syncContent(timer) {
		if (timer.config.action !== 'visibility') {
			return;
		}

		if (timer.expired) {
			showAfterItems(timer.config);
		} else {
			showBeforeItems(timer.config);
		}
	}

	function normalizeUrl(url) {
		try {
			var parsed = new URL(url, window.location.href);
			parsed.hash = '';
			return parsed.href.replace(/\/$/, '');
		} catch (error) {
			return '';
		}
	}

	function isCurrentUrl(url) {
		var target = normalizeUrl(url);
		var current = normalizeUrl(window.location.href);
		return target && current && target === current;
	}

	// Each visible unit takes its share of the time left and passes on the rest,
	// so the time of a hidden unit is added to the next smaller visible one.
	function render(container, totalSeconds) {
		var rest = totalSeconds;

		UNITS.forEach(function (unit) {
			var number = container.querySelector('[data-acvs-unit="' + unit[0] + '"] .acvs-countdown__number');
			if (!number) {
				return;
			}

			var text = pad(Math.floor(rest / unit[1]));
			rest = rest % unit[1];
			if (number.textContent !== text) {
				number.textContent = text;
			}
		});
	}

	function expire(container, timer) {
		var config = timer.config;

		timer.expired = true;
		container.classList.add('acvs-countdown--expired');
		render(container, 0);
		syncContent(timer);

		if (config.expiredDisplay === 'hide') {
			container.classList.add('acvs-countdown--hidden');
		}

		if (config.action === 'redirect' && config.redirectUrl) {
			if (isCurrentUrl(config.redirectUrl)) {
				container.classList.add('acvs-countdown--hidden');
				return;
			}

			window.location.replace(config.redirectUrl);
		}
	}

	function initCountdown(container) {
		if (container.acvsReady) {
			return;
		}
		container.acvsReady = true;

		var config;
		try {
			config = JSON.parse(container.getAttribute('data-acvs-config'));
		} catch (error) {
			return;
		}

		var expiration = getExpiration(config);
		if (!expiration) {
			// Fixed mode without a valid date: never treat it as expired.
			return;
		}

		var timer = { config: config, expired: false };
		var interval;

		function tick() {
			var remaining = Math.floor((expiration - Date.now()) / 1000);

			if (remaining <= 0) {
				window.clearInterval(interval);
				expire(container, timer);
				return;
			}

			render(container, remaining);
		}

		timers.push(timer);
		syncContent(timer);
		interval = window.setInterval(tick, 1000);
		tick();
	}

	// Starts new countdowns and applies the current state of the running or expired
	// ones to before/after content added since the last call.
	function initAll() {
		timers.forEach(syncContent);
		document.querySelectorAll('.acvs-countdown[data-acvs-config]').forEach(initCountdown);
	}

	// Public hook for content inserted after page load (popups, AJAX).
	window.acvsInitCountdowns = initAll;

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initAll);
	} else {
		initAll();
	}
}());
