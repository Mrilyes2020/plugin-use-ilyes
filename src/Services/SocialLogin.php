<?php
/**
 * خدمة تسجيل الدخول الاجتماعي عبر Google و Facebook (Social Login Service).
 *
 * تتولى توفير أزرار تسجيل الدخول والتحقق الآمن من الرموز (ID Tokens)
 * دون تخزين أسرار التطبيقات داخل الكود المصدري.
 *
 * @package UseIlyes\Services
 * @since   1.1.0
 */

declare(strict_types=1);

namespace UseIlyes\Services;

use UseIlyes\Admin\Settings;

defined('ABSPATH') || exit;

final class SocialLogin {

	private const GOOGLE_JWKS_URL = 'https://www.googleapis.com/oauth2/v3/certs';
	private const FACEBOOK_GRAPH_VERSION = 'v26.0';
	private const FACEBOOK_GRAPH_BASE = 'https://graph.facebook.com/';
	private const STATE_COOKIE = 'use_ilyes_social_state';
	private const STATE_TTL = 600;

	private bool $buttons_rendered = false;
	private bool $assets_enqueued = false;
	private ?string $state = null;

	/**
	 * Register public hooks.
	 */
	public function register(): void {
		add_action('login_enqueue_scripts', [$this, 'enqueue_login_assets']);
		add_action('wp_enqueue_scripts', [$this, 'maybe_enqueue_frontend_assets']);
		add_action('login_form', [$this, 'render_buttons']);
		add_filter('login_form_middle', [$this, 'filter_login_form_middle']);
		add_action('bp_login_widget_form', [$this, 'render_buttons']);
		add_action('tutor_login_form_end', [$this, 'render_buttons']);
		add_action('wp_ajax_nopriv_use_ilyes_social_login', [$this, 'ajax_social_login']);
		add_action('wp_ajax_use_ilyes_social_login', [$this, 'ajax_social_login']);
		add_action('login_init', [$this, 'handle_callback']);
	}

	/**
	 * Enqueue assets on wp-login.php.
	 */
	public function enqueue_login_assets(): void {
		$this->enqueue_assets();
	}

	/**
	 * Enqueue assets for common front-end login contexts.
	 */
	public function maybe_enqueue_frontend_assets(): void {
		if (is_user_logged_in() || !$this->is_frontend_login_context()) {
			return;
		}

		$this->enqueue_assets();
	}

	/**
	 * Filter wp_login_form() output used by front-end widgets and templates.
	 *
	 * @param string $content Existing form middle content.
	 */
	public function filter_login_form_middle(string $content): string {
		if ($this->buttons_rendered || !$this->is_enabled()) {
			return $content;
		}

		return $content . $this->render_buttons_markup();
	}

