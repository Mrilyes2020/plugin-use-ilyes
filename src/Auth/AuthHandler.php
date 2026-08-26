<?php
/**
 * معالج طلبات المصادقة (AJAX Login, Register, Lost Password).
 *
 * @package UseIlyes\Auth
 * @since   1.4.0
 */

declare(strict_types=1);

namespace UseIlyes\Auth;

defined('ABSPATH') || exit;

final class AuthHandler {

	/**
	 * تسجيل نقاط النهاية ومعالجات AJAX.
	 */
	public function register(): void {
		add_action('wp_ajax_nopriv_use_ilyes_ajax_login', [$this, 'handle_ajax_login']);
		add_action('wp_ajax_nopriv_use_ilyes_ajax_register', [$this, 'handle_ajax_register']);
		add_action('wp_ajax_nopriv_use_ilyes_ajax_lost_password', [$this, 'handle_ajax_lost_password']);
	}

	/**
	 * معالجة تسجيل الدخول عبر AJAX.
	 */
	public function handle_ajax_login(): void {
		check_ajax_referer('use_ilyes_auth_nonce', 'security');

		$username = sanitize_text_field(wp_unslash($_POST['username'] ?? ''));
		$password = (string) ($_POST['password'] ?? '');
		$remember = !empty($_POST['remember']);

		if (empty($username) || empty($password)) {
			wp_send_json_error([
				'message' => __('يرجى إدخال اسم المستخدم وكلمة المرور.', 'use-ilyes'),
			]);
		}

		$credentials = [
			'user_login'    => $username,
			'user_password' => $password,
			'remember'      => $remember,
		];

		// فحص ما إذا كان المدخل بريداً إلكترونياً
		if (is_email($username)) {
			$user = get_user_by('email', $username);
			if ($user) {
				$credentials['user_login'] = $user->user_login;
			}
		}

		$secure_cookie = is_ssl();
		$user_signon   = wp_signon($credentials, $secure_cookie);

		if (is_wp_error($user_signon)) {
			wp_send_json_error([
				'message' => __('اسم المستخدم أو كلمة المرور غير صحيحة.', 'use-ilyes'),
			]);
		}

		// تحديد وجهة التوجيه بعد الدخول
		$redirect_to = sanitize_url(wp_unslash($_POST['redirect_to'] ?? ''));
		if (empty($redirect_to)) {
			if (function_exists('tutor_utils') && method_exists(tutor_utils(), 'tutor_dashboard_url')) {
				$redirect_to = tutor_utils()->tutor_dashboard_url();
			} else {
				$redirect_to = home_url();
			}
		}

		wp_send_json_success([
			'message'     => __('تم تسجيل الدخول بنجاح! جاري التوجيه...', 'use-ilyes'),
			'redirect_to' => $redirect_to,
		]);
	}

	/**
	 * معالجة إنشاء حساب جديد عبر AJAX.
	 */
	public function handle_ajax_register(): void {
		check_ajax_referer('use_ilyes_auth_nonce', 'security');

		if (!get_option('users_can_register') && !LoginConfig::get('enable_registration', false)) {
			wp_send_json_error([
				'message' => __('إنشاء الحسابات الجديدة غير متاح حالياً.', 'use-ilyes'),
			]);
		}

		$username = sanitize_user(wp_unslash($_POST['reg_username'] ?? ''));
		$email    = sanitize_email(wp_unslash($_POST['reg_email'] ?? ''));
		$password = (string) ($_POST['reg_password'] ?? '');

		if (empty($username) || empty($email) || empty($password)) {
			wp_send_json_error([
				'message' => __('يرجى ملء جميع الحقول المطلوبة.', 'use-ilyes'),
			]);
		}

		if (!is_email($email)) {
			wp_send_json_error([
				'message' => __('البريد الإلكتروني المدخل غير صالح.', 'use-ilyes'),
			]);
		}

		if (username_exists($username)) {
			wp_send_json_error([
				'message' => __('اسم المستخدم هذا مستخدم بالفعل. يرجى اختيار اسم آخر.', 'use-ilyes'),
			]);
		}

		if (email_exists($email)) {
			wp_send_json_error([
				'message' => __('البريد الإلكتروني هذا مسجل لدينا مسبقاً.', 'use-ilyes'),
			]);
		}

		if (strlen($password) < 6) {
			wp_send_json_error([
				'message' => __('يجب ألا تقل كلمة المرور عن 6 خانات.', 'use-ilyes'),
			]);
		}

		$user_id = wp_create_user($username, $password, $email);

		if (is_wp_error($user_id)) {
			wp_send_json_error([
				'message' => $user_id->get_error_message(),
			]);
		}

		// تسجيل دخول فوري للحساب الجديد
		wp_set_current_user($user_id);
		wp_set_auth_cookie($user_id);

		$redirect_to = function_exists('tutor_utils') ? tutor_utils()->tutor_dashboard_url() : home_url();

		wp_send_json_success([
			'message'     => __('تم إنشاء حسابك بنجاح! جاري تحويلك للوحة التحكم...', 'use-ilyes'),
			'redirect_to' => $redirect_to,
		]);
	}

	/**
	 * معالجة استعادة كلمة المرور عبر AJAX.
	 */
	public function handle_ajax_lost_password(): void {
		check_ajax_referer('use_ilyes_auth_nonce', 'security');

		$user_input = sanitize_text_field(wp_unslash($_POST['user_login'] ?? ''));

		if (empty($user_input)) {
			wp_send_json_error([
				'message' => __('يرجى إدخال اسم المستخدم أو البريد الإلكتروني.', 'use-ilyes'),
			]);
		}

		$user_data = is_email($user_input) ? get_user_by('email', $user_input) : get_user_by('login', $user_input);

		if (!$user_data) {
			wp_send_json_error([
				'message' => __('لم نتمكن من العثور على أي حساب مسجل بهذه البيانات.', 'use-ilyes'),
			]);
		}

		// إرسال رابط الاستعادة الرسمي من ووردبريس
		$key = get_password_reset_key($user_data);
		if (is_wp_error($key)) {
			wp_send_json_error([
				'message' => __('حدث خطأ أثناء معالجة الطلب، يرجى المحاولة لاحقاً.', 'use-ilyes'),
			]);
		}

		if (function_exists('retrieve_password')) {
			retrieve_password($user_data->user_login);
		}

		wp_send_json_success([
			'message' => __('تم إرسال رابط إعادة تعيين كلمة المرور إلى بريدك الإلكتروني بنجاح.', 'use-ilyes'),
		]);
	}
}
