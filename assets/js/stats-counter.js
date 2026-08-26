/**
 * Use Ilyes — Stats Counter Animation
 *
 * Smooth, high-performance number counting animations using requestAnimationFrame
 * and IntersectionObserver with tabular-nums formatting.
 *
 * @package UseIlyes
 * @since   1.4.0
 */

(function () {
	'use strict';

	function animateCounter(element) {
		var target = parseInt(element.getAttribute('data-target') || '0', 10);
		if (isNaN(target) || target <= 0) {
			element.textContent = '0';
			return;
		}

		var duration = 1600; // milliseconds
		var startTime = null;

		function step(timestamp) {
			if (!startTime) startTime = timestamp;
			var progress = Math.min((timestamp - startTime) / duration, 1);
			// Ease out cubic
			var easeOut = 1 - Math.pow(1 - progress, 3);
			var currentVal = Math.floor(easeOut * target);

			element.textContent = currentVal.toLocaleString('ar-EG');

			if (progress < 1) {
				window.requestAnimationFrame(step);
			} else {
				element.textContent = target.toLocaleString('ar-EG');
			}
		}

		window.requestAnimationFrame(step);
	}

	function initCounters() {
		var counterElements = document.querySelectorAll('.ui-stat-number[data-target]');
		if (!counterElements.length) return;

		if ('IntersectionObserver' in window) {
			var observer = new IntersectionObserver(function (entries, obs) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						animateCounter(entry.target);
						obs.unobserve(entry.target);
					}
				});
			}, { threshold: 0.2 });

			counterElements.forEach(function (el) {
				observer.observe(el);
			});
		} else {
			counterElements.forEach(function (el) {
				animateCounter(el);
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initCounters);
	} else {
		initCounters();
	}
})();
