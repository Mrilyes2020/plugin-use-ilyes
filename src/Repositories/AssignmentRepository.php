<?php
/**
 * مستودع بيانات تسليمات الواجبات (Assignment Repository).
 *
 * يدير جدول قاعدة البيانات {prefix}use_ilyes_assignment_submissions
 * لتسجيل حلول الطلاب، الملفات المرفقة، درجات التقييم وملاحظات الأساتذة.
 *
 * @package UseIlyes\Repositories
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Repositories;

defined('ABSPATH') || exit;

final class AssignmentRepository {

	private string $table_name;

	public function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'use_ilyes_assignment_submissions';
	}

	/**
	 * إنشاء جدول تسليمات الواجبات في قاعدة البيانات.
	 */
	public static function create_table(): void {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'use_ilyes_assignment_submissions';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			assignment_id bigint(20) unsigned NOT NULL,
			course_id bigint(20) unsigned NOT NULL,
			student_id bigint(20) unsigned NOT NULL,
			submitted_at datetime NOT NULL,
			content longtext,
			file_url varchar(512) DEFAULT '',
			file_name varchar(255) DEFAULT '',
			status varchar(20) NOT NULL DEFAULT 'submitted',
			grade decimal(5,2) DEFAULT 0.00,
			max_grade decimal(5,2) DEFAULT 100.00,
			feedback text,
			evaluated_at datetime DEFAULT NULL,
			evaluated_by bigint(20) unsigned DEFAULT 0,
			PRIMARY KEY  (id),
			KEY assignment_id (assignment_id),
			KEY course_id (course_id),
			KEY student_id (student_id),
			KEY status (status)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);
	}

	/**
	 * إدراج تسليم جديد للواجب.
	 *
	 * @param array<string, mixed> $data
	 * @return int معرف التسليم المنشأ
	 */
	public function insert(array $data): int {
		global $wpdb;

		$inserted = $wpdb->insert(
			$this->table_name,
			[
				'assignment_id' => absint($data['assignment_id'] ?? 0),
				'course_id'     => absint($data['course_id'] ?? 0),
				'student_id'    => absint($data['student_id'] ?? get_current_user_id()),
				'submitted_at'  => (string) ($data['submitted_at'] ?? current_time('mysql', true)),
				'content'       => wp_kses_post((string) ($data['content'] ?? '')),
				'file_url'      => esc_url_raw((string) ($data['file_url'] ?? '')),
				'file_name'     => sanitize_file_name((string) ($data['file_name'] ?? '')),
				'status'        => sanitize_text_field((string) ($data['status'] ?? 'submitted')),
				'grade'         => (float) ($data['grade'] ?? 0.00),
				'max_grade'     => (float) ($data['max_grade'] ?? 100.00),
				'feedback'      => sanitize_textarea_field((string) ($data['feedback'] ?? '')),
			],
			['%d', '%d', '%d', '%s', '%s', '%s', '%s', '%s', '%f', '%f', '%s']
		);

		return $inserted ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * تقييم وتصحيح الواجب من قبل الأستاذ.
	 *
	 * @param int                  $submission_id
	 * @param array<string, mixed> $eval_data (grade, feedback, status, evaluated_by)
	 * @return bool
	 */
	public function evaluate(int $submission_id, array $eval_data): bool {
		global $wpdb;

		$updated = $wpdb->update(
			$this->table_name,
			[
				'grade'        => (float) ($eval_data['grade'] ?? 0.00),
				'feedback'     => sanitize_textarea_field((string) ($eval_data['feedback'] ?? '')),
				'status'       => sanitize_text_field((string) ($eval_data['status'] ?? 'evaluated')),
				'evaluated_by' => absint($eval_data['evaluated_by'] ?? get_current_user_id()),
				'evaluated_at' => current_time('mysql', true),
			],
			['id' => $submission_id],
			['%f', '%s', '%s', '%d', '%s'],
			['%d']
		);

		return false !== $updated;
	}

	/**
	 * جلب تسليم بواسطة المعرف.
	 *
	 * @param int $id
	 * @return array<string, mixed>|null
	 */
	public function get_by_id(int $id): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM {$this->table_name} WHERE id = %d", $id),
			\ARRAY_A
		);
		return $row ? $this->format_row($row) : null;
	}

	/**
	 * جلب آخر تسليم لطالب في واجب معين.
	 *
	 * @param int $assignment_id
	 * @param int $student_id
	 * @return array<string, mixed>|null
	 */
	public function get_student_submission(int $assignment_id, int $student_id): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$this->table_name} WHERE assignment_id = %d AND student_id = %d ORDER BY submitted_at DESC LIMIT 1",
				$assignment_id,
				$student_id
			),
			\ARRAY_A
		);
		return $row ? $this->format_row($row) : null;
	}

	/**
	 * جلب جميع تسليمات طالب معين.
	 *
	 * @param int $student_id
	 * @return list<array<string, mixed>>
	 */
	public function get_by_student(int $student_id): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$this->table_name} WHERE student_id = %d ORDER BY submitted_at DESC",
				$student_id
			),
			\ARRAY_A
		);
		return array_map([$this, 'format_row'], $rows ?: []);
	}

	/**
	 * استعلام وتصفية التسليمات (للأستاذ والمدير).
	 *
	 * @param array<string, mixed> $args
	 * @return array{items: list<array<string, mixed>>, total: int, total_pages: int}
	 */
	public function query(array $args = []): array {
		global $wpdb;

		$where_clauses = ['1=1'];
		$params        = [];

		if (!empty($args['course_id'])) {
			$where_clauses[] = 'course_id = %d';
			$params[] = absint($args['course_id']);
		}
		if (!empty($args['assignment_id'])) {
			$where_clauses[] = 'assignment_id = %d';
			$params[] = absint($args['assignment_id']);
		}
		if (!empty($args['student_id'])) {
			$where_clauses[] = 'student_id = %d';
			$params[] = absint($args['student_id']);
		}
		if (!empty($args['status'])) {
			$where_clauses[] = 'status = %s';
			$params[] = sanitize_text_field((string) $args['status']);
		}

		$where_sql = implode(' AND ', $where_clauses);

		$count_sql = "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where_sql}";
		$total = !empty($params)
			? (int) $wpdb->get_var($wpdb->prepare($count_sql, ...$params))
			: (int) $wpdb->get_var($count_sql);

		$per_page = max(1, absint($args['per_page'] ?? 20));
		$page     = max(1, absint($args['page'] ?? 1));
		$offset   = ($page - 1) * $per_page;

		$query_sql = "SELECT * FROM {$this->table_name} WHERE {$where_sql} ORDER BY submitted_at DESC LIMIT %d OFFSET %d";
		$query_params = array_merge($params, [$per_page, $offset]);

		$rows = $wpdb->get_results(
			$wpdb->prepare($query_sql, ...$query_params),
			\ARRAY_A
		);

		return [
			'items'       => array_map([$this, 'format_row'], $rows ?: []),
			'total'       => $total,
			'total_pages' => (int) ceil($total / $per_page),
		];
	}

	/**
	 * تهيئة صف البيانات.
	 */
	private function format_row(array $row): array {
		$row['id']            = (int) $row['id'];
		$row['assignment_id'] = (int) $row['assignment_id'];
		$row['course_id']     = (int) $row['course_id'];
		$row['student_id']    = (int) $row['student_id'];
		$row['grade']         = (float) ($row['grade'] ?? 0.0);
		$row['max_grade']     = (float) ($row['max_grade'] ?? 100.0);
		$row['evaluated_by']  = (int) ($row['evaluated_by'] ?? 0);
		return $row;
	}
}
