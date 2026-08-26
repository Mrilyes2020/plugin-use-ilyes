<?php
/**
 * محول دوال ومساعدات Tutor LMS الآمن (Tutor LMS Adapter).
 *
 * يضمن التعامل مع دوال Tutor LMS Free دون التسبب بأي أخطاء Fatal
 * في حال غياب أو تحديث الإضافة.
 *
 * @package UseIlyes\Integrations
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Integrations;

defined('ABSPATH') || exit;

final class TutorAdapter {

	/**
	 * التحقق مما إذا كان الطالب مسجلاً ومقبولاً في المقرر.
	 *
	 * @param int $course_id رقم المقرر
	 * @param int $user_id   رقم المستخدم (الطالب)
	 * @return bool
	 */
	public static function is_user_enrolled(int $course_id, int $user_id): bool {
		if ($user_id <= 0 || $course_id <= 0) {
			return false;
		}

		// استخدام دالة tutils() الرسمية من Tutor LMS
		if (function_exists('tutils') && method_exists(tutils(), 'is_enrolled')) {
			return (bool) tutils()->is_enrolled($course_id, $user_id);
		}

		// فحص مباشر عبر نموذج EnrollmentModel إن وجد
		if (class_exists('TUTOR\\EnrollmentModel') && method_exists('TUTOR\\EnrollmentModel', 'is_enrolled')) {
			return (bool) \TUTOR\EnrollmentModel::is_enrolled($course_id, $user_id);
		}

		// فحص مباشر لقاعدة بيانات WordPress كحل بديل آمن
		global $wpdb;
		$enrolled = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} 
				WHERE post_type = 'tutor_enrolled' 
				AND post_parent = %d 
				AND post_author = %d 
				AND post_status = 'completed' 
				LIMIT 1",
				$course_id,
				$user_id
			)
		);

		return !empty($enrolled);
	}

	/**
	 * جلب المقررات التابعة لمدرس معين.
	 *
	 * @param int $instructor_id
	 * @return list<array{id: int, title: string}>
	 */
	public static function get_instructor_courses(int $instructor_id): array {
		$posts = get_posts([
			'post_type'      => 'courses',
			'post_status'    => 'publish',
			'author'         => $instructor_id,
			'posts_per_page' => -1,
			'orderby'        => 'title',
			'order'          => 'ASC',
		]);

		$courses = [];
		foreach ($posts as $post) {
			$courses[] = [
				'id'    => (int) $post->ID,
				'title' => (string) $post->post_title,
			];
		}

		return $courses;
	}
}
