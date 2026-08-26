<?php
/**
 * خدمة إدارة الواجبات وتصحيحها (Assignment Service).
 *
 * تتولى:
 * 1. استقبال تسليمات الواجبات والملفات المرفقة من الطلاب والتحقق من الأمان.
 * 2. تمكين الأساتذة من تصحيح الواجبات ووضع الدرجات والملاحظات.
 * 3. حقن تبويبات الواجبات في لوحة تحكم الطالب ولوحة تحكم الأستاذ.
 * 4. عرض نموذج حل الواجب داخل صفحات الدروس والواجبات للطلاب المسجلين.
 *
 * @package UseIlyes\Services
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Integrations\TutorAdapter;
use UseIlyes\Repositories\AssignmentRepository;

defined('ABSPATH') || exit;

final class AssignmentService {

	private AssignmentRepository $repository;

	public function __construct(?AssignmentRepository $repository = null) {
		$this->repository = $repository ?? new AssignmentRepository();
	}

	/**
	 * تسجيل hooks الواجبات.
	 */
	public function register(): void {
		// 1. معالجة تسليم الواجب من الطالب
		add_action('admin_post_use_ilyes_submit_assignment', [$this, 'handle_student_submission']);

		// 2. معالجة تقييم وتصحيح الواجب من الأستاذ
		add_action('admin_post_use_ilyes_evaluate_assignment', [$this, 'handle_instructor_evaluation']);

		// 3. إضافة وتوجيه تبويبات لوحة تحكم Tutor LMS (التوافق مع 4.x والنسخ السابقة)
		add_filter('tutor_student_dashboard_nav', [$this, 'add_student_dashboard_nav']);
		add_filter('tutor_instructor_dashboard_nav', [$this, 'add_instructor_dashboard_nav']);
		add_filter('load_dashboard_template_part_from_other_location', [$this, 'route_dashboard_template']);
		add_filter('tutor_dashboard_account_pages', [$this, 'add_dashboard_tabs']);
		add_action('tutor_load_dashboard_template_use_ilyes_assignments', [$this, 'render_student_assignments_tab']);
		add_action('tutor_load_dashboard_template_use_ilyes_evaluate_assignments', [$this, 'render_instructor_review_tab']);

		// 4. عرض صندوق الواجب في محتوى الدرس أو الواجب المخصص
		add_filter('the_content', [$this, 'render_assignment_box_in_content']);

		// 5. كود قصير لعرض واجبات الطالب
		add_shortcode('use_ilyes_my_assignments', [$this, 'render_my_assignments_shortcode']);
	}

	/**
	 * معالجة تسليم الواجب من الطالب.
	 */
	public function handle_student_submission(): void {
		check_admin_referer('use_ilyes_submit_assignment_action', 'assignment_nonce');

		$user_id = get_current_user_id();
		if ($user_id <= 0) {
			wp_die(esc_html__('يرجى تسجيل الدخول لتسليم الواجب.', 'use-ilyes'));
		}

		$assignment_id = absint($_POST['assignment_id'] ?? 0);
		$course_id     = absint($_POST['course_id'] ?? 0);
		$content       = sanitize_textarea_field(wp_unslash($_POST['submission_content'] ?? ''));

		if ($assignment_id <= 0 || $course_id <= 0) {
			wp_die(esc_html__('بيانات الواجب غير مكتملة.', 'use-ilyes'));
		}

		// التحقق من تسجيل الطالب في الدورة
		if (!TutorAdapter::is_user_enrolled($course_id, $user_id) && !current_user_can('manage_options')) {
			wp_die(esc_html__('عذراً، يجب أن تكون مسجلاً في هذه الدورة لتسليم الواجب.', 'use-ilyes'));
		}

		$file_url  = '';
		$file_name = '';

		// معالجة رفع الملف المرفق إن وجد
		if (!empty($_FILES['assignment_file']['name'])) {
			require_once ABSPATH . 'wp-admin/includes/file.php';

			$uploadedfile = $_FILES['assignment_file'];
			$max_size     = 10 * 1024 * 1024; // 10 ميغابايت كحد أقصى

			if (($uploadedfile['size'] ?? 0) > $max_size) {
				wp_die(
					esc_html__('حجم الملف المرفوع يتجاوز الحد الأقصى المسموح به (10 ميغابايت).', 'use-ilyes'),
					esc_html__('خطأ في الرفع', 'use-ilyes'),
					['back_link' => true]
				);
			}

			$allowed_mimes = [
				'pdf'  => 'application/pdf',
				'doc'  => 'application/msword',
				'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
				'zip'  => 'application/zip',
				'rar'  => 'application/x-rar-compressed',
				'jpg'  => 'image/jpeg',
				'jpeg' => 'image/jpeg',
				'png'  => 'image/png',
				'txt'  => 'text/plain',
			];

			$upload_overrides = [
				'test_form' => false,
				'mimes'     => $allowed_mimes,
			];

			$movefile = wp_handle_upload($uploadedfile, $upload_overrides);

			if ($movefile && !isset($movefile['error'])) {
				$file_url  = $movefile['url'];
				$file_name = basename($movefile['file']);
			} else {
				wp_die(
					esc_html(sprintf(__('فشل رفع الملف: %s', 'use-ilyes'), $movefile['error'] ?? '')),
					esc_html__('خطأ في الرفع', 'use-ilyes'),
					['back_link' => true]
				);
			}
		}

		$submission_data = [
			'assignment_id' => $assignment_id,
			'course_id'     => $course_id,
			'student_id'    => $user_id,
			'submitted_at'  => current_time('mysql', true),
			'content'       => $content,
			'file_url'      => $file_url,
			'file_name'     => $file_name,
			'status'        => 'submitted',
			'grade'         => 0.00,
			'max_grade'     => (float) get_post_meta($assignment_id, '_max_grade', true) ?: 100.00,
		];

		$submission_id = $this->repository->insert($submission_data);
		if ($submission_id > 0) {
			do_action('use_ilyes_assignment_submitted', $submission_id, $assignment_id, $user_id);
		}

		$redirect_url = wp_get_referer() ?: home_url();
		wp_safe_redirect(add_query_arg(['submitted' => 'success'], $redirect_url));
		exit;
	}

	/**
	 * معالجة تقييم الواجب من الأستاذ.
	 */
	public function handle_instructor_evaluation(): void {
		check_admin_referer('use_ilyes_eval_action', 'eval_nonce');

		if (!current_user_can('edit_posts')) {
			wp_die(esc_html__('ليس لديك صلاحية لتصحيح الواجبات.', 'use-ilyes'));
		}

		$submission_id = absint($_POST['submission_id'] ?? 0);
		$grade         = (float) ($_POST['grade'] ?? 0.00);
		$feedback      = sanitize_textarea_field(wp_unslash($_POST['feedback'] ?? ''));
		$status        = sanitize_text_field(wp_unslash($_POST['status'] ?? 'evaluated'));

		if ($submission_id <= 0) {
			wp_die(esc_html__('رقم التسليم غير صحيح.', 'use-ilyes'));
		}

		global $wpdb;
		$submission = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}use_ilyes_assignment_submissions WHERE id = %d",
				$submission_id
			)
		);

		if (!$submission) {
			wp_die(esc_html__('سجل التسليم غير موجود.', 'use-ilyes'));
		}

		$course_id  = (int) $submission->course_id;
		$course     = get_post($course_id);
		$user_id    = get_current_user_id();
		$is_author  = $course && ((int) $course->post_author === $user_id);
		$co_inst    = (array) get_post_meta($course_id, '_tutor_course_additional_instructors', true);
		$is_co_inst = in_array($user_id, array_map('absint', $co_inst), true);

		if (!current_user_can('manage_options') && !$is_author && !$is_co_inst) {
			wp_die(esc_html__('ليس لديك صلاحية لتصحيح واجبات هذه الدورة.', 'use-ilyes'));
		}

		$this->repository->evaluate($submission_id, [
			'grade'        => $grade,
			'feedback'     => $feedback,
			'status'       => $status,
			'evaluated_by' => $user_id,
		]);

		do_action('use_ilyes_assignment_evaluated', $submission_id, (int) $grade);

		$redirect_url = wp_get_referer() ?: admin_url('admin.php?page=tutor');
		wp_safe_redirect(add_query_arg(['evaluated' => 'success'], $redirect_url));
		exit;
	}

	/**
	 * إضافة تبويبات الواجبات للوحة الطالب والأستاذ في Tutor LMS.
	 *
	 * @param array<string, array<string, mixed>> $pages
	 * @return array<string, array<string, mixed>>
	 */
	public function add_dashboard_tabs(array $pages): array {
		// تبويب الطالب
		$pages['use_ilyes_assignments'] = [
			'title'    => __('واجباتي', 'use-ilyes'),
			'auth_cap' => 'read',
			'icon'     => 'tutor-icon-document-text',
		];

		// تبويب الأستاذ والمدير
		if (current_user_can('edit_posts')) {
			$pages['use_ilyes_evaluate_assignments'] = [
				'title'    => __('تصحيح الواجبات', 'use-ilyes'),
				'auth_cap' => 'edit_posts',
				'icon'     => 'tutor-icon-edit',
			];
		}

		return $pages;
	}

	/**
	 * إضافة تبويب واجباتي في قائمة لوحة تحكم الطالب (Tutor LMS 4.x).
	 *
	 * @param array<string, mixed> $nav_items
	 * @return array<string, mixed>
	 */
	public function add_student_dashboard_nav(array $nav_items): array {
		$nav_items['use_ilyes_assignments'] = [
			'title' => __('واجباتي', 'use-ilyes'),
			'icon'  => 'ttr tutor-icon-assignment',
		];
		return $nav_items;
	}

	/**
	 * إضافة تبويب تصحيح الواجبات في قائمة لوحة تحكم المدرس (Tutor LMS 4.x).
	 *
	 * @param array<string, mixed> $nav_items
	 * @return array<string, mixed>
	 */
	public function add_instructor_dashboard_nav(array $nav_items): array {
		$instructor_role = function_exists('tutor') ? tutor()->instructor_role : 'tutor_instructor';
		$nav_items['use_ilyes_evaluate_assignments'] = [
			'title'    => __('تصحيح الواجبات', 'use-ilyes'),
			'icon'     => 'ttr tutor-icon-edit',
			'auth_cap' => $instructor_role,
		];
		return $nav_items;
	}

	/**
	 * توجيه قوالب تبويبات الواجبات عند طلبها في لوحة التحكم (Tutor LMS 4.x).
	 *
	 * @param string $location
	 * @return string
	 */
	public function route_dashboard_template(string $location): string {
		global $wp_query;

		$dashboard_page = $wp_query->query_vars['tutor_dashboard_page'] ?? '';
		if (empty($dashboard_page) && isset($_GET['tutor_dashboard_page'])) { // phpcs:ignore
			$dashboard_page = sanitize_key($_GET['tutor_dashboard_page']);
		}

		if ('use_ilyes_assignments' === $dashboard_page) {
			return USE_ILYES_PATH . 'templates/student-assignments-tab.php';
		}

		if ('use_ilyes_evaluate_assignments' === $dashboard_page) {
			return USE_ILYES_PATH . 'templates/instructor-assignments-review.php';
		}

		return $location;
	}

	/**
	 * عرض محتوى تبويب "واجباتي" للطالب.
	 */
	public function render_student_assignments_tab(): void {
		$student_id  = get_current_user_id();
		$submissions = $this->repository->get_by_student($student_id);

		require USE_ILYES_PATH . 'templates/student-assignments-tab.php';
	}

	/**
	 * عرض محتوى تبويب "تصحيح الواجبات" للأستاذ.
	 */
	public function render_instructor_review_tab(): void {
		$status = sanitize_text_field(wp_unslash($_GET['sub_status'] ?? ''));
		$submissions = $this->repository->query([
			'status'   => $status,
			'per_page' => 30,
		]);

		require USE_ILYES_PATH . 'templates/instructor-assignments-review.php';
	}

	/**
	 * حقن صندوق الواجب في محتوى الدرس أو الواجب المخصص.
	 *
	 * @param string $content
	 * @return string
	 */
	public function render_assignment_box_in_content(string $content): string {
		if (!is_singular(['lesson', 'tutor_assignments']) || !in_the_loop() || !is_main_query()) {
			return $content;
		}

		$post_id = get_the_ID();
		if (!$post_id) {
			return $content;
		}

		$has_assignment = get_post_meta($post_id, '_use_ilyes_has_assignment', true) || ('tutor_assignments' === get_post_type($post_id));
		if (!$has_assignment) {
			return $content;
		}

		$user_id   = get_current_user_id();
		$course_id = ('courses' === get_post_type($post_id))
			? $post_id
			: (int) (function_exists('tutor_utils') ? (method_exists(tutor_utils(), 'get_course_id_by_subcontent') ? tutor_utils()->get_course_id_by_subcontent($post_id) : (method_exists(tutor_utils(), 'get_course_id_by_subpage') ? tutor_utils()->get_course_id_by_subpage($post_id) : wp_get_post_parent_id($post_id))) : wp_get_post_parent_id($post_id));

		$is_enrolled = ($user_id > 0) && TutorAdapter::is_user_enrolled($course_id, $user_id);
		$submission  = ($user_id > 0) ? $this->repository->get_student_submission($post_id, $user_id) : null;

		ob_start();
		require USE_ILYES_PATH . 'templates/assignment-submission-form.php';
		$assignment_html = ob_get_clean();

		return $content . $assignment_html;
	}

	/**
	 * عرض كود استعراض واجبات الطالب [use_ilyes_my_assignments].
	 */
	public function render_my_assignments_shortcode(): string {
		if (!is_user_logged_in()) {
			return '<div class="use-ilyes-notice info"><p>' . esc_html__('يرجى تسجيل الدخول لمشاهدة واجباتك.', 'use-ilyes') . '</p></div>';
		}

		$student_id  = get_current_user_id();
		$submissions = $this->repository->get_by_student($student_id);

		ob_start();
		require USE_ILYES_PATH . 'templates/student-assignments-tab.php';
		return ob_get_clean() ?: '';
	}
}
