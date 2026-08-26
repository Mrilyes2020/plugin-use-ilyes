<?php
/**
 * خدمة التقارير وسجل الدرجات الموحد (Reports & Gradebook Service).
 *
 * تتولى:
 * 1. جمع إحصائيات الطلاب والنتائج ونسب الإكمال عبر كافة الدورات.
 * 2. دمج درجات الاختبارات والواجبات في سجل درجات موحد وسريع (Gradebook).
 * 3. نظام تخزين مؤقت (Transient Caching) لتسريع تحميل التقارير مع إبطال الكاش تلقائياً عند الأحداث.
 * 4. تصدير التقارير وسجل الدرجات بصيغة CSV تدعم اللغة العربية.
 * 5. حقن تبويب "سجل الدرجات والتقارير" في لوحة تحكم الأستاذ والمدير.
 *
 * @package UseIlyes\Services
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

final class ReportsGradebookService {

	private const CACHE_TTL = 600; // 10 دقائق

	/**
	 * تسجيل hooks التقارير وسجل الدرجات.
	 */
	public function register(): void {
		// 1. إضافة تبويب في لوحة تحكم Tutor LMS للأستاذ
		add_filter('tutor_dashboard_account_pages', [$this, 'add_gradebook_dashboard_tab']);
		add_action('tutor_load_dashboard_template_use_ilyes_gradebook', [$this, 'render_gradebook_tab']);

		// 2. معالجة تصدير تقرير CSV
		add_action('admin_post_use_ilyes_export_gradebook', [$this, 'handle_csv_export']);

		// 3. إبطال الكاش التلقائي عند تسجيل طالب جديد أو تقييم واجب
		add_action('tutor_after_enrolled', [$this, 'invalidate_cache_on_event']);
		add_action('use_ilyes_assignment_evaluated', [$this, 'invalidate_cache_on_event']);
		add_action('use_ilyes_assignment_submitted', [$this, 'invalidate_cache_on_event']);
	}

	/**
	 * إضافة تبويب سجل الدرجات إلى لوحة تحكم الأستاذ.
	 *
	 * @param array<string, array<string, mixed>> $pages
	 * @return array<string, array<string, mixed>>
	 */
	public function add_gradebook_dashboard_tab(array $pages): array {
		if (current_user_can('edit_posts')) {
			$pages['use_ilyes_gradebook'] = [
				'title'    => __('سجل الدرجات والتقارير', 'use-ilyes'),
				'auth_cap' => 'edit_posts',
				'icon'     => 'tutor-icon-analytics',
			];
		}
		return $pages;
	}

	/**
	 * جلب بيانات وسجلات درجات الطلاب في دورات المدرس مع دعم التخزين المؤقت.
	 *
	 * @param int  $instructor_id
	 * @param bool $force_refresh
	 * @return list<array<string, mixed>>
	 */
	public function get_instructor_gradebook_data(int $instructor_id, bool $force_refresh = false): array {
		$cache_key = 'use_ilyes_gradebook_' . $instructor_id;

		if (!$force_refresh) {
			$cached = get_transient($cache_key);
			if (is_array($cached)) {
				return $cached;
			}
		}

		global $wpdb;

		// جلب دورات المدرس
		$courses = get_posts([
			'post_type'      => 'courses',
			'post_status'    => 'publish',
			'author'         => $instructor_id,
			'posts_per_page' => 50,
			'fields'         => 'ids',
		]);

		if (empty($courses) && !current_user_can('manage_options')) {
			return [];
		}

		$course_ids_sql = !empty($courses) ? implode(',', array_map('absint', $courses)) : '0';
		$where_course   = current_user_can('manage_options') ? '1=1' : "e.post_parent IN ({$course_ids_sql})";

		// جلب الطلاب المسجلين
		$enrollments = $wpdb->get_results(
			"SELECT e.ID as enrollment_id, e.post_author as student_id, e.post_parent as course_id, e.post_date as enrolled_at 
			FROM {$wpdb->posts} e 
			WHERE e.post_type = 'tutor_enrolled' AND e.post_status = 'completed' AND {$where_course} 
			ORDER BY e.ID DESC LIMIT 100",
			ARRAY_A
		);

		if (empty($enrollments)) {
			return [];
		}

		// جلب كافة متوسطات تقييمات الواجبات دفعة واحدة بحلقة استعلام واحدة (تجنب مشكلة N+1)
		$sub_table = $wpdb->prefix . 'use_ilyes_assignment_submissions';
		$avg_grades = $wpdb->get_results(
			"SELECT course_id, student_id, AVG(grade) as avg_grade 
			FROM {$sub_table} 
			WHERE status = 'evaluated' 
			GROUP BY course_id, student_id",
			ARRAY_A
		);

		$grade_map = [];
		if (!empty($avg_grades)) {
			foreach ($avg_grades as $row) {
				$grade_map[$row['course_id'] . '_' . $row['student_id']] = round((float) $row['avg_grade'], 1);
			}
		}

		$gradebook_items = [];

		foreach ($enrollments as $enr) {
			$student_id = (int) $enr['student_id'];
			$course_id  = (int) $enr['course_id'];

			$student = get_userdata($student_id);
			$course  = get_post($course_id);

			// نسبة إكمال الدورة
			$progress = function_exists('tutor_utils') ? tutor_utils()->get_course_completed_percent($course_id, $student_id) : 0;

			$avg_assignment = $grade_map[$course_id . '_' . $student_id] ?? null;

			$gradebook_items[] = [
				'student_id'     => $student_id,
				'student_name'   => $student ? $student->display_name : __('طالب', 'use-ilyes'),
				'student_email'  => $student ? $student->user_email : '',
				'course_id'      => $course_id,
				'course_title'   => $course ? $course->post_title : __('دورة', 'use-ilyes'),
				'enrolled_at'    => $enr['enrolled_at'],
				'progress'       => (int) $progress,
				'avg_assignment' => $avg_assignment,
			];
		}

		// تخزين في الكاش لمدة 10 دقائق
		set_transient($cache_key, $gradebook_items, self::CACHE_TTL);

		return $gradebook_items;
	}

	/**
	 * إبطال التخزين المؤقت عند وقوع أحداث التعلم.
	 */
	public function invalidate_cache_on_event(): void {
		$user_id = get_current_user_id();
		if ($user_id > 0) {
			delete_transient('use_ilyes_gradebook_' . $user_id);
		}
	}

	/**
	 * عرض محتوى تبويب سجل الدرجات والتقارير في لوحة المدرس.
	 */
	public function render_gradebook_tab(): void {
		$instructor_id = get_current_user_id();
		$force_refresh = isset($_GET['refresh_cache']) && '1' === $_GET['refresh_cache'];
		$records       = $this->get_instructor_gradebook_data($instructor_id, $force_refresh);

		require USE_ILYES_PATH . 'templates/instructor-gradebook-tab.php';
	}

	/**
	 * معالجة تصدير سجل الدرجات إلى ملف CSV.
	 */
	public function handle_csv_export(): void {
		check_admin_referer('use_ilyes_export_gradebook_action', 'export_nonce');

		if (!current_user_can('edit_posts')) {
			wp_die(esc_html__('ليس لديك صلاحية لتصدير البيانات.', 'use-ilyes'));
		}

		$instructor_id = get_current_user_id();
		$records       = $this->get_instructor_gradebook_data($instructor_id, true);

		header('Content-Type: text/csv; charset=UTF-8');
		header('Content-Disposition: attachment; filename="use-ilyes-gradebook-' . gmdate('Y-m-d') . '.csv"');
		header('Pragma: no-cache');
		header('Expires: 0');

		$output = fopen('php://output', 'w');
		if (false !== $output) {
			// إضافة UTF-8 BOM لضمان قراءة الحروف العربية بشكل سليم في Excel
			fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

			// عناوين الأعمدة
			fputcsv($output, ['اسم الطالب', 'البريد الإلكتروني', 'الدورة التدريبية', 'تاريخ التسجيل', 'نسبة الإكمال %', 'متوسط درجات الواجبات']);

			foreach ($records as $r) {
				fputcsv($output, [
					$r['student_name'],
					$r['student_email'],
					$r['course_title'],
					$r['enrolled_at'],
					$r['progress'] . '%',
					null !== $r['avg_assignment'] ? $r['avg_assignment'] : '—',
				]);
			}

			fclose($output);
		}
		exit;
	}
}
