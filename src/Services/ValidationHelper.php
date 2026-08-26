<?php
/**
 * مساعد التحقق من البيانات (Validation Helper).
 *
 * يوفر كلاس للتحقق من صحة مدخلات النموذج وإرجاع الأخطاء بطريقة منظمة.
 * مستوحى من نظام التحقق في Tutor LMS.
 *
 * @package UseIlyes\Services
 * @since   1.1.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

final class ValidationHelper {

	/**
	 * قائمة الأخطاء المكتشفة.
	 *
	 * @var array<string, list<string>>
	 */
	private static array $errors = [];

	/**
	 * التحقق من صحة البيانات الممررة وفقاً للقواعد.
	 *
	 * @param array<string, string> $rules قواعد التحقق (مثال: ['title' => 'required|max_length:255'])
	 * @param array<string, mixed>  $data  البيانات التي سيتم فحصها
	 *
	 * @return object{success: bool, errors: array<string, list<string>>}
	 */
	public static function validate(array $rules, array $data): object {
		self::$errors = [];

		foreach ($rules as $key => $rule_string) {
			$individual_rules = explode('|', $rule_string);
			$val = $data[$key] ?? null;

			foreach ($individual_rules as $rule) {
				$parts = explode(':', $rule, 2);
				$rule_name = $parts[0];
				$param     = $parts[1] ?? null;

				switch ($rule_name) {
					case 'required':
						if (null === $val || '' === $val || (is_array($val) && empty($val))) {
							self::add_error($key, sprintf(__('حقل "%s" مطلوب.', 'use-ilyes'), self::humanize($key)));
						}
						break;

					case 'numeric':
						if (null !== $val && '' !== $val && !is_numeric($val)) {
							self::add_error($key, sprintf(__('حقل "%s" يجب أن يكون رقماً.', 'use-ilyes'), self::humanize($key)));
						}
						break;

					case 'gt':
						if (null !== $val && is_numeric($val) && is_numeric($param) && (float) $val <= (float) $param) {
							self::add_error($key, sprintf(__('حقل "%s" يجب أن يكون أكبر من %s.', 'use-ilyes'), self::humanize($key), $param));
						}
						break;

					case 'lt':
						if (null !== $val && is_numeric($val) && is_numeric($param) && (float) $val >= (float) $param) {
							self::add_error($key, sprintf(__('حقل "%s" يجب أن يكون أصغر من %s.', 'use-ilyes'), self::humanize($key), $param));
						}
						break;

					case 'min_length':
						if (null !== $val && mb_strlen((string) $val) < (int) $param) {
							self::add_error($key, sprintf(__('حقل "%s" يجب ألا يقل عن %s حروف.', 'use-ilyes'), self::humanize($key), $param));
						}
						break;

					case 'max_length':
						if (null !== $val && mb_strlen((string) $val) > (int) $param) {
							self::add_error($key, sprintf(__('حقل "%s" يجب ألا يتجاوز %s حرفاً.', 'use-ilyes'), self::humanize($key), $param));
						}
						break;

					case 'email':
						if (null !== $val && '' !== $val && !is_email((string) $val)) {
							self::add_error($key, sprintf(__('حقل "%s" يجب أن يكون عنوان بريد إلكتروني صحيح.', 'use-ilyes'), self::humanize($key)));
						}
						break;

					case 'url':
						if (null !== $val && '' !== $val && filter_var($val, FILTER_VALIDATE_URL) === false) {
							self::add_error($key, sprintf(__('حقل "%s" يجب أن يكون رابطاً صحبحاً (URL).', 'use-ilyes'), self::humanize($key)));
						}
						break;
				}
			}
		}

		return (object) [
			'success' => empty(self::$errors),
			'errors'  => self::$errors,
		];
	}

	/**
	 * إضافة رسالة خطأ لحقل معين.
	 */
	private static function add_error(string $key, string $message): void {
		self::$errors[$key][] = $message;
	}

	/**
	 * تحويل اسم الحقل إلى نص واضح.
	 */
	private static function humanize(string $key): string {
		$labels = [
			'title'       => __('العنوان', 'use-ilyes'),
			'description' => __('الوصف', 'use-ilyes'),
			'start_time'  => __('وقت البدء', 'use-ilyes'),
			'duration'    => __('المدة', 'use-ilyes'),
			'timezone'    => __('المنطقة الزمنية', 'use-ilyes'),
			'password'    => __('كلمة المرور', 'use-ilyes'),
			'course_id'   => __('المقرر', 'use-ilyes'),
			'lesson_id'   => __('الدرس', 'use-ilyes'),
			'group_id'    => __('المجموعة', 'use-ilyes'),
		];

		return $labels[$key] ?? str_replace('_', ' ', $key);
	}
}
