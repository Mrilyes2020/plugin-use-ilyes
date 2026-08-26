/**
 * Custom Split-Screen Login & Registration JavaScript (Vanilla JS).
 *
 * @package UseIlyes
 * @since   1.4.0
 */

(function() {
	'use strict';

	document.addEventListener('DOMContentLoaded', function() {
		initAuthTabs();
		initPasswordToggles();
		initAuthForms();
	});

	/**
	 * تبديل التبويبات التفاعلية (Login / Register / Lost Password).
	 */
	function initAuthTabs() {
		var tabBtns = document.querySelectorAll('.use-ilyes-tab-btn');
		var tabLinks = document.querySelectorAll('.use-ilyes-auth-tab-link');

		function switchTab(tabId) {
			// إخفاء كافة النماذج
			var contents = document.querySelectorAll('.use-ilyes-tab-content');
			contents.forEach(function(content) {
				content.style.display = 'none';
				content.classList.remove('is-active');
			});

			// إزالة التفعيل عن الأزرار
			tabBtns.forEach(function(btn) {
				btn.classList.remove('is-active');
			});

			// إظهار النموذج المطلوب
			var targetContent = document.getElementById('use-ilyes-tab-content-' + tabId);
			if (targetContent) {
				targetContent.style.display = 'block';
				targetContent.classList.add('is-active');
			}

			// تفعيل الزر المطابق
			var targetBtn = document.querySelector('.use-ilyes-tab-btn[data-tab="' + tabId + '"]');
			if (targetBtn) {
				targetBtn.classList.add('is-active');
			}

			// مسح التنبيهات السابقة
			var alerts = document.querySelectorAll('.use-ilyes-auth-alert');
			alerts.forEach(function(alert) {
				alert.style.display = 'none';
				alert.className = 'use-ilyes-auth-alert';
				alert.textContent = '';
			});
		}

		tabBtns.forEach(function(btn) {
			btn.addEventListener('click', function(e) {
				e.preventDefault();
				var tab = this.getAttribute('data-tab');
				switchTab(tab);
			});
		});

		tabLinks.forEach(function(link) {
			link.addEventListener('click', function(e) {
				e.preventDefault();
				var href = this.getAttribute('href');
				var tab = href.replace('#tab-', '');
				switchTab(tab);
			});
		});
	}

	/**
	 * إظهار وإخفاء كلمة المرور.
	 */
	function initPasswordToggles() {
		var toggles = document.querySelectorAll('.use-ilyes-toggle-pass');

		toggles.forEach(function(btn) {
			btn.addEventListener('click', function(e) {
				e.preventDefault();
				var input = this.parentElement.querySelector('input');
				var icon = this.querySelector('.dashicons');

				if (!input) return;

				if (input.type === 'password') {
					input.type = 'text';
					if (icon) {
						icon.classList.remove('dashicons-visibility');
						icon.classList.add('dashicons-hidden');
					}
				} else {
					input.type = 'password';
					if (icon) {
						icon.classList.remove('dashicons-hidden');
						icon.classList.add('dashicons-visibility');
					}
				}
			});
		});
	}

	/**
	 * معالجة إرسال النماذج عبر AJAX.
	 */
	function initAuthForms() {
		var forms = [
			document.getElementById('use-ilyes-login-form'),
			document.getElementById('use-ilyes-register-form'),
			document.getElementById('use-ilyes-lost-password-form')
		];

		forms.forEach(function(form) {
			if (!form) return;

			form.addEventListener('submit', function(e) {
				e.preventDefault();

				var submitBtn = form.querySelector('.use-ilyes-auth-submit-btn');
				var btnText = submitBtn ? submitBtn.querySelector('.use-ilyes-btn-text') : null;
				var spinner = submitBtn ? submitBtn.querySelector('.use-ilyes-btn-spinner') : null;
				var alertBox = form.querySelector('.use-ilyes-auth-alert');

				// حالة التحميل
				if (submitBtn) {
					submitBtn.disabled = true;
				}
				if (btnText && window.useIlyesAuth && window.useIlyesAuth.i18n) {
					btnText.textContent = window.useIlyesAuth.i18n.loading;
				}
				if (spinner) {
					spinner.style.display = 'inline-block';
				}
				if (alertBox) {
					alertBox.style.display = 'none';
				}

				var formData = new FormData(form);

				fetch(window.useIlyesAuth.ajaxUrl, {
					method: 'POST',
					body: formData
				})
				.then(function(res) { return res.json(); })
				.then(function(data) {
					if (submitBtn) submitBtn.disabled = false;
					if (spinner) spinner.style.display = 'none';

					if (data.success) {
						if (alertBox) {
							alertBox.className = 'use-ilyes-auth-alert use-ilyes-alert-success';
							alertBox.textContent = data.data.message;
							alertBox.style.display = 'block';
						}

						if (data.data.redirect_to) {
							setTimeout(function() {
								window.location.href = data.data.redirect_to;
							}, 800);
						}
					} else {
						if (btnText) {
							// إعادة النص الأصلي للزر
							if (form.id === 'use-ilyes-login-form') btnText.textContent = 'تسجيل الدخول';
							else if (form.id === 'use-ilyes-register-form') btnText.textContent = 'إنشاء حساب جديد';
							else if (form.id === 'use-ilyes-lost-password-form') btnText.textContent = 'إرسال رابط الاستعادة';
						}

						if (alertBox) {
							alertBox.className = 'use-ilyes-auth-alert use-ilyes-alert-error';
							alertBox.textContent = data.data.message || (window.useIlyesAuth.i18n ? window.useIlyesAuth.i18n.error : 'حدث خطأ.');
							alertBox.style.display = 'block';
						}
					}
				})
				.catch(function(err) {
					if (submitBtn) submitBtn.disabled = false;
					if (spinner) spinner.style.display = 'none';
					if (alertBox) {
						alertBox.className = 'use-ilyes-auth-alert use-ilyes-alert-error';
						alertBox.textContent = window.useIlyesAuth.i18n ? window.useIlyesAuth.i18n.error : 'تعذر الاتصال بالخادم.';
						alertBox.style.display = 'block';
					}
				});
			});
		});
	}

})();
