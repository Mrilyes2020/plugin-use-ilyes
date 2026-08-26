/**
 * Use Ilyes — Social Login frontend.
 *
 * @package UseIlyes
 * @since   1.1.0
 */

(function ($) {
	'use strict';

	function getCookie(name) {
		var prefix = name + '=';
		var cookies = document.cookie ? document.cookie.split(';') : [];
		for (var i = 0; i < cookies.length; i++) {
			var cookie = cookies[i].trim();
			if (cookie.indexOf(prefix) === 0) {
				return decodeURIComponent(cookie.substring(prefix.length));
			}
		}
		return '';
	}

	function setStatus(container, message, isError) {
		var status = container.querySelector('.use-ilyes-social-login-status');
		if (!status) {
			return;
		}
		status.textContent = message || '';
		status.hidden = !message;
		status.classList.toggle('is-error', !!isError);
		status.classList.toggle('is-success', !isError && !!message);
	}

	function postLogin(container, provider, extra) {
		var form = new FormData();
		var redirect = container.getAttribute('data-redirect-to') || window.location.href;
		form.append('action', 'use_ilyes_social_login');
		form.append('nonce', window.useIlyesSocialLogin.nonce);
		form.append('provider', provider);
		form.append('state', container.getAttribute('data-social-state') || '');
		form.append('redirect_to', redirect);

		Object.keys(extra).forEach(function (key) {
			form.append(key, extra[key]);
		});

		setStatus(container, 'جارٍ التحقق وتسجيل الدخول…', false);
		container.classList.add('is-loading');

		fetch(window.useIlyesSocialLogin.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			body: form,
			headers: { 'X-Requested-With': 'XMLHttpRequest' }
		})
			.then(function (response) {
				return response.json();
			})
			.then(function (response) {
				if (!response.success) {
					throw new Error(response.data && response.data.message ? response.data.message : 'تعذر تسجيل الدخول.');
				}
				setStatus(container, 'تم تسجيل الدخول، جارٍ التحويل…', false);
				window.location.assign(response.data.redirect || redirect);
			})
			.catch(function (error) {
				container.classList.remove('is-loading');
				setStatus(container, error.message || 'تعذر تسجيل الدخول. حاول مرة أخرى.', true);
			});
	}

	function initGoogle(container) {
		if (!container || !window.useIlyesSocialLogin || !window.useIlyesSocialLogin.providers.includes('google')) {
			return;
		}

		if (!(window.google && window.google.accounts && window.google.accounts.id)) {
			window.setTimeout(function () { initGoogle(container); }, 250);
			return;
		}

		var clientId = container.getAttribute('data-client-id');
		if (!clientId) {
			setStatus(container.parentNode, 'إعداد Google غير مكتمل.', true);
			return;
		}

		window.google.accounts.id.initialize({
			client_id: clientId,
			callback: function (response) {
				postLogin(container.closest('.use-ilyes-social-login'), 'google', {
					credential: response.credential || '',
					g_csrf_token: getCookie('g_csrf_token')
				});
			}
		});
		window.google.accounts.id.renderButton(container, {
			theme: 'outline',
			size: 'large',
			width: Math.min(360, container.parentNode ? container.parentNode.clientWidth : 360),
			text: 'continue_with'
		});
	}

	function initFacebook(container) {
		if (!container || !window.useIlyesSocialLogin || !window.useIlyesSocialLogin.providers.includes('facebook')) {
			return;
		}

		container.addEventListener('click', function () {
			if (!window.FB) {
				setStatus(container.closest('.use-ilyes-social-login'), 'لم يتم تحميل Facebook SDK بعد. أعد المحاولة.', true);
				return;
			}

			var parent = container.closest('.use-ilyes-social-login');
			setStatus(parent, 'جارٍ فتح Facebook…', false);
			window.FB.login(function (response) {
				if (!response || !response.authResponse || !response.authResponse.accessToken) {
					setStatus(parent, 'تم إلغاء تسجيل الدخول عبر Facebook.', true);
					return;
				}
				postLogin(parent, 'facebook', {
					access_token: response.authResponse.accessToken
				});
			}, { scope: 'email,public_profile', return_scopes: true });
		});
	}

	$(function () {
		document.querySelectorAll('[data-use-ilyes-google="1"]').forEach(initGoogle);
		document.querySelectorAll('[data-use-ilyes-facebook="1"]').forEach(initFacebook);
	});
}(jQuery));
