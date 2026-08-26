<?php
/**
 * جسر ربط لوحة تحكم Tutor LMS 4.x بنظام ReadyLaunch والإضافة.
 *
 * يدير تسجيل التبويبات المخصصة عبر فلاتر Tutor 4.x الحديثة:
 * `tutor_student_dashboard_nav`, `tutor_instructor_dashboard_nav`,
 * و `load_dashboard_template_part_from_other_location`.
 *
 * @package UseIlyes\ReadyLaunch
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\ReadyLaunch;

defined('ABSPATH') || exit;

final class DashboardBridge {

	/**
	 * خريطة التبويبات المخصصة وقوالبها.
	 *
	 * @var array<string, array{title: string, icon: string, role: string, template: string}>
	 */
	private array $custom_tabs = [];

	public function __construct() {
		$this->custom_tabs = [
			'use_ilyes_assignments' => [
				'title'    => __('واجباتي ومشاريعي', 'use-ilyes'),
				'icon'     => 'ttr tutor-icon-assignment',
				'role'     => 'student',
				'template' => USE_ILYES_PATH . 'templates/student-assignments-tab.php',
			],
			'use_ilyes_evaluate_assignments' => [
				'title'    => __('تصحيح الواجبات', 'use-ilyes'),
				'icon'     => 'ttr tutor-icon-edit',
				'role'     => 'instructor',
				'template' => USE_ILYES_PATH . 'templates/instructor-assignments-review.php',
			],
		];
	}

	/**
	 * تسجيل فلاتر وهوكات لوحة التحكم.
	 */
	public function register(): void {
		// 1. تسجيل التبويبات في قوائم لوحة تحكم الطالب والمدرس
		add_filter('tutor_student_dashboard_nav', [$this, 'add_student_nav_items']);
		add_filter('tutor_instructor_dashboard_nav', [$this, 'add_instructor_nav_items']);

		// 2. توجيه قوالب التبويبات عبر الفلتر المخصص لـ Tutor 4.x
		add_filter('load_dashboard_template_part_from_other_location', [$this, 'route_dashboard_template']);
	}

	/**
	 * إضافة تبويبات الطالب.
	 *
	 * @param array<string, mixed> $nav_items عناصر القائمة الحالية.
	 * @return array<string, mixed>
	 */
	public function add_student_nav_items(array $nav_items): array {
		foreach ($this->custom_tabs as $slug => $data) {
			if ('student' === $data['role'] || 'both' === $data['role']) {
				$nav_items[$slug] = [
					'title' => $data['title'],
					'icon'  => $data['icon'],
				];
			}
		}

		return $nav_items;
	}

	/**
	 * إضافة تبويبات المدرس.
	 *
	 * @param array<string, mixed> $nav_items عناصر القائمة الحالية.
	 * @return array<string, mixed>
	 */
	public function add_instructor_nav_items(array $nav_items): array {
		$instructor_role = function_exists('tutor') ? tutor()->instructor_role : 'tutor_instructor';

		foreach ($this->custom_tabs as $slug => $data) {
			if ('instructor' === $data['role'] || 'both' === $data['role']) {
				$nav_items[$slug] = [
					'title'    => $data['title'],
					'icon'     => $data['icon'],
					'auth_cap' => $instructor_role,
				];
			}
		}

		return $nav_items;
	}

	/**
	 * تحديد المسار الكامل لقالب التبويب المخصص عند النقر عليه في لوحة التحكم.
	 *
	 * @param string $location المسار الممرر من إضافات أخرى (افتراضياً فارغ).
	 * @return string المسار المطلق للقالب أو المسار الأصلي كما هو.
	 */
	public function route_dashboard_template(string $location): string {
		global $wp_query;

		$dashboard_page = $wp_query->query_vars['tutor_dashboard_page'] ?? '';
		if (empty($dashboard_page) && isset($_GET['tutor_dashboard_page'])) { // phpcs:ignore
			$dashboard_page = sanitize_key($_GET['tutor_dashboard_page']);
		}

		if (!empty($dashboard_page) && isset($this->custom_tabs[$dashboard_page])) {
			$template_file = $this->custom_tabs[$dashboard_page]['template'];
			if (file_exists($template_file)) {
				return $template_file;
			}
		}

		return $location;
	}
}
