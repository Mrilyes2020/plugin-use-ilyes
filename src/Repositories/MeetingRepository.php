<?php
/**
 * مستودع الاجتماعات في قاعدة بيانات ووردبريس (Meeting Repository).
 *
 * ينفذ استعلامات قاعدة البيانات للجدول المخصص {prefix}use_ilyes_meetings
 * مع حماية كاملة عبر $wpdb->prepare() والتعامل مع التشفير لكلمات المرور.
 *
 * @package UseIlyes\Repositories
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Repositories;

use UseIlyes\Contracts\MeetingRepositoryInterface;
use UseIlyes\Services\Encryption;

defined('ABSPATH') || exit;

final class MeetingRepository implements MeetingRepositoryInterface {

	/**
	 * اسم الجدول مسبوقاً ببادئة قاعدة البيانات.
	 */
	private string $table_name;

	public function __construct() {
		global $wpdb;
		$this->table_name = $wpdb->prefix . 'use_ilyes_meetings';
	}

	/**
	 * إدراج اجتماع جديد.
	 */
	public function insert(array $data): int {
		global $wpdb;

		$password_encrypted = !empty($data['password']) ? Encryption::encrypt((string) $data['password']) : '';
		$settings_json      = isset($data['settings']) && is_array($data['settings']) ? (string) wp_json_encode($data['settings']) : (string) ($data['settings'] ?? '{}');

		$inserted = $wpdb->insert(
			$this->table_name,
			[
				'zoom_meeting_id' => absint($data['zoom_meeting_id'] ?? 0),
				'host_id'         => absint($data['host_id'] ?? get_current_user_id()),
				'title'           => sanitize_text_field((string) ($data['title'] ?? '')),
				'description'     => sanitize_textarea_field((string) ($data['description'] ?? '')),
				'start_time'      => (string) ($data['start_time'] ?? gmdate('Y-m-d H:i:s')),
				'duration'        => absint($data['duration'] ?? 60),
				'timezone'        => sanitize_text_field((string) ($data['timezone'] ?? 'UTC')),
				'password'        => $password_encrypted,
				'join_url'        => esc_url_raw((string) ($data['join_url'] ?? '')),
				'start_url'       => esc_url_raw((string) ($data['start_url'] ?? '')),
				'status'          => sanitize_text_field((string) ($data['status'] ?? 'scheduled')),
				'settings'        => $settings_json,
				'course_id'       => !empty($data['course_id']) ? absint($data['course_id']) : null,
				'lesson_id'       => !empty($data['lesson_id']) ? absint($data['lesson_id']) : null,
				'group_id'        => !empty($data['group_id']) ? absint($data['group_id']) : null,
				'created_at'      => current_time('mysql', true),
				'updated_at'      => current_time('mysql', true),
			],
			[
				'%d', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s', '%s', '%s', '%s',
				'%d', '%d', '%d', '%s', '%s'
			]
		);

		return $inserted ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * تحديث اجتماع.
	 */
	public function update(int $id, array $data): bool {
		global $wpdb;

		$fields = [];
		$formats = [];

		if (isset($data['zoom_meeting_id'])) {
			$fields['zoom_meeting_id'] = absint($data['zoom_meeting_id']);
			$formats[] = '%d';
		}
		if (isset($data['host_id'])) {
			$fields['host_id'] = absint($data['host_id']);
			$formats[] = '%d';
		}
		if (isset($data['title'])) {
			$fields['title'] = sanitize_text_field((string) $data['title']);
			$formats[] = '%s';
		}
		if (isset($data['description'])) {
			$fields['description'] = sanitize_textarea_field((string) $data['description']);
			$formats[] = '%s';
		}
		if (isset($data['start_time'])) {
			$fields['start_time'] = (string) $data['start_time'];
			$formats[] = '%s';
		}
		if (isset($data['duration'])) {
			$fields['duration'] = absint($data['duration']);
			$formats[] = '%d';
		}
		if (isset($data['timezone'])) {
			$fields['timezone'] = sanitize_text_field((string) $data['timezone']);
			$formats[] = '%s';
		}
		if (isset($data['password'])) {
			$fields['password'] = !empty($data['password']) ? Encryption::encrypt((string) $data['password']) : '';
			$formats[] = '%s';
		}
		if (isset($data['join_url'])) {
			$fields['join_url'] = esc_url_raw((string) $data['join_url']);
			$formats[] = '%s';
		}
		if (isset($data['start_url'])) {
			$fields['start_url'] = esc_url_raw((string) $data['start_url']);
			$formats[] = '%s';
		}
		if (isset($data['status'])) {
			$fields['status'] = sanitize_text_field((string) $data['status']);
			$formats[] = '%s';
		}
		if (isset($data['settings'])) {
			$fields['settings'] = is_array($data['settings']) ? (string) wp_json_encode($data['settings']) : (string) $data['settings'];
			$formats[] = '%s';
		}
		if (array_key_exists('course_id', $data)) {
			if (!empty($data['course_id'])) {
				$fields['course_id'] = absint($data['course_id']);
				$formats[] = '%d';
			} else {
				$fields['course_id'] = null;
				$formats[] = null;
			}
		}
		if (array_key_exists('lesson_id', $data)) {
			if (!empty($data['lesson_id'])) {
				$fields['lesson_id'] = absint($data['lesson_id']);
				$formats[] = '%d';
			} else {
				$fields['lesson_id'] = null;
				$formats[] = null;
			}
		}
		if (array_key_exists('group_id', $data)) {
			if (!empty($data['group_id'])) {
				$fields['group_id'] = absint($data['group_id']);
				$formats[] = '%d';
			} else {
				$fields['group_id'] = null;
				$formats[] = null;
			}
		}

		$fields['updated_at'] = current_time('mysql', true);
		$formats[] = '%s';

		$updated = $wpdb->update(
			$this->table_name,
			$fields,
			['id' => $id],
			$formats,
			['%d']
		);

		return false !== $updated;
	}

	/**
	 * حذف اجتماع.
	 */
	public function delete(int $id): bool {
		global $wpdb;
		$deleted = $wpdb->delete($this->table_name, ['id' => $id], ['%d']);
		return false !== $deleted && $deleted > 0;
	}

	/**
	 * جلب اجتماع بالمعرف.
	 */
	public function get_by_id(int $id): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM {$this->table_name} WHERE id = %d", $id),
			ARRAY_A
		);
		return $row ? $this->format_row($row) : null;
	}

	/**
	 * جلب اجتماع بمعرف Zoom.
	 */
	public function get_by_zoom_id(int|string $zoom_meeting_id): ?array {
		global $wpdb;
		$row = $wpdb->get_row(
			$wpdb->prepare("SELECT * FROM {$this->table_name} WHERE zoom_meeting_id = %s", (string) $zoom_meeting_id),
			ARRAY_A
		);
		return $row ? $this->format_row($row) : null;
	}

	/**
	 * جلب اجتماعات مقرر.
	 */
	public function get_by_course(int $course_id): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM {$this->table_name} WHERE course_id = %d ORDER BY start_time ASC", $course_id),
			ARRAY_A
		);
		return array_map([$this, 'format_row'], $rows ?: []);
	}

	/**
	 * جلب اجتماعات مجموعة.
	 */
	public function get_by_group(int $group_id): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare("SELECT * FROM {$this->table_name} WHERE group_id = %d ORDER BY start_time ASC", $group_id),
			ARRAY_A
		);
		return array_map([$this, 'format_row'], $rows ?: []);
	}

	/**
	 * استعلام الاجتماعات مع التصفية والترقيم.
	 */
	public function query(array $args = []): array {
		global $wpdb;

		$where_clauses = ['1=1'];
		$params        = [];

		if (!empty($args['host_id'])) {
			$where_clauses[] = 'host_id = %d';
			$params[] = absint($args['host_id']);
		}

		if (!empty($args['course_id'])) {
			$where_clauses[] = 'course_id = %d';
			$params[] = absint($args['course_id']);
		}

		if (!empty($args['group_id'])) {
			$where_clauses[] = 'group_id = %d';
			$params[] = absint($args['group_id']);
		}

		if (!empty($args['status'])) {
			$where_clauses[] = 'status = %s';
			$params[] = sanitize_text_field((string) $args['status']);
		}

		if (!empty($args['search'])) {
			$search = '%' . $wpdb->esc_like(sanitize_text_field((string) $args['search'])) . '%';
			$where_clauses[] = '(title LIKE %s OR description LIKE %s OR zoom_meeting_id LIKE %s)';
			$params[] = $search;
			$params[] = $search;
			$params[] = $search;
		}

		$where_sql = implode(' AND ', $where_clauses);

		// حساب العدد الإجمالي
		$count_sql = "SELECT COUNT(*) FROM {$this->table_name} WHERE {$where_sql}";
		$total = !empty($params)
			? (int) $wpdb->get_var($wpdb->prepare($count_sql, ...$params))
			: (int) $wpdb->get_var($count_sql);

		// الترتيب
		$allowed_orderby = ['id', 'title', 'start_time', 'duration', 'status', 'created_at'];
		$orderby = in_array($args['orderby'] ?? '', $allowed_orderby, true) ? $args['orderby'] : 'start_time';
		$order   = strtoupper((string) ($args['order'] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

		// الترقيم
		$per_page = max(1, absint($args['per_page'] ?? 20));
		$page     = max(1, absint($args['page'] ?? 1));
		$offset   = ($page - 1) * $per_page;

		$query_sql = "SELECT * FROM {$this->table_name} WHERE {$where_sql} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		$query_params = array_merge($params, [$per_page, $offset]);

		$rows = $wpdb->get_results(
			$wpdb->prepare($query_sql, ...$query_params),
			ARRAY_A
		);

		return [
			'items'       => array_map([$this, 'format_row'], $rows ?: []),
			'total'       => $total,
			'total_pages' => (int) ceil($total / $per_page),
		];
	}

	/**
	 * تجهيز الصف وتنسيق الحقول التلقائية وفك تشفير كلمة المرور عند الحاجة.
	 */
	private function format_row(array $row): array {
		$row['id']              = (int) $row['id'];
		$row['zoom_meeting_id'] = (string) $row['zoom_meeting_id'];
		$row['host_id']         = (int) $row['host_id'];
		$row['duration']        = (int) $row['duration'];
		$row['course_id']       = !empty($row['course_id']) ? (int) $row['course_id'] : null;
		$row['lesson_id']       = !empty($row['lesson_id']) ? (int) $row['lesson_id'] : null;
		$row['group_id']        = !empty($row['group_id']) ? (int) $row['group_id'] : null;

		// إعدادات JSON
		$row['settings'] = !empty($row['settings']) ? json_decode((string) $row['settings'], true) : [];

		// فك تشفير كلمة المرور إن وجدت
		if (!empty($row['password'])) {
			try {
				$row['plain_password'] = Encryption::decrypt((string) $row['password']);
			} catch (\Throwable) {
				$row['plain_password'] = '';
			}
		} else {
			$row['plain_password'] = '';
		}

		return $row;
	}
}
