<?php
/**
 * خدمة إشعارات لوحة التحكم الفورية (Dashboard Notification Service).
 *
 * تتولى:
 * 1. تسجيل التنبيهات في قاعدة البيانات عند وقوع أحداث التعلم.
 * 2. عرض أيقونة الجرس والقائمة المنسدلة للتنبيهات في لوحة تحكم الطالب والمدرس.
 * 3. تبويب مخصص لعرض كافة الإشعارات وإدارتها.
 * 4. واجهات AJAX لقراءة وتحديث حالة الإشعارات لحظياً.
 *
 * @package UseIlyes\Services
 * @since   1.2.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Repositories\NotificationRepository;

defined('ABSPATH') || exit;

final class DashboardNotificationService {

	private NotificationRepository $repository;

	public function __construct(?NotificationRepository $repository = null) {
		$this->repository = $repository ?? new NotificationRepository();
	}

	/**
	 * تسجيل hooks خدمة الإشعارات.
	 */
	public function register(): void {
		// 1. التقاط أحداث النظام وتوليد الإشعارات
		add_action('tutor_after_enrolled', [$this, 'on_enrollment'], 10, 2);
		add_action('tutor_course_complete_after', [$this, 'on_course_complete'], 10, 2);
		add_action('use_ilyes_assignment_submitted', [$this, 'on_assignment_submitted'], 10, 3);
		add_action('use_ilyes_assignment_evaluated', [$this, 'on_assignment_evaluated'], 10, 2);
		add_action('use_ilyes_certificate_issued', [$this, 'on_certificate_issued'], 10, 3);
		add_action('tutor_quiz/attempt_ended', [$this, 'on_quiz_completed'], 10, 1);

		// 2. تبويب لوحة تحكم Tutor LMS
		add_filter('tutor_dashboard_account_pages', [$this, 'add_notifications_tab']);
		add_action('tutor_load_dashboard_template_use_ilyes_notifications', [$this, 'render_notifications_page']);

		// 3. حقن أيقونة الإشعارات في الهيدر أو الواجهة
		add_action('tutor_dashboard/before/header_button', [$this, 'render_bell_icon']);
		add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);

		// 4. معالجات AJAX
		add_action('wp_ajax_use_ilyes_get_notifications', [$this, 'ajax_get_notifications']);
		add_action('wp_ajax_use_ilyes_mark_notification_read', [$this, 'ajax_mark_read']);
		add_action('wp_ajax_use_ilyes_mark_all_notifications_read', [$this, 'ajax_mark_all_read']);
	}

	/* ---------------------------------------------------------------
	 * التقاط الأحداث وتوليد الإشعارات
	 * ------------------------------------------------------------- */

	/**
	 * إشعار التسجيل في دورة.
	 */
	public function on_enrollment(int $course_id, int $user_id): void {
		$course  = get_post($course_id);
		$student = get_userdata($user_id);

		if (!$course || !$student) {
			return;
		}

		// إشعار للطالب
		$this->repository->create(
			$user_id,
			'enrollment',
			__('تم تسجيلك بنجاح في الدورة', 'use-ilyes'),
			sprintf(
				/* translators: %s: course title */
				__('مرحباً بك في دورة "%s". نتمنى لك تجربة تعليمية ممتعة.', 'use-ilyes'),
				$course->post_title
			),
			'course',
			$course_id
		);

		// إشعار للمدرس
		$instructor_id = (int) $course->post_author;
		if ($instructor_id > 0 && $instructor_id !== $user_id) {
			$this->repository->create(
				$instructor_id,
				'enrollment',
				__('انضمام طالب جديد إلى دورتك', 'use-ilyes'),
				sprintf(
					/* translators: 1: student name, 2: course title */
					__('انضم الطالب %1$s إلى دورة "%2$s".', 'use-ilyes'),
					$student->display_name,
					$course->post_title
				),
				'course',
				$course_id
			);
		}
	}

	/**
	 * إشعار إكمال الدورة.
	 */
	public function on_course_complete(int $course_id, int $user_id): void {
		$course  = get_post($course_id);
		$student = get_userdata($user_id);

		if (!$course || !$student) {
			return;
		}

		// للطالب
		$this->repository->create(
			$user_id,
			'course_complete',
			__('مبارك إكمال الدورة! 🎉', 'use-ilyes'),
			sprintf(
				/* translators: %s: course title */
				__('لقد أتممت بنجاح جميع متطلبات دورة "%s". يمكنك استعراض شهادتك الآن.', 'use-ilyes'),
				$course->post_title
			),
			'course',
			$course_id
		);

		// للمدرس
		$instructor_id = (int) $course->post_author;
		if ($instructor_id > 0 && $instructor_id !== $user_id) {
			$this->repository->create(
				$instructor_id,
				'course_complete',
				__('طالب أكمل الدورة', 'use-ilyes'),
				sprintf(
					/* translators: 1: student name, 2: course title */
					__('أكمل الطالب %1$s جميع متطلبات دورة "%2$s".', 'use-ilyes'),
					$student->display_name,
					$course->post_title
				),
				'course',
				$course_id
			);
		}
	}

	/**
	 * إشعار تسليم حل واجب للمدرس.
	 */
	public function on_assignment_submitted(int $submission_id, int $assignment_id, int $user_id): void {
		$assignment = get_post($assignment_id);
		$student    = get_userdata($user_id);

		if (!$assignment || !$student) {
			return;
		}

		$course_id  = wp_get_post_parent_id($assignment_id);
		$course     = $course_id ? get_post($course_id) : null;
		$instructor = $course ? (int) $course->post_author : 0;

		if ($instructor > 0) {
			$this->repository->create(
				$instructor,
				'assignment',
				__('تسليم واجب جديد بانتظار التقييم', 'use-ilyes'),
				sprintf(
					/* translators: 1: student name, 2: assignment title */
					__('قام الطالب %1$s بتسليم حل الواجب: "%2$s".', 'use-ilyes'),
					$student->display_name,
					$assignment->post_title
				),
				'assignment',
				$assignment_id
			);
		}
	}

	/**
	 * إشعار تقييم الواجب للطالب.
	 */
	public function on_assignment_evaluated(int $submission_id, int $grade): void {
		global $wpdb;
		$table = $wpdb->prefix . 'use_ilyes_assignment_submissions';

		$submission = $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $submission_id)
		);

		if (!$submission) {
			return;
		}

		$assignment = get_post((int) $submission->assignment_id);
		$student_id = (int) $submission->student_id;

		if ($student_id > 0 && $assignment) {
			$this->repository->create(
				$student_id,
				'assignment_evaluated',
				__('تم تقييم الواجب', 'use-ilyes'),
				sprintf(
					/* translators: 1: assignment title, 2: grade */
					__('تم تقييم واجبك "%1$s" والدرجة المستحقة: %2$d.', 'use-ilyes'),
					$assignment->post_title,
					$grade
				),
				'assignment',
				(int) $submission->assignment_id
			);
		}
	}

	/**
	 * إشعار إصدار شهادة.
	 */
	public function on_certificate_issued(int $certificate_id, int $user_id, int $course_id): void {
		$course = get_post($course_id);
		if (!$course || $user_id <= 0) {
			return;
		}

		$this->repository->create(
			$user_id,
			'certificate',
			__('تم إصدار شهادتك الرسمية 🎓', 'use-ilyes'),
			sprintf(
				/* translators: %s: course title */
				__('صدرت شهادة إتمام دورة "%s". يمكنك تحميلها وطباعتها الآن.', 'use-ilyes'),
				$course->post_title
			),
			'certificate',
			$certificate_id
		);
	}

	/**
	 * إشعار إكمال اختبار.
	 */
	public function on_quiz_completed(int $attempt_id): void {
		global $wpdb;
		$attempt = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}tutor_quiz_attempts WHERE attempt_id = %d",
				$attempt_id
			)
		);

		if (!$attempt) {
			return;
		}

		$student_id = (int) $attempt->user_id;
		$quiz       = get_post((int) $attempt->quiz_id);

		if ($student_id <= 0 || !$quiz) {
			return;
		}

		$earned  = isset($attempt->earned_marks) ? (float) $attempt->earned_marks : 0;
		$total   = isset($attempt->total_marks) ? (float) $attempt->total_marks : 0;
		$percent = $total > 0 ? round(($earned / $total) * 100) : 0;
		$passed  = isset($attempt->attempt_status) && 'pass' === $attempt->attempt_status;

		$title = $passed
			? __('اجتزت الاختبار بنجاح ✅', 'use-ilyes')
			: __('نتيجة محاولة الاختبار', 'use-ilyes');

		$message = sprintf(
			/* translators: 1: quiz title, 2: percent */
			__('أنهيت اختبار "%1$s" بنسبة %2$d%%.', 'use-ilyes'),
			$quiz->post_title,
			$percent
		);

		$this->repository->create(
			$student_id,
			'quiz',
			$title,
			$message,
			'quiz',
			(int) $attempt->quiz_id
		);
	}

	/* ---------------------------------------------------------------
	 * عرض لوحة التحكم والقوائم
	 * ------------------------------------------------------------- */

	/**
	 * إضافة تبويب التنبيهات في لوحة تحكم Tutor LMS.
	 *
	 * @param array<string, array<string, mixed>> $pages
	 * @return array<string, array<string, mixed>>
	 */
	public function add_notifications_tab(array $pages): array {
		$unread_count = 0;
		if (is_user_logged_in()) {
			$unread_count = $this->repository->get_unread_count(get_current_user_id());
		}

		$title = __('التنبيهات', 'use-ilyes');
		if ($unread_count > 0) {
			$title .= ' <span class="use-ilyes-unread-badge">' . $unread_count . '</span>';
		}

		$pages['use_ilyes_notifications'] = [
			'title'    => $title,
			'auth_cap' => 'read',
			'icon'     => 'tutor-icon-notification',
		];

		return $pages;
	}

	/**
	 * عرض صفحة التنبيهات الكاملة.
	 */
	public function render_notifications_page(): void {
		$user_id = get_current_user_id();
		if ($user_id <= 0) {
			return;
		}

		$notifications = $this->repository->get_for_user($user_id, 50);
		$unread_count  = $this->repository->get_unread_count($user_id);

		require USE_ILYES_PATH . 'templates/notifications/list-page.php';
	}

	/**
	 * عرض أيقونة الجرس والقائمة المنسدلة في هيدر Dashboard.
	 */
	public function render_bell_icon(): void {
		if (!is_user_logged_in()) {
			return;
		}

		$user_id      = get_current_user_id();
		$unread_count = $this->repository->get_unread_count($user_id);
		$recent       = $this->repository->get_for_user($user_id, 5);

		require USE_ILYES_PATH . 'templates/notifications/bell-dropdown.php';
	}

	/**
	 * تحميل ملفات CSS و JS الخاصة بالإشعارات.
	 */
	public function enqueue_assets(): void {
		if (!is_user_logged_in()) {
			return;
		}

		$version = USE_ILYES_VERSION;

		wp_enqueue_style(
			'use-ilyes-notifications',
			USE_ILYES_URL . 'assets/css/notifications.css',
			[],
			$version
		);

		wp_enqueue_script(
			'use-ilyes-notifications',
			USE_ILYES_URL . 'assets/js/notifications.js',
			['jquery'],
			$version,
			true
		);

		wp_localize_script(
			'use-ilyes-notifications',
			'useIlyesNotifications',
			[
				'ajaxUrl'   => admin_url('admin-ajax.php'),
				'nonce'     => wp_create_nonce('use_ilyes_notifications_nonce'),
				'allReadMsg'=> __('تم تحديد جميع التنبيهات كمقروءة.', 'use-ilyes'),
			]
		);
	}

	/* ---------------------------------------------------------------
	 * معالجات AJAX
	 * ------------------------------------------------------------- */

	/**
	 * جلب التنبيهات عبر AJAX.
	 */
	public function ajax_get_notifications(): void {
		check_ajax_referer('use_ilyes_notifications_nonce', 'nonce');

		$user_id = get_current_user_id();
		if ($user_id <= 0) {
			wp_send_json_error(['message' => __('غير مسجل الدخول.', 'use-ilyes')]);
		}

		$notifications = $this->repository->get_for_user($user_id, 10);
		$unread_count  = $this->repository->get_unread_count($user_id);

		wp_send_json_success([
			'notifications' => $notifications,
			'unread_count'  => $unread_count,
		]);
	}

	/**
	 * تحديد إشعار واحد كمقروء.
	 */
	public function ajax_mark_read(): void {
		check_ajax_referer('use_ilyes_notifications_nonce', 'nonce');

		$user_id = get_current_user_id();
		$id      = absint($_POST['id'] ?? 0);

		if ($user_id <= 0 || $id <= 0) {
			wp_send_json_error(['message' => __('بيانات غير صحيحة.', 'use-ilyes')]);
		}

		$success = $this->repository->mark_as_read($id, $user_id);

		if ($success) {
			wp_send_json_success([
				'unread_count' => $this->repository->get_unread_count($user_id),
			]);
		} else {
			wp_send_json_error(['message' => __('فشل تحديث الحالة.', 'use-ilyes')]);
		}
	}

	/**
	 * تحديد الكل كمقروء.
	 */
	public function ajax_mark_all_read(): void {
		check_ajax_referer('use_ilyes_notifications_nonce', 'nonce');

		$user_id = get_current_user_id();
		if ($user_id <= 0) {
			wp_send_json_error(['message' => __('غير مسجل الدخول.', 'use-ilyes')]);
		}

		$this->repository->mark_all_read($user_id);

		wp_send_json_success([
			'unread_count' => 0,
			'message'      => __('تم تحديد جميع التنبيهات كمقروءة.', 'use-ilyes'),
		]);
	}
}
