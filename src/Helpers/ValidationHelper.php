<?php
/**
 * مساعد التحقق من صحة المدخلات (Validation Helper).
 *
 * يوفر دوال فحص وتدقيق موحدة للبيانات والمدخلات قبل إرسالها للـ API أو حفظها بقاعدة البيانات،
 * مستوحى من أسلوب التحقق المعتمد في WordPress و Tutor LMS.
 *
 * @package UseIlyes\Helpers
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Helpers;

defined('ABSPATH') || exit;

final class ValidationHelper {

	/**
	 * التحقق من صحة بيانات الاجتماع (Meeting Payload Validation).
	 *
	 * @param array<string, mixed> $data
	 * @return array{valid: bool, errors: array<string, string>, sanitized_data: array<string, mixed>}
	 */
	public static function validate_meeting_data(array $data): array {
		$errors = [];
		$sanitized = [];

		// 1. فحص العنوان (Title)
		$title = sanitize_text_field(wp_unslash((string) ($data['title'] ?? '')));
		$title_len = function_exists('mb_strlen') ? mb_strlen($title, 'UTF-8') : strlen($title);
		if (empty($title)) {
			$errors['title'] = __('عنوان الاجتماع مطلوب.', 'use-ilyes');
		} elseif ($title_len > 255) {
			$errors['title'] = __('عنوان الاجتماع يجب ألا يتجاوز 255 حرفاً.', 'use-ilyes');
		} else {
			$sanitized['title'] = $title;
		}

		// 2. فحص الوصف (Description)
		$sanitized['description'] = sanitize_textarea_field(wp_unslash((string) ($data['description'] ?? '')));

		// 3. فحص وقت البدء (Start Time)
		$start_time_raw = (string) ($data['start_time'] ?? '');
		if (empty($start_time_raw)) {
			$errors['start_time'] = __('موعد وتاريخ بدء الاجتماع مطلوب.', 'use-ilyes');
		} else {
			$timestamp = strtotime($start_time_raw);
			if (false === $timestamp) {
				$errors['start_time'] = __('تنسيق تاريخ ووقت البدء غير صالح.', 'use-ilyes');
			} else {
				$sanitized['start_time'] = gmdate('Y-m-d H:i:s', $timestamp);
			}
		}

		// 4. فحص المدة بالدقائق (Duration)
		$duration = absint($data['duration'] ?? 60);
		if ($duration < 5 || $duration > 1440) {
			$errors['duration'] = __('مدة الاجتماع يجب أن تكون بين 5 دقائق و 1440 دقيقة (24 ساعة).', 'use-ilyes');
		} else {
			$sanitized['duration'] = $duration;
		}

		// 5. فحص المنطقة الزمنية (Timezone)
		$timezone = sanitize_text_field((string) ($data['timezone'] ?? wp_timezone_string()));
		if (empty($timezone) || !in_array($timezone, timezone_identifiers_list(), true)) {
			$timezone = wp_timezone_string() ?: 'UTC';
		}
		$sanitized['timezone'] = $timezone;

		// 6. فحص كلمة المرور (Password)
		if (!empty($data['password'])) {
			$password = sanitize_text_field((string) $data['password']);
			if (strlen($password) > 32) {
				$errors['password'] = __('كلمة المرور يجب ألا تتجاوز 32 حرفاً أو رقماً.', 'use-ilyes');
			} else {
				$sanitized['password'] = $password;
			}
		}

		// 7. المعرفات المرتبطة (Relations)
		$sanitized['course_id'] = !empty($data['course_id']) ? absint($data['course_id']) : null;
		$sanitized['lesson_id'] = !empty($data['lesson_id']) ? absint($data['lesson_id']) : null;
		$sanitized['group_id']  = !empty($data['group_id']) ? absint($data['group_id']) : null;

		return [
			'valid'          => empty($errors),
			'errors'         => $errors,
			'sanitized_data' => $sanitized,
		];
	}

	/**
	 * التحقق من صحة بريد إلكتروني أو رابط.
	 *
	 * @param string $url
	 * @return bool
	 */
	public static function is_valid_url(string $url): bool {
		$sanitized_url = esc_url_raw($url);
		return !empty($sanitized_url) && filter_var($sanitized_url, FILTER_VALIDATE_URL) !== false;
	}
}
