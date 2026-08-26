/**
 * Use Ilyes — Admin JavaScript
 *
 * @package UseIlyes
 * @since   1.1.0
 */

(function ($) {
	'use strict';

	$(document).ready(function () {
		var $testBtn = $('#use-ilyes-test-btn');
		var $spinner = $('#use-ilyes-test-spinner');
		var $result = $('#use-ilyes-test-result');

		if ($testBtn.length) {
			$testBtn.on('click', function (e) {
				e.preventDefault();

				$testBtn.prop('disabled', true);
				$spinner.show();
				$result.hide().removeClass('success error').text('');

				$.ajax({
					url: useIlyesAdmin.ajaxUrl,
					type: 'POST',
					dataType: 'json',
					data: {
						action: 'use_ilyes_test_connection',
						nonce: useIlyesAdmin.testNonce
					},
					success: function (response) {
						$spinner.hide();
						$testBtn.prop('disabled', false);

						if (response.success) {
							$result
								.addClass('success')
								.text(response.data.message || 'تم الاتصال بنجاح!')
								.show();
						} else {
							$result
								.addClass('error')
								.text(response.data.message || 'فشل الاتصال.')
								.show();
						}
					},
					error: function () {
						$spinner.hide();
						$testBtn.prop('disabled', false);
						$result
							.addClass('error')
							.text('حدث خطأ في الخادم أثناء محاولة الاتصال.')
							.show();
					}
				});
			});
		}

		function openModal(provider) {
			var $modal = $('#use-ilyes-social-modal-' + provider);
			if (!$modal.length) {
				return;
			}
			$modal.prop('hidden', false);
			$modal.find('.use-ilyes-social-modal-status').prop('hidden', true).removeClass('is-error').text('');
			$modal.find('[data-social-field="client_id"]').trigger('focus');
			$('body').addClass('use-ilyes-social-modal-open');
		}

		function closeModal($modal) {
			$modal.prop('hidden', true);
			$('body').removeClass('use-ilyes-social-modal-open');
		}

		$(document).on('click', '.use-ilyes-social-edit', function (event) {
			event.preventDefault();
			openModal($(this).data('provider'));
		});

		$(document).on('click', '[data-use-ilyes-social-close="1"]', function () {
			closeModal($(this).closest('.use-ilyes-social-modal'));
		});

		$(document).on('keydown', function (event) {
			if ('Escape' === event.key) {
				$('.use-ilyes-social-modal:not([hidden])').each(function () {
					closeModal($(this));
				});
			}
		});

		$(document).on('click', '.use-ilyes-social-save', function () {
			var $button = $(this);
			var provider = $button.data('provider');
			var $modal = $('#use-ilyes-social-modal-' + provider);
			var $card = $('.use-ilyes-social-provider-card[data-provider="' + provider + '"]');
			var $status = $modal.find('.use-ilyes-social-modal-status');
			var clientId = $modal.find('[data-social-field="client_id"]').val() || '';
			var clientSecret = $modal.find('[data-social-field="client_secret"]').val() || '';

			$button.prop('disabled', true);
			$status.removeClass('is-error').text('جارٍ الحفظ…').prop('hidden', false);

			$.ajax({
				url: useIlyesAdmin.ajaxUrl,
				type: 'POST',
				dataType: 'json',
				data: {
					action: 'use_ilyes_save_social_provider',
					nonce: useIlyesAdmin.socialSettingsNonce,
					provider: provider,
					client_id: clientId,
					client_secret: clientSecret
				},
				success: function (response) {
					$button.prop('disabled', false);
					if (!response.success) {
						$status.addClass('is-error').text(response.data && response.data.message ? response.data.message : 'تعذر حفظ الإعدادات.');
						return;
					}

					$status.removeClass('is-error').text(response.data.message || 'تم الحفظ.');
					$card.find('.use-ilyes-social-provider-toggle input[type="checkbox"]').prop('disabled', false);
					$card.find('.use-ilyes-social-provider-status')
						.removeClass('is-missing')
						.addClass('is-ready')
						.text('جاهز للإعداد');
					$modal.find('[data-social-field="client_secret"]').val('');
					setTimeout(function () { closeModal($modal); }, 700);
				},
				error: function () {
					$button.prop('disabled', false);
					$status.addClass('is-error').text('حدث خطأ في الخادم أثناء الحفظ.');
				}
			});
		});
	});
}(jQuery));
