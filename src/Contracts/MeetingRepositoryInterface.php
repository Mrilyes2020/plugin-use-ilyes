<?php
/**
 * واجهة مستودع الاجتماعات (Meeting Repository Interface).
 *
 * تحدد عمليات التخزين والاستعلام لقاعدة بيانات الاجتماعات.
 *
 * @package UseIlyes\Contracts
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Contracts;

defined('ABSPATH') || exit;

interface MeetingRepositoryInterface {

	/**
	 * إدخال اجتماع جديد في قاعدة البيانات.
	 *
	 * @param array<string, mixed> $data
	 * @return int معرف السجل الجديد في جدول الاجتماعات.
	 */
	public function insert(array $data): int;

	/**
	 * تحديث بيانات اجتماع.
	 *
	 * @param int                  $id
	 * @param array<string, mixed> $data
	 * @return bool
	 */
	public function update(int $id, array $data): bool;

	/**
	 * حذف اجتماع من قاعدة البيانات.
	 *
	 * @param int $id
	 * @return bool
	 */
	public function delete(int $id): bool;

	/**
	 * جلب اجتماع بواسطة المعرف الداخلي (ID).
	 *
	 * @param int $id
	 * @return array<string, mixed>|null
	 */
	public function get_by_id(int $id): ?array;

	/**
	 * جلب اجتماع بواسطة معرف Zoom (Zoom Meeting ID).
	 *
	 * @param int|string $zoom_meeting_id
	 * @return array<string, mixed>|null
	 */
	public function get_by_zoom_id(int|string $zoom_meeting_id): ?array;

	/**
	 * جلب اجتماعات مقرر معين (Tutor Course).
	 *
	 * @param int $course_id
	 * @return list<array<string, mixed>>
	 */
	public function get_by_course(int $course_id): array;

	/**
	 * جلب اجتماعات مجموعة معينة (BuddyBoss Group).
	 *
	 * @param int $group_id
	 * @return list<array<string, mixed>>
	 */
	public function get_by_group(int $group_id): array;

	/**
	 * استعلام وتصفية الاجتماعات مع دعم الترقيم (Pagination).
	 *
	 * @param array<string, mixed> $args (host_id, course_id, group_id, status, search, per_page, page, orderby, order)
	 * @return array{items: list<array<string, mixed>>, total: int, total_pages: int}
	 */
	public function query(array $args = []): array;
}
