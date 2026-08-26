<?php
/**
 * واجهة عميل Zoom API (Zoom Client Interface).
 *
 * تحدد العقود الخاصة بإنشاء، قراءة، تعديل، وحذف الاجتماعات،
 * والتحقق من صحة الاتصال مع Zoom Server-to-Server OAuth.
 *
 * @package UseIlyes\Contracts
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Contracts;

defined('ABSPATH') || exit;

interface ZoomClientInterface {

	/**
	 * التحقق من صحة الاتصال بـ Zoom API.
	 *
	 * @since 1.0.0
	 *
	 * @return array{success: bool, message: string, data?: array<string, mixed>}
	 */
	public function test_connection(): array;

	/**
	 * إنشاء اجتماع Zoom جديد.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $meeting_data بيانات الاجتماع (title, start_time, duration, timezone, settings).
	 *
	 * @return array<string, mixed> تفاصيل الاجتماع المنشأ من Zoom (id, join_url, start_url, password, etc.).
	 *
	 * @throws \RuntimeException في حال حدوث خطأ من Zoom API.
	 */
	public function create_meeting(array $meeting_data): array;

	/**
	 * جلب تفاصيل اجتماع موجود من Zoom.
	 *
	 * @since 1.0.0
	 *
	 * @param int|string $zoom_meeting_id رقم تعريف الاجتماع في Zoom.
	 *
	 * @return array<string, mixed>
	 *
	 * @throws \RuntimeException في حال تعذر جلب الاجتماع.
	 */
	public function get_meeting(int|string $zoom_meeting_id): array;

	/**
	 * تحديث بيانات اجتماع موجود في Zoom.
	 *
	 * @since 1.0.0
	 *
	 * @param int|string           $zoom_meeting_id رقم تعريف الاجتماع في Zoom.
	 * @param array<string, mixed> $meeting_data    البيانات المحدثة.
	 *
	 * @return bool true في حال نجاح التحديث.
	 *
	 * @throws \RuntimeException في حال فشل التحديث.
	 */
	public function update_meeting(int|string $zoom_meeting_id, array $meeting_data): bool;

	/**
	 * حذف اجتماع من Zoom.
	 *
	 * @since 1.0.0
	 *
	 * @param int|string $zoom_meeting_id رقم تعريف الاجتماع في Zoom.
	 *
	 * @return bool true في حال نجاح الحذف.
	 *
	 * @throws \RuntimeException في حال فشل الحذف.
	 */
	public function delete_meeting(int|string $zoom_meeting_id): bool;
}
