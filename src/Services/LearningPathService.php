<?php
/**
 * خدمة مسار التعلم والمتطلبات السابقة وجدولة الدروس (Learning Path Service).
 *
 * تتولى:
 * 1. محرك المتطلبات السابقة للدورات (Course Prerequisites): منع الطالب من بدء الدورة قبل إكمال المتطلب السابق.
 * 2. محرك فتح المحتوى المجدول (Content Drip): فتح الدروس حسب تاريخ محدد، أو بعد X أيام من التسجيل، أو بالتسلسل.
 * 3. صناديق التحكم (Metaboxes) للمدرسين في شاشات تحرير الدورات والدروس.
 *
 * @package UseIlyes\Services
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Integrations\TutorAdapter;

defined('ABSPATH') || exit;

final class LearningPathService {

	/**
	 * تسجيل hooks مسار التعلم.
	 */
	public function register(): void {
		// 1. صناديق التحكم في لوحة الإدارة
		add_action('add_meta_boxes', [$this, 'register_learning_path_metaboxes']);
		add_action('save_post', [$this, 'save_learning_path_meta'], 10, 2);

		// 2. التحقق من شروط المتطلبات السابقة للدورة
		add_filter('the_content', [$this, 'check_and_enforce_course_prerequisites'], 9);

		// 3. التحقق من شروط Content Drip عند فتح الدرس
		add_filter('the_content', [$this, 'check_and_enforce_content_drip'], 8);
	}

	/**
	 * تسجيل صناديق الميتابوكس للدورات والدروس.
	 */
	public function register_learning_path_metaboxes(): void {
		// صندوق المتطلبات السابقة في صفحة الدورة
		add_meta_box(
			'use_ilyes_course_prerequisites_box',
			__('المتطلبات السابقة للدورة (Use Ilyes Prerequisites)', 'use-ilyes'),
			[$this, 'render_course_prerequisites_metabox'],
			'courses',
			'side',
			'default'
		);

		// صندوق فتح المحتوى بالتنقيط في صفحة الدرس
		add_meta_box(
			'use_ilyes_lesson_content_drip_box',
			__('جدولة فتح الدرس (Use Ilyes Content Drip)', 'use-ilyes'),
			[$this, 'render_lesson_content_drip_metabox'],
			'lesson',
			'side',
			'default'
		);
	}

	/**
	 * عرض ميتابوكس المتطلبات السابقة في تحرير الدورة.
	 *
	 * @param \WP_Post $post
	 */
	public function render_course_prerequisites_metabox(\WP_Post $post): void {
		wp_nonce_field('use_ilyes_learning_path_nonce', 'use_ilyes_lp_nonce_field');

		$selected_prereq = (int) get_post_meta($post->ID, '_use_ilyes_prerequisite_course', true);

		// جلب قائمة الدورات الأخرى المنشورة
		$courses = get_posts([
			'post_type'      => 'courses',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'exclude'        => [$post->ID],
			'orderby'        => 'title',
			'order'          => 'ASC',
		]);

		require USE_ILYES_PATH . 'templates/course-prerequisites-metabox.php';
	}

	/**
	 * عرض ميتابوكس Content Drip في تحرير الدرس.
	 *
	 * @param \WP_Post $post
	 */
	public function render_lesson_content_drip_metabox(\WP_Post $post): void {
		wp_nonce_field('use_ilyes_learning_path_nonce', 'use_ilyes_lp_nonce_field');

		$drip_type = get_post_meta($post->ID, '_use_ilyes_drip_type', true) ?: 'none';
		$drip_days = (int) get_post_meta($post->ID, '_use_ilyes_drip_days', true);
		$drip_date = get_post_meta($post->ID, '_use_ilyes_drip_date', true) ?: '';

		require USE_ILYES_PATH . 'templates/lesson-content-drip-metabox.php';
	}

	/**
	 * حفظ بيانات الميتابوكس.
	 *
	 * @param int      $post_id
	 * @param \WP_Post $post
	 */
	public function save_learning_path_meta(int $post_id, \WP_Post $post): void {
		if (!isset($_POST['use_ilyes_lp_nonce_field']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['use_ilyes_lp_nonce_field'])), 'use_ilyes_learning_path_nonce')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		// حفظ متطلب الدورة
		if ('courses' === $post->post_type) {
			$prereq_course_id = absint($_POST['use_ilyes_prerequisite_course'] ?? 0);
			if ($prereq_course_id > 0) {
				update_post_meta($post_id, '_use_ilyes_prerequisite_course', $prereq_course_id);
			} else {
				delete_post_meta($post_id, '_use_ilyes_prerequisite_course');
			}
		}

		// حفظ إعدادات Content Drip للدرس
		if ('lesson' === $post->post_type) {
			$drip_type = sanitize_key($_POST['use_ilyes_drip_type'] ?? 'none');
			$drip_days = absint($_POST['use_ilyes_drip_days'] ?? 0);
			$drip_date = sanitize_text_field(wp_unslash($_POST['use_ilyes_drip_date'] ?? ''));

			update_post_meta($post_id, '_use_ilyes_drip_type', $drip_type);
			update_post_meta($post_id, '_use_ilyes_drip_days', $drip_days);
			update_post_meta($post_id, '_use_ilyes_drip_date', $drip_date);
		}
	}

	/**
	 * فحص وتطبيق شروط المتطلب السابق للدورة.
	 *
	 * @param string $content
	 * @return string
	 */
	public function check_and_enforce_course_prerequisites(string $content): string {
		if (!is_singular('courses') || !in_the_loop() || !is_main_query()) {
			return $content;
		}

		$course_id = get_the_ID();
		if (!$course_id) {
			return $content;
		}

		$prereq_id = (int) get_post_meta($course_id, '_use_ilyes_prerequisite_course', true);
		if ($prereq_id <= 0) {
			return $content;
		}

		$user_id = get_current_user_id();

		// المشرف والمدرس لا يخضعان للقفل
		if (current_user_can('manage_options') || ((int) get_post_field('post_author', $course_id) === $user_id)) {
			return $content;
		}

		$is_completed = self::is_course_completed_by_user($prereq_id, $user_id);

		if (!$is_completed) {
			$prereq_course = get_post($prereq_id);
			$prereq_title  = $prereq_course ? $prereq_course->post_title : __('دورة سابقة', 'use-ilyes');
			$prereq_url    = get_permalink($prereq_id);

			ob_start();
			require USE_ILYES_PATH . 'templates/prerequisite-locked-banner.php';
			$lock_banner = ob_get_clean();

			return $lock_banner . $content;
		}

		return $content;
	}

	/**
	 * فحص وتطبيق شروط Content Drip عند عرض محتوى الدرس.
	 *
	 * @param string $content
	 * @return string
	 */
	public function check_and_enforce_content_drip(string $content): string {
		if (!is_singular('lesson') || !in_the_loop() || !is_main_query()) {
			return $content;
		}

		$lesson_id = get_the_ID();
		if (!$lesson_id) {
			return $content;
		}

		$user_id = get_current_user_id();

		// المشرفين والمدرسين يستثنون
		if (current_user_can('edit_post', $lesson_id)) {
			return $content;
		}

		$drip_check = $this->is_lesson_unlocked_for_student($lesson_id, $user_id);

		if (!$drip_check['unlocked']) {
			$unlock_message = $drip_check['message'];

			ob_start();
			require USE_ILYES_PATH . 'templates/content-drip-locked-banner.php';
			return (string) ob_get_clean();
		}

		return $content;
	}

	/**
	 * التحقق البرمجي مما إذا كان الدرس مفتوحاً للطالب بناءً على قواعد Content Drip.
	 *
	 * @param int $lesson_id
	 * @param int $user_id
	 * @return array{unlocked: bool, message: string}
	 */
	public function is_lesson_unlocked_for_student(int $lesson_id, int $user_id): array {
		if ($user_id <= 0) {
			return [
				'unlocked' => false,
				'message'  => __('يرجى تسجيل الدخول والتسجيل في الدورة للوصول إلى هذا الدرس.', 'use-ilyes'),
			];
		}

		$drip_type = get_post_meta($lesson_id, '_use_ilyes_drip_type', true) ?: 'none';

		if ('none' === $drip_type) {
			return ['unlocked' => true, 'message' => ''];
		}

		$course_id = (int) (function_exists('tutor_utils') ? tutor_utils()->get_course_id_by_subpage($lesson_id) : wp_get_post_parent_id($lesson_id));
		if ($course_id <= 0) {
			$course_id = (int) get_post_meta($lesson_id, '_tutor_course_id_for_lesson', true);
		}

		// 1. نمط التاريخ المحدد (Specific Date)
		if ('specific_date' === $drip_type) {
			$drip_date = (string) get_post_meta($lesson_id, '_use_ilyes_drip_date', true);
			if (!empty($drip_date)) {
				$unlock_ts = strtotime($drip_date);
				if (time() < $unlock_ts) {
					return [
						'unlocked' => false,
						'message'  => sprintf(
							/* translators: %s: Formatted date and time */
							__('🔒 هذا الدرس مجدول وسيتاح تلقائياً في: %s.', 'use-ilyes'),
							wp_date('Y-m-d H:i', $unlock_ts)
						),
					];
				}
			}
		}

		// 2. نمط الأيام بعد التسجيل (Days after enrollment)
		if ('days_after_enrollment' === $drip_type) {
			$drip_days = (int) get_post_meta($lesson_id, '_use_ilyes_drip_days', true);
			if ($drip_days > 0 && $course_id > 0) {
				$enrollment_date = self::get_user_enrollment_date($course_id, $user_id);
				if ($enrollment_date) {
					$unlock_ts = strtotime($enrollment_date) + ($drip_days * DAY_IN_SECONDS);
					if (time() < $unlock_ts) {
						return [
							'unlocked' => false,
							'message'  => sprintf(
								/* translators: 1: Days count, 2: Available date */
								__('🔒 سيتاح هذا الدرس بعد %1$d أيام من تسجيلك (الموعد المتوقع: %2$s).', 'use-ilyes'),
								$drip_days,
								wp_date('Y-m-d', $unlock_ts)
							),
						];
					}
				}
			}
		}

		return ['unlocked' => true, 'message' => ''];
	}

	/**
	 * فحص ما إذا كان المستخدم قد أتم الدورة المحددة.
	 *
	 * @param int $course_id
	 * @param int $user_id
	 * @return bool
	 */
	public static function is_course_completed_by_user(int $course_id, int $user_id): bool {
		if ($user_id <= 0 || $course_id <= 0) {
			return false;
		}

		if (function_exists('tutor_utils') && method_exists(tutor_utils(), 'is_completed_course')) {
			return (bool) tutor_utils()->is_completed_course($course_id, $user_id);
		}

		// فحص بديل عبر سجلات تعليقات إكمال الدورة في WordPress
		global $wpdb;
		$completed = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT comment_ID FROM {$wpdb->comments} 
				WHERE comment_post_ID = %d 
				AND user_id = %d 
				AND comment_type = 'course_completed' 
				LIMIT 1",
				$course_id,
				$user_id
			)
		);

		return !empty($completed);
	}

	/**
	 * استرجاع تاريخ تسجيل الطالب في الدورة.
	 *
	 * @param int $course_id
	 * @param int $user_id
	 * @return string|null
	 */
	private static function get_user_enrollment_date(int $course_id, int $user_id): ?string {
		global $wpdb;
		$date = $wpdb->get_var(
			$wpdb->prepare(
				"SELECT post_date FROM {$wpdb->posts} 
				WHERE post_type = 'tutor_enrolled' 
				AND post_parent = %d 
				AND post_author = %d 
				AND post_status = 'completed' 
				ORDER BY ID DESC LIMIT 1",
				$course_id,
				$user_id
			)
		);

		return $date ?: null;
	}
}
