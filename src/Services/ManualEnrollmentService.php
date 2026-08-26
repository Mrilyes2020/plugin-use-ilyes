<?php
/**
 * خدمة التسجيل اليدوي للطلاب في الدورات (Manual Enrollment Service).
 *
 * تتولى:
 * 1. صفحة إدارة لتسجيل طالب أو عدة طلاب يدوياً في دورات محددة دون الحاجة لطلب شراء.
 * 2. البحث الحي عن المستخدمين والطلاب المسجلين في النظام.
 * 3. إلغاء تسجيل الطالب يدوياً عند الحاجة.
 * 4. تشغيل أحداث التسجيل في Tutor LMS لربط الشهادات والواجبات والتنبيهات تلقائياً.
 *
 * @package UseIlyes\Services
 * @since   1.2.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

final class ManualEnrollmentService {

	/**
	 * تسجيل hooks الخدمة.
	 */
	public function register(): void {
		if (is_admin()) {
			add_action('admin_menu', [$this, 'register_admin_menu'], 30);
			add_action('wp_ajax_use_ilyes_search_users', [$this, 'ajax_search_users']);
			add_action('wp_ajax_use_ilyes_manual_enroll', [$this, 'ajax_manual_enroll']);
			add_action('wp_ajax_use_ilyes_cancel_enroll', [$this, 'ajax_cancel_enroll']);
		}
	}

	/**
	 * تسجيل الصفحة في قائمة لوحة التحكم.
	 */
	public function register_admin_menu(): void {
		add_submenu_page(
			'use-ilyes',
			__('التسجيل اليدوي', 'use-ilyes'),
			__('التسجيل اليدوي', 'use-ilyes'),
			'manage_options',
			'use-ilyes-manual-enroll',
			[$this, 'render_page']
		);
	}

	/**
	 * عرض صفحة التسجيل اليدوي.
	 */
	public function render_page(): void {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('ليس لديك صلاحية للوصول إلى هذه الصفحة.', 'use-ilyes'));
		}

		// جلب قائمة الدورات النشطة
		$courses = get_posts([
			'post_type'      => 'courses',
			'post_status'    => 'publish',
			'posts_per_page' => 100,
			'orderby'        => 'title',
			'order'          => 'ASC',
		]);

		// جلب آخر 20 تسجيلاً في النظام
		$recent_enrollments = get_posts([
			'post_type'      => 'tutor_enrolled',
			'post_status'    => 'completed',
			'posts_per_page' => 20,
			'orderby'        => 'date',
			'order'          => 'DESC',
		]);

		require USE_ILYES_PATH . 'templates/admin/manual-enroll-form.php';
	}

	/**
	 * AJAX: البحث عن مستخدمين بالاسم أو البريد الإلكتروني.
	 */
	public function ajax_search_users(): void {
		check_ajax_referer('use_ilyes_manual_enroll_nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('صلاحيات غير كافية.', 'use-ilyes')]);
		}

		$term = sanitize_text_field(wp_unslash($_GET['term'] ?? ''));
		if (strlen($term) < 2) {
			wp_send_json_success(['results' => []]);
		}

		$users = get_users([
			'search'         => '*' . $term . '*',
			'search_columns' => ['user_login', 'user_nicename', 'user_email', 'display_name'],
			'number'         => 20,
			'fields'         => ['ID', 'display_name', 'user_email'],
		]);

		$results = [];
		foreach ($users as $u) {
			$results[] = [
				'id'   => $u->ID,
				'text' => sprintf('%s (%s)', $u->display_name, $u->user_email),
			];
		}

		wp_send_json_success(['results' => $results]);
	}

	/**
	 * AJAX: تسجيل الطلاب في دورة يدوياً.
	 */
	public function ajax_manual_enroll(): void {
		check_ajax_referer('use_ilyes_manual_enroll_nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('صلاحيات غير كافية.', 'use-ilyes')]);
		}

		$course_id = absint($_POST['course_id'] ?? 0);
		$user_ids  = array_filter(array_map('absint', (array) ($_POST['user_ids'] ?? [])));

		if ($course_id <= 0 || empty($user_ids)) {
			wp_send_json_error(['message' => __('يرجى تحديد الدورة التدريبية وطالب واحد على الأقل.', 'use-ilyes')]);
		}

		$course = get_post($course_id);
		if (!$course || 'courses' !== $course->post_type) {
			wp_send_json_error(['message' => __('الدورة المحددة غير موجودة.', 'use-ilyes')]);
		}

		$enrolled_count = 0;
		$already_count  = 0;

		foreach ($user_ids as $user_id) {
			$student = get_userdata($user_id);
			if (!$student) {
				continue;
			}

			// التحقق مما إذا كان الطالب مسجلاً مسبقاً
			if ($this->is_enrolled($course_id, $user_id)) {
				$already_count++;
				continue;
			}

			// تنفيذ التسجيل في Tutor LMS
			if (function_exists('tutor_utils')) {
				tutor_utils()->do_enroll($course_id, 0, $user_id);
			} else {
				// Fallback مباشر إذا لم تكن tutor_utils متوفرة
				$enroll_id = wp_insert_post([
					'post_type'   => 'tutor_enrolled',
					'post_title'  => 'enrolled',
					'post_status' => 'completed',
					'post_author' => $user_id,
					'post_parent' => $course_id,
				]);
				if ($enroll_id && !is_wp_error($enroll_id)) {
					do_action('tutor_after_enrolled', $course_id, $user_id);
				}
			}

			$enrolled_count++;
		}

		wp_send_json_success([
			'message'        => sprintf(
				/* translators: 1: newly enrolled count, 2: already enrolled count */
				__('تم تسجيل %1$d طالب بنجاح. (تخطي %2$d مسجلين مسبقاً)', 'use-ilyes'),
				$enrolled_count,
				$already_count
			),
			'enrolled_count' => $enrolled_count,
		]);
	}

	/**
	 * AJAX: إلغاء تسجيل طالب من دورة.
	 */
	public function ajax_cancel_enroll(): void {
		check_ajax_referer('use_ilyes_manual_enroll_nonce', 'nonce');

		if (!current_user_can('manage_options')) {
			wp_send_json_error(['message' => __('صلاحيات غير كافية.', 'use-ilyes')]);
		}

		$enrollment_id = absint($_POST['enrollment_id'] ?? 0);
		if ($enrollment_id <= 0) {
			wp_send_json_error(['message' => __('معرف التسجيل غير صحيح.', 'use-ilyes')]);
		}

		$enrollment = get_post($enrollment_id);
		if (!$enrollment || 'tutor_enrolled' !== $enrollment->post_type) {
			wp_send_json_error(['message' => __('سجل التسجيل غير موجود.', 'use-ilyes')]);
		}

		// حذف أو إلغاء التسجيل
		if (function_exists('tutor_utils')) {
			tutor_utils()->cancel_course_enrol($enrollment->post_parent, (int) $enrollment->post_author);
		} else {
			wp_delete_post($enrollment_id, true);
		}

		wp_send_json_success(['message' => __('تم إلغاء تسجيل الطالب بنجاح.', 'use-ilyes')]);
	}

	/**
	 * التحقق من تسجيل الطالب في دورة.
	 */
	private function is_enrolled(int $course_id, int $user_id): bool {
		if (function_exists('tutor_utils')) {
			return (bool) tutor_utils()->is_enrolled($course_id, $user_id);
		}

		$existing = get_posts([
			'post_type'      => 'tutor_enrolled',
			'post_status'    => 'completed',
			'post_parent'    => $course_id,
			'author'         => $user_id,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		]);

		return !empty($existing);
	}
}
