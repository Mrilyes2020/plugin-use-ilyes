/**
 * Use Ilyes — Video Watch Time Tracker
 *
 * Real-time video engagement & watch time tracking with tab visibility awareness,
 * 30-second heartbeats, and navigator.sendBeacon unload resilience.
 *
 * @package UseIlyes
 * @since   1.4.0
 */

(function () {
	'use strict';

	var config = window.useIlyesWatchConfig;
	if (!config || !config.userId || !config.lessonId) {
		return;
	}

	var accumulatedSeconds = 0;
	var isPlaying = false;
	var tickerInterval = null;

	/**
	 * إرسال نبضة الثواني عبر AJAX.
	 *
	 * @param {number} secondsToSend
	 * @param {boolean} isBeacon
	 */
	function dispatchHeartbeat(secondsToSend, isBeacon) {
		if (secondsToSend <= 0) return;
		var safeSeconds = Math.min(35, secondsToSend);

		var formData = new FormData();
		formData.append('action', 'use_ilyes_track_watch_time');
		formData.append('nonce', config.nonce);
		formData.append('user_id', config.userId);
		formData.append('lesson_id', config.lessonId);
		formData.append('course_id', config.courseId);
		formData.append('seconds', safeSeconds);

		if (isBeacon && navigator.sendBeacon) {
			navigator.sendBeacon(config.ajaxUrl, formData);
			return;
		}

		fetch(config.ajaxUrl, {
			method: 'POST',
			body: formData,
			credentials: 'same-origin'
		}).catch(function () {});
	}

	/**
	 * تشغيل العداد عند استمرار تشغيل الفيديو وظهور التبويب.
	 */
	function startTicker() {
		if (tickerInterval) return;

		tickerInterval = setInterval(function () {
			if (isPlaying && !document.hidden) {
				accumulatedSeconds++;

				if (accumulatedSeconds >= (config.heartbeat || 30)) {
					dispatchHeartbeat(accumulatedSeconds, false);
					accumulatedSeconds = 0;
				}
			}
		}, 1000);
	}

	/**
	 * إيقاف العداد مؤقتاً.
	 */
	function stopTicker() {
		if (tickerInterval) {
			clearInterval(tickerInterval);
			tickerInterval = null;
		}
	}

	/**
	 * ربط الأحداث بمشغلات الفيديو في الصفحة.
	 */
	function bindPlayerEvents() {
		var videos = document.querySelectorAll('video');

		videos.forEach(function (video) {
			video.addEventListener('play', function () {
				isPlaying = true;
				startTicker();
			});

			video.addEventListener('playing', function () {
				isPlaying = true;
				startTicker();
			});

			video.addEventListener('pause', function () {
				isPlaying = false;
			});

			video.addEventListener('ended', function () {
				isPlaying = false;
				if (accumulatedSeconds > 0) {
					dispatchHeartbeat(accumulatedSeconds, false);
					accumulatedSeconds = 0;
				}
			});

			video.addEventListener('waiting', function () {
				isPlaying = false;
			});
		});

		// مراقبة أحداث Plyr إن وجدت
		document.addEventListener('plyr:play', function () {
			isPlaying = true;
			startTicker();
		});

		document.addEventListener('plyr:pause', function () {
			isPlaying = false;
		});

		document.addEventListener('plyr:ended', function () {
			isPlaying = false;
			if (accumulatedSeconds > 0) {
				dispatchHeartbeat(accumulatedSeconds, false);
				accumulatedSeconds = 0;
			}
		});
	}

	// إيقاف الاحتساب فور إخفاء أو تصغير التبويب (Tab Visibility)
	document.addEventListener('visibilitychange', function () {
		if (document.hidden) {
			isPlaying = false;
		}
	});

	// إرسال الثواني المتبقية قبل مغادرة الصفحة (Beacon)
	window.addEventListener('beforeunload', function () {
		if (accumulatedSeconds > 0) {
			dispatchHeartbeat(accumulatedSeconds, true);
			accumulatedSeconds = 0;
		}
	});

	window.addEventListener('pagehide', function () {
		if (accumulatedSeconds > 0) {
			dispatchHeartbeat(accumulatedSeconds, true);
			accumulatedSeconds = 0;
		}
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', bindPlayerEvents);
	} else {
		bindPlayerEvents();
	}
})();
