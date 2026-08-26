<?php
/**
 * خدمة لوحة الإحصائيات ورسوم البيانات للمدير (Executive Analytics Dashboard Service).
 *
 * تتولى:
 * 1. حساب مؤشرات الأداء الرئيسية (KPIs) للمنصة التعليمية.
 * 2. تجميع إحصائيات التسجيلات الشهرية واليومية لرسوم Chart.js البيانية.
 * 3. تحليل معدلات إكمال الدورات ونسب نجاح الطلاب في الواجبات والاختبارات.
 * 4. عرض واجهة لوحة تحكم تفاعلية أنيقة بأسلوب Apple HIG.
 *
 * @package UseIlyes\Services
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

final class AnalyticsDashboardService {

	/**
	 * تسجيل hooks لوحة الإحصائيات.
	 */
	public function register(): void {
		add_action('admin_menu', [$this, 'register_menu_page'], 20);
		add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
	}

	/**
	 * تسجيل صفحة لوحة الإحصائيات في قائمة Use Ilyes.
	 */
	public function register_menu_page(): void {
		add_submenu_page(
			'use-ilyes',
			__('لوحة الإحصائيات', 'use-ilyes'),
			__('لوحة الإحصائيات 📊', 'use-ilyes'),
			'manage_options',
			'use-ilyes-analytics',
			[$this, 'render_analytics_page']
		);
	}

	/**
	 * تحميل مكتبة Chart.js وأصول الواجهة عند زيارة صفحة الإحصائيات.
	 *
	 * @param string $hook_suffix
	 */
	public function enqueue_assets(string $hook_suffix): void {
		if ('use-ilyes_page_use-ilyes-analytics' !== $hook_suffix) {
			return;
		}

		// تحميل Chart.js من CDN آمن وخفيف
		wp_enqueue_script(
			'chart-js',
			'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js',
			[],
			'4.4.1',
			true
		);

		wp_enqueue_style(
			'use-ilyes-admin-ui',
			USE_ILYES_URL . 'assets/css/admin-ui.css',
			[],
			USE_ILYES_VERSION
		);
	}

	/**
	 * تجميع وحساب كافة إحصائيات المنصة.
	 *
	 * @return array<string, mixed>
	 */
	public function get_platform_analytics(): array {
		global $wpdb;

		// 1. إجمالي الطلاب المسجلين
		$total_students = (int) $wpdb->get_var(
			"SELECT COUNT(DISTINCT post_author) FROM {$wpdb->posts} WHERE post_type = 'tutor_enrolled' AND post_status = 'completed'"
		);

		// 2. إجمالي التسجيلات
		$total_enrollments = (int) $wpdb->get_var(
			"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'tutor_enrolled' AND post_status = 'completed'"
		);

		// 3. إجمالي الدورات المنشورة
		$total_courses = (int) wp_count_posts('courses')->publish;

		// 4. إجمالي الشهادات الصادرة
		$cert_table = $wpdb->prefix . 'use_ilyes_certificates';
		$total_certificates = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$cert_table} WHERE status = 'active'");

		// 5. إجمالي الواجبات والتقييمات
		$assign_table = $wpdb->prefix . 'use_ilyes_assignment_submissions';
		$total_assignments = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$assign_table}");
		$evaluated_assignments = (int) $wpdb->get_var("SELECT COUNT(id) FROM {$assign_table} WHERE status = 'evaluated'");
		$avg_assignment_grade = (float) $wpdb->get_var("SELECT AVG(grade) FROM {$assign_table} WHERE status = 'evaluated'") ?: 0.0;

		// 6. التسجيلات الشهرية لآخر 6 أشهر (للرسم البياني الخطي)
		$monthly_query = $wpdb->get_results(
			"SELECT DATE_FORMAT(post_date, '%Y-%m') as month_label, COUNT(ID) as count 
			FROM {$wpdb->posts} 
			WHERE post_type = 'tutor_enrolled' AND post_status = 'completed' AND post_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH) 
			GROUP BY month_label 
			ORDER BY month_label ASC",
			ARRAY_A
		);

		$months_labels = [];
		$months_data   = [];
		if (!empty($monthly_query)) {
			foreach ($monthly_query as $row) {
				$months_labels[] = $row['month_label'];
				$months_data[]   = (int) $row['count'];
			}
		} else {
			$months_labels = [gmdate('Y-m')];
			$months_data   = [$total_enrollments];
		}

		// 7. أكثر 5 دورات تسجيلاً
		$top_courses_query = $wpdb->get_results(
			"SELECT post_parent as course_id, COUNT(ID) as enroll_count 
			FROM {$wpdb->posts} 
			WHERE post_type = 'tutor_enrolled' AND post_status = 'completed' 
			GROUP BY post_parent 
			ORDER BY enroll_count DESC 
			LIMIT 5",
			ARRAY_A
		);

		$top_courses_labels = [];
		$top_courses_data   = [];
		$top_courses_list   = [];
		foreach ($top_courses_query as $row) {
			$course = get_post((int) $row['course_id']);
			$title  = $course ? $course->post_title : sprintf(__('دورة #%d', 'use-ilyes'), (int) $row['course_id']);
			$top_courses_labels[] = mb_substr($title, 0, 25) . (mb_strlen($title) > 25 ? '...' : '');
			$top_courses_data[]   = (int) $row['enroll_count'];
			$top_courses_list[]   = [
				'id'     => (int) $row['course_id'],
				'title'  => $title,
				'count'  => (int) $row['enroll_count'],
				'author' => $course ? get_the_author_meta('display_name', $course->post_author) : '',
			];
		}

		// 8. معدل إكمال الدورات (تقريبي بناء على الشهادات والتسجيلات)
		$completion_rate = $total_enrollments > 0 ? round(($total_certificates / $total_enrollments) * 100, 1) : 0;

		return [
			'total_students'        => $total_students,
			'total_enrollments'     => $total_enrollments,
			'total_courses'         => $total_courses,
			'total_certificates'    => $total_certificates,
			'total_assignments'     => $total_assignments,
			'evaluated_assignments' => $evaluated_assignments,
			'avg_assignment_grade'  => round($avg_assignment_grade, 1),
			'completion_rate'       => $completion_rate,
			'months_labels'         => $months_labels,
			'months_data'           => $months_data,
			'top_courses_labels'    => $top_courses_labels,
			'top_courses_data'      => $top_courses_data,
			'top_courses_list'      => $top_courses_list,
		];
	}

	/**
	 * عرض واجهة لوحة الإحصائيات.
	 */
	public function render_analytics_page(): void {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('ليس لديك صلاحية للوصول إلى هذه الصفحة.', 'use-ilyes'));
		}

		$stats = $this->get_platform_analytics();

		require USE_ILYES_PATH . 'src/Admin/views/analytics-dashboard.php';
	}
}
