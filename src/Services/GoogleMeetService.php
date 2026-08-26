<?php
/**
 * خدمة تكامل جلسات Google Meet المباشرة (Google Meet Integration Service).
 *
 * تتولى:
 * 1. تمكين الأساتذة من ربط جلسات Google Meet المباشرة بالدورات والدروس.
 * 2. تأمين وحماية روابط الاجتماع بحيث تظهر فقط للطلاب المسجلين.
 * 3. إظهار بطاقة تفاعلية للجلسة المباشرة مع التوقيت وزر الانضمام السريع.
 *
 * @package UseIlyes\Services
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Integrations\TutorAdapter;

defined('ABSPATH') || exit;

final class GoogleMeetService {

	/**
	 * تسجيل hooks خدمة Google Meet.
	 */
	public function register(): void {
		// 1. تسجيل صندوق الميتابوكس في شاشات تحرير الدورات والدروس
		add_action('add_meta_boxes', [$this, 'register_google_meet_metaboxes']);
		add_action('save_post', [$this, 'save_google_meet_meta'], 10, 2);

		// 2. عرض كارت Google Meet داخل محتوى الدرس أو الدورة للطلاب المسجلين
		add_filter('the_content', [$this, 'render_google_meet_card_in_content']);
	}

	/**
	 * تسجيل صناديق الميتابوكس.
	 */
	public function register_google_meet_metaboxes(): void {
		$screens = ['courses', 'lesson'];
		foreach ($screens as $screen) {
			add_meta_box(
				'use_ilyes_google_meet_box',
				__('جلسة Google Meet المباشرة (Use Ilyes Google Meet)', 'use-ilyes'),
				[$this, 'render_google_meet_metabox'],
				$screen,
				'side',
				'default'
			);
		}
	}

	/**
	 * عرض الميتابوكس.
	 *
	 * @param \WP_Post $post
	 */
	public function render_google_meet_metabox(\WP_Post $post): void {
		wp_nonce_field('use_ilyes_google_meet_nonce', 'use_ilyes_meet_nonce_field');

		$meet_url  = (string) get_post_meta($post->ID, '_use_ilyes_google_meet_url', true);
		$meet_time = (string) get_post_meta($post->ID, '_use_ilyes_google_meet_time', true);
		$meet_note = (string) get_post_meta($post->ID, '_use_ilyes_google_meet_note', true);

		require USE_ILYES_PATH . 'templates/google-meet-metabox.php';
	}

	/**
	 * حفظ بيانات Google Meet.
	 *
	 * @param int      $post_id
	 * @param \WP_Post $post
	 */
	public function save_google_meet_meta(int $post_id, \WP_Post $post): void {
		if (!isset($_POST['use_ilyes_meet_nonce_field']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['use_ilyes_meet_nonce_field'])), 'use_ilyes_google_meet_nonce')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (!in_array($post->post_type, ['courses', 'lesson'], true) || !current_user_can('edit_post', $post_id)) {
			return;
		}

		$meet_url  = esc_url_raw(wp_unslash($_POST['use_ilyes_google_meet_url'] ?? ''));
		$meet_time = sanitize_text_field(wp_unslash($_POST['use_ilyes_google_meet_time'] ?? ''));
		$meet_note = sanitize_text_field(wp_unslash($_POST['use_ilyes_google_meet_note'] ?? ''));

		if (!empty($meet_url)) {
			update_post_meta($post_id, '_use_ilyes_google_meet_url', $meet_url);
			update_post_meta($post_id, '_use_ilyes_google_meet_time', $meet_time);
			update_post_meta($post_id, '_use_ilyes_google_meet_note', $meet_note);
		} else {
			delete_post_meta($post_id, '_use_ilyes_google_meet_url');
			delete_post_meta($post_id, '_use_ilyes_google_meet_time');
			delete_post_meta($post_id, '_use_ilyes_google_meet_note');
		}
	}

	/**
	 * عرض بطاقة جلسة Google Meet في المحتوى للطلاب المسجلين.
	 *
	 * @param string $content
	 * @return string
	 */
	public function render_google_meet_card_in_content(string $content): string {
		if (!is_singular(['courses', 'lesson']) || !in_the_loop() || !is_main_query()) {
			return $content;
		}

		$post_id = get_the_ID();
		if (!$post_id) {
			return $content;
		}

		$meet_url = (string) get_post_meta($post_id, '_use_ilyes_google_meet_url', true);
		if (empty($meet_url)) {
			return $content;
		}

		$user_id   = get_current_user_id();
		$course_id = ('courses' === get_post_type($post_id))
			? $post_id
			: (int) (function_exists('tutor_utils') ? tutor_utils()->get_course_id_by_subpage($post_id) : wp_get_post_parent_id($post_id));

		$is_enrolled = ($user_id > 0 && TutorAdapter::is_user_enrolled($course_id, $user_id)) || current_user_can('edit_post', $post_id);
		$meet_time   = (string) get_post_meta($post_id, '_use_ilyes_google_meet_time', true);
		$meet_note   = (string) get_post_meta($post_id, '_use_ilyes_google_meet_note', true);

		ob_start();
		require USE_ILYES_PATH . 'templates/google-meet-card.php';
		$meet_html = ob_get_clean();

		return $content . $meet_html;
	}
}