	/**
	 * Output provider buttons at a supported login hook.
	 */
	public function render_buttons(): void {
		if ($this->buttons_rendered || !$this->is_enabled()) {
			return;
		}

		echo $this->render_buttons_markup(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- generated and escaped markup.
	}

	/**
	 * Render the buttons and mark them as rendered to avoid duplicates.
	 */
	private function render_buttons_markup(): string {
		if ($this->buttons_rendered || !$this->is_enabled()) {
			return '';
		}

		$this->buttons_rendered = true;
		$this->enqueue_assets();

		$state       = $this->get_state();
		$redirect_to = $this->get_redirect_url();
		$providers   = $this->get_enabled_providers();
		$markup      = '';

		if (empty($providers)) {
			return '';
		}

		$markup .= '<div class="use-ilyes-social-login" data-social-state="' . esc_attr($state) . '" data-redirect-to="' . esc_attr($redirect_to) . '">';
		$markup .= '<div class="use-ilyes-social-login-divider"><span>' . esc_html__('أو المتابعة عبر', 'use-ilyes') . '</span></div>';
		$markup .= '<div class="use-ilyes-social-login-buttons">';

		if (in_array('google', $providers, true)) {
			$client_id = $this->get_client_id('google');
			$markup   .= '<div class="use-ilyes-social-provider use-ilyes-social-google" data-use-ilyes-google="1" data-client-id="' . esc_attr($client_id) . '"></div>';
		}

		if (in_array('facebook', $providers, true)) {
			$markup .= '<button type="button" class="use-ilyes-social-provider use-ilyes-social-facebook" data-use-ilyes-facebook="1">';
			$markup .= '<span class="use-ilyes-social-icon" aria-hidden="true">f</span>';
			$markup .= '<span>' . esc_html__('المتابعة عبر Facebook', 'use-ilyes') . '</span>';
			$markup .= '</button>';
		}

		$markup .= '</div><p class="use-ilyes-social-login-status" role="status" aria-live="polite" hidden></p></div>';

		return $markup;
	}

	/**
	 * Enqueue the local script and provider SDKs.
	 */
	private function enqueue_assets(): void {
		if ($this->assets_enqueued || !$this->is_enabled()) {
			return;
		}

		$providers = $this->get_enabled_providers();
		if (empty($providers)) {
			return;
		}

		$this->assets_enqueued = true;

		wp_enqueue_style(
			'use-ilyes-social-login',
			USE_ILYES_URL . 'assets/css/social-login.css',
			[],
			USE_ILYES_VERSION
		);

		if (in_array('google', $providers, true)) {
			wp_enqueue_script(
				'use-ilyes-google-gis',
				'https://accounts.google.com/gsi/client',
				[],
				null,
				false
			);
			wp_script_add_data('use-ilyes-google-gis', 'async', true);
		}

		if (in_array('facebook', $providers, true)) {
			wp_register_script(
				'use-ilyes-facebook-sdk',
				'https://connect.facebook.net/en_US/sdk.js',
				[],
				null,
				true
			);
			wp_add_inline_script(
				'use-ilyes-facebook-sdk',
				'window.fbAsyncInit = function () { FB.init(' . wp_json_encode([
					'appId'   => $this->get_client_id('facebook'),
					'cookie'  => true,
					'xfbml'   => false,
					'version' => self::FACEBOOK_GRAPH_VERSION,
				]) . '); window.useIlyesFacebookReady = true; };',
				'before'
			);
			wp_enqueue_script('use-ilyes-facebook-sdk');
		}

		$dependencies = [];
		if (in_array('google', $providers, true)) {
			$dependencies[] = 'use-ilyes-google-gis';
		}
		if (in_array('facebook', $providers, true)) {
			$dependencies[] = 'use-ilyes-facebook-sdk';
		}

		wp_enqueue_script(
			'use-ilyes-social-login',
			USE_ILYES_URL . 'assets/js/social-login.js',
			$dependencies,
			USE_ILYES_VERSION,
			true
		);

		wp_localize_script(
			'use-ilyes-social-login',
			'useIlyesSocialLogin',
			[
				'ajaxUrl'    => admin_url('admin-ajax.php'),
				'nonce'      => wp_create_nonce('use_ilyes_social_login'),
				'providers'  => $providers,
				'facebookId' => $this->get_client_id('facebook'),
			]
		);
	}

	/**
	 * AJAX endpoint for both providers.
	 */
	public function ajax_social_login(): void {
		check_ajax_referer('use_ilyes_social_login', 'nonce');

		$provider = isset($_POST['provider']) ? sanitize_key(wp_unslash((string) $_POST['provider'])) : '';
		$state    = isset($_POST['state']) ? sanitize_text_field(wp_unslash((string) $_POST['state'])) : '';

		if (!$this->is_provider_enabled($provider) || !$this->validate_state($state)) {
			wp_send_json_error(['message' => __('انتهت جلسة تسجيل الدخول أو أن الطلب غير صالح.', 'use-ilyes')], 400);
		}

		try {
			$profile = 'google' === $provider
				? $this->verify_google_credential(isset($_POST['credential']) ? (string) wp_unslash($_POST['credential']) : '')
				: $this->verify_facebook_token(isset($_POST['access_token']) ? (string) wp_unslash($_POST['access_token']) : '');

			$user = $this->find_or_create_user($provider, $profile);
			wp_set_auth_cookie($user->ID, true, is_ssl());
			do_action('wp_login', $user->user_login, $user);

			$redirect = isset($_POST['redirect_to']) ? (string) wp_unslash($_POST['redirect_to']) : '';
			wp_send_json_success([
				'redirect' => $this->get_redirect_url($redirect),
			]);
		} catch (\Throwable $e) {
			// Do not expose provider responses, tokens, or secrets to the browser.
			wp_send_json_error(['message' => $e->getMessage()], 400);
		}
	}

	/**
	 * Handle an optional provider POST directly to wp-login.php.
	 */
	public function handle_callback(): void {
		$provider = isset($_GET['use_ilyes_social_login']) ? sanitize_key(wp_unslash((string) $_GET['use_ilyes_social_login'])) : '';
		if ('' === $provider || 'POST' !== strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'))) {
			return;
		}

		if (!$this->is_provider_enabled($provider)) {
			wp_safe_redirect(wp_login_url());
			exit;
		}

		try {
			$profile = 'google' === $provider
				? $this->verify_google_credential(isset($_POST['credential']) ? (string) wp_unslash($_POST['credential']) : '')
				: $this->verify_facebook_token(isset($_POST['access_token']) ? (string) wp_unslash($_POST['access_token']) : '');

			$user = $this->find_or_create_user($provider, $profile);
			wp_set_auth_cookie($user->ID, true, is_ssl());
			do_action('wp_login', $user->user_login, $user);

			$redirect = isset($_POST['redirect_to']) ? (string) wp_unslash($_POST['redirect_to']) : '';
			wp_safe_redirect($this->get_redirect_url($redirect));
			exit;
		} catch (\Throwable) {
			wp_safe_redirect(add_query_arg('use_ilyes_social_error', 'provider_error', wp_login_url()));
			exit;
		}
	}

	/**
	 * Verify Google's GIS ID token, including signature and claims.
	 *
	 * @return array{provider_id:string,email:string,name:string,first_name:string,last_name:string,avatar:string}
	 */
	private function verify_google_credential(string $credential): array {
		if ('' === $credential) {
			throw new \RuntimeException(__('لم يتم استلام رمز Google.', 'use-ilyes'));
		}

		$csrf_cookie = isset($_COOKIE['g_csrf_token']) ? sanitize_text_field(wp_unslash((string) $_COOKIE['g_csrf_token'])) : '';
		$csrf_body   = isset($_POST['g_csrf_token']) ? sanitize_text_field(wp_unslash((string) $_POST['g_csrf_token'])) : '';
		if ('' !== $csrf_cookie && ('' === $csrf_body || !hash_equals($csrf_cookie, $csrf_body))) {
			throw new \RuntimeException(__('فشل التحقق من طلب Google.', 'use-ilyes'));
		}

		$parts = explode('.', $credential);
		if (3 !== count($parts)) {
			throw new \RuntimeException(__('رمز Google غير صالح.', 'use-ilyes'));
		}

		$header    = json_decode($this->base64url_decode($parts[0]), true);
		$payload   = json_decode($this->base64url_decode($parts[1]), true);
		$signature = $this->base64url_decode($parts[2]);
		if (!is_array($header) || !is_array($payload) || false === $signature || 'RS256' !== ($header['alg'] ?? '')) {
			throw new \RuntimeException(__('تعذر قراءة رمز Google.', 'use-ilyes'));
		}

		$jwks = $this->get_google_jwks();
		$key  = null;
		foreach ($jwks['keys'] ?? [] as $jwk) {
			if (($jwk['kid'] ?? '') === ($header['kid'] ?? '')) {
				$key = $jwk;
				break;
			}
		}
		if (!is_array($key)) {
			throw new \RuntimeException(__('تعذر التحقق من توقيع Google.', 'use-ilyes'));
		}

		$pem = $this->jwk_to_pem($key);
		if (1 !== openssl_verify($parts[0] . '.' . $parts[1], $signature, $pem, OPENSSL_ALGO_SHA256)) {
			throw new \RuntimeException(__('توقيع Google غير صالح.', 'use-ilyes'));
		}

		$now = time();
		$iss = (string) ($payload['iss'] ?? '');
		if (!in_array($iss, ['accounts.google.com', 'https://accounts.google.com'], true)
			|| (string) ($payload['aud'] ?? '') !== $this->get_client_id('google')
			|| (int) ($payload['exp'] ?? 0) <= $now
			|| (int) ($payload['iat'] ?? 0) > $now + 60
			|| empty($payload['sub'])
			|| empty($payload['email'])
			|| empty($payload['email_verified'])) {
			throw new \RuntimeException(__('بيانات حساب Google غير صالحة أو غير مؤكدة.', 'use-ilyes'));
		}

		$email = sanitize_email((string) $payload['email']);
		if (!is_email($email)) {
			throw new \RuntimeException(__('لم يُرجع Google بريداً إلكترونياً صالحاً.', 'use-ilyes'));
		}

		return [
			'provider_id' => sanitize_text_field((string) $payload['sub']),
			'email'       => $email,
			'name'        => sanitize_text_field((string) ($payload['name'] ?? '')),
			'first_name'  => sanitize_text_field((string) ($payload['given_name'] ?? '')),
			'last_name'   => sanitize_text_field((string) ($payload['family_name'] ?? '')),
			'avatar'      => esc_url_raw((string) ($payload['picture'] ?? '')),
		];
	}

	/**
	 * Verify a Facebook user access token using debug_token and /me.
	 *
	 * @return array{provider_id:string,email:string,name:string,first_name:string,last_name:string,avatar:string}
	 */
	private function verify_facebook_token(string $access_token): array {
		if ('' === $access_token) {
			throw new \RuntimeException(__('لم يتم استلام رمز Facebook.', 'use-ilyes'));
		}

		$app_id     = $this->get_client_id('facebook');
		$app_secret = $this->get_client_secret('facebook');
		$app_token  = $app_id . '|' . $app_secret;
		$debug_url  = self::FACEBOOK_GRAPH_BASE . self::FACEBOOK_GRAPH_VERSION . '/debug_token?' . http_build_query([
			'input_token'  => $access_token,
			'access_token' => $app_token,
		]);
		$debug = wp_remote_get($debug_url, ['timeout' => 10, 'sslverify' => true]);
		if (is_wp_error($debug)) {
			throw new \RuntimeException(__('تعذر الاتصال بـ Facebook للتحقق من الرمز.', 'use-ilyes'));
		}
		$debug_body = json_decode((string) wp_remote_retrieve_body($debug), true);
		$data       = is_array($debug_body) ? ($debug_body['data'] ?? []) : [];
		if (!is_array($data) || empty($data['is_valid']) || (string) ($data['app_id'] ?? '') !== $app_id) {
			throw new \RuntimeException(__('رمز Facebook غير صالح لهذا التطبيق.', 'use-ilyes'));
		}

		$me_url = self::FACEBOOK_GRAPH_BASE . self::FACEBOOK_GRAPH_VERSION . '/me?' . http_build_query([
			'fields'       => 'id,name,first_name,last_name,email,picture.type(large)',
			'access_token' => $access_token,
		]);
		$response = wp_remote_get($me_url, ['timeout' => 10, 'sslverify' => true]);
		if (is_wp_error($response)) {
			throw new \RuntimeException(__('تعذر الاتصال بـ Facebook.', 'use-ilyes'));
		}
		$body = json_decode((string) wp_remote_retrieve_body($response), true);
		if (!is_array($body) || empty($body['id']) || empty($body['email'])) {
			throw new \RuntimeException(__('لم يمنح Facebook صلاحية قراءة البريد الإلكتروني.', 'use-ilyes'));
		}

		$email = sanitize_email((string) $body['email']);
		if (!is_email($email)) {
			throw new \RuntimeException(__('لم يُرجع Facebook بريداً إلكترونياً صالحاً.', 'use-ilyes'));
		}

		$avatar = '';
		if (isset($body['picture']['data']['url'])) {
			$avatar = esc_url_raw((string) $body['picture']['data']['url']);
		}

		return [
			'provider_id' => sanitize_text_field((string) $body['id']),
			'email'       => $email,
			'name'        => sanitize_text_field((string) ($body['name'] ?? '')),
			'first_name'  => sanitize_text_field((string) ($body['first_name'] ?? '')),
			'last_name'   => sanitize_text_field((string) ($body['last_name'] ?? '')),
			'avatar'      => $avatar,
		];
	}

	/**
	 * Find an existing user by provider ID/email or create a Subscriber.
	 *
	 * @param array{provider_id:string,email:string,name:string,first_name:string,last_name:string,avatar:string} $profile Profile data.
	 */
	private function find_or_create_user(string $provider, array $profile): \WP_User {
		$meta_key = '_use_ilyes_social_' . $provider . '_id';
		$users    = get_users([
			'number'     => 1,
			'count_total'=> false,
			'fields'     => 'all',
			'meta_key'   => $meta_key,
			'meta_value' => $profile['provider_id'],
		]);
		$user = $users[0] ?? null;

		if (!$user) {
			$user = get_user_by('email', $profile['email']);
		}

		if (!$user) {
			$role = 'subscriber';
			foreach (['tutor_student', 'student', 'subscriber'] as $candidate) {
				if (get_role($candidate)) {
					$role = $candidate;
					break;
				}
			}

			$base_login = sanitize_user((string) strstr($profile['email'], '@', true), true);
			$base_login = '' !== $base_login ? $base_login : 'member';
			$user_login = $base_login;
			$counter    = 1;
			while (username_exists($user_login)) {
				$user_login = $base_login . $counter;
				$counter++;
			}

			$user_id = wp_insert_user([
				'user_login'   => $user_login,
				'user_pass'    => wp_generate_password(32, true, true),
				'user_email'   => $profile['email'],
				'first_name'   => $profile['first_name'],
				'last_name'    => $profile['last_name'],
				'display_name' => '' !== $profile['name'] ? $profile['name'] : $user_login,
				'role'         => $role,
			]);
			if (is_wp_error($user_id)) {
				throw new \RuntimeException(__('تعذر إنشاء حساب WordPress.', 'use-ilyes'));
			}
			$user = get_user_by('id', $user_id);
		}

		if (!$user instanceof \WP_User) {
			throw new \RuntimeException(__('تعذر الوصول إلى حساب WordPress.', 'use-ilyes'));
		}

		update_user_meta($user->ID, $meta_key, $profile['provider_id']);
		if ('' !== $profile['avatar']) {
			update_user_meta($user->ID, '_use_ilyes_social_' . $provider . '_avatar', $profile['avatar']);
		}
		if ('' === (string) get_user_meta($user->ID, 'first_name', true) && '' !== $profile['first_name']) {
			update_user_meta($user->ID, 'first_name', $profile['first_name']);
		}
		if ('' === (string) get_user_meta($user->ID, 'last_name', true) && '' !== $profile['last_name']) {
			update_user_meta($user->ID, 'last_name', $profile['last_name']);
		}

		return $user;
	}

	/**
	 * Get the enabled providers.
	 *
	 * @return list<string>
	 */
	private function get_enabled_providers(): array {
		$enabled = [];
		foreach (['google', 'facebook'] as $provider) {
			if ($this->is_provider_enabled($provider)) {
				$enabled[] = $provider;
			}
		}
		return $enabled;
	}

	private function is_enabled(): bool {
		return (bool) get_option('use_ilyes_social_login_enabled', false);
	}

	private function is_provider_enabled(string $provider): bool {
		return in_array($provider, ['google', 'facebook'], true)
			&& $this->is_enabled()
			&& (bool) get_option('use_ilyes_social_login_' . $provider . '_enabled', false)
			&& '' !== $this->get_client_id($provider)
			&& '' !== $this->get_client_secret($provider);
	}

	private function get_client_id(string $provider): string {
		return sanitize_text_field((string) get_option('use_ilyes_social_login_' . $provider . '_client_id', ''));
	}

	private function get_client_secret(string $provider): string {
		$stored = (string) get_option('use_ilyes_social_login_' . $provider . '_client_secret', '');
		if ('' === $stored) {
			return '';
		}
		try {
			return Encryption::decrypt($stored);
		} catch (\RuntimeException) {
			return '';
		}
	}

	private function get_state(): string {
		if (null !== $this->state) {
			return $this->state;
		}

		$this->state = bin2hex(random_bytes(32));
		if (!headers_sent()) {
			setcookie(self::STATE_COOKIE, $this->state, [
				'expires'  => time() + self::STATE_TTL,
				'path'     => defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			]);
		}
		return $this->state;
	}

	private function validate_state(string $state): bool {
		$cookie = isset($_COOKIE[self::STATE_COOKIE]) ? sanitize_text_field(wp_unslash((string) $_COOKIE[self::STATE_COOKIE])) : '';
		$valid  = '' !== $state && '' !== $cookie && hash_equals($cookie, $state);
		if ($valid) {
			setcookie(self::STATE_COOKIE, '', [
				'expires'  => time() - 3600,
				'path'     => defined('COOKIEPATH') && COOKIEPATH ? COOKIEPATH : '/',
				'domain'   => defined('COOKIE_DOMAIN') ? COOKIE_DOMAIN : '',
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			]);
		}
		return $valid;
	}

	private function get_redirect_url(string $requested = ''): string {
		$fallback = home_url('/');
		if ('' === $requested) {
			$requested = isset($_REQUEST['redirect_to']) ? (string) wp_unslash($_REQUEST['redirect_to']) : '';
		}
		return wp_validate_redirect(esc_url_raw($requested), $fallback);
	}

	private function is_frontend_login_context(): bool {
		if (function_exists('bp_is_register_page') && (bp_is_register_page() || (function_exists('bp_is_directory') && bp_is_directory()))) {
			return true;
		}
		if (function_exists('tutor_utils')) {
			$page_id = (int) tutor_utils()->get_option('tutor_login_page', 0);
			if ($page_id > 0 && is_page($page_id)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Fetch Google's rotating JWK set and cache it briefly.
	 *
	 * @return array<string,mixed>
	 */
	private function get_google_jwks(): array {
		$cached = get_transient('use_ilyes_google_jwks');
		if (is_array($cached) && !empty($cached['keys'])) {
			return $cached;
		}

		$response = wp_remote_get(self::GOOGLE_JWKS_URL, ['timeout' => 10, 'sslverify' => true]);
		if (is_wp_error($response)) {
			throw new \RuntimeException(__('تعذر الاتصال بخدمة Google للتحقق من الرمز.', 'use-ilyes'));
		}
		$data = json_decode((string) wp_remote_retrieve_body($response), true);
		if (!is_array($data) || empty($data['keys'])) {
			throw new \RuntimeException(__('تعذر تحميل مفاتيح Google العامة.', 'use-ilyes'));
		}

		$ttl = 3600;
		$cache_control = (string) wp_remote_retrieve_header($response, 'cache-control');
		if (preg_match('/max-age=(\d+)/i', $cache_control, $match)) {
			$ttl = max(300, min(86400, (int) $match[1]));
		}
		set_transient('use_ilyes_google_jwks', $data, $ttl);
		return $data;
	}

	private function base64url_decode(string $value): string|false {
		$remainder = strlen($value) % 4;
		if ($remainder > 0) {
			$value .= str_repeat('=', 4 - $remainder);
		}
		return base64_decode(strtr($value, '-_', '+/'), true);
	}

	private function der_length(int $length): string {
		if ($length < 128) {
			return chr($length);
		}
		$bytes = '';
		while ($length > 0) {
			$bytes  = chr($length & 0xff) . $bytes;
			$length >>= 8;
		}
		return chr(0x80 | strlen($bytes)) . $bytes;
	}

	private function der_integer(string $value): string {
		if ('' === $value || (ord($value[0]) & 0x80)) {
			$value = "\x00" . $value;
		}
		return "\x02" . $this->der_length(strlen($value)) . $value;
	}

	/**
	 * Convert an RSA JWK to a PEM SubjectPublicKeyInfo.
	 *
	 * @param array<string,mixed> $jwk JWK data.
	 */
	private function jwk_to_pem(array $jwk): string {
		$modulus  = $this->base64url_decode((string) ($jwk['n'] ?? ''));
		$exponent = $this->base64url_decode((string) ($jwk['e'] ?? ''));
		if (false === $modulus || false === $exponent) {
			throw new \RuntimeException(__('مفتاح Google العام غير صالح.', 'use-ilyes'));
		}

		$rsa_key = $this->der_integer($modulus) . $this->der_integer($exponent);
		$rsa_key = "\x30" . $this->der_length(strlen($rsa_key)) . $rsa_key;
		$algorithm = "\x30" . $this->der_length(13) . "\x06\x09\x2A\x86\x48\x86\xF7\x0D\x01\x01\x01\x05\x00";
		$bit_string = "\x03" . $this->der_length(strlen($rsa_key) + 1) . "\x00" . $rsa_key;
		$der = "\x30" . $this->der_length(strlen($algorithm) + strlen($bit_string)) . $algorithm . $bit_string;

		return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
	}
}