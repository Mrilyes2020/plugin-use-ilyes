<?php
/**
 * إعدادات الإضافة.
 *
 * تدير صفحة إعدادات Zoom في لوحة الإدارة
 * باستخدام WordPress Settings API.
 *
 * @package UseIlyes\Admin
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin;

use UseIlyes\Services\Encryption;

defined('ABSPATH') || exit;

final class Settings {

	/**
	 * Option group name.
	 */
	private const OPTION_GROUP = 'use_ilyes_zoom_settings';

	/**
	 * Settings page slug.
	 */
	private const PAGE_SLUG = 'use-ilyes-settings';

	/**
	 * مزودو تسجيل الدخول الاجتماعي المدعومون حالياً.
	 *
	 * @var array<string, array{name:string, icon:string, create_url:string, docs_url:string}>
	 */
	private const SOCIAL_PROVIDERS = [
		'google' => [
			'name'       => 'Google',
			'icon'       => 'G',
			'create_url' => 'https://console.cloud.google.com/apis/credentials/oauthclient',
			'docs_url'   => 'https://developers.google.com/identity/gsi/web/guides/get-google-api-clientid',
		],
		'facebook' => [
			'name'       => 'Facebook',
			'icon'       => 'f',
			'create_url' => 'https://developers.facebook.com/apps/',
			'docs_url'   => 'https://developers.facebook.com/docs/facebook-login/web',
		],
	];

	/**
	 * أسماء حقول Zoom.
	 */
	private const ZOOM_FIELDS = [
		'use_ilyes_zoom_account_id'    => [
			'type'  => 'text',
			'const' => 'USE_ILYES_ZOOM_ACCOUNT_ID',
		],
		'use_ilyes_zoom_client_id'     => [
			'type'  => 'text',
			'const' => 'USE_ILYES_ZOOM_CLIENT_ID',
		],
		'use_ilyes_zoom_client_secret' => [
			'type'  => 'secret',
			'const' => 'USE_ILYES_ZOOM_CLIENT_SECRET',
		],
	];

	/**
	 * سجّل hooks الإعدادات.
	 *
	 * @since 1.0.0
	 */
	public function register(): void {
		add_action('admin_init', [$this, 'register_settings']);
		add_action('wp_ajax_use_ilyes_test_connection', [$this, 'ajax_test_connection']);
		add_action('wp_ajax_use_ilyes_save_social_provider', [$this, 'ajax_save_social_provider']);
	}

	/**
	 * تسجيل الإعدادات مع Settings API.
	 *
	 * @since 1.0.0
	 */
	public function register_settings(): void {
		// --- قسم Zoom API ---
		add_settings_section(
			'use_ilyes_zoom_section',
			__('إعدادات Zoom API', 'use-ilyes'),
			[$this, 'render_zoom_section_description'],
			self::PAGE_SLUG
		);

		// Account ID.
		register_setting(self::OPTION_GROUP, 'use_ilyes_zoom_account_id', [
			'type'              => 'string',
			'sanitize_callback' => [$this, 'sanitize_text_field_value'],
			'default'           => '',
		]);

		add_settings_field(
			'use_ilyes_zoom_account_id',
			__('Account ID', 'use-ilyes'),
			[$this, 'render_text_field'],
			self::PAGE_SLUG,
			'use_ilyes_zoom_section',
			[
				'name'        => 'use_ilyes_zoom_account_id',
				'description' => __('معرف حساب Zoom Server-to-Server OAuth.', 'use-ilyes'),
				'const'       => 'USE_ILYES_ZOOM_ACCOUNT_ID',
			]
		);

		// Client ID.
		register_setting(self::OPTION_GROUP, 'use_ilyes_zoom_client_id', [
			'type'              => 'string',
			'sanitize_callback' => [$this, 'sanitize_text_field_value'],
			'default'           => '',
		]);

		add_settings_field(
			'use_ilyes_zoom_client_id',
			__('Client ID', 'use-ilyes'),
			[$this, 'render_text_field'],
			self::PAGE_SLUG,
			'use_ilyes_zoom_section',
			[
				'name'        => 'use_ilyes_zoom_client_id',
				'description' => __('معرف العميل من تطبيق Zoom Server-to-Server OAuth.', 'use-ilyes'),
				'const'       => 'USE_ILYES_ZOOM_CLIENT_ID',
			]
		);

		// Client Secret.
		register_setting(self::OPTION_GROUP, 'use_ilyes_zoom_client_secret', [
			'type'              => 'string',
			'sanitize_callback' => [$this, 'sanitize_secret_field'],
			'default'           => '',
		]);

		add_settings_field(
			'use_ilyes_zoom_client_secret',
			__('Client Secret', 'use-ilyes'),
			[$this, 'render_secret_field'],
			self::PAGE_SLUG,
			'use_ilyes_zoom_section',
			[
				'name'        => 'use_ilyes_zoom_client_secret',
				'description' => __('مفتاح السر من تطبيق Zoom. يُحفظ مشفرًا.', 'use-ilyes'),
				'const'       => 'USE_ILYES_ZOOM_CLIENT_SECRET',
			]
		);

		// --- قسم Social Login ---
		add_settings_section(
			'use_ilyes_social_section',
			__('Social Login', 'use-ilyes'),
			[$this, 'render_social_section_description'],
			self::PAGE_SLUG
		);

		register_setting(self::OPTION_GROUP, 'use_ilyes_social_login_enabled', [
			'type'              => 'boolean',
			'sanitize_callback' => [$this, 'sanitize_checkbox'],
			'default'           => false,
		]);

		add_settings_field(
			'use_ilyes_social_login_enabled',
			__('Enable Social Login', 'use-ilyes'),
			[$this, 'render_social_enable_field'],
			self::PAGE_SLUG,
			'use_ilyes_social_section'
		);

		foreach (self::SOCIAL_PROVIDERS as $provider => $config) {
			register_setting(self::OPTION_GROUP, 'use_ilyes_social_login_' . $provider . '_client_id', [
				'type'              => 'string',
				'sanitize_callback' => [$this, 'sanitize_social_client_id'],
				'default'           => '',
			]);
			register_setting(self::OPTION_GROUP, 'use_ilyes_social_login_' . $provider . '_client_secret', [
				'type'              => 'string',
				'sanitize_callback' => [$this, 'sanitize_social_secret'],
				'default'           => '',
			]);
			register_setting(self::OPTION_GROUP, 'use_ilyes_social_login_' . $provider . '_enabled', [
				'type'              => 'boolean',
				'sanitize_callback' => [$this, 'sanitize_checkbox'],
				'default'           => false,
			]);
		}

		add_settings_field(
			'use_ilyes_social_login_providers',
			__('Providers', 'use-ilyes'),
			[$this, 'render_social_login_field'],
			self::PAGE_SLUG,
			'use_ilyes_social_section'
		);

		// --- قسم الإعدادات العامة ---
		add_settings_section(
			'use_ilyes_general_section',
			__('الإعدادات العامة', 'use-ilyes'),
			null,
			self::PAGE_SLUG
		);

		register_setting(self::OPTION_GROUP, 'use_ilyes_settings', [
			'type'              => 'array',
			'sanitize_callback' => [$this, 'sanitize_general_settings'],
			'default'           => [],
		]);

		add_settings_field(
			'use_ilyes_join_window',
			__('نافذة الانضمام', 'use-ilyes'),
			[$this, 'render_join_window_field'],
			self::PAGE_SLUG,
			'use_ilyes_general_section'
		);

		// --- قسم إعدادات البريد الإلكتروني ---
		register_setting(self::OPTION_GROUP, 'use_ilyes_email_settings', [
			'type'              => 'array',
			'sanitize_callback' => [$this, 'sanitize_email_settings'],
			'default'           => [],
		]);

		// --- قسم إعدادات Webhooks و Telegram و WhatsApp ---
		register_setting(self::OPTION_GROUP, 'use_ilyes_webhook_settings', [
			'type'              => 'array',
			'sanitize_callback' => [$this, 'sanitize_webhook_settings'],
			'default'           => [],
		]);

		// --- قسم إعدادات BuddyBoss ---
		register_setting(self::OPTION_GROUP, 'use_ilyes_buddyboss_settings', [
			'type'              => 'array',
			'sanitize_callback' => [$this, 'sanitize_buddyboss_settings'],
			'default'           => [],
		]);

		// --- قسم إعدادات الأمان ومكافحة القرصنة ---
		register_setting(self::OPTION_GROUP, 'use_ilyes_security_settings', [
			'type'              => 'array',
			'sanitize_callback' => [$this, 'sanitize_security_settings'],
			'default'           => [],
		]);

		// --- قسم إعدادات ReadyLaunch و BuddyBoss Launch ---
		register_setting(self::OPTION_GROUP, 'use_ilyes_readylaunch', [
			'type'              => 'array',
			'sanitize_callback' => [$this, 'sanitize_readylaunch_settings'],
			'default'           => [],
		]);

		// --- قسم إعدادات أشرطة التنقل المتقدمة ---
		register_setting(self::OPTION_GROUP, 'use_ilyes_navigation', [
			'type'              => 'array',
			'sanitize_callback' => [$this, 'sanitize_navigation_settings'],
			'default'           => [],
		]);

		// --- قسم إعدادات شاشة الدخول المنقسمة ---
		register_setting(self::OPTION_GROUP, 'use_ilyes_login_settings', [
			'type'              => 'array',
			'sanitize_callback' => [$this, 'sanitize_login_settings'],
			'default'           => [],
		]);

		// --- قسم إلغاء التثبيت ---
		add_settings_section(
			'use_ilyes_uninstall_section',
			__('إلغاء التثبيت', 'use-ilyes'),
			null,
			self::PAGE_SLUG
		);

		register_setting(self::OPTION_GROUP, 'use_ilyes_delete_data_on_uninstall', [
			'type'              => 'boolean',
			'sanitize_callback' => [$this, 'sanitize_checkbox'],
			'default'           => false,
		]);

		add_settings_field(
			'use_ilyes_delete_data_on_uninstall',
			__('حذف البيانات', 'use-ilyes'),
			[$this, 'render_delete_data_field'],
			self::PAGE_SLUG,
			'use_ilyes_uninstall_section'
		);
	}

	/**
	 * تنظيف إعدادات البريد الإلكتروني.
	 *
	 * @param mixed $value
	 * @return array<string, mixed>
	 */
	public function sanitize_email_settings(mixed $value): array {
		if (!is_array($value)) {
			return [];
		}

		return [
			'enabled'               => !empty($value['enabled']),
			'from_name'             => sanitize_text_field(wp_unslash((string) ($value['from_name'] ?? ''))),
			'from_email'            => sanitize_email(wp_unslash((string) ($value['from_email'] ?? ''))),
			'footer_note'           => sanitize_textarea_field(wp_unslash((string) ($value['footer_note'] ?? ''))),
			'enrollment_student'    => !empty($value['enrollment_student']),
			'enrollment_instructor' => !empty($value['enrollment_instructor']),
			'course_complete'       => !empty($value['course_complete']),
			'assignment_submitted'  => !empty($value['assignment_submitted']),
			'assignment_evaluated'  => !empty($value['assignment_evaluated']),
			'certificate_issued'    => !empty($value['certificate_issued']),
			'quiz_completed'        => !empty($value['quiz_completed']),
		];
	}

	/**
	 * تنظيف إعدادات Webhooks و Telegram و WhatsApp.
	 *
	 * @param mixed $value
	 * @return array<string, mixed>
	 */
	public function sanitize_webhook_settings(mixed $value): array {
		if (!is_array($value)) {
			return [];
		}

		return [
			'telegram_enabled'      => !empty($value['telegram_enabled']),
			'telegram_bot_token'    => sanitize_text_field(wp_unslash((string) ($value['telegram_bot_token'] ?? ''))),
			'telegram_chat_id'      => sanitize_text_field(wp_unslash((string) ($value['telegram_chat_id'] ?? ''))),
			'telegram_on_enroll'    => !empty($value['telegram_on_enroll']),
			'telegram_on_cert'      => !empty($value['telegram_on_cert']),
			'telegram_on_meeting'   => !empty($value['telegram_on_meeting']),

			'whatsapp_enabled'      => !empty($value['whatsapp_enabled']),
			'whatsapp_webhook_url'  => esc_url_raw(wp_unslash((string) ($value['whatsapp_webhook_url'] ?? ''))),
			'whatsapp_api_key'      => sanitize_text_field(wp_unslash((string) ($value['whatsapp_api_key'] ?? ''))),
			'whatsapp_on_enroll'    => !empty($value['whatsapp_on_enroll']),
			'whatsapp_on_cert'      => !empty($value['whatsapp_on_cert']),
			'whatsapp_on_meeting'   => !empty($value['whatsapp_on_meeting']),
		];
	}

	/**
	 * تنظيف إعدادات BuddyBoss.
	 *
	 * @param mixed $value
	 * @return array<string, mixed>
	 */
	public function sanitize_buddyboss_settings(mixed $value): array {
		if (!is_array($value)) {
			return [];
		}

		return [
			'auto_join_groups'     => !empty($value['auto_join_groups']),
			'auto_leave_on_cancel' => !empty($value['auto_leave_on_cancel']),
			'post_cert_activity'   => !empty($value['post_cert_activity']),
		];
	}

	/**
	 * تنظيف إعدادات الأمان ومكافحة القرصنة.
	 *
	 * @param mixed $value
	 * @return array<string, mixed>
	 */
	public function sanitize_security_settings(mixed $value): array {
		if (!is_array($value)) {
			return [];
		}

		$provider = sanitize_key((string) ($value['video_provider'] ?? 'local_private'));
		if (!in_array($provider, ['local_private', 'cloudflare_stream', 'bunny_stream'], true)) {
			$provider = 'local_private';
		}

		return [
			'watermark_enabled'         => !empty($value['watermark_enabled']),
			'watermark_opacity'         => min(80, max(10, absint($value['watermark_opacity'] ?? 35))),
			'watermark_speed'           => min(60, max(5, absint($value['watermark_speed'] ?? 15))),
			'watermark_include_ip'      => !empty($value['watermark_include_ip']),
			'single_device_enabled'     => !empty($value['single_device_enabled']),
			'exempt_admin'              => !empty($value['exempt_admin']),
			'anti_copy_enabled'         => !empty($value['anti_copy_enabled']),
			'video_protection_enabled'  => !empty($value['video_protection_enabled']),
			'video_provider'            => $provider,
			'token_ttl'                 => min(86400, max(300, absint($value['token_ttl'] ?? 1800))),
			'cf_signing_key_id'         => sanitize_text_field(wp_unslash((string) ($value['cf_signing_key_id'] ?? ''))),
			'cf_signing_key_pem'        => sanitize_textarea_field(wp_unslash((string) ($value['cf_signing_key_pem'] ?? ''))),
			'bunny_token_auth_key'      => sanitize_text_field(wp_unslash((string) ($value['bunny_token_auth_key'] ?? ''))),
		];
	}

	/**
	 * عرض صفحة الإعدادات.
	 *
	 * @since 1.0.0
	 */
	public function render_page(): void {
		if (!current_user_can('use_ilyes_manage_settings')) {
			wp_die(esc_html__('ليس لديك صلاحية للوصول إلى هذه الصفحة.', 'use-ilyes'));
		}

		require USE_ILYES_PATH . 'src/Admin/views/settings-page.php';
	}

	/**
	 * إرجاع مصفوفة التبويبات المتاحة برمجياً بدعم للتوسع المستقبلي ونمط المهام (Task-Oriented).
	 *
	 * @since 1.3.0
	 *
	 * @return array<string, array{id: string, title: string, icon: string, description: string, partial: string}>
	 */
	public static function get_registered_tabs(): array {
		$tabs = [
			'overview' => [
				'id'          => 'overview',
				'title'       => __('نظرة عامة', 'use-ilyes'),
				'icon'        => 'dashicons-dashboard',
				'description' => __('مؤشرات الجاهزية والتشغيل السريع للمنصة', 'use-ilyes'),
				'partial'     => 'tab-overview.php',
			],
			'review' => [
				'id'          => 'review',
				'title'       => __('مركز المراجعة', 'use-ilyes'),
				'icon'        => 'dashicons-inbox',
				'description' => __('تصحيح الواجبات والاستفسارات بنمط Inbox Zero', 'use-ilyes'),
				'partial'     => 'tab-review.php',
			],
			'security' => [
				'id'          => 'security',
				'title'       => __('الأمان والحماية', 'use-ilyes'),
				'icon'        => 'dashicons-shield',
				'description' => __('العلامة المائية الديناميكية وحظر تعدد الجلسات', 'use-ilyes'),
				'partial'     => 'tab-security.php',
			],
			'automations' => [
				'id'          => 'automations',
				'title'       => __('الأتمتة والإشعارات', 'use-ilyes'),
				'icon'        => 'dashicons-email-alt2',
				'description' => __('تنبيهات البريد، Telegram، و WhatsApp Webhooks', 'use-ilyes'),
				'partial'     => 'tab-automations.php',
			],
			'integrations' => [
				'id'          => 'integrations',
				'title'       => __('التكاملات', 'use-ilyes'),
				'icon'        => 'dashicons-networking',
				'description' => __('ربط Zoom، Google Meet، BuddyBoss، وتسجيل الدخول', 'use-ilyes'),
				'partial'     => 'tab-integrations.php',
			],
			'readylaunch' => [
				'id'          => 'readylaunch',
				'title'       => __('قوالب ReadyLaunch', 'use-ilyes'),
				'icon'        => 'dashicons-layout',
				'description' => __('تصميم BuddyBoss Launch وقوالب Tutor LMS والمنشورات المجدولة', 'use-ilyes'),
				'partial'     => 'tab-readylaunch.php',
			],
			'navigation' => [
				'id'          => 'navigation',
				'title'       => __('أشرطة التنقل', 'use-ilyes'),
				'icon'        => 'dashicons-menu-alt2',
				'description' => __('الشريط الجانبي الذكي وشريط الهاتف السفلي', 'use-ilyes'),
				'partial'     => 'tab-navigation.php',
			],
			'login' => [
				'id'          => 'login',
				'title'       => __('شاشة الدخول', 'use-ilyes'),
				'icon'        => 'dashicons-admin-users',
				'description' => __('تخصيص شاشة تسجيل الدخول والتسجيل المنقسمة', 'use-ilyes'),
				'partial'     => 'tab-login.php',
			],
			'general' => [
				'id'          => 'general',
				'title'       => __('الإعدادات العامة', 'use-ilyes'),
				'icon'        => 'dashicons-admin-settings',
				'description' => __('مواعيد الانضمام والمدد الافتراضية للجلسات', 'use-ilyes'),
				'partial'     => 'tab-general.php',
			],
			'uninstall' => [
				'id'          => 'uninstall',
				'title'       => __('إلغاء التثبيت', 'use-ilyes'),
				'icon'        => 'dashicons-trash',
				'description' => __('خيارات حذف البيانات عند إزالة الإضافة', 'use-ilyes'),
				'partial'     => 'tab-uninstall.php',
			],
		];

		return (array) apply_filters('use_ilyes_settings_tabs', $tabs);
	}

	/**
	 * وصف قسم Zoom.
	 *
	 * @since 1.0.0
	 */
	public function render_zoom_section_description(): void {
		$has_constants = $this->has_zoom_constants();

		if ($has_constants) {
			printf(
				'<div class="ui-notice ui-notice-info"><span class="dashicons dashicons-info"></span><div>%s</div></div>',
				esc_html__(
					'تم اكتشاف ثوابت Zoom في wp-config.php. الحقول المحمية بثوابت لا يمكن تعديلها من هنا.',
					'use-ilyes'
				)
			);
		}

		printf(
			'<p class="ui-field-desc">%s <a href="%s" target="_blank" rel="noopener noreferrer">%s &rarr;</a></p>',
			esc_html__('أنشئ تطبيق Server-to-Server OAuth في', 'use-ilyes'),
			esc_url('https://marketplace.zoom.us/develop/create'),
			esc_html__('Zoom Marketplace', 'use-ilyes')
		);
	}

	/**
	 * عرض حقل نصي.
	 *
	 * @param array{name: string, description: string, const: string} $args وسائط الحقل.
	 */
	public function render_text_field(array $args): void {
		$name     = $args['name'];
		$const    = $args['const'];
		$disabled = defined($const);
		$value    = $disabled ? (string) constant($const) : (string) get_option($name, '');

		printf(
			'<input type="text" id="%1$s" name="%1$s" value="%2$s" %3$s />',
			esc_attr($name),
			esc_attr($disabled ? Encryption::mask($value) : $value),
			$disabled ? 'disabled="disabled"' : ''
		);

		if (!empty($args['description'])) {
			printf('<p class="ui-field-desc">%s</p>', esc_html($args['description']));
		}

		if ($disabled) {
			printf(
				'<p class="ui-field-desc"><em>%s <code>%s</code></em></p>',
				esc_html__('مُعرّف عبر ثابت:', 'use-ilyes'),
				esc_html($const)
			);
		}
	}

	/**
	 * عرض حقل سري (كلمة مرور).
	 *
	 * @param array{name: string, description: string, const: string} $args وسائط الحقل.
	 */
	public function render_secret_field(array $args): void {
		$name     = $args['name'];
		$const    = $args['const'];
		$disabled = defined($const);

		$has_value = $disabled || ('' !== (string) get_option($name, ''));

		printf(
			'<div class="ui-masked-input-wrapper">
				<input type="password" id="%1$s" name="%1$s" value="" placeholder="%2$s" %3$s autocomplete="off" />
				<button type="button" class="ui-toggle-password-btn" aria-label="%4$s">
					<span class="dashicons dashicons-visibility"></span>
				</button>
			</div>',
			esc_attr($name),
			esc_attr($has_value ? __('اتركه فارغًا للاحتفاظ بالقيمة الحالية', 'use-ilyes') : ''),
			$disabled ? 'disabled="disabled"' : '',
			esc_attr__('إظهار كلمة السر', 'use-ilyes')
		);

		if (!empty($args['description'])) {
			printf('<p class="ui-field-desc">%s</p>', esc_html($args['description']));
		}

		if ($disabled) {
			printf(
				'<p class="ui-field-desc"><em>%s <code>%s</code></em></p>',
				esc_html__('مُعرّف عبر ثابت:', 'use-ilyes'),
				esc_html($const)
			);
		}
	}

	/**
	 * عرض حقل نافذة الانضمام.
	 */
	public function render_join_window_field(): void {
		$settings     = (array) get_option('use_ilyes_settings', []);
		$before       = (int) ($settings['join_window_before'] ?? 15);
		$after        = (int) ($settings['join_window_after'] ?? 5);
		$default_dur  = (int) ($settings['default_duration'] ?? 60);

		printf(
			'<div style="display: grid; gap: 16px;">
				<div style="display: flex; align-items: center; gap: 10px;">
					<span>%1$s</span>
					<input type="number" name="use_ilyes_settings[join_window_before]" value="%2$d" min="0" max="120" style="width: 80px;" />
					<span>%3$s</span>
				</div>
				<div style="display: flex; align-items: center; gap: 10px;">
					<span>%4$s</span>
					<input type="number" name="use_ilyes_settings[join_window_after]" value="%5$d" min="0" max="60" style="width: 80px;" />
					<span>%6$s</span>
				</div>
				<div style="display: flex; align-items: center; gap: 10px;">
					<span>%7$s</span>
					<input type="number" name="use_ilyes_settings[default_duration]" value="%8$d" min="15" max="480" style="width: 80px;" />
					<span>%9$s</span>
				</div>
			</div>',
			esc_html__('إظهار زر الانضمام قبل', 'use-ilyes'),
			$before,
			esc_html__('دقيقة من موعد الجلسة.', 'use-ilyes'),
			esc_html__('إخفاء زر الانضمام بعد', 'use-ilyes'),
			$after,
			esc_html__('دقيقة من انتهاء الجلسة.', 'use-ilyes'),
			esc_html__('المدة الافتراضية للجلسة:', 'use-ilyes'),
			$default_dur,
			esc_html__('دقيقة.', 'use-ilyes')
		);
	}

	/**
	 * عرض حقل حذف البيانات.
	 */
	public function render_delete_data_field(): void {
		$checked = (bool) get_option('use_ilyes_delete_data_on_uninstall', false);

		printf(
			'<label class="ui-switch-wrapper">
				<span class="ui-switch">
					<input type="checkbox" name="use_ilyes_delete_data_on_uninstall" value="1" %1$s />
					<span class="ui-switch-slider"></span>
				</span>
				<span class="ui-switch-label">%2$s</span>
			</label>',
			checked($checked, true, false),
			esc_html__('حذف جميع بيانات الإضافة (الاجتماعات، الجلسات والمسارات) بشكل دائم عند إلغاء التثبيت.', 'use-ilyes')
		);

		printf(
			'<div class="ui-notice ui-notice-danger" style="margin-block-start: 12px;">
				<span class="dashicons dashicons-warning"></span>
				<div>%s</div>
			</div>',
			esc_html__('تحذير: هذا الإجراء سيؤدي لإزالة جميع الجداول والبيانات المخصصة في قاعدة البيانات ولا يمكن التراجع عنه.', 'use-ilyes')
		);
	}

	/**
	 * وصف قسم Social Login.
	 */
	public function render_social_section_description(): void {
		printf(
			'<p class="ui-field-desc">%s</p><p class="ui-field-desc">%s</p>',
			esc_html__('تسجيل الدخول عبر Google وFacebook مخصص لموقعك، ويعمل بجانب BuddyBoss Platform المجاني.', 'use-ilyes'),
			esc_html__('احفظ بيانات المزود من زر Edit أولاً، ثم فعّل مزوده من البطاقة. لا تُكتب الأسرار داخل الكود وتُحفظ مشفرة في قاعدة البيانات.', 'use-ilyes')
		);
	}

	/**
	 * حقل التفعيل العام.
	 */
	public function render_social_enable_field(): void {
		$checked = (bool) get_option('use_ilyes_social_login_enabled', false);
		printf(
			'<label class="ui-switch-wrapper">
				<span class="ui-switch">
					<input type="hidden" name="use_ilyes_social_login_enabled" value="0" />
					<input type="checkbox" name="use_ilyes_social_login_enabled" value="1" %1$s />
					<span class="ui-switch-slider"></span>
				</span>
				<span class="ui-switch-label">%2$s</span>
			</label>',
			checked($checked, true, false),
			esc_html__('إظهار أزرار تسجيل الدخول الاجتماعي في نماذج الدخول.', 'use-ilyes')
		);
	}

	/**
	 * بطاقات المزودين والنوافذ المنبثقة.
	 */
	public function render_social_login_field(): void {
		echo '<div class="ui-social-grid">';
		foreach (self::SOCIAL_PROVIDERS as $provider => $config) {
			$client_id = (string) get_option('use_ilyes_social_login_' . $provider . '_client_id', '');
			$secret    = (string) get_option('use_ilyes_social_login_' . $provider . '_client_secret', '');
			$ready     = '' !== $client_id && '' !== $secret;
			$enabled   = (bool) get_option('use_ilyes_social_login_' . $provider . '_enabled', false);
			$callback  = add_query_arg('bb_social_login', $provider, wp_login_url());

			printf(
				'<div class="ui-social-card" data-provider="%1$s">
					<div class="ui-social-card-top">
						<div class="ui-social-card-info">
							<span class="ui-social-avatar ui-social-avatar-%1$s">%2$s</span>
							<strong>%3$s</strong>
						</div>
						<button type="button" class="ui-btn ui-btn-secondary use-ilyes-social-edit" data-provider="%1$s" style="padding: 6px 12px; font-size: 12px;">
							<span class="dashicons dashicons-edit"></span> %4$s
						</button>
					</div>
					<div>
						<label class="ui-switch-wrapper">
							<span class="ui-switch">
								<input type="hidden" name="use_ilyes_social_login_%1$s_enabled" value="0" />
								<input type="checkbox" name="use_ilyes_social_login_%1$s_enabled" value="1" %5$s %6$s />
								<span class="ui-switch-slider"></span>
							</span>
							<span class="ui-switch-label">%7$s</span>
						</label>
						<div style="margin-block-start: 10px;">
							<span class="ui-connection-status-pill %8$s" style="font-size: 11px; padding: 4px 10px;">%9$s</span>
						</div>
					</div>
				</div>',
				esc_attr($provider),
				esc_html($config['icon']),
				esc_html($config['name']),
				esc_html__('تعديل البيانات', 'use-ilyes'),
				checked($enabled, true, false),
				$ready ? '' : 'disabled="disabled"',
				esc_html__('تفعيل المزود', 'use-ilyes'),
				$ready ? 'is-success' : 'is-error',
				$ready ? esc_html__('جاهز للإعداد', 'use-ilyes') : esc_html__('احفظ البيانات أولاً', 'use-ilyes')
			);

			printf(
				'<div class="ui-modal" id="use-ilyes-social-modal-%1$s" data-provider="%1$s" hidden>
					<div class="ui-modal-backdrop" data-use-ilyes-social-close="1"></div>
					<div class="ui-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="use-ilyes-social-modal-title-%1$s">
						<div class="ui-modal-header">
							<h3 id="use-ilyes-social-modal-title-%1$s">%3$s - %14$s</h3>
							<button type="button" class="ui-modal-close" data-use-ilyes-social-close="1" aria-label="%2$s">&times;</button>
						</div>
						<p class="ui-field-desc" style="margin-block-end: 16px;">%4$s</p>

						<div style="display: grid; gap: 14px;">
							<div>
								<label for="use-ilyes-social-%1$s-client-id" class="ui-field-label" style="margin-block-end: 6px;">Client ID</label>
								<input type="text" id="use-ilyes-social-%1$s-client-id" data-social-field="client_id" value="%5$s" autocomplete="off" />
							</div>
							<div>
								<label for="use-ilyes-social-%1$s-client-secret" class="ui-field-label" style="margin-block-end: 6px;">Client Secret</label>
								<div class="ui-masked-input-wrapper">
									<input type="password" id="use-ilyes-social-%1$s-client-secret" data-social-field="client_secret" value="" placeholder="%6$s" autocomplete="new-password" />
									<button type="button" class="ui-toggle-password-btn" aria-label="%15$s">
										<span class="dashicons dashicons-visibility"></span>
									</button>
								</div>
							</div>
							<div>
								<label for="use-ilyes-social-%1$s-callback" class="ui-field-label" style="margin-block-end: 6px;">Callback / Redirect URI</label>
								<input type="url" id="use-ilyes-social-%1$s-callback" value="%7$s" readonly onclick="this.select();" style="background: var(--ui-bg-subtle); direction: ltr;" />
							</div>
						</div>

						<div style="margin-block-start: 16px; font-size: 13px;">
							<a href="%8$s" target="_blank" rel="noopener noreferrer">%9$s &rarr;</a> &nbsp;|&nbsp;
							<a href="%10$s" target="_blank" rel="noopener noreferrer">%11$s &rarr;</a>
						</div>

						<div class="ui-notice ui-modal-status" role="status" aria-live="polite" hidden style="margin-block-start: 16px;"></div>

						<div style="display: flex; justify-content: flex-end; gap: 10px; margin-block-start: 24px;">
							<button type="button" class="ui-btn ui-btn-secondary use-ilyes-social-cancel" data-use-ilyes-social-close="1">%13$s</button>
							<button type="button" class="ui-btn ui-btn-primary use-ilyes-social-save" data-provider="%1$s">%12$s</button>
						</div>
					</div>
				</div>',
				esc_attr($provider),
				esc_attr(__('إغلاق', 'use-ilyes')),
				esc_html($config['name']),
				esc_html__('أدخل بيانات تطبيق OAuth الخاص بك للحفظ والربط.', 'use-ilyes'),
				esc_attr($client_id),
				$ready ? esc_attr__('اتركه فارغاً للاحتفاظ بالقيمة الحالية', 'use-ilyes') : '',
				esc_url($callback),
				esc_url($config['create_url']),
				esc_html__('إنشاء تطبيق جديد', 'use-ilyes'),
				esc_url($config['docs_url']),
				esc_html__('طريقة الإعداد', 'use-ilyes'),
				esc_html__('حفظ البيانات', 'use-ilyes'),
				esc_html__('إلغاء', 'use-ilyes'),
				esc_html__('إعدادات الربط', 'use-ilyes'),
				esc_attr__('إظهار كلمة السر', 'use-ilyes')
			);
		}
		echo '</div>';
	}

	/**
	 * حفظ بيانات مزود من نافذة الإعدادات.
	 */
	public function ajax_save_social_provider(): void {
		check_ajax_referer('use_ilyes_social_settings', 'nonce');
		if (!current_user_can('use_ilyes_manage_settings')) {
			wp_send_json_error(['message' => __('ليس لديك صلاحية.', 'use-ilyes')], 403);
		}

		$provider = isset($_POST['provider']) ? sanitize_key(wp_unslash((string) $_POST['provider'])) : '';
		if (!isset(self::SOCIAL_PROVIDERS[$provider])) {
			wp_send_json_error(['message' => __('مزود غير مدعوم.', 'use-ilyes')], 400);
		}

		$client_id = isset($_POST['client_id']) ? sanitize_text_field(wp_unslash((string) $_POST['client_id'])) : '';
		$secret    = isset($_POST['client_secret']) ? sanitize_text_field(wp_unslash((string) $_POST['client_secret'])) : '';
		$old       = (string) get_option('use_ilyes_social_login_' . $provider . '_client_secret', '');
		if ('' === $client_id) {
			wp_send_json_error(['message' => __('Client ID مطلوب.', 'use-ilyes')], 400);
		}
		if ('' === $secret && '' === $old) {
			wp_send_json_error(['message' => __('Client Secret مطلوب.', 'use-ilyes')], 400);
		}

		if ('' !== $secret) {
			try {
				$secret = Encryption::encrypt($secret);
			} catch (\RuntimeException) {
				wp_send_json_error(['message' => __('فشل تشفير Client Secret.', 'use-ilyes')], 500);
			}
		} else {
			$secret = $old;
		}

		update_option('use_ilyes_social_login_' . $provider . '_client_id', $client_id, false);
		update_option('use_ilyes_social_login_' . $provider . '_client_secret', $secret, false);

		wp_send_json_success([
			'message' => __('تم حفظ إعدادات المزود بنجاح. يمكنك الآن تفعيله.', 'use-ilyes'),
			'ready'   => true,
		]);
	}

	// ===== Sanitization Callbacks =====

	/**
	 * تنظيف حقل نصي.
	 *
	 * @param mixed $value القيمة المدخلة.
	 */
	public function sanitize_text_field_value(mixed $value): string {
		return sanitize_text_field(wp_unslash((string) $value));
	}

	/**
	 * تنظيف وتشفير حقل سري.
	 *
	 * @param mixed $value القيمة المدخلة.
	 */
	public function sanitize_secret_field(mixed $value): string {
		$clean = sanitize_text_field(wp_unslash((string) $value));

		// إذا كان فارغًا، احتفظ بالقيمة القديمة.
		if ('' === $clean) {
			return (string) get_option('use_ilyes_zoom_client_secret', '');
		}

		// شفّر القيمة الجديدة.
		try {
			return Encryption::encrypt($clean);
		} catch (\RuntimeException $e) {
			add_settings_error(
				'use_ilyes_zoom_client_secret',
				'encryption_failed',
				__('فشل تشفير Client Secret. تأكد من إعداد مفتاح التشفير.', 'use-ilyes'),
				'error'
			);
			return (string) get_option('use_ilyes_zoom_client_secret', '');
		}
	}

	/**
	 * تنظيف الإعدادات العامة.
	 *
	 * @param mixed $value الإعدادات المدخلة.
	 *
	 * @return array<string, mixed>
	 */
	public function sanitize_general_settings(mixed $value): array {
		if (!is_array($value)) {
			return [];
		}

		$current  = (array) get_option('use_ilyes_settings', []);

		return [
			'join_window_before' => min(120, max(0, absint($value['join_window_before'] ?? $current['join_window_before'] ?? 15))),
			'join_window_after'  => min(60, max(0, absint($value['join_window_after'] ?? $current['join_window_after'] ?? 5))),
			'default_duration'   => min(480, max(15, absint($value['default_duration'] ?? $current['default_duration'] ?? 60))),
			'default_timezone'   => sanitize_text_field($value['default_timezone'] ?? $current['default_timezone'] ?? wp_timezone_string()),
		];
	}

	/**
	 * تنظيف checkbox.
	 *
	 * @param mixed $value القيمة المدخلة.
	 */
	public function sanitize_checkbox(mixed $value): bool {
		return (bool) $value;
	}

	/**
	 * تنظيف Client ID لمزود اجتماعي.
	 */
	public function sanitize_social_client_id(mixed $value): string {
		return sanitize_text_field(wp_unslash((string) $value));
	}

	/**
	 * تنظيف وتشفير Client Secret لمزود اجتماعي.
	 */
	public function sanitize_social_secret(mixed $value): string {
		$clean = sanitize_text_field(wp_unslash((string) $value));
		if ('' === $clean) {
			return (string) get_option('use_ilyes_social_login_google_client_secret', '');
		}
		try {
			return Encryption::encrypt($clean);
		} catch (\RuntimeException $e) {
			add_settings_error('use_ilyes_social_login', 'encryption_failed', __('فشل تشفير Client Secret.', 'use-ilyes'), 'error');
			return '';
		}
	}

	/**
	 * تنظيف إعدادات ReadyLaunch.
	 *
	 * @param mixed $value الإعدادات المدخلة.
	 * @return array<string, mixed>
	 */
	public function sanitize_readylaunch_settings(mixed $value): array {
		if (!is_array($value)) {
			return [];
		}

		$learning_mode = sanitize_key($value['learning_area_mode'] ?? 'theme');
		if (!in_array($learning_mode, ['theme', 'takeover'], true)) {
			$learning_mode = 'theme';
		}

		return [
			'enabled'            => !empty($value['enabled']),
			'archive'            => !empty($value['archive']),
			'single_course'      => !empty($value['single_course']),
			'dashboard'          => !empty($value['dashboard']),
			'profile'            => !empty($value['profile']),
			'learning_area_mode' => $learning_mode,
			'sidebar'            => !empty($value['sidebar']),
			'inherit_rl_colors'  => !empty($value['inherit_rl_colors']),
			'schedule_posts'     => !empty($value['schedule_posts']),
		];
	}

	/**
	 * تنظيف إعدادات أشرطة التنقل المتقدمة.
	 *
	 * @param mixed $value الإعدادات المدخلة.
	 * @return array<string, mixed>
	 */
	public function sanitize_navigation_settings(mixed $value): array {
		if (!is_array($value)) {
			return [];
		}

		$state = sanitize_key($value['side_panel_default_state'] ?? 'collapsed');
		if (!in_array($state, ['collapsed', 'expanded'], true)) {
			$state = 'collapsed';
		}

		return [
			'side_panel_enabled'       => !empty($value['side_panel_enabled']),
			'side_panel_default_state' => $state,
			'mobile_bar_enabled'       => !empty($value['mobile_bar_enabled']),
			'show_badges'              => !empty($value['show_badges']),
			'hide_on_scroll'           => !empty($value['hide_on_scroll']),
		];
	}

	/**
	 * تنظيف إعدادات شاشة الدخول والتسجيل المنقسمة.
	 *
	 * @param mixed $value الإعدادات المدخلة.
	 * @return array<string, mixed>
	 */
	public function sanitize_login_settings(mixed $value): array {
		if (!is_array($value)) {
			return [];
		}

		return [
			'enabled'             => !empty($value['enabled']),
			'logo_url'            => esc_url_raw(trim((string) ($value['logo_url'] ?? ''))),
			'banner_image_url'    => esc_url_raw(trim((string) ($value['banner_image_url'] ?? ''))),
			'headline'            => sanitize_text_field($value['headline'] ?? ''),
			'subheadline'         => sanitize_textarea_field($value['subheadline'] ?? ''),
			'brand_color'         => sanitize_hex_color($value['brand_color'] ?? '#0071e3') ?: '#0071e3',
			'enable_registration' => !empty($value['enable_registration']),
		];
	}

	// ===== Helpers =====

	/**
	 * احصل على قيمة إعداد Zoom (من ثابت أو DB).
	 *
	 * @since 1.0.0
	 *
	 * @param string $key مفتاح الإعداد (بدون prefix).
	 *
	 * @return string القيمة.
	 */
	public static function get_zoom_credential(string $key): string {
		$field = self::ZOOM_FIELDS[$key] ?? null;

		if (null === $field) {
			return '';
		}

		// أولوية للثابت.
		if (defined($field['const'])) {
			return (string) constant($field['const']);
		}

		$value = (string) get_option($key, '');

		// فك تشفير الحقول السرية.
		if ('secret' === $field['type'] && '' !== $value) {
			try {
				return Encryption::decrypt($value);
			} catch (\RuntimeException) {
				return '';
			}
		}

		return $value;
	}

	/**
	 * هل توجد ثوابت Zoom في wp-config.php؟
	 */
	private function has_zoom_constants(): bool {
		foreach (self::ZOOM_FIELDS as $field) {
			if (defined($field['const'])) {
				return true;
			}
		}
		return false;
	}

	/**
	 * AJAX: اختبار اتصال Zoom.
	 *
	 * @since 1.0.0
	 */
	public function ajax_test_connection(): void {
		// التحقق من الأمان.
		check_ajax_referer('use_ilyes_test_connection', 'nonce');

		if (!current_user_can('use_ilyes_manage_settings')) {
			wp_send_json_error(['message' => __('ليس لديك صلاحية.', 'use-ilyes')]);
		}

		$account_id    = self::get_zoom_credential('use_ilyes_zoom_account_id');
		$client_id     = self::get_zoom_credential('use_ilyes_zoom_client_id');
		$client_secret = self::get_zoom_credential('use_ilyes_zoom_client_secret');

		$zoom_client = new \UseIlyes\Services\ZoomClient();
		$result      = $zoom_client->test_connection();

		if ($result['success']) {
			wp_send_json_success([
				'message' => $result['message'],
				'data'    => $result['data'] ?? [],
			]);
		} else {
			wp_send_json_error([
				'message' => $result['message'],
			]);
		}
	}
}
