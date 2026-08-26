<?php
/**
 * واجهة مزودي الوصول وتوقيع الفيديو (Video Access Provider Interface).
 *
 * @package UseIlyes\Contracts
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Contracts;

defined('ABSPATH') || exit;

use WP_Error;

interface VideoAccessProviderInterface {

	/**
	 * إرجاع المعرف الفريد لمزود الفيديو (e.g. 'local_private', 'cloudflare_stream', 'bunny_stream').
	 *
	 * @return string
	 */
	public function get_provider_id(): string;

	/**
	 * إرجاع الاسم البشري المقروء للمزود.
	 *
	 * @return string
	 */
	public function get_name(): string;

	/**
	 * التحقق مما إذا كان المزود مهيئاً بالبيانات والمفاتيح المطلوبة.
	 *
	 * @return bool
	 */
	public function is_configured(): bool;

	/**
	 * توليد رابط تشغيل موقع ومحمي أو رابط بث عبر الخادم.
	 *
	 * @param int                  $lesson_id  معرف الدرس
	 * @param int                  $user_id    معرف المستخدم / الطالب
	 * @param array<string, mixed> $video_data بيانات الفيديو الأصلية المخزنة في الدرس
	 * @return string|WP_Error
	 */
	public function get_signed_playback_url(int $lesson_id, int $user_id, array $video_data): string|WP_Error;

	/**
	 * التحقق من أحقية الطالب بالوصول للدرس والمحتوى.
	 *
	 * @param int $lesson_id
	 * @param int $user_id
	 * @return bool
	 */
	public function validate_access(int $lesson_id, int $user_id): bool;
}
