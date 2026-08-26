<?php
/**
 * خدمة حصر وسياسة الجلسات النشطة (Single Session Security Service).
 *
 * تتولى:
 * 1. حصر الحساب بجلسة نشطة واحدة وإنهاء الجلسات السابقة بأمان.
 * 2. استخدام WP_Session_Tokens وحفظ الـ Hashes فقط عبر hash_hmac.
 * 3. التفريق الصارم بين طلبات المتصفح، طلبات REST API، وطلبات AJAX.
 * 4. استثناء المديرين وأصحاب صلاحية manage_options.
 *
 * @package UseIlyes\Services
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

defined('ABSPATH') || exit;

use WP_User;
use WP_Session_Tokens;
use WP_Error;

final class SingleSessionSecurityService {

	private const OPTION_KEY = 'use_ilyes_security_settings';
	private const META_SESSION_HASH = '_use_ilyes_active_session_hash';

	/**
	 * تسجيل الخطافات الأمنية للجلسات.
	 */
	public function register(): void {
		// التقاط التوكن وتحديث الـ Hash عند تسجيل الدخول
		add_action('set_auth_cookie', [$this, 'on_set_auth_cookie'], 10, 5);

		// فحص صحة الجلسة أثناء تهيئة ووردبريس
		add_action('init', [$this, 'validate_active_session'], 1);

		// تنظيف الـ Hash عند تسجيل الخروج الصريح
		add_action('wp_logout', [$this, 'on_user_logout']);

		// اعتراض أخطاء المصادقة في REST API
		add_filter('rest_authentication_errors', [$this, 'filter_rest_authentication'], 20);
	}

	/**
	 * جلب إعدادات الأمان الحالية.
	 *
	 * @return array<string, mixed>
	 */
	public static function get_settings(): array {
		return (array) get_option(self::OPTION_KEY, [
			'single_device_enabled' => false,
			'exempt_admin'          => true,
		]);
	}

	/**
	 * حساب الـ HMAC Hash الآمن للتوكن.
	 *
	 * @param string $token
	 * @return string
	 */
	private function hash_token(string $token): string {
		return hash_hmac('sha256', $token, wp_salt('auth'));
	}

	/**
	 * عند تعيين كعكة المصادقة (تسجيل دخول جديد).
	 *
	 * @param string $auth_cookie
	 * @param int    $expire
	 * @param int    $expiration
	 * @param int    $user_id
	 * @param string $scheme
	 */
	public function on_set_auth_cookie(string $auth_cookie, int $expire, int $expiration, int $user_id, string $scheme): void {
		$settings = self::get_settings();
		if (empty($settings['single_device_enabled'])) {
			return;
		}

		$user = get_userdata($user_id);
		if (!$user instanceof WP_User) {
			return;
		}

		// فحص استثناء المدير
		if (!empty($settings['exempt_admin']) && user_can($user, 'manage_options')) {
			return;
		}

		$token = wp_get_session_token();
		if (empty($token)) {
			// محاولة استخراج التوكن من الـ Cookie إن لم تكن متوفرة عبر الدالة المباشرة
			$parsed = wp_parse_auth_cookie($auth_cookie, $scheme);
			$token  = $parsed['token'] ?? '';
		}

		if (!empty($token)) {
			// تدمير كافة الجلسات الأخرى المسجلة في النواة
			if (class_exists('WP_Session_Tokens')) {
				$sessions = WP_Session_Tokens::get_instance($user_id);
				$sessions->destroy_others($token);
			}

			// حفظ الـ Hash المشفر فقط
			$token_hash = $this->hash_token($token);
			update_user_meta($user_id, self::META_SESSION_HASH, $token_hash);

			SecurityAuditService::log_event(
				'session_established',
				$user_id,
				[
					'message' => sprintf(__('تم بدء جلسة جديدة للمستخدم %s وإنهاء الجلسات السابقة.', 'use-ilyes'), $user->user_email),
					'ip'      => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
				]
			);
		}
	}

	/**
	 * التحقق من أن الجلسة الحالية هي الجلسة النشطة المعتمدة للمستخدم.
	 */
	public function validate_active_session(): void {
		if (!is_user_logged_in()) {
			return;
		}

		$settings = self::get_settings();
		if (empty($settings['single_device_enabled'])) {
			return;
		}

		$user = wp_get_current_user();
		if (!$user instanceof WP_User || 0 === $user->ID) {
			return;
		}

		// استثناء أصحاب صلاحية manage_options
		if (!empty($settings['exempt_admin']) && user_can($user, 'manage_options')) {
			return;
		}

		$token = wp_get_session_token();
		if (empty($token)) {
			return;
		}

		$saved_hash = (string) get_user_meta($user->ID, self::META_SESSION_HASH, true);
		if (empty($saved_hash)) {
			// إذا لم يكن هناك Hash مسجل بعد، نسجل الجلسة الحالية
			update_user_meta($user->ID, self::META_SESSION_HASH, $this->hash_token($token));
			return;
		}

		$current_hash = $this->hash_token($token);
		if (!hash_equals($saved_hash, $current_hash)) {
			// الجلسة لم تعد صالحة (تم تسجيل الدخول من جهاز آخر)
			$this->handle_invalid_session($user);
		}
	}

	/**
	 * معالجة الجلسة المبطلة حسب سياق الطلب.
	 *
	 * @param WP_User $user
	 */
	private function handle_invalid_session(WP_User $user): void {
		// تسجيل الحدث الأمني
		SecurityAuditService::log_event(
			'session_invalidated',
			$user->ID,
			[
				'message' => sprintf(__('تم إبطال جلسة للمستخدم %s بسبب تسجيل دخول من جهاز آخر.', 'use-ilyes'), $user->user_email),
				'ip'      => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'),
			]
		);

		// إنهاء المصادقة للجلسة الحالية
		wp_destroy_current_session();
		wp_clear_auth_cookie();

		// معالجة طلبات AJAX
		if (wp_doing_ajax()) {
			wp_send_json_error(
				[
					'code'    => 'session_invalidated',
					'message' => __('انتهت جلستك لأنه تم تسجيل الدخول من جهاز آخر.', 'use-ilyes'),
				],
				401
			);
		}

		// معالجة طلبات REST API
		if (defined('REST_REQUEST') && REST_REQUEST) {
			return; // سيتولى فلتر rest_authentication_errors التعامل معها
		}

		// طلبات المتصفح العادية (HTML): التوجيه إلى صفحة تسجيل الدخول مع رسالة
		$login_url = add_query_arg('use_ilyes_session_expired', '1', wp_login_url());
		wp_safe_redirect($login_url);
		exit;
	}

	/**
	 * فلترة أخطاء المصادقة لطلبات REST API.
	 *
	 * @param mixed $result
	 * @return mixed
	 */
	public function filter_rest_authentication(mixed $result): mixed {
		if ($result instanceof WP_Error) {
			return $result;
		}

		if (is_user_logged_in()) {
			$settings = self::get_settings();
			if (!empty($settings['single_device_enabled'])) {
				$user = wp_get_current_user();
				if ($user instanceof WP_User && !(!empty($settings['exempt_admin']) && user_can($user, 'manage_options'))) {
					$token = wp_get_session_token();
					if (!empty($token)) {
						$saved_hash   = (string) get_user_meta($user->ID, self::META_SESSION_HASH, true);
						$current_hash = $this->hash_token($token);
						if (!empty($saved_hash) && !hash_equals($saved_hash, $current_hash)) {
							return new WP_Error(
								'rest_session_invalidated',
								__('انتهت الجلسة لتسجيل الدخول من جهاز آخر.', 'use-ilyes'),
								['status' => 401]
							);
						}
					}
				}
			}
		}

		return $result;
	}

	/**
	 * عند تسجيل الخروج الصريح، تنظيف الـ Hash من الميتا.
	 *
	 * @param int $user_id
	 */
	public function on_user_logout(int $user_id = 0): void {
		if (0 === $user_id) {
			$user_id = get_current_user_id();
		}
		if ($user_id > 0) {
			delete_user_meta($user_id, self::META_SESSION_HASH);
		}
	}
}
