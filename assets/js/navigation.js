/**
 * Advanced Navigation System JavaScript (Vanilla JS).
 *
 * @package UseIlyes
 * @since   1.4.0
 */

(function() {
	'use strict';

	document.addEventListener('DOMContentLoaded', function() {
		initSidePanel();
		initMobileBottomBar();
	});

	/**
	 * تهيئة شريط التنقل الجانبي (Side Panel).
	 */
	function initSidePanel() {
		var panel = document.getElementById('use-ilyes-side-panel');
		var toggleBtn = document.getElementById('use-ilyes-panel-toggle');
		var closeBtn = document.getElementById('use-ilyes-panel-close-mobile');
		var backdrop = document.getElementById('use-ilyes-panel-backdrop');
		var toggleText = toggleBtn ? toggleBtn.querySelector('.use-ilyes-toggle-text') : null;

		if (!panel) {
			return;
		}

		var storageKey = 'use_ilyes_side_panel_state';
		var defaultState = (window.useIlyesNav && window.useIlyesNav.defaultState) ? window.useIlyesNav.defaultState : 'collapsed';
		var savedState = localStorage.getItem(storageKey);
		var currentState = savedState ? savedState : defaultState;

		// تطبيق الحالة على الشاشات الكبيرة
		if (window.innerWidth >= 768) {
			applyDesktopPanelState(panel, currentState, toggleText);
		}

		// تبديل التوسيع / الطي عند النقر على الزر
		if (toggleBtn) {
			toggleBtn.addEventListener('click', function(e) {
				e.preventDefault();
				var isExpanded = panel.classList.contains('is-expanded');
				var newState = isExpanded ? 'collapsed' : 'expanded';

				applyDesktopPanelState(panel, newState, toggleText);
				localStorage.setItem(storageKey, newState);
			});
		}

		// إغلاق الـ Drawer في الموبايل
		function closeDrawer() {
			panel.classList.remove('is-drawer-open');
			if (backdrop) {
				backdrop.classList.remove('is-active');
			}
			document.body.style.overflow = '';
		}

		if (closeBtn) {
			closeBtn.addEventListener('click', function(e) {
				e.preventDefault();
				closeDrawer();
			});
		}

		if (backdrop) {
			backdrop.addEventListener('click', function() {
				closeDrawer();
			});
		}

		// إغلاق بالـ Escape
		document.addEventListener('keydown', function(e) {
			if (e.key === 'Escape' && panel.classList.contains('is-drawer-open')) {
				closeDrawer();
			}
		});
	}

	/**
	 * تطبيق حالة الشريط الجانبي وتحديث النصوص.
	 */
	function applyDesktopPanelState(panel, state, toggleText) {
		var i18n = (window.useIlyesNav && window.useIlyesNav.i18n) ? window.useIlyesNav.i18n : { expand: 'توسيع القائمة', collapse: 'طي القائمة' };

		if (state === 'expanded') {
			panel.classList.remove('is-collapsed');
			panel.classList.add('is-expanded');
			if (toggleText) {
				toggleText.textContent = i18n.collapse;
			}
		} else {
			panel.classList.remove('is-expanded');
			panel.classList.add('is-collapsed');
			if (toggleText) {
				toggleText.textContent = i18n.expand;
			}
		}
	}

	/**
	 * تهيئة شريط الهاتف السفلي (Mobile Bottom Bar).
	 */
	function initMobileBottomBar() {
		var bar = document.getElementById('use-ilyes-mobile-bottom-bar');
		var moreBtn = document.getElementById('use-ilyes-mobile-more-btn');
		var panel = document.getElementById('use-ilyes-side-panel');
		var backdrop = document.getElementById('use-ilyes-panel-backdrop');

		if (!bar) {
			return;
		}

		// تحديد العنصر النشط بناءً على الرابط الحالي
		highlightActiveMobileItem(bar);

		// زر المزيد يفتح الدرج الجانبي
		if (moreBtn && panel) {
			moreBtn.addEventListener('click', function(e) {
				e.preventDefault();
				var isOpen = panel.classList.contains('is-drawer-open');
				if (isOpen) {
					panel.classList.remove('is-drawer-open');
					if (backdrop) {
						backdrop.classList.remove('is-active');
					}
					document.body.style.overflow = '';
				} else {
					panel.classList.add('is-drawer-open');
					if (backdrop) {
						backdrop.classList.add('is-active');
					}
					document.body.style.overflow = 'hidden';
				}
			});
		}

		// إخفاء الشريط عند التمرير لأسفل وإظهاره عند التمرير لأعلى
		var hideOnScroll = window.useIlyesNav && window.useIlyesNav.hideOnScroll;
		if (hideOnScroll) {
			var lastScrollTop = 0;
			var threshold = 15;

			window.addEventListener('scroll', function() {
				var st = window.pageYOffset || document.documentElement.scrollTop;

				if (Math.abs(lastScrollTop - st) <= threshold) {
					return;
				}

				if (st > lastScrollTop && st > 60) {
					// تمرير لأسفل
					bar.classList.add('is-hidden');
				} else {
					// تمرير لأعلى
					bar.classList.remove('is-hidden');
				}

				lastScrollTop = st <= 0 ? 0 : st;
			}, { passive: true });
		}
	}

	/**
	 * تمييز الزر النشط في شريط الجوال.
	 */
	function highlightActiveMobileItem(bar) {
		var currentPath = window.location.pathname.replace(/\/$/, '');
		var items = bar.querySelectorAll('.use-ilyes-mobile-bar-item[href]');

		for (var i = 0; i < items.length; i++) {
			var link = items[i];
			var href = link.getAttribute('href');
			if (!href) continue;

			try {
				var url = new URL(href, window.location.origin);
				var linkPath = url.pathname.replace(/\/$/, '');

				if (linkPath && currentPath === linkPath) {
					link.classList.add('is-active');
					break;
				}
			} catch (e) {
				// تجاهل
			}
		}
	}

})();
