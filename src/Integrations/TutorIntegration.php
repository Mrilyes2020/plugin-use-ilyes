<?php
/**
 * تكامل Tutor LMS Free الكامل.
 *
 * يوفر:
 * 1. تبويب "اجتماعات Zoom" في لوحة تحكم المدرس (Tutor Frontend Dashboard)
 * 2. صندوق معلومات (Metabox) في شاشات تحرير المقررات والدروس
 * 3. حماية الاجتماعات بحيث يراها وينضم إليها الطالب المسجل فقط
 *
 * @package UseIlyes\Integrations
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Integrations;

use UseIlyes\Contracts\IntegrationInterface;
use UseIlyes\Repositories\MeetingRepository;
use UseIlyes\Services\MeetingService;

defined('ABSPATH') || exit;

final class TutorIntegration implements IntegrationInterface {

	private MeetingRepository $repository;
	private MeetingService $service;

	public function __construct() {
		$this->repository = new MeetingRepository();
		$this->service    = new MeetingService($this->repository);
	}

	/**
	 * @inheritDoc
	 */
	public function is_available(): bool {
		return defined('TUTOR_VERSION') || class_exists('TUTOR\\Tutor');
	}

	/**
	 * @inheritDoc
	 */
	public function get_dependency_name(): string {
		return 'Tutor LMS';
	}

	/**
	 * @inheritDoc
	 */
	public function register(): void {
		// 1. إضافة تبويب في لوحة تحكم المدرس
		add_filter('tutor_dashboard_account_pages', [$this, 'add_instructor_dashboard_tab']);
		add_action('tutor_load_dashboard_template_use_ilyes_meetings', [$this, 'render_dashboard_tab_content']);

		// 2. إضافة صناديق تحرير المقررات والدروس في Admin
		add_action('add_meta_boxes', [$this, 'register_course_metaboxes']);
		add_action('save_post', [$this, 'save_course_metabox_data'], 10, 2);

		// 3. حقن الاجتماعات المباشرة في صفحة المقرر أو الدرس
		add_filter('the_content', [$this, 'render_meetings_in_course_content']);
	}

	/**
	 * إضافة تبويب الاجتماعات إلى القائمة الجانبية للوحة تحكم Tutor.
	 *
	 * @param array<string, array<string, mixed>> $pages
	 * @return array<string, array<string, mixed>>
	 */
	public function add_instructor_dashboard_tab(array $pages): array {
		if (current_user_can('use_ilyes_view_meeting')) {
			$pages['use_ilyes_meetings'] = [
				'title'    => __('اجتماعات Zoom', 'use-ilyes'),
				'auth_cap' => 'use_ilyes_view_meeting',
				'icon'     => 'tutor-icon-brand-zoom',
			];
		}
		return $pages;
	}

	/**
	 * عرض محتوى تبويب اجتماعات Zoom في لوحة المدرس.
	 */
	public function render_dashboard_tab_content(): void {
		$current_user_id = get_current_user_id();
		$meetings = $this->repository->query([
			'host_id'  => $current_user_id,
			'per_page' => 20,
		]);

		require USE_ILYES_PATH . 'templates/tutor-dashboard-meetings.php';
	}

	/**
	 * تسجيل Metabox لربط اجتماع بـ Course و Lesson.
	 */
	public function register_course_metaboxes(): void {
		$screens = ['courses', 'lesson'];
		foreach ($screens as $screen) {
			add_meta_box(
				'use_ilyes_zoom_metabox',
				__('اجتماع Zoom المباشر (Use Ilyes)', 'use-ilyes'),
				[$this, 'render_metabox_content'],
				$screen,
				'side',
				'high'
			);
		}
	}

	/**
	 * عرض محتوى الـ Metabox.
	 *
	 * @param \WP_Post $post
	 */
	public function render_metabox_content(\WP_Post $post): void {
		wp_nonce_field('use_ilyes_metabox_nonce', 'use_ilyes_metabox_nonce_field');

		$current_meeting_id = (int) get_post_meta($post->ID, '_use_ilyes_zoom_meeting_id', true);
		$user_id = get_current_user_id();

		// جلب اجتماعات المدرس المتاحة
		$meetings = $this->repository->query([
			'host_id'  => $user_id,
			'per_page' => 50,
			'status'   => 'scheduled',
		]);

		require USE_ILYES_PATH . 'templates/course-meeting-metabox.php';
	}

	/**
	 * حفظ خيار الاجتماع المرتبط بالمقرر أو الدرس.
	 *
	 * @param int      $post_id
	 * @param \WP_Post $post
	 */
	public function save_course_metabox_data(int $post_id, \WP_Post $post): void {
		if (!isset($_POST['use_ilyes_metabox_nonce_field']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['use_ilyes_metabox_nonce_field'])), 'use_ilyes_metabox_nonce')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (!in_array($post->post_type, ['courses', 'lesson'], true)) {
			return;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		$selected_meeting_id = absint($_POST['use_ilyes_selected_meeting_id'] ?? 0);

		if ($selected_meeting_id > 0) {
			update_post_meta($post_id, '_use_ilyes_zoom_meeting_id', $selected_meeting_id);
			
			// تحديث السجل في جدول الاجتماعات للربط العكسي
			if ('courses' === $post->post_type) {
				$this->repository->update($selected_meeting_id, ['course_id' => $post_id]);
			} elseif ('lesson' === $post->post_type) {
				$this->repository->update($selected_meeting_id, ['lesson_id' => $post_id]);
			}
		} else {
			delete_post_meta($post_id, '_use_ilyes_zoom_meeting_id');
		}
	}

	/**
	 * عرض كارت الاجتماع المباشر للطالب المسجل فقط داخل المحتوى.
	 *
	 * @param string $content
	 * @return string
	 */
	public function render_meetings_in_course_content(string $content): string {
		if (!is_singular(['courses', 'lesson']) || !in_the_loop() || !is_main_query()) {
			return $content;
		}

		$post_id = get_the_ID();
		if (!$post_id) {
			return $content;
		}

		$meeting_id = (int) get_post_meta($post_id, '_use_ilyes_zoom_meeting_id', true);
		if ($meeting_id <= 0) {
			return $content;
		}

		$meeting = $this->service->get_meeting_for_user($meeting_id);
		if (null === $meeting) {
			return $content;
		}

		$user_id   = get_current_user_id();
		$course_id = ('courses' === get_post_type($post_id))
			? $post_id
			: (int) (function_exists('tutor_utils') ? tutor_utils()->get_course_id_by_subpage($post_id) : wp_get_post_parent_id($post_id));

		$is_enrolled = ($user_id > 0) && (
			TutorAdapter::is_user_enrolled($course_id, $user_id) ||
			current_user_can('use_ilyes_manage_all_meetings') ||
			((int) $meeting['host_id'] === $user_id)
		);

		ob_start();
		require USE_ILYES_PATH . 'templates/single-meeting-card.php';
		$meeting_html = ob_get_clean();

		return $content . $meeting_html;
	}
}
