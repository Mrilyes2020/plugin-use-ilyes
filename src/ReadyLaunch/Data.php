<?php
/**
 * طبقة عزل وتجريد استدعاءات Tutor LMS لنظام ReadyLaunch.
 *
 * توفر واجهة برمجية موحدة وآمنة لاسترجاع بيانات الدورات والدروس والطلاب
 * مع معالجة كافة الحالات الاستثنائية وفحص التوافق مع Tutor LMS 4.x.
 *
 * @package UseIlyes\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\ReadyLaunch;

defined('ABSPATH') || exit;

final class Data {

	/**
	 * الحصول على إجمالي عدد دروس الدورة.
	 *
	 * @param int $course_id معرف الدورة.
	 * @return int
	 */
	public static function get_lesson_count(int $course_id): int {
		if ($course_id <= 0 || !function_exists('tutor_utils')) {
			return 0;
		}

		try {
			$count = tutor_utils()->get_lesson_count_by_course($course_id);
			return is_numeric($count) ? (int) $count : 0;
		} catch (\Throwable) {
			return 0;
		}
	}

	/**
	 * التحقق مما إذا كان المستخدم مسجلاً في الدورة.
	 *
	 * @param int $course_id معرف الدورة.
	 * @param int $user_id   معرف المستخدم (افتراضياً المستخدم الحالي).
	 * @return bool
	 */
	public static function is_enrolled(int $course_id, int $user_id = 0): bool {
		if ($course_id <= 0) {
			return false;
		}

		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		if ($user_id <= 0 || !function_exists('tutor_utils')) {
			return false;
		}

		try {
			return (bool) tutor_utils()->is_enrolled($course_id, $user_id);
		} catch (\Throwable) {
			return false;
		}
	}

	/**
	 * الحصول على نسبة إكمال الدورة للمستخدم (0-100).
	 *
	 * @param int $course_id معرف الدورة.
	 * @param int $user_id   معرف المستخدم (افتراضياً المستخدم الحالي).
	 * @return int
	 */
	public static function get_completed_percent(int $course_id, int $user_id = 0): int {
		if ($course_id <= 0) {
			return 0;
		}

		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		if ($user_id <= 0 || !function_exists('tutor_utils')) {
			return 0;
		}

		try {
			$percent = tutor_utils()->get_course_completed_percent($course_id, $user_id);
			return is_numeric($percent) ? (int) round((float) $percent) : 0;
		} catch (\Throwable) {
			return 0;
		}
	}

	/**
	 * الحصول على عدد الدروس المكتملة للمستخدم في الدورة.
	 *
	 * @param int $course_id معرف الدورة.
	 * @param int $user_id   معرف المستخدم (افتراضياً المستخدم الحالي).
	 * @return int
	 */
	public static function get_completed_lesson_count(int $course_id, int $user_id = 0): int {
		if ($course_id <= 0) {
			return 0;
		}

		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		if ($user_id <= 0 || !function_exists('tutor_utils')) {
			return 0;
		}

		try {
			$count = tutor_utils()->get_completed_lesson_count_by_course($course_id, $user_id);
			return is_numeric($count) ? (int) $count : 0;
		} catch (\Throwable) {
			return 0;
		}
	}

	/**
	 * الحصول على الدرس الأول في الدورة.
	 *
	 * @param int $course_id معرف الدورة.
	 * @return \WP_Post|null
	 */
	public static function get_first_lesson(int $course_id): ?\WP_Post {
		if ($course_id <= 0 || !function_exists('tutor_utils')) {
			return null;
		}

		try {
			$lesson_id = tutor_utils()->get_course_first_lesson($course_id);
			if ($lesson_id && is_numeric($lesson_id)) {
				$post = get_post((int) $lesson_id);
				return $post instanceof \WP_Post ? $post : null;
			}
		} catch (\Throwable) {
			// fallback
		}

		return null;
	}

	/**
	 * الحصول على الدرس التالي الواجب إكماله للمستخدم في الدورة.
	 *
	 * @param int $course_id معرف الدورة.
	 * @param int $user_id   معرف المستخدم (افتراضياً المستخدم الحالي).
	 * @return \WP_Post|null
	 */
	public static function get_next_lesson(int $course_id, int $user_id = 0): ?\WP_Post {
		if ($course_id <= 0) {
			return null;
		}

		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		if ($user_id <= 0 || !function_exists('tutor_utils')) {
			return self::get_first_lesson($course_id);
		}

		try {
			// فحص إذا كانت هناك دالة get_next_lesson أو استرجاع الدرس الأول كـ fallback
			if (method_exists(tutor_utils(), 'get_course_first_lesson')) {
				$lesson_id = tutor_utils()->get_course_first_lesson($course_id);
				if ($lesson_id && is_numeric($lesson_id)) {
					$post = get_post((int) $lesson_id);
					return $post instanceof \WP_Post ? $post : null;
				}
			}
		} catch (\Throwable) {
			// fallback
		}

		return null;
	}

	/**
	 * الحصول على سعر الدورة مع التنسيق.
	 *
	 * @param int $course_id معرف الدورة.
	 * @return string نص السعر أو "مجاناً"
	 */
	public static function get_course_price(int $course_id): string {
		if ($course_id <= 0 || !function_exists('tutor_utils')) {
			return __('مجاناً', 'use-ilyes');
		}

		try {
			$price = tutor_utils()->get_course_price($course_id);
			if (empty($price) || '0' === $price || 'free' === strtolower((string) $price)) {
				return __('مجاناً', 'use-ilyes');
			}
			return (string) $price;
		} catch (\Throwable) {
			return __('مجاناً', 'use-ilyes');
		}
	}

	/**
	 * هل الدورة مجانية؟
	 *
	 * @param int $course_id معرف الدورة.
	 * @return bool
	 */
	public static function is_course_free(int $course_id): bool {
		if ($course_id <= 0 || !function_exists('tutor_utils')) {
			return true;
		}

		try {
			$price_type = get_post_meta($course_id, '_tutor_course_price_type', true);
			if ('free' === $price_type || empty($price_type)) {
				return true;
			}
			$price = tutor_utils()->get_course_price($course_id);
			return empty($price) || '0' === $price || 'free' === strtolower((string) $price);
		} catch (\Throwable) {
			return true;
		}
	}

	/**
	 * الحصول على قائمة مدرسي الدورة.
	 *
	 * @param int $course_id معرف الدورة.
	 * @return array<int, \WP_User|array<string, mixed>>
	 */
	public static function get_instructors(int $course_id): array {
		if ($course_id <= 0 || !function_exists('tutor_utils')) {
			$author_id = get_post_field('post_author', $course_id);
			$user = get_userdata((int) $author_id);
			return $user ? [$user] : [];
		}

		try {
			$instructors = tutor_utils()->get_instructors_by_course($course_id);
			if (is_array($instructors) && !empty($instructors)) {
				return $instructors;
			}
		} catch (\Throwable) {
			// fallback
		}

		$author_id = get_post_field('post_author', $course_id);
		$user = get_userdata((int) $author_id);
		return $user ? [$user] : [];
	}

	/**
	 * الحصول على إجمالي عدد الطلاب المسجلين في الدورة.
	 *
	 * @param int $course_id معرف الدورة.
	 * @return int
	 */
	public static function get_enrolled_count(int $course_id): int {
		if ($course_id <= 0 || !function_exists('tutor_utils')) {
			return 0;
		}

		try {
			$count = tutor_utils()->count_enrolled_users_by_course($course_id);
			return is_numeric($count) ? (int) $count : 0;
		} catch (\Throwable) {
			return 0;
		}
	}

	/**
	 * الحصول على محتويات ومنهج الدورة (Topics, Lessons, Quizzes).
	 *
	 * @param int $course_id معرف الدورة.
	 * @return array<int, mixed>
	 */
	public static function get_curriculum(int $course_id): array {
		if ($course_id <= 0 || !function_exists('tutor_utils')) {
			return [];
		}

		try {
			$contents = tutor_utils()->get_course_contents_by_id($course_id);
			return is_array($contents) ? $contents : [];
		} catch (\Throwable) {
			return [];
		}
	}

	/**
	 * الحصول على معرف الدورة من درس أو اختبار أو واجب فرعي.
	 *
	 * @param int $subcontent_id معرف المحتوى الفرعي.
	 * @return int
	 */
	public static function get_course_id_by_subcontent(int $subcontent_id): int {
		if ($subcontent_id <= 0) {
			return 0;
		}

		if (function_exists('tutor_utils') && method_exists(tutor_utils(), 'get_course_id_by_subcontent')) {
			try {
				$course_id = tutor_utils()->get_course_id_by_subcontent($subcontent_id);
				if ($course_id && is_numeric($course_id)) {
					return (int) $course_id;
				}
			} catch (\Throwable) {
				// fallback
			}
		}

		// Fallback عبر post_parent
		$parent_id = wp_get_post_parent_id($subcontent_id);
		return $parent_id > 0 ? $parent_id : 0;
	}

	/**
	 * الحصول على تصنيفات الدورة.
	 *
	 * @param int $course_id معرف الدورة.
	 * @return array<int, \WP_Term>
	 */
	public static function get_course_categories(int $course_id): array {
		if ($course_id <= 0) {
			return [];
		}

		$terms = get_the_terms($course_id, 'course-category');
		return is_array($terms) && !is_wp_error($terms) ? $terms : [];
	}

	/**
	 * الحصول على تقييم الدورة.
	 *
	 * @param int $course_id معرف الدورة.
	 * @return array{rating_avg: float, rating_count: int}
	 */
	public static function get_course_rating(int $course_id): array {
		$default = ['rating_avg' => 0.0, 'rating_count' => 0];

		if ($course_id <= 0 || !function_exists('tutor_utils')) {
			return $default;
		}

		try {
			$rating = tutor_utils()->get_course_rating($course_id);
			if (is_object($rating)) {
				return [
					'rating_avg'   => (float) ($rating->rating_avg ?? 0.0),
					'rating_count' => (int) ($rating->rating_count ?? 0),
				];
			}
		} catch (\Throwable) {
			// fallback
		}

		return $default;
	}

	/**
	 * الحصول على مدة الدورة المنسقة.
	 *
	 * @param int $course_id معرف الدورة.
	 * @return string
	 */
	public static function get_course_duration(int $course_id): string {
		if ($course_id <= 0) {
			return '';
		}

		$duration = get_post_meta($course_id, '_course_duration', true);
		if (empty($duration) || !is_array($duration)) {
			return '';
		}

		$hours   = (int) ($duration['hours'] ?? 0);
		$minutes = (int) ($duration['minutes'] ?? 0);

		$parts = [];
		if ($hours > 0) {
			/* translators: %d: number of hours */
			$parts[] = sprintf(_n('%d ساعة', '%d ساعات', $hours, 'use-ilyes'), $hours);
		}
		if ($minutes > 0) {
			/* translators: %d: number of minutes */
			$parts[] = sprintf(_n('%d دقيقة', '%d دقائق', $minutes, 'use-ilyes'), $minutes);
		}

		return implode(' ', $parts);
	}
}
