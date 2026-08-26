/**
 * Use Ilyes — Anti-Piracy Dynamic Watermark & Player Shield
 *
 * Provides floating dynamic watermarks, fullscreen mode persistence,
 * prefers-reduced-motion compliance, and DOM mutation resilience.
 *
 * @package UseIlyes
 * @since   1.3.0
 */

(function () {
	'use strict';

	var config = window.useIlyesWatermarkConfig || {
		text: 'Student',
		opacity: 0.35,
		intervalMs: 15000,
		antiCopy: false
	};

	var watermarkElement = null;
	var moveTimer = null;
	var isReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/**
	 * إنشاء عنصر العلامة المائية.
	 */
	function createWatermarkElement() {
		if (watermarkElement && watermarkElement.parentNode) {
			return watermarkElement;
		}

		var el = document.getElementById('use-ilyes-anti-piracy-watermark-node');
		if (el) {
			watermarkElement = el;
			return el;
		}

		el = document.createElement('div');
		el.id = 'use-ilyes-anti-piracy-watermark-node';
		el.textContent = config.text;
		el.setAttribute('aria-hidden', 'true');

		var transitionStyle = isReducedMotion ? 'none' : 'all 0.8s cubic-bezier(0.16, 1, 0.3, 1)';

		el.style.cssText = 
			'position: absolute;' +
			'z-index: 2147483647;' +
			'pointer-events: none;' +
			'user-select: none;' +
			'-webkit-user-select: none;' +
			'font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", Segoe UI, Roboto, monospace, sans-serif;' +
			'font-size: 13px;' +
			'font-weight: 700;' +
			'line-height: 1;' +
			'letter-spacing: 0.5px;' +
			'color: rgba(255, 255, 255, ' + config.opacity + ');' +
			'text-shadow: 0 1px 3px rgba(0, 0, 0, 0.75), 0 0 1px rgba(0, 0, 0, 0.9);' +
			'transform: rotate(-12deg);' +
			'transform-origin: center center;' +
			'padding: 6px 12px;' +
			'white-space: nowrap;' +
			'transition: ' + transitionStyle + ';';

		watermarkElement = el;
		return el;
	}

	/**
	 * تحديد الحاوية الأنسب لحقن العلامة المائية (المشغل أو الصفحة).
	 */
	function getTargetContainer() {
		// 1. فحص عنصر الـ Fullscreen النشط
		var fsElement = document.fullscreenElement || 
						document.webkitFullscreenElement || 
						document.mozFullScreenElement || 
						document.msFullscreenElement;

		if (fsElement) {
			return fsElement;
		}

		// 2. مشغل Tutor LMS / Plyr.js
		var tutorPlayer = document.querySelector('.tutor-video-player') ||
						  document.querySelector('.plyr') ||
						  document.querySelector('.tutorPlayer') ||
						  document.querySelector('.tutor-ratio-16x9');

		if (tutorPlayer) {
			var style = window.getComputedStyle(tutorPlayer);
			if (style.position === 'static') {
				tutorPlayer.style.position = 'relative';
			}
			return tutorPlayer;
		}

		// 3. أي وسم video مباشر
		var directVideo = document.querySelector('video');
		if (directVideo && directVideo.parentElement) {
			var pStyle = window.getComputedStyle(directVideo.parentElement);
			if (pStyle.position === 'static') {
				directVideo.parentElement.style.position = 'relative';
			}
			return directVideo.parentElement;
		}

		return document.body;
	}

	/**
	 * تحريك العلامة المائية لموضع عشوائي آمن داخل الحاوية.
	 */
	function repositionWatermark() {
		var container = getTargetContainer();
		var el = createWatermarkElement();

		if (el.parentNode !== container) {
			container.appendChild(el);
		}

		var rect = container.getBoundingClientRect();
		var containerW = rect.width || window.innerWidth;
		var containerH = rect.height || window.innerHeight;

		var elW = el.offsetWidth || 220;
		var elH = el.offsetHeight || 30;

		var maxX = Math.max(20, containerW - elW - 30);
		var maxY = Math.max(20, containerH - elH - 30);

		var randomX = Math.floor(Math.random() * maxX);
		var randomY = Math.floor(Math.random() * maxY);

		el.style.left = randomX + 'px';
		el.style.top = randomY + 'px';
	}

	/**
	 * بدء دورة تحريك العلامة المائية.
	 */
	function startWatermarkCycle() {
		repositionWatermark();

		if (moveTimer) {
			clearInterval(moveTimer);
		}

		moveTimer = setInterval(repositionWatermark, config.intervalMs);
	}

	/**
	 * معالجة تغيرات الشاشة الكاملة (Fullscreen).
	 */
	function onFullscreenChange() {
		setTimeout(repositionWatermark, 100);
	}

	document.addEventListener('fullscreenchange', onFullscreenChange);
	document.addEventListener('webkitfullscreenchange', onFullscreenChange);
	document.addEventListener('mozfullscreenchange', onFullscreenChange);
	document.addEventListener('MSFullscreenChange', onFullscreenChange);
	window.addEventListener('resize', repositionWatermark);

	/**
	 * مراقبة تغييرات الـ DOM (MutationObserver) لمعالجة التنقل عبر AJAX في Tutor LMS.
	 */
	var debounceTimer = null;
	var observer = new MutationObserver(function () {
		if (debounceTimer) {
			clearTimeout(debounceTimer);
		}
		debounceTimer = setTimeout(function () {
			if (!watermarkElement || !document.body.contains(watermarkElement)) {
				startWatermarkCycle();
			}
		}, 300);
	});

	// تشغيل النظام فور جاهزية المستند
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () {
			startWatermarkCycle();
			observer.observe(document.body, { childList: true, subtree: true });
		});
	} else {
		startWatermarkCycle();
		observer.observe(document.body, { childList: true, subtree: true });
	}

	/**
	 * درع حماية المحتوى والنصوص (Anti-Copy Shield).
	 */
	if (config.antiCopy) {
		document.addEventListener('contextmenu', function (e) {
			// تعطيل الزر الأيمن في مساحة الدرس ومشغل الفيديو
			if (e.target.closest('.tutor-single-lesson-segment, .tutor-video-player, video, .tutor-course-topic-single-body')) {
				e.preventDefault();
				return false;
			}
		});

		document.addEventListener('selectstart', function (e) {
			if (e.target.tagName !== 'INPUT' && e.target.tagName !== 'TEXTAREA') {
				if (e.target.closest('.tutor-single-lesson-segment, .tutor-video-player')) {
					e.preventDefault();
					return false;
				}
			}
		});

		document.addEventListener('keydown', function (e) {
			// F12 or Ctrl+Shift+I or Ctrl+Shift+J or Ctrl+U
			if (e.key === 'F12' || 
				(e.ctrlKey && e.shiftKey && (e.key === 'I' || e.key === 'i' || e.key === 'J' || e.key === 'j' || e.key === 'C' || e.key === 'c')) ||
				(e.ctrlKey && (e.key === 'u' || e.key === 'U' || e.key === 's' || e.key === 'S'))) {
				e.preventDefault();
				return false;
			}
		});
	}
})();
