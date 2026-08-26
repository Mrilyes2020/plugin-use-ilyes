/**
 * Use Ilyes — Apple Admin UI JavaScript
 *
 * Handles tab switching, password toggles, modal dialogs, AJAX connection tests, and save notifications.
 *
 * @package UseIlyes
 * @since   1.2.0
 */

(function ($) {
	'use strict';

	// Helper: Toast Notification
	function showToast(message, type) {
		type = type || 'success';
		var $container = $('.ui-toast-container');
		if (!$container.length) {
			$container = $('<div class="ui-toast-container"></div>').appendTo('body');
		}

		var iconClass = 'success' === type ? 'dashicons-yes-alt' : 'dashicons-warning';
		var $toast = $(
			'<div class="ui-toast is-' + type + '">' +
				'<span class="dashicons ' + iconClass + '"></span>' +
				'<span>' + $('<div>').text(message).html() + '</span>' +
			'</div>'
		);

		$container.append($toast);

		setTimeout(function () {
			$toast.fadeOut(300, function () {
				$(this).remove();
			});
		}, 3500);
	}

	$(document).ready(function () {
		// =========================================
		// 1. Tab Switching & State Persistence
		// =========================================
		var $tabButtons = $('.ui-tab-button');
		var $tabPanels = $('.ui-tab-panel');

		function switchTab(targetId) {
			if (!targetId || !$('[data-tab="' + targetId + '"]').length) {
				targetId = $tabButtons.first().data('tab');
			}

			$tabButtons.removeClass('is-active');
			$tabPanels.removeClass('is-active');

			$('[data-tab="' + targetId + '"]').addClass('is-active');
			$('#ui-tab-panel-' + targetId).addClass('is-active');

			// Store in localStorage & URL Hash
			try {
				localStorage.setItem('use_ilyes_active_tab', targetId);
			} catch (e) {}

			if (history.replaceState) {
				history.replaceState(null, null, '#' + targetId);
			}
		}

		// Initial tab recovery
		var initialTab = '';
		if (window.location.hash) {
			initialTab = window.location.hash.replace('#', '');
		}
		if (!initialTab) {
			try {
				initialTab = localStorage.getItem('use_ilyes_active_tab');
			} catch (e) {}
		}
		switchTab(initialTab);

		$tabButtons.on('click', function (e) {
			e.preventDefault();
			var tabId = $(this).data('tab');
			switchTab(tabId);
		});

		// =========================================
		// 2. Password Visibility Toggle (👁)
		// =========================================
		$(document).on('click', '.ui-toggle-password-btn', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var $input = $btn.siblings('input');
			var $icon = $btn.find('.dashicons');

			if ('password' === $input.attr('type')) {
				$input.attr('type', 'text');
				$icon.removeClass('dashicons-visibility').addClass('dashicons-hidden');
				$btn.attr('aria-label', 'إخفاء كلمة السر');
			} else {
				$input.attr('type', 'password');
				$icon.removeClass('dashicons-hidden').addClass('dashicons-visibility');
				$btn.attr('aria-label', 'إظهار كلمة السر');
			}
		});

		// =========================================
		// 3. Form Submit & Loading State
		// =========================================
		$('.ui-settings-form').on('submit', function () {
			var $submitBtn = $(this).find('.ui-btn-save');
			if ($submitBtn.length) {
				$submitBtn.prop('disabled', true).addClass('is-loading');
				$submitBtn.find('.ui-btn-text').text('جارٍ الحفظ...');
			}
		});

		// Check for WP settings updated notice in URL
		var urlParams = new URLSearchParams(window.location.search);
		if (urlParams.get('settings-updated') === 'true') {
			showToast('تم حفظ الإعدادات بنجاح.', 'success');
		}

		// =========================================
		// 4. Zoom API Connection Test
		// =========================================
		var $testBtn = $('#use-ilyes-test-btn');
		var $testPill = $('#use-ilyes-test-result');

		if ($testBtn.length) {
			$testBtn.on('click', function (e) {
				e.preventDefault();

				var originalText = $testBtn.find('.ui-btn-text').text() || $testBtn.text();
				$testBtn.prop('disabled', true).addClass('is-loading');
				$testBtn.find('.ui-btn-text').text('جارٍ الاختبار...');
				$testPill.hide().removeClass('is-success is-error').text('');

				$.ajax({
					url: window.useIlyesAdmin ? window.useIlyesAdmin.ajaxUrl : ajaxurl,
					type: 'POST',
					dataType: 'json',
					data: {
						action: 'use_ilyes_test_connection',
						nonce: window.useIlyesAdmin ? window.useIlyesAdmin.testNonce : ''
					},
					success: function (response) {
						$testBtn.prop('disabled', false).removeClass('is-loading');
						$testBtn.find('.ui-btn-text').text(originalText);

						if (response.success) {
							var msg = (response.data && response.data.message) ? response.data.message : 'تم الاتصال بنجاح!';
							$testPill.addClass('is-success').html('<span class="dashicons dashicons-yes"></span> ' + msg).show();
							showToast(msg, 'success');
						} else {
							var errMsg = (response.data && response.data.message) ? response.data.message : 'فشل الاتصال بـ Zoom API.';
							$testPill.addClass('is-error').html('<span class="dashicons dashicons-warning"></span> ' + errMsg).show();
							showToast(errMsg, 'error');
						}
					},
					error: function () {
						$testBtn.prop('disabled', false).removeClass('is-loading');
						$testBtn.find('.ui-btn-text').text(originalText);
						var serverErrMsg = 'حدث خطأ في الخادم أثناء محاولة الاتصال.';
						$testPill.addClass('is-error').html('<span class="dashicons dashicons-warning"></span> ' + serverErrMsg).show();
						showToast(serverErrMsg, 'error');
					}
				});
			});
		}

		// =========================================
		// 5. Social Login Modals & Ajax
		// =========================================
		function openModal(provider) {
			var $modal = $('#use-ilyes-social-modal-' + provider);
			if (!$modal.length) return;
			$modal.prop('hidden', false);
			$modal.find('.ui-modal-status').prop('hidden', true).removeClass('ui-notice-danger ui-notice-success').text('');
			$modal.find('[data-social-field="client_id"]').trigger('focus');
			$('body').css('overflow', 'hidden');
		}

		function closeModal($modal) {
			$modal.prop('hidden', true);
			$('body').css('overflow', '');
		}

		$(document).on('click', '.use-ilyes-social-edit', function (e) {
			e.preventDefault();
			openModal($(this).data('provider'));
		});

		$(document).on('click', '[data-use-ilyes-social-close="1"]', function () {
			closeModal($(this).closest('.ui-modal'));
		});

		$(document).on('keydown', function (e) {
			if ('Escape' === e.key) {
				$('.ui-modal:not([hidden])').each(function () {
					closeModal($(this));
				});
			}
		});

		$(document).on('click', '.use-ilyes-social-save', function () {
			var $button = $(this);
			var provider = $button.data('provider');
			var $modal = $('#use-ilyes-social-modal-' + provider);
			var $card = $('.ui-social-card[data-provider="' + provider + '"]');
			var $status = $modal.find('.ui-modal-status');
			var clientId = $modal.find('[data-social-field="client_id"]').val() || '';
			var clientSecret = $modal.find('[data-social-field="client_secret"]').val() || '';

			$button.prop('disabled', true);
			$status.removeClass('ui-notice-danger ui-notice-success').text('جارٍ الحفظ…').prop('hidden', false);

			$.ajax({
				url: window.useIlyesAdmin ? window.useIlyesAdmin.ajaxUrl : ajaxurl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'use_ilyes_save_social_provider',
					nonce: window.useIlyesAdmin ? window.useIlyesAdmin.socialSettingsNonce : '',
					provider: provider,
					client_id: clientId,
					client_secret: clientSecret
				},
				success: function (response) {
					$button.prop('disabled', false);
					if (!response.success) {
						var err = (response.data && response.data.message) ? response.data.message : 'تعذر حفظ الإعدادات.';
						$status.addClass('ui-notice-danger').text(err);
						showToast(err, 'error');
						return;
					}

					var msg = response.data.message || 'تم الحفظ بنجاح.';
					$status.addClass('ui-notice-success').text(msg);
					showToast(msg, 'success');

					$card.find('input[type="checkbox"]').prop('disabled', false);
					$card.find('.ui-connection-status-pill')
						.removeClass('is-error')
						.addClass('is-success')
						.text('جاهز للإعداد');

					$modal.find('[data-social-field="client_secret"]').val('');
					setTimeout(function () {
						closeModal($modal);
					}, 700);
				},
				error: function () {
					$button.prop('disabled', false);
					$status.addClass('ui-notice-danger').text('حدث خطأ في الخادم أثناء الحفظ.');
					showToast('حدث خطأ في الخادم أثناء الحفظ.', 'error');
				}
			});
		});

		// =========================================
		// 6. Webhooks & Telegram / WhatsApp Test Buttons
		// =========================================
		$(document).on('click', '#use-ilyes-btn-test-telegram', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var $result = $('#use-ilyes-telegram-test-result');
			$btn.prop('disabled', true);
			$result.html('<span style="color:#64748b;">جارٍ إرسال رسالة الاختبار لـ Telegram…</span>');

			$.ajax({
				url: window.useIlyesAdmin ? window.useIlyesAdmin.ajaxUrl : ajaxurl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'use_ilyes_test_telegram',
					nonce: window.useIlyesAdmin ? window.useIlyesAdmin.webhookNonce : ''
				},
				success: function (response) {
					$btn.prop('disabled', false);
					if (response.success) {
						$result.html('<span style="color:#16a34a; font-weight:600;"><span class="dashicons dashicons-yes"></span> ' + response.data.message + '</span>');
						showToast(response.data.message, 'success');
					} else {
						var errMsg = response.data && response.data.message ? response.data.message : 'فشل إرسال رسالة Telegram.';
						$result.html('<span style="color:#dc2626;"><span class="dashicons dashicons-warning"></span> ' + errMsg + '</span>');
						showToast(errMsg, 'error');
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					var errMsg = 'حدث خطأ في الخادم أثناء محاولة الاتصال بـ Telegram.';
					$result.html('<span style="color:#dc2626;">' + errMsg + '</span>');
					showToast(errMsg, 'error');
				}
			});
		});

		$(document).on('click', '#use-ilyes-btn-test-whatsapp', function (e) {
			e.preventDefault();
			var $btn = $(this);
			var $result = $('#use-ilyes-whatsapp-test-result');
			$btn.prop('disabled', true);
			$result.html('<span style="color:#64748b;">جارٍ إرسال حمولة الاختبار لـ Webhook…</span>');

			$.ajax({
				url: window.useIlyesAdmin ? window.useIlyesAdmin.ajaxUrl : ajaxurl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'use_ilyes_test_whatsapp',
					nonce: window.useIlyesAdmin ? window.useIlyesAdmin.webhookNonce : ''
				},
				success: function (response) {
					$btn.prop('disabled', false);
					if (response.success) {
						$result.html('<span style="color:#16a34a; font-weight:600;"><span class="dashicons dashicons-yes"></span> ' + response.data.message + '</span>');
						showToast(response.data.message, 'success');
					} else {
						var errMsg = response.data && response.data.message ? response.data.message : 'فشل الاتصال برابط Webhook.';
						$result.html('<span style="color:#dc2626;"><span class="dashicons dashicons-warning"></span> ' + errMsg + '</span>');
						showToast(errMsg, 'error');
					}
				},
				error: function () {
					$btn.prop('disabled', false);
					var errMsg = 'حدث خطأ في الخادم أثناء إرسال الـ Webhook.';
					$result.html('<span style="color:#dc2626;">' + errMsg + '</span>');
					showToast(errMsg, 'error');
				}
			});
		});

		// =========================================
		// 7. Slide-over Drawer Component (.ui-drawer)
		// =========================================
		function openDrawer(drawerId) {
			var $drawer = $('#' + drawerId);
			if (!$drawer.length) return;
			$drawer.addClass('is-open');
			$('body').css('overflow', 'hidden');
		}

		function closeDrawer($drawer) {
			$drawer.removeClass('is-open');
			$('body').css('overflow', '');
		}

		$(document).on('click', '[data-ui-open-drawer]', function (e) {
			e.preventDefault();
			var target = $(this).data('ui-open-drawer');
			openDrawer(target);
		});

		$(document).on('click', '[data-ui-close-drawer], .ui-drawer-backdrop', function (e) {
			e.preventDefault();
			var $drawer = $(this).closest('.ui-drawer');
			closeDrawer($drawer);
		});

		// =========================================
		// 8. Command Palette (Cmd+K / Ctrl+K)
		// =========================================
		var commandActions = [
			{ title: 'لوحة الإحصائيات ورسوم النمو', group: 'التنقل السريع', icon: 'dashicons-chart-area', action: function () { window.location.href = 'admin.php?page=use-ilyes-analytics'; } },
			{ title: 'مركز المراجعة وتصحيح الواجبات', group: 'التنقل السريع', icon: 'dashicons-inbox', action: function () { switchTab('review'); } },
			{ title: 'إعدادات الأمان ومكافحة القرصنة', group: 'الأمان والحماية', icon: 'dashicons-shield', action: function () { switchTab('security'); } },
			{ title: 'محرك الأتمتة وقواعد الإشعارات', group: 'الأتمتة', icon: 'dashicons-email-alt2', action: function () { switchTab('automations'); } },
			{ title: 'إعدادات تكامل Zoom API', group: 'التكاملات', icon: 'dashicons-video-alt2', action: function () { switchTab('integrations'); } },
			{ title: 'تكامل مجتمع BuddyBoss', group: 'التكاملات', icon: 'dashicons-groups', action: function () { switchTab('integrations'); } },
			{ title: 'إشعارات WhatsApp & Telegram', group: 'التكاملات', icon: 'dashicons-format-chat', action: function () { switchTab('automations'); } },
			{ title: 'التسجيل اليدوي للطلاب', group: 'إدارة الطلاب', icon: 'dashicons-admin-users', action: function () { window.location.href = 'admin.php?page=use-ilyes-manual-enroll'; } },
			{ title: 'استيراد وتصدير الاختبارات', group: 'المقررات', icon: 'dashicons-download', action: function () { window.location.href = 'admin.php?page=use-ilyes-quiz-tools'; } },
			{ title: 'جدولة جلسة Zoom أو Google Meet جديدة', group: 'إجراءات سريعة', icon: 'dashicons-plus-alt', action: function () { window.location.href = 'admin.php?page=use-ilyes&action=new'; } }
		];

		function initCommandPalette() {
			if ($('#ui-command-palette').length) return;

			var html = 
				'<div id="ui-command-palette" class="ui-command-palette">' +
					'<div class="ui-command-backdrop"></div>' +
					'<div class="ui-command-dialog">' +
						'<div class="ui-command-header">' +
							'<span class="dashicons dashicons-search" style="color:var(--ui-text-muted);"></span>' +
							'<input type="text" id="ui-command-input" class="ui-command-input" placeholder="ابحث عن أمر أو ميزة سريعة… (مثال: أمان، تقييم، زووم)" autocomplete="off" />' +
							'<span class="ui-command-shortcut-badge">Esc</span>' +
						'</div>' +
						'<div id="ui-command-results" class="ui-command-results"></div>' +
						'<div class="ui-command-footer">' +
							'<span>استخدم الأسهم <strong>↑</strong> <strong>↓</strong> للتنقل، و <strong>Enter</strong> للاختيار</span>' +
							'<span class="ui-command-shortcut-badge">⌘K / Ctrl+K</span>' +
						'</div>' +
					'</div>' +
				'</div>';

			$('body').append(html);
		}

		initCommandPalette();

		function renderCommandResults(query) {
			var $results = $('#ui-command-results');
			$results.empty();

			var filtered = commandActions;
			if (query) {
				var q = query.trim().toLowerCase();
				filtered = commandActions.filter(function (item) {
					return item.title.toLowerCase().indexOf(q) !== -1 || item.group.toLowerCase().indexOf(q) !== -1;
				});
			}

			if (!filtered.length) {
				$results.html('<div style="padding:24px; text-align:center; color:var(--ui-text-muted); font-size:13px;">لم يتم العثور على أوامر مطابقة.</div>');
				return;
			}

			// Group items
			var groups = {};
			filtered.forEach(function (item, idx) {
				if (!groups[item.group]) groups[item.group] = [];
				groups[item.group].push({ item: item, globalIndex: idx });
			});

			for (var groupName in groups) {
				$results.append('<div class="ui-command-group-title">' + $('<div>').text(groupName).html() + '</div>');
				groups[groupName].forEach(function (entry) {
					var $item = $(
						'<div class="ui-command-item' + (entry.globalIndex === 0 ? ' is-selected' : '') + '" data-cmd-index="' + entry.globalIndex + '">' +
							'<div class="ui-command-item-left">' +
								'<span class="dashicons ' + entry.item.icon + '" style="color:var(--ui-accent-blue);"></span>' +
								'<span>' + $('<div>').text(entry.item.title).html() + '</span>' +
							'</div>' +
							'<span class="ui-command-item-badge">' + $('<div>').text(entry.item.group).html() + '</span>' +
						'</div>'
					);
					$item.data('action', entry.item.action);
					$results.append($item);
				});
			}
		}

		function openCommandPalette() {
			var $palette = $('#ui-command-palette');
			$palette.addClass('is-open');
			$('#ui-command-input').val('').trigger('focus');
			renderCommandResults('');
			$('body').css('overflow', 'hidden');
		}

		function closeCommandPalette() {
			var $palette = $('#ui-command-palette');
			$palette.removeClass('is-open');
			$('body').css('overflow', '');
		}

		// Keyboard Shortcuts for Command Palette
		$(document).on('keydown', function (e) {
			// Cmd+K or Ctrl+K
			if ((e.metaKey || e.ctrlKey) && (e.key === 'k' || e.key === 'K')) {
				e.preventDefault();
				if ($('#ui-command-palette').hasClass('is-open')) {
					closeCommandPalette();
				} else {
					openCommandPalette();
				}
				return;
			}

			// Escape closes Palette or Drawer
			if ('Escape' === e.key) {
				if ($('#ui-command-palette').hasClass('is-open')) {
					closeCommandPalette();
				}
				$('.ui-drawer.is-open').each(function () {
					closeDrawer($(this));
				});
			}

			// Arrow keys inside Palette
			if ($('#ui-command-palette').hasClass('is-open')) {
				var $items = $('.ui-command-item');
				var $selected = $items.filter('.is-selected');
				var currentIndex = $items.index($selected);

				if ('ArrowDown' === e.key) {
					e.preventDefault();
					var nextIndex = (currentIndex + 1) % $items.length;
					$items.removeClass('is-selected').eq(nextIndex).addClass('is-selected');
				} else if ('ArrowUp' === e.key) {
					e.preventDefault();
					var prevIndex = (currentIndex - 1 + $items.length) % $items.length;
					$items.removeClass('is-selected').eq(prevIndex).addClass('is-selected');
				} else if ('Enter' === e.key) {
					e.preventDefault();
					if ($selected.length) {
						var action = $selected.data('action');
						closeCommandPalette();
						if (typeof action === 'function') action();
					}
				}
			}
		});

		$(document).on('input', '#ui-command-input', function () {
			renderCommandResults($(this).val());
		});

		$(document).on('click', '.ui-command-backdrop', function () {
			closeCommandPalette();
		});

		$(document).on('click', '.ui-command-item', function () {
			var action = $(this).data('action');
			closeCommandPalette();
			if (typeof action === 'function') action();
		});

		// =========================================
		// 9. Review Center Filter Pills
		// =========================================
		$(document).on('click', '.ui-filter-pill', function (e) {
			e.preventDefault();
			var $pill = $(this);
			var filter = $pill.data('filter');

			$pill.siblings().removeClass('is-active');
			$pill.addClass('is-active');

			var $items = $('.ui-review-item');
			if ('all' === filter) {
				$items.fadeIn(150);
			} else {
				$items.each(function () {
					var itemStatus = $(this).data('status');
					if (itemStatus === filter) {
						$(this).fadeIn(150);
					} else {
						$(this).fadeOut(150);
					}
				});
			}
		});

		// =========================================
		// 10. Watermark Live Interactive Preview
		// =========================================
		$(document).on('input', '[data-ui-watermark-opacity]', function () {
			var val = $(this).val();
			var opacity = (parseFloat(val) / 100).toFixed(2);
			$('[data-ui-watermark-opacity-val]').text(val + '%');
			$('.ui-watermark-floating-text').css('opacity', opacity);
		});

		$(document).on('input', '[data-ui-watermark-speed]', function () {
			var val = $(this).val();
			$('[data-ui-watermark-speed-val]').text(val + ' ثانية');
		});
	});
})(jQuery);
