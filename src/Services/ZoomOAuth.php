<?php
/**
 * إدارة مصادقة Zoom Server-to-Server OAuth.
 *
 * تتولى:
 * 1. جلب Access Token بواسطة Client ID و Client Secret و Account ID.
 * 2. تخزين الـ Token مؤقتًا (Transient / Options مشفرة) بناءً على expires_in.
 * 3. التجديد التلقائي للـ Token قبل انتهائه.
 * 4. إدارة المهلات (Timeouts) ومعالجة أخطاء المصادقة دون تسجيل الأسرار في logs.
 *
 * @package UseIlyes\Services
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Admin\Settings;

defined('ABSPATH') || exit;

final class ZoomOAuth {

	/**
	 * نقطة نهاية الحصول على التوكن من Zoom.
	 */
	private const OAUTH_URL = 'https://zoom.us/oauth/token';

	/**
	 * مفتاح حفظ التوكن المؤقت في Transients.
	 */
	private const TOKEN_TRANSIENT = 'use_ilyes_zoom_token';

	/**
	 * مفتاح بيانات التوكن في الخيارات.
	 */
	private const TOKEN_OPTION = 'use_ilyes_zoom_token_data';

	/**
	 * الحصول على Access Token صالح، إما من الكاش أو بجلب توكن جديد من Zoom.
	 *
	 * @since 1.0.0
	 *
	 * @param bool $force_refresh إجبار إعادة التوليد وتخطي الكاش.
	 *
	 * @return string Access Token الصالح للاستخدام في الهيدر.
	 *
	 * @throws \RuntimeException في حال فشل المصادقة أو نقص البيانات.
	 */
	public static function get_access_token(bool $force_refresh = false): string {
		if (!$force_refresh) {
			$cached = self::get_cached_token();
			if (null !== $cached) {
				return $cached;
			}
		}

		return self::request_new_token();
	}

	/**
	 * استرجاع التوكن من الكاش إذا كان صالحاً.
	 */
	private static function get_cached_token(): ?string {
		$token_encrypted = get_transient(self::TOKEN_TRANSIENT);
		if (false !== $token_encrypted && is_string($token_encrypted)) {
			try {
				return Encryption::decrypt($token_encrypted);
			} catch (\Throwable) {
				// إذا فشل فك التشفير، نتجاوز الكاش ونجلب توكن جديد
				delete_transient(self::TOKEN_TRANSIENT);
			}
		}
		return null;
	}

	/**
	 * إرسال طلب جديد إلى Zoom OAuth API لجلب Access Token.
	 *
	 * @return string
	 * @throws \RuntimeException
	 */
	private static function request_new_token(): string {
		$account_id    = Settings::get_zoom_credential('use_ilyes_zoom_account_id');
		$client_id     = Settings::get_zoom_credential('use_ilyes_zoom_client_id');
		$client_secret = Settings::get_zoom_credential('use_ilyes_zoom_client_secret');

		if ('' === $account_id || '' === $client_id || '' === $client_secret) {
			throw new \RuntimeException(
				__('بيانات اعتماد Zoom غير مكتملة. يرجى ملء Account ID و Client ID و Client Secret في الإعدادات.', 'use-ilyes')
			);
		}

		$auth_header = base64_encode($client_id . ':' . $client_secret); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		$endpoint    = add_query_arg([
			'grant_type' => 'account_credentials',
			'account_id' => $account_id,
		], self::OAUTH_URL);

		$response = wp_remote_post($endpoint, [
			'headers' => [
				'Authorization' => 'Basic ' . $auth_header,
				'Content-Type'  => 'application/x-www-form-urlencoded',
			],
			'timeout' => 15,
			'sslverify' => true,
		]);

		if (is_wp_error($response)) {
			throw new \RuntimeException(
				sprintf(
					/* translators: %s: Error message from WP HTTP API */
					__('تعذر الاتصال بخادم Zoom OAuth: %s', 'use-ilyes'),
					$response->get_error_message()
				)
			);
		}

		$status_code = (int) wp_remote_retrieve_response_code($response);
		$body_raw    = (string) wp_remote_retrieve_body($response);
		$body        = json_decode($body_raw, true);

		if (200 !== $status_code || !is_array($body) || empty($body['access_token'])) {
			$error_desc = is_array($body) && isset($body['reason']) ? (string) $body['reason'] : '';
			if ('' === $error_desc && is_array($body) && isset($body['message'])) {
				$error_desc = (string) $body['message'];
			}
			if ('' === $error_desc && is_array($body) && isset($body['error'])) {
				$error_desc = (string) $body['error'];
			}

			throw new \RuntimeException(
				sprintf(
					/* translators: 1: Status code, 2: Error detail */
					__('فشل التحقق من صحة اعتماد Zoom (كود: %1$d): %2$s', 'use-ilyes'),
					$status_code,
					esc_html($error_desc ?: __('بيانات الاعتماد غير صالحة أو الصلاحيات ناقصة.', 'use-ilyes'))
				)
			);
		}

		$access_token = (string) $body['access_token'];
		$expires_in   = isset($body['expires_in']) ? (int) $body['expires_in'] : 3600;

		// حفظ التوكن مشفر في Transient مع هامش أمان 5 دقائق قبل الانتهاء
		$cache_duration = max(60, $expires_in - 300);
		try {
			$encrypted_token = Encryption::encrypt($access_token);
			set_transient(self::TOKEN_TRANSIENT, $encrypted_token, $cache_duration);
		} catch (\Throwable) {
			// في حال تعذر التشفير لا نوقف العملية بل نتابع
		}

		return $access_token;
	}

	/**
	 * مسح الكاش المخزن للتوكن (مثلاً عند تغيير بيانات الاعتماد).
	 *
	 * @since 1.0.0
	 */
	public static function clear_token_cache(): void {
		delete_transient(self::TOKEN_TRANSIENT);
	}
}
