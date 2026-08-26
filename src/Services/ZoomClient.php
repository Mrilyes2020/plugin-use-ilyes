<?php
/**
 * عميل Zoom REST API الرسمي (Zoom API Client).
 *
 * يوفر العمليات الأساسية على Zoom API عبر HTTP API في ووردبريس:
 * - اختبار الاتصال وجلب معلومات المستخدم
 * - إنشاء الاجتماعات مع خيارات الفيديو وكتم الصوت وكلمة المرور
 * - تعديل الاجتماعات
 * - حذف الاجتماعات
 * - معالجة أخطاء Rate Limiting و Timeouts
 *
 * @package UseIlyes\Services
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Contracts\ZoomClientInterface;

defined('ABSPATH') || exit;

final class ZoomClient implements ZoomClientInterface {

	/**
	 * عنوان API الأساسي لـ Zoom.
	 */
	private const API_BASE = 'https://api.zoom.us/v2';

	/**
	 * اختبار الاتصال بـ Zoom API.
	 *
	 * @since 1.0.0
	 *
	 * @return array{success: bool, message: string, data?: array<string, mixed>}
	 */
	public function test_connection(): array {
		try {
			// محاولة جلب المستخدم المسؤول للتأكد من صحة الصلاحيات (user:read:admin أو meeting:read:admin)
			$response = $this->request('GET', '/users/me');

			return [
				'success' => true,
				'message' => sprintf(
					/* translators: 1: Host display name, 2: Host email */
					__('تم الاتصال بنجاح بحساب Zoom (%1$s - %2$s).', 'use-ilyes'),
					$response['first_name'] ?? 'Zoom Host',
					$response['email'] ?? ''
				),
				'data'    => $response,
			];
		} catch (\Throwable $e) {
			return [
				'success' => false,
				'message' => $e->getMessage(),
			];
		}
	}

	/**
	 * إنشاء اجتماع Zoom جديد.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $meeting_data
	 *
	 * @return array<string, mixed>
	 *
	 * @throws \RuntimeException
	 */
	public function create_meeting(array $meeting_data): array {
		$payload = [
			'topic'      => sanitize_text_field((string) ($meeting_data['title'] ?? 'WordPress Meeting')),
			'type'       => 2, // Scheduled meeting
			'start_time' => (string) ($meeting_data['start_time'] ?? gmdate('Y-m-d\TH:i:s\Z')),
			'duration'   => absint($meeting_data['duration'] ?? 60),
			'timezone'   => sanitize_text_field((string) ($meeting_data['timezone'] ?? 'UTC')),
			'agenda'     => sanitize_textarea_field((string) ($meeting_data['description'] ?? '')),
			'settings'   => [
				'host_video'        => !empty($meeting_data['settings']['host_video']),
				'participant_video' => !empty($meeting_data['settings']['participant_video']),
				'join_before_host'  => !empty($meeting_data['settings']['join_before_host']),
				'mute_upon_entry'   => !empty($meeting_data['settings']['mute_upon_entry']),
				'waiting_room'      => !empty($meeting_data['settings']['waiting_room']),
				'approval_type'     => 2, // No registration required
				'audio'             => 'both',
				'auto_recording'    => 'none',
			],
		];

		if (!empty($meeting_data['password'])) {
			$payload['password'] = sanitize_text_field((string) $meeting_data['password']);
		}

		return $this->request('POST', '/users/me/meetings', $payload);
	}

	/**
	 * جلب تفاصيل اجتماع موجود من Zoom.
	 *
	 * @since 1.0.0
	 *
	 * @param int|string $zoom_meeting_id
	 *
	 * @return array<string, mixed>
	 */
	public function get_meeting(int|string $zoom_meeting_id): array {
		return $this->request('GET', '/meetings/' . rawurlencode((string) $zoom_meeting_id));
	}

	/**
	 * تحديث اجتماع Zoom.
	 *
	 * @since 1.0.0
	 *
	 * @param int|string           $zoom_meeting_id
	 * @param array<string, mixed> $meeting_data
	 *
	 * @return bool
	 */
	public function update_meeting(int|string $zoom_meeting_id, array $meeting_data): bool {
		$payload = [];

		if (isset($meeting_data['title'])) {
			$payload['topic'] = sanitize_text_field((string) $meeting_data['title']);
		}
		if (isset($meeting_data['start_time'])) {
			$payload['start_time'] = (string) $meeting_data['start_time'];
		}
		if (isset($meeting_data['duration'])) {
			$payload['duration'] = absint($meeting_data['duration']);
		}
		if (isset($meeting_data['timezone'])) {
			$payload['timezone'] = sanitize_text_field((string) $meeting_data['timezone']);
		}
		if (isset($meeting_data['description'])) {
			$payload['agenda'] = sanitize_textarea_field((string) $meeting_data['description']);
		}
		if (!empty($meeting_data['password'])) {
			$payload['password'] = sanitize_text_field((string) $meeting_data['password']);
		}

		if (isset($meeting_data['settings']) && is_array($meeting_data['settings'])) {
			$payload['settings'] = [
				'host_video'        => !empty($meeting_data['settings']['host_video']),
				'participant_video' => !empty($meeting_data['settings']['participant_video']),
				'join_before_host'  => !empty($meeting_data['settings']['join_before_host']),
				'mute_upon_entry'   => !empty($meeting_data['settings']['mute_upon_entry']),
				'waiting_room'      => !empty($meeting_data['settings']['waiting_room']),
			];
		}

		$this->request('PATCH', '/meetings/' . rawurlencode((string) $zoom_meeting_id), $payload);
		return true;
	}

	/**
	 * حذف اجتماع من Zoom.
	 *
	 * @since 1.0.0
	 *
	 * @param int|string $zoom_meeting_id
	 *
	 * @return bool
	 */
	public function delete_meeting(int|string $zoom_meeting_id): bool {
		$this->request('DELETE', '/meetings/' . rawurlencode((string) $zoom_meeting_id));
		return true;
	}

	/**
	 * إرسال طلب مهيكل إلى Zoom API مع إدارة التوكن والتكرار التلقائي في حال 401.
	 *
	 * @param string                    $method
	 * @param string                    $path
	 * @param array<string, mixed>|null $data
	 * @param bool                      $is_retry
	 *
	 * @return array<string, mixed>
	 *
	 * @throws \RuntimeException
	 */
	private function request(string $method, string $path, ?array $data = null, bool $is_retry = false): array {
		$token = ZoomOAuth::get_access_token($is_retry);
		$url   = self::API_BASE . $path;

		$args = [
			'method'  => $method,
			'headers' => [
				'Authorization' => 'Bearer ' . $token,
				'Content-Type'  => 'application/json',
				'Accept'        => 'application/json',
			],
			'timeout' => 15,
		];

		if (null !== $data && in_array($method, ['POST', 'PATCH', 'PUT'], true)) {
			$args['body'] = (string) wp_json_encode($data);
		}

		$response = wp_remote_request($url, $args);

		if (is_wp_error($response)) {
			throw new \RuntimeException(
				sprintf(
					/* translators: %s: HTTP error message */
					__('فشل الاتصال بـ Zoom API: %s', 'use-ilyes'),
					$response->get_error_message()
				)
			);
		}

		$status = (int) wp_remote_retrieve_response_code($response);
		$body_raw = (string) wp_remote_retrieve_body($response);
		$body = json_decode($body_raw, true);

		// في حال انتهاء التوكن فجأة، نجرب التجديد مرة واحدة فقط
		if (401 === $status && !$is_retry) {
			ZoomOAuth::clear_token_cache();
			return $this->request($method, $path, $data, true);
		}

		// استجابة 204 No Content (ناجحة في الحذف والتعديل)
		if (204 === $status) {
			return ['success' => true];
		}

		if ($status < 200 || $status >= 300) {
			$message = is_array($body) && isset($body['message']) ? (string) $body['message'] : "HTTP Error {$status}";
			throw new \RuntimeException(
				sprintf(
					/* translators: 1: Status code, 2: Error message */
					__('خطأ من Zoom API (كود %1$d): %2$s', 'use-ilyes'),
					$status,
					esc_html($message)
				)
			);
		}

		return is_array($body) ? $body : [];
	}
}
