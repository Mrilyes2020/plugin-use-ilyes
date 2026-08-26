/**
 * Use Ilyes — Frontend JavaScript
 *
 * تحويل أوقات الاجتماعات المعروضة بتوقيت UTC إلى التوقيت المحلي للمتصفح.
 *
 * @package UseIlyes
 * @since   1.0.0
 */

(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var timeElements = document.querySelectorAll('.use-ilyes-local-time');

		if (!timeElements || !timeElements.length) {
			return;
		}

		timeElements.forEach(function (el) {
			var utcString = el.getAttribute('data-utc');
			if (!utcString) {
				return;
			}

			var date = new Date(utcString);
			if (isNaN(date.getTime())) {
				return;
			}

			try {
				var formatted = new Intl.DateTimeFormat(navigator.language || 'ar', {
					year: 'numeric',
					month: 'short',
					day: 'numeric',
					hour: '2-digit',
					minute: '2-digit',
					hour12: true
				}).format(date);

				el.textContent = formatted;
			} catch (e) {
				// fallback silently to server time
			}
		});
	});
})();
