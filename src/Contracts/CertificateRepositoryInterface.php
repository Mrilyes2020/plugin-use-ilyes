<?php
/**
 * واجهة مستودع الشهادات (Certificate Repository Interface).
 *
 * تحدد عمليات التخزين والاستعلام والسحب لقاعدة بيانات الشهادات.
 *
 * @package UseIlyes\Contracts
 * @since   1.5.0
 */

declare(strict_types=1);

namespace UseIlyes\Contracts;

defined('ABSPATH') || exit;

interface CertificateRepositoryInterface {

	/**
	 * إدخال شهادة جديدة في قاعدة البيانات.
	 *
	 * @param array<string, mixed> $data
	 * @return int معرف السجل الجديد، أو 0 عند الفشل (بما فيه وجود شهادة نشطة مسبقاً).
	 */
	public function insert(array $data): int;

	/**
	 * جلب شهادة بواسطة المعرف الداخلي (ID).
	 *
	 * @param int $id
	 * @return array<string, mixed>|null
	 */
	public function get_by_id(int $id): ?array;

	/**
	 * جلب شهادة بواسطة رقم التحقق الفريد.
	 *
	 * يطبّع الرقم قبل البحث لتحمّل أخطاء الإدخال اليدوي.
	 *
	 * @param string $number
	 * @return array<string, mixed>|null
	 */
	public function get_by_number(string $number): ?array;

	/**
	 * جلب الشهادة النشطة لطالب في دورة معينة.
	 *
	 * @param int $student_id
	 * @param int $course_id
	 * @return array<string, mixed>|null
	 */
	public function get_student_course_certificate(int $student_id, int $course_id): ?array;

	/**
	 * جلب شهادات طالب معين.
	 *
	 * @param int    $student_id
	 * @param string $status الحالة المطلوبة، أو 'any' لكل الحالات.
	 * @return list<array<string, mixed>>
	 */
	public function get_by_student(int $student_id, string $status = 'active'): array;

	/**
	 * استعلام وتصفية الشهادات مع دعم الترقيم (Pagination).
	 *
	 * @param array<string, mixed> $args (student_id, course_id, status, search, per_page, page)
	 * @return array{items: list<array<string, mixed>>, total: int, total_pages: int}
	 */
	public function query(array $args = []): array;

	/**
	 * سحب شهادة وإلغاء اعتمادها.
	 *
	 * يصفّر active_key ليتيح إصدار شهادة نشطة جديدة لنفس (الطالب، الدورة).
	 *
	 * @param int    $id
	 * @param int    $revoked_by معرف المستخدم الذي نفّذ السحب.
	 * @param string $reason     سبب السحب (يُعرض في لوحة الإدارة فقط).
	 * @return bool
	 */
	public function revoke(int $id, int $revoked_by, string $reason = ''): bool;

	/**
	 * إعادة تنشيط شهادة مسحوبة.
	 *
	 * تفشل إذا كانت هناك شهادة نشطة أخرى لنفس (الطالب، الدورة).
	 *
	 * @param int $id
	 * @return bool
	 */
	public function restore(int $id): bool;

	/**
	 * تحديث نمط عرض الشهادة (classic / modern / elegant).
	 *
	 * @param int    $id
	 * @param string $template
	 * @return bool
	 */
	public function update_template(int $id, string $template): bool;
}
