/**
 * Use Ilyes - Notifications JS
 */
(function ($) {
	'use strict';

	$(document).ready(function () {
		const $wrapper = $('#useIlyesBellWrapper');
		const $btn = $('#useIlyesBellBtn');
		const $dropdown = $('#useIlyesBellDropdown');
		const $badge = $('#useIlyesBellBadge');

		// Toggle dropdown
		$btn.on('click', function (e) {
			e.stopPropagation();
			$dropdown.toggleClass('is-active');
		});

		$(document).on('click', function (e) {
			if (!$wrapper.is(e.target) && $wrapper.has(e.target).length === 0) {
				$dropdown.removeClass('is-active');
			}
		});

		// Mark single as read (from dropdown dot or page button)
		$(document).on('click', '.use-ilyes-mark-read-dot, .use-ilyes-btn-mark-read', function (e) {
			e.preventDefault();
			e.stopPropagation();
			const $this = $(this);
			const notifId = $this.data('id');

			$.ajax({
				url: useIlyesNotifications.ajaxUrl,
				type: 'POST',
				data: {
					action: 'use_ilyes_mark_notification_read',
					id: notifId,
					nonce: useIlyesNotifications.nonce
				},
				success: function (res) {
					if (res.success) {
						// Update badge
						updateBadge(res.data.unread_count);

						// Update UI item
						$this.closest('.use-ilyes-bell-item, .use-ilyes-notif-card')
							.removeClass('is-unread')
							.removeClass('has-unread');
						$this.fadeOut(200);
					}
				}
			});
		});

		// Mark all as read
		$(document).on('click', '#useIlyesMarkAllRead, #useIlyesPageMarkAllRead', function (e) {
			e.preventDefault();
			const $this = $(this);

			$.ajax({
				url: useIlyesNotifications.ajaxUrl,
				type: 'POST',
				data: {
					action: 'use_ilyes_mark_all_notifications_read',
					nonce: useIlyesNotifications.nonce
				},
				success: function (res) {
					if (res.success) {
						updateBadge(0);
						$('.use-ilyes-bell-item, .use-ilyes-notif-card').removeClass('is-unread');
						$('.use-ilyes-mark-read-dot, .use-ilyes-btn-mark-read').fadeOut(200);
						$this.fadeOut(200);
					}
				}
			});
		});

		function updateBadge(count) {
			if (count > 0) {
				$badge.text(count).addClass('has-unread');
			} else {
				$badge.text('0').removeClass('has-unread');
			}
		}
	});
})(jQuery);
