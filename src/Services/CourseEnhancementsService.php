<?php
/**
 * خدمة تحسينات الدورات والمرفقات والمعاينة المجانية (Course Enhancements Service).
 *
 * تتولى:
 * 1. معاينة الدروس المجانية (Free Course Preview): السماح للزوار بمشاهدة دروس مختارة قبل التسجيل.
 * 2. مرفقات الدروس والدورات (Course Attachments): إضافة ملفات PDF ومستندات قابلة للتحميل للطلاب المسجلين.
 * 3. تفعيل أنواع الأسئلة المتقدمة في الاختبارات (Advanced Quiz Questions).
 *
 * @package UseIlyes\Services
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Integrations\TutorAdapter;

defined('ABSPATH') || exit;

final class CourseEnhancementsService {

	/**
	 * تسجيل hooks التحسينات.
	 */
	public function register(): void {
		// 1. صناديق التحكم بالمعاينة والمرفقات في لوحة الإدارة
		add_action('add_meta_boxes', [$this, 'register_enhancement_metaboxes']);
		add_action('save_post', [$this, 'save_enhancement_meta'], 10, 2);

		// 2. السماح بالمعاينة المجانية للدروس دون اشتراط التسجيل
		add_filter('tutor_is_enrolled', [$this, 'filter_enrollment_for_free_preview'], 10, 3);

		// 3. عرض المرفقات القابلة للتحميل للطلاب المسجلين داخل محتوى الدرس
		add_filter('the_content', [$this, 'render_lesson_attachments_in_content']);

		// 4. تفعيل ودعم أنواع الأسئلة المتقدمة
		add_filter('tutor_get_question_types', [$this, 'enable_advanced_question_types']);
	}

	/**
	 * تسجيل صناديق الميتابوكس للدروس والدورات.
	 */
	public function register_enhancement_metaboxes(): void {
		// صندوق المعاينة والمرفقات في شاشة تحرير الدرس
		add_meta_box(
			'use_ilyes_lesson_preview_attachments_box',
			__('المعاينة والمرفقات (Use Ilyes Preview & Files)', 'use-ilyes'),
			[$this, 'render_lesson_preview_metabox'],
			'lesson',
			'side',
			'default'
		);
	}

	/**
	 * عرض الميتابوكس في شاشة تحرير الدرس.
	 *
	 * @param \WP_Post $post
	 */
	public function render_lesson_preview_metabox(\WP_Post $post): void {
		wp_nonce_field('use_ilyes_enhancements_nonce', 'use_ilyes_enh_nonce_field');

		$is_preview   = (bool) get_post_meta($post->ID, '_use_ilyes_is_free_preview', true);
		$attach_url   = (string) get_post_meta($post->ID, '_use_ilyes_attachment_url', true);
		$attach_title = (string) get_post_meta($post->ID, '_use_ilyes_attachment_title', true);

		require USE_ILYES_PATH . 'templates/lesson-preview-metabox.php';
	}

	/**
	 * حفظ بيانات المعاينة والمرفقات.
	 *
	 * @param int      $post_id
	 * @param \WP_Post $post
	 */
	public function save_enhancement_meta(int $post_id, \WP_Post $post): void {
		if (!isset($_POST['use_ilyes_enh_nonce_field']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['use_ilyes_enh_nonce_field'])), 'use_ilyes_enhancements_nonce')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if ('lesson' !== $post->post_type || !current_user_can('edit_post', $post_id)) {
			return;
		}

		$is_preview   = !empty($_POST['use_ilyes_is_free_preview']);
		$attach_url   = esc_url_raw(wp_unslash($_POST['use_ilyes_attachment_url'] ?? ''));
		$attach_title = sanitize_text_field(wp_unslash($_POST['use_ilyes_attachment_title'] ?? ''));

		update_post_meta($post_id, '_use_ilyes_is_free_preview', $is_preview ? '1' : '0');
		update_post_meta($post_id, '_use_ilyes_attachment_url', $attach_url);
		update_post_meta($post_id, '_use_ilyes_attachment_title', $attach_title);
	}

	/**
	 * تجاوز فحص التسجيل إذا كان الدرس مخصصاً كمعاينة مجانية.
	 *
	 * @param bool $is_enrolled
	 * @param int  $course_id
	 * @param int  $user_id
	 * @return bool
	 */
	public function filter_enrollment_for_free_preview(bool $is_enrolled, int $course_id = 0, int $user_id = 0): bool {
		if ($is_enrolled) {
			return true;
		}

		// إذا كنا في صفحة درس مخصص كمعاينة مجانية
		if (is_singular('lesson')) {
			$lesson_id = get_the_ID();
			if ($lesson_id && '1' === (string) get_post_meta($lesson_id, '_use_ilyes_is_free_preview', true)) {
				return true;
			}
		}

		return $is_enrolled;
	}

	/**
	 * عرض المرفقات في صفحة الدرس للطلاب المسجلين.
	 *
	 * @param string $content
	 * @return string
	 */
	public function render_lesson_attachments_in_content(string $content): string {
		if (!is_singular('lesson') || !in_the_loop() || !is_main_query()) {
			return $content;
		}

		$lesson_id = get_the_ID();
		if (!$lesson_id) {
			return $content;
		}

		$attach_url   = (string) get_post_meta($lesson_id, '_use_ilyes_attachment_url', true);
		$attach_title = (string) get_post_meta($lesson_id, '_use_ilyes_attachment_title', true);

		if (empty($attach_url)) {
			return $content;
		}

		$user_id   = get_current_user_id();
		$course_id = (int) (function_exists('tutor_utils') ? tutor_utils()->get_course_id_by_subpage($lesson_id) : wp_get_post_parent_id($lesson_id));

		$is_enrolled = ($user_id > 0 && TutorAdapter::is_user_enrolled($course_id, $user_id)) || current_user_can('edit_post', $lesson_id);

		ob_start();
		require USE_ILYES_PATH . 'templates/lesson-attachments-box.php';
		$attachments_html = ob_get_clean();

		return $content . $attachments_html;
	}

	/**
	 * تفعيل أنواع الأسئلة المتقدمة في فلاتر Tutor LMS.
	 *
	 * @param array<string, array<string, mixed>> $types
	 * @return array<string, array<string, mixed>>
	 */
	public function enable_advanced_question_types(array $types): array {
		$unlocked_types = ['short_answer', 'matching', 'image_matching', 'image_answering', 'ordering'];

		foreach ($unlocked_types as $t) {
			if (isset($types[$t])) {
				$types[$t]['is_pro'] = false;
			}
		}

		return $types;
	}
}
