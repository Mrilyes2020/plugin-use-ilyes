<?php
/**
 * كاشف صفحات Tutor LMS لنظام ReadyLaunch.
 *
 * يصنف نوع الصفحة الحالية لتمكين ReadyLaunch من الاستيلاء أو التنسيق بدقة.
 * يتم التقييم فقط بعد تهيئة استعلام WordPress (في template_include أو bb_is_readylaunch_enabled_for_page).
 *
 * @package UseIlyes\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\ReadyLaunch;

defined('ABSPATH') || exit;

final class PageDetector {

	private static ?bool $cached_is_archive = null;
	private static ?bool $cached_is_single = null;
	private static ?bool $cached_is_learning = null;
	private static ?bool $cached_is_dashboard = null;
	private static ?string $cached_type = null;

	/**
	 * التحقق مما إذا كانت الصفحة الحالية أرشيف دورات Tutor LMS.
	 *
	 * يشمل: صفحة أرشيف post_type = courses، وتصنيفات الدورات course-category، والوسوم.
	 *
	 * @return bool
	 */
	public static function is_course_archive(): bool {
		if (null !== self::$cached_is_archive) {
			return self::$cached_is_archive;
		}

		if (!function_exists('tutor')) {
			self::$cached_is_archive = false;
			return false;
		}

		$course_post_type = tutor()->course_post_type ?? 'courses';

		$is_archive = is_post_type_archive($course_post_type)
			|| is_tax('course-category')
			|| is_tax('course-tag')
			|| (function_exists('tutor_utils') && (bool) get_query_var('course-category'));

		// فحص صفحة الدورات المحددة في إعدادات Tutor LMS
		if (!$is_archive && function_exists('tutor_utils')) {
			$courses_page_id = (int) tutor_utils()->get_option('courses_page_id', 0);
			if ($courses_page_id > 0 && is_page($courses_page_id)) {
				$is_archive = true;
			}
		}

		self::$cached_is_archive = $is_archive;
		return $is_archive;
	}

	/**
	 * التحقق مما إذا كانت الصفحة الحالية صفحة دورة مفردة (Single Course) وليست داخل مشغل الدروس.
	 *
	 * @return bool
	 */
	public static function is_single_course(): bool {
		if (null !== self::$cached_is_single) {
			return self::$cached_is_single;
		}

		if (!function_exists('tutor')) {
			self::$cached_is_single = false;
			return false;
		}

		$course_post_type = tutor()->course_post_type ?? 'courses';

		// إذا كنا داخل مشغل الدروس Learning Area فليست صفحة دورة رئيسية
		if (self::is_learning_area()) {
			self::$cached_is_single = false;
			return false;
		}

		$is_single = is_singular($course_post_type);

		self::$cached_is_single = $is_single;
		return $is_single;
	}

	/**
	 * التحقق مما إذا كانت الصفحة الحالية مشغل تعلّم (Learning Area) للدروس أو الاختبارات أو الواجبات.
	 *
	 * @return bool
	 */
	public static function is_learning_area(): bool {
		if (null !== self::$cached_is_learning) {
			return self::$cached_is_learning;
		}

		if (!function_exists('tutor_utils')) {
			self::$cached_is_learning = false;
			return false;
		}

		self::$cached_is_learning = (bool) tutor_utils()->is_learning_area();
		return self::$cached_is_learning;
	}

	/**
	 * التحقق مما إذا كان Tutor LMS يستخدم وضع التعلّم التقليدي القديم (Legacy Learning Mode).
	 *
	 * @return bool
	 */
	public static function is_legacy_learning_mode(): bool {
		if (!function_exists('tutor_utils')) {
			return false;
		}

		return (bool) tutor_utils()->is_legacy_learning_mode();
	}

	/**
	 * التحقق مما إذا كانت الصفحة الحالية لوحة تحكم الطالب أو المدرس في Tutor LMS.
	 *
	 * @return bool
	 */
	public static function is_dashboard(): bool {
		if (null !== self::$cached_is_dashboard) {
			return self::$cached_is_dashboard;
		}

		if (!function_exists('tutor_utils')) {
			self::$cached_is_dashboard = false;
			return false;
		}

		self::$cached_is_dashboard = (bool) tutor_utils()->is_tutor_frontend_dashboard();
		return self::$cached_is_dashboard;
	}

	/**
	 * تحديد النوع النصي للصفحة الحالية.
	 *
	 * @return string 'archive'|'single_course'|'learning_area'|'dashboard'|''
	 */
	public static function current_type(): string {
		if (null !== self::$cached_type) {
			return self::$cached_type;
		}

		if (self::is_learning_area()) {
			self::$cached_type = 'learning_area';
		} elseif (self::is_single_course()) {
			self::$cached_type = 'single_course';
		} elseif (self::is_course_archive()) {
			self::$cached_type = 'archive';
		} elseif (self::is_dashboard()) {
			self::$cached_type = 'dashboard';
		} else {
			self::$cached_type = '';
		}

		return self::$cached_type;
	}

	/**
	 * تفريغ الذاكرة المخبأة للفحوصات (مفيد في الاختبارات أو التبديل الديناميكي).
	 */
	public static function reset_cache(): void {
		self::$cached_is_archive   = null;
		self::$cached_is_single    = null;
		self::$cached_is_learning  = null;
		self::$cached_is_dashboard = null;
		self::$cached_type         = null;
	}
}
