<?php
/**
 * خدمة تتبع دقائق وثواني المشاهدة ومكافحة الغش (Watch Time Tracking & Anti-Cheat Service).
 *
 * تتولى:
 * 1. استقبال نبضات المشاهدة الدورية (Watch Time Heartbeats) والتحقق من سقف الثواني (Anti-Cheat <= 35s).
 * 2. التحقق الصارم من تسجيل الطالب في الدورة والتحقق من Nonce و IDOR.
 * 3. تراكم وتجميع الثواني وتوليد إحصائيات المنصة المجمعة (Platform Watch Minutes).
 * 4. دعم حمولات navigator.sendBeacon عند إغلاق أو مغادرة الصفحة.
 *
 * @package UseIlyes\Services
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

use UseIlyes\Repositories\WatchTimeRepository;

final class WatchTimeService {

	private WatchTimeRepository $repository;
	private const MAX_HEARTBEAT_SECONDS = 35;

	public function __construct(?WatchTimeRepository $repository = null) {
		$this->repository = $repository ?? new WatchTimeRepository();
	}

	/**
	 * تسجيل الخطافات ونقاط النهاية.
	 */
	public function register(): void {
		// AJAX: استقبال نبضة تتبع المشاهدة
		add_action('wp_ajax_use_ilyes_track_watch_time', [$this, 'ajax_track_watch_time']);

		// تحميل أصول التتبع في صفحات الدروس
		add_action('wp_enqueue_scripts', [$this, 'enqueue_tracker_assets']);
	}

	/**
	 * تحميل سكريبت التتبع في صفحات الدروس والمشغلات.
	 */
	public function enqueue_tracker_assets(): void {
		if (!is_user_logged_in()) {
			return;
		}

		$is_learning_page = is_singular(['courses', 'lesson', 'tutor_assignments'])
			|| (function_exists('tutor_utils') && tutor_utils()->is_tutor_frontend_dashboard());

		if (!$is_learning_page) {
			return;
		}

		$lesson_id = get_the_ID();
		$course_id = (int) get_post_meta($lesson_id, '_tutor_course_id_for_lesson', true);
		if (0 === $course_id) {
			$course_id = (int) wp_get_post_parent_id($lesson_id);
		}

		$version = defined('USE_ILYES_VERSION') ? USE_ILYES_VERSION : '1.4.0';

		wp_enqueue_script(
			'use-ilyes-watch-tracker',
			USE_ILYES_URL . 'assets/js/watch-tracker.js',
			[],
			$version,
			true
		);

		wp_localize_script(
			'use-ilyes-watch-tracker',
			'useIlyesWatchConfig',
			[
				'ajaxUrl'   => admin_url('admin-ajax.php'),
				'nonce'     => wp_create_nonce('use_ilyes_watch_tracking'),
				'userId'    => get_current_user_id(),
				'lessonId'  => $lesson_id,
				'courseId'  => $course_id,
				'heartbeat' => 30, // 30 seconds interval
			]
		);
	}

	/**
	 * معالج AJAX لنبضات المشاهدة مع تدابير مكافحة الغش (Anti-Cheat).
	 */
	public function ajax_track_watch_time(): void {
		// 1. فحص الـ Nonce
		check_ajax_referer('use_ilyes_watch_tracking', 'nonce');

		// 2. فحص الصلاحية وتسجيل الدخول
		if (!is_user_logged_in() || !current_user_can('read')) {
			wp_send_json_error(['message' => __('غير مصرح بالوصول.', 'use-ilyes')], 401);
		}

		$current_user_id = get_current_user_id();
		$claimed_user_id = absint($_POST['user_id'] ?? 0);
		$lesson_id       = absint($_POST['lesson_id'] ?? 0);
		$course_id       = absint($_POST['course_id'] ?? 0);
		$seconds         = absint($_POST['seconds'] ?? 0);

		// 3. منع انتحال الهوية (IDOR Protection)
		if ($current_user_id !== $claimed_user_id || 0 === $lesson_id) {
			wp_send_json_error(['message' => __('بيانات مستخدم غير متطابقة.', 'use-ilyes')], 403);
		}

		// 4. فحص مكافحة الغش (Anti-Cheat): الحد الأقصى للثواني في النبضة الواحدة هو 35 ثانية
		if ($seconds <= 0 || $seconds > self::MAX_HEARTBEAT_SECONDS) {
			wp_send_json_error(['message' => __('حمولة زمنية غير مقبولة.', 'use-ilyes')], 400);
		}

		// 5. التحقق من قيد الطالب بالدورة
		if ($course_id > 0 && function_exists('tutor_utils')) {
			$is_enrolled = tutor_utils()->is_enrolled($course_id, $current_user_id);
			$is_admin    = current_user_can('manage_options');

			if (!$is_enrolled && !$is_admin) {
				wp_send_json_error(['message' => __('الطالب غير مسجل في هذه الدورة.', 'use-ilyes')], 403);
			}
		}

		// 6. تراكم الثواني في قاعدة البيانات
		$updated_lesson_seconds = $this->repository->upsert_watch_seconds(
			$current_user_id,
			$lesson_id,
			$course_id,
			$seconds
		);

		$total_user_seconds = $this->repository->get_user_total_seconds($current_user_id, $course_id);

		// إبطال كاش إجمالي دقائق المنصة
		delete_transient('use_ilyes_platform_watch_minutes');

		// 7. إطلاق الحدث لتحديث النقاط إن استحق
		do_action('use_ilyes_watch_time_updated', $current_user_id, $course_id, $total_user_seconds, $seconds);

		wp_send_json_success([
			'lesson_seconds' => $updated_lesson_seconds,
			'total_seconds'  => $total_user_seconds,
		]);
	}

	/**
	 * جلب إجمالي دقائق المشاهدة للمنصة بالكامل مع التخزين المؤقت (Transients).
	 *
	 * @return int
	 */
	public function get_platform_total_minutes(): int {
		$cached = get_transient('use_ilyes_platform_watch_minutes');
		if (false !== $cached && is_numeric($cached)) {
			return (int) $cached;
		}

		$total_seconds = $this->repository->get_platform_total_seconds();
		$minutes = (int) floor($total_seconds / 60);

		set_transient('use_ilyes_platform_watch_minutes', $minutes, 15 * MINUTE_IN_SECONDS);
		return $minutes;
	}
}
