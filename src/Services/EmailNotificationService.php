<?php
/**
 * خدمة إشعارات البريد الإلكتروني التلقائية (Email Notification Service).
 *
 * ترسل بريداً إلكترونياً تلقائياً عند:
 * 1. تسجيل طالب في دورة → بريد للطالب + المدرس.
 * 2. إكمال طالب لدورة → بريد للطالب + المدرس.
 * 3. تسليم واجب → بريد للمدرس.
 * 4. تقييم واجب → بريد للطالب.
 * 5. إصدار شهادة → بريد للطالب.
 * 6. إكمال اختبار → بريد للطالب.
 *
 * @package UseIlyes\Services
 * @since   1.2.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

final class EmailNotificationService {

	private const OPTION_KEY = 'use_ilyes_email_settings';

	/**
	 * الإعدادات الافتراضية.
	 *
	 * @return array<string, mixed>
	 */
	private static function defaults(): array {
		return [
			'enabled'                => true,
			'from_name'              => '',
			'from_email'             => '',
			'footer_note'            => '',
			'enrollment_student'     => true,
			'enrollment_instructor'  => true,
			'course_complete'        => true,
			'assignment_submitted'   => true,
			'assignment_evaluated'   => true,
			'certificate_issued'     => true,
			'quiz_completed'         => true,
		];
	}

	/**
	 * جلب الإعدادات مع الافتراضية.
	 *
	 * @return array<string, mixed>
	 */
	private function get_settings(): array {
		$saved = get_option(self::OPTION_KEY, []);
		return wp_parse_args($saved, self::defaults());
	}

	/**
	 * هل الإشعار مفعّل لحدث معين؟
	 *
	 * @param string $event_key مفتاح الحدث (مثلاً enrollment_student).
	 */
	private function is_event_enabled(string $event_key): bool {
		$settings = $this->get_settings();
		return !empty($settings['enabled']) && !empty($settings[$event_key]);
	}

	/**
	 * تسجيل hooks الإشعارات.
	 */
	public function register(): void {
		// 1. تسجيل جديد في دورة
		add_action('tutor_after_enrolled', [$this, 'on_enrollment'], 15, 2);

		// 2. إكمال دورة
		add_action('tutor_course_complete_after', [$this, 'on_course_complete'], 15, 2);

		// 3. تسليم واجب (hook مخصص من AssignmentService)
		add_action('use_ilyes_assignment_submitted', [$this, 'on_assignment_submitted'], 10, 3);

		// 4. تقييم واجب (hook مخصص من AssignmentService)
		add_action('use_ilyes_assignment_evaluated', [$this, 'on_assignment_evaluated'], 10, 2);

		// 5. إصدار شهادة (hook مخصص من CertificateService)
		add_action('use_ilyes_certificate_issued', [$this, 'on_certificate_issued'], 10, 3);

		// 6. إكمال اختبار
		add_action('tutor_quiz/attempt_ended', [$this, 'on_quiz_completed'], 15, 1);

		// إعدادات البريد في لوحة التحكم
		add_action('wp_ajax_use_ilyes_save_email_settings', [$this, 'ajax_save_settings']);
	}

	/* ---------------------------------------------------------------
	 * معالجات الأحداث
	 * ------------------------------------------------------------- */

	/**
	 * عند تسجيل طالب في دورة.
	 *
	 * @param int $course_id
	 * @param int $user_id
	 */
	public function on_enrollment(int $course_id, int $user_id): void {
		$course  = get_post($course_id);
		$student = get_userdata($user_id);

		if (!$course || !$student) {
			return;
		}

		// بريد للطالب
		if ($this->is_event_enabled('enrollment_student')) {
			$this->send_email(
				$student->user_email,
				sprintf(
					/* translators: %s: course title */
					__('تم تسجيلك في الدورة: %s', 'use-ilyes'),
					$course->post_title
				),
				'enrollment-student',
				[
					'student_name' => $student->display_name,
					'course_title' => $course->post_title,
					'course_url'   => get_permalink($course_id),
				]
			);
		}

		// بريد للمدرس
		if ($this->is_event_enabled('enrollment_instructor')) {
			$instructor = get_userdata((int) $course->post_author);
			if ($instructor && $instructor->ID !== $user_id) {
				$this->send_email(
					$instructor->user_email,
					sprintf(
						/* translators: 1: student name, 2: course title */
						__('طالب جديد في دورتك: %1$s — %2$s', 'use-ilyes'),
						$student->display_name,
						$course->post_title
					),
					'enrollment-instructor',
					[
						'instructor_name' => $instructor->display_name,
						'student_name'    => $student->display_name,
						'course_title'    => $course->post_title,
						'course_url'      => get_permalink($course_id),
					]
				);
			}
		}
	}

	/**
	 * عند إكمال طالب لدورة.
	 *
	 * @param int $course_id
	 * @param int $user_id
	 */
	public function on_course_complete(int $course_id, int $user_id): void {
		if (!$this->is_event_enabled('course_complete')) {
			return;
		}

		$course  = get_post($course_id);
		$student = get_userdata($user_id);

		if (!$course || !$student) {
			return;
		}

		$this->send_email(
			$student->user_email,
			sprintf(
				/* translators: %s: course title */
				__('تهانينا! أكملت الدورة: %s', 'use-ilyes'),
				$course->post_title
			),
			'course-complete',
			[
				'student_name' => $student->display_name,
				'course_title' => $course->post_title,
				'course_url'   => get_permalink($course_id),
			]
		);
	}

	/**
	 * عند تسليم واجب.
	 *
	 * @param int $submission_id
	 * @param int $assignment_id
	 * @param int $user_id
	 */
	public function on_assignment_submitted(int $submission_id, int $assignment_id, int $user_id): void {
		if (!$this->is_event_enabled('assignment_submitted')) {
			return;
		}

		$assignment = get_post($assignment_id);
		$student    = get_userdata($user_id);

		if (!$assignment || !$student) {
			return;
		}

		// جلب المدرس (صاحب الدورة الأب)
		$course_id  = wp_get_post_parent_id($assignment_id);
		$course     = $course_id ? get_post($course_id) : null;
		$instructor = $course ? get_userdata((int) $course->post_author) : null;

		if (!$instructor) {
			return;
		}

		$this->send_email(
			$instructor->user_email,
			sprintf(
				/* translators: 1: student name, 2: assignment title */
				__('تسليم واجب جديد من %1$s — %2$s', 'use-ilyes'),
				$student->display_name,
				$assignment->post_title
			),
			'assignment-submitted',
			[
				'instructor_name'  => $instructor->display_name,
				'student_name'     => $student->display_name,
				'assignment_title' => $assignment->post_title,
				'course_title'     => $course ? $course->post_title : '',
			]
		);
	}

	/**
	 * عند تقييم واجب.
	 *
	 * @param int $submission_id
	 * @param int $grade
	 */
	public function on_assignment_evaluated(int $submission_id, int $grade): void {
		if (!$this->is_event_enabled('assignment_evaluated')) {
			return;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'use_ilyes_assignment_submissions';

		$submission = $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM {$table} WHERE id = %d", $submission_id)
		);

		if (!$submission) {
			return;
		}

		$student    = get_userdata((int) $submission->student_id);
		$assignment = get_post((int) $submission->assignment_id);

		if (!$student || !$assignment) {
			return;
		}

		$this->send_email(
			$student->user_email,
			sprintf(
				/* translators: %s: assignment title */
				__('تم تقييم واجبك: %s', 'use-ilyes'),
				$assignment->post_title
			),
			'assignment-evaluated',
			[
				'student_name'     => $student->display_name,
				'assignment_title' => $assignment->post_title,
				'grade'            => $grade,
			]
		);
	}

	/**
	 * عند إصدار شهادة.
	 *
	 * @param int $certificate_id
	 * @param int $user_id
	 * @param int $course_id
	 */
	public function on_certificate_issued(int $certificate_id, int $user_id, int $course_id): void {
		if (!$this->is_event_enabled('certificate_issued')) {
			return;
		}

		$student = get_userdata($user_id);
		$course  = get_post($course_id);

		if (!$student || !$course) {
			return;
		}

		$this->send_email(
			$student->user_email,
			sprintf(
				/* translators: %s: course title */
				__('شهادة إتمام الدورة: %s', 'use-ilyes'),
				$course->post_title
			),
			'certificate-issued',
			[
				'student_name'   => $student->display_name,
				'course_title'   => $course->post_title,
				'certificate_id' => $certificate_id,
			]
		);
	}

	/**
	 * عند إكمال اختبار.
	 *
	 * @param int $attempt_id
	 */
	public function on_quiz_completed(int $attempt_id): void {
		if (!$this->is_event_enabled('quiz_completed')) {
			return;
		}

		if (!function_exists('tutor_utils')) {
			return;
		}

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

		$student = get_userdata((int) $attempt->user_id);
		$quiz    = get_post((int) $attempt->quiz_id);

		if (!$student || !$quiz) {
			return;
		}

		$earned  = isset($attempt->earned_marks) ? (float) $attempt->earned_marks : 0;
		$total   = isset($attempt->total_marks) ? (float) $attempt->total_marks : 0;
		$percent = $total > 0 ? round(($earned / $total) * 100) : 0;
		$passed  = isset($attempt->attempt_status) && 'pass' === $attempt->attempt_status;

		$this->send_email(
			$student->user_email,
			sprintf(
				/* translators: %s: quiz title */
				__('نتيجة الاختبار: %s', 'use-ilyes'),
				$quiz->post_title
			),
			'quiz-completed',
			[
				'student_name' => $student->display_name,
				'quiz_title'   => $quiz->post_title,
				'score'        => $percent,
				'passed'       => $passed,
				'earned_marks' => $earned,
				'total_marks'  => $total,
			]
		);
	}

	/* ---------------------------------------------------------------
	 * إرسال البريد
	 * ------------------------------------------------------------- */

	/**
	 * إرسال بريد إلكتروني باستخدام قالب.
	 *
	 * @param string               $to       البريد المستقبل.
	 * @param string               $subject  الموضوع.
	 * @param string               $template اسم ملف القالب (بدون .php).
	 * @param array<string, mixed> $data     البيانات المتاحة في القالب.
	 * @return bool
	 */
	private function send_email(string $to, string $subject, string $template, array $data): bool {
		$settings = $this->get_settings();

		$data['site_name']   = get_bloginfo('name');
		$data['site_url']    = home_url('/');
		$data['footer_note'] = (string) ($settings['footer_note'] ?? '');

		$template_path = USE_ILYES_PATH . "templates/emails/{$template}.php";
		if (!file_exists($template_path)) {
			return false;
		}

		// عرض محتوى القالب الفردي
		ob_start();
		require $template_path;
		$body = ob_get_clean();

		// لف المحتوى في القالب الأساسي
		ob_start();
		require USE_ILYES_PATH . 'templates/emails/base-layout.php';
		$html = ob_get_clean();

		$from_name  = !empty($settings['from_name']) ? $settings['from_name'] : get_bloginfo('name');
		$from_email = !empty($settings['from_email']) ? $settings['from_email'] : get_bloginfo('admin_email');

		$headers = [
			'Content-Type: text/html; charset=UTF-8',
			sprintf('From: %s <%s>', $from_name, $from_email),
		];

		return wp_mail($to, $subject, $html, $headers);
	}

	/* ---------------------------------------------------------------
	 * AJAX: حفظ الإعدادات
	 * ------------------------------------------------------------- */

	/**
	 * حفظ إعدادات الإشعارات عبر AJAX.
	 */
	public function ajax_save_settings(): void {
		check_ajax_referer('use_ilyes_email_settings', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('صلاحيات غير كافية.', 'use-ilyes')]);
		}

		$settings = [
			'enabled'                => !empty($_POST['enabled']),
			'from_name'              => sanitize_text_field(wp_unslash($_POST['from_name'] ?? '')),
			'from_email'             => sanitize_email(wp_unslash($_POST['from_email'] ?? '')),
			'footer_note'            => sanitize_textarea_field(wp_unslash($_POST['footer_note'] ?? '')),
			'enrollment_student'     => !empty($_POST['enrollment_student']),
			'enrollment_instructor'  => !empty($_POST['enrollment_instructor']),
			'course_complete'        => !empty($_POST['course_complete']),
			'assignment_submitted'   => !empty($_POST['assignment_submitted']),
			'assignment_evaluated'   => !empty($_POST['assignment_evaluated']),
			'certificate_issued'     => !empty($_POST['certificate_issued']),
			'quiz_completed'         => !empty($_POST['quiz_completed']),
		];

		update_option(self::OPTION_KEY, $settings);

		wp_send_json_success(['message' => __('تم حفظ إعدادات البريد بنجاح.', 'use-ilyes')]);
	}
}
