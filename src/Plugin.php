<?php
/**
 * المنسق الرئيسي للإضافة (Main Plugin Orchestrator).
 *
 * يحمّل التكاملات المتاحة ويسجل جميع hooks العامة.
 * يتبع نمط Singleton لضمان تهيئة واحدة فقط.
 *
 * @package UseIlyes
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes;

use UseIlyes\Contracts\IntegrationInterface;

defined('ABSPATH') || exit;

final class Plugin {

	/**
	 * النسخة الوحيدة من الكلاس.
	 */
	private static ?self $instance = null;

	/**
	 * التكاملات النشطة.
	 *
	 * @var array<string, IntegrationInterface>
	 */
	private array $integrations = [];

	/**
	 * التكاملات المفقودة (لعرضها في admin notices).
	 *
	 * @var list<string>
	 */
	private array $missing_dependencies = [];

	/**
	 * هل تمت التهيئة؟
	 */
	private bool $initialized = false;

	/**
	 * احصل على النسخة الوحيدة.
	 *
	 * @since 1.0.0
	 */
	public static function get_instance(): self {
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * منع الإنشاء المباشر.
	 */
	private function __construct() {}

	/**
	 * منع الاستنساخ.
	 */
	private function __clone() {}

	/**
	 * تهيئة الإضافة.
	 *
	 * يُستدعى على hook `plugins_loaded` بأولوية 20
	 * لضمان تحميل Tutor وBuddyBoss أولاً.
	 *
	 * @since 1.0.0
	 */
	public function init(): void {
		if ($this->initialized) {
			return;
		}

		$this->initialized = true;

		// فحص إصدار قاعدة البيانات والتحديث إن لزم.
		$this->maybe_upgrade_db();

		// تحميل التكاملات المشروطة.
		$this->load_integrations();

		// التأكد من تسجيل الصلاحيات للأدوار في لوحة التحكم.
		if (is_admin()) {
			$this->maybe_register_capabilities();
		}

		// تسجيل hooks العامة.
		$this->register_hooks();

		// تسجيل تكامل Social Login في الواجهة الأمامية.
		if (class_exists(Services\SocialLogin::class)) {
			(new Services\SocialLogin())->register();
		}
	}

	/**
	 * تحميل التكاملات المتاحة.
	 *
	 * كل تكامل يُحمّل فقط إذا كانت الإضافة المستهدفة نشطة.
	 *
	 * @since 1.0.0
	 */
	private function load_integrations(): void {
		$integration_classes = [
			'tutor'    => Integrations\TutorIntegration::class,
			'buddyboss' => Integrations\BuddyBossIntegration::class,
		];

		foreach ($integration_classes as $key => $class_name) {
			if (!class_exists($class_name)) {
				continue;
			}

			/** @var IntegrationInterface $integration */
			$integration = new $class_name();

			if ($integration->is_available()) {
				$integration->register();
				$this->integrations[$key] = $integration;
			} else {
				$this->missing_dependencies[] = $integration->get_dependency_name();
			}
		}
	}

	/**
	 * تسجيل hooks WordPress.
	 *
	 * @since 1.0.0
	 */
	private function register_hooks(): void {
		// Admin hooks.
		if (is_admin()) {
			add_action('admin_notices', [$this, 'render_dependency_notices']);
			add_action('admin_menu', [$this, 'register_admin_menu']);
			add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);

			(new Admin\Settings())->register();
			(new Admin\MeetingAdmin())->register();
			(new Admin\CertificateAdmin())->register();
		}

		// Services & Integrations.
		(new Services\CertificateService())->register();
		(new Services\AssignmentService())->register();
		(new Services\LearningPathService())->register();
		(new Services\CourseEnhancementsService())->register();
		(new Services\ReportsGradebookService())->register();
		(new Services\GoogleMeetService())->register();
		(new Services\EmailNotificationService())->register();
		(new Services\DashboardNotificationService())->register();
		(new Services\ManualEnrollmentService())->register();
		(new Services\QuizImportExportService())->register();
		(new Services\MultiInstructorService())->register();
		(new Services\WebhookNotificationService())->register();
		(new Services\AnalyticsDashboardService())->register();
		(new Services\BuddyBossGroupSyncService())->register();
		(new Services\SingleSessionSecurityService())->register();
		(new Services\VideoAccessService())->register();
		(new Services\DynamicWatermarkService())->register();
		(new Services\SecurityAuditService())->register();
		(new Services\LeaderboardService())->register();
		(new Services\WatchTimeService())->register();
		(new Services\ScheduledPostsService())->register();
		(new Services\ActivityReactionsService())->register();
		(new ReadyLaunch\ReadyLaunchService())->register();
		(new Navigation\NavigationService())->register();
		(new Auth\CustomLoginService())->register();

		// Gutenberg Blocks.
		(new Blocks\ZoomMeetingBlock())->register();

		// Frontend hooks.
		(new Frontend\Shortcodes())->register();
		add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
	}

	/**
	 * تحميل أصول الواجهة الأمامية عند الحاجة فقط.
	 *
	 * @since 1.0.0
	 */
	public function enqueue_frontend_assets(): void {
		global $post;
		$has_certificate_shortcode = is_a($post, 'WP_Post') && (
			has_shortcode($post->post_content, 'use_ilyes_verify_certificate') ||
			has_shortcode($post->post_content, 'use_ilyes_my_certificates')
		);

		$has_shortcode = $has_certificate_shortcode || (is_a($post, 'WP_Post') && (
			has_shortcode($post->post_content, 'use_ilyes_zoom_meetings') ||
			has_shortcode($post->post_content, 'use_ilyes_my_assignments') ||
			(function_exists('has_block') && has_block('use-ilyes/zoom-meeting', $post))
		));

		$should_enqueue = is_singular(['courses', 'lesson', 'tutor_assignments'])
			|| $has_shortcode
			|| (function_exists('bp_is_group') && bp_is_group())
			|| (function_exists('tutor_utils') && tutor_utils()->is_tutor_frontend_dashboard());

		if (!apply_filters('use_ilyes_load_frontend_assets', $should_enqueue)) {
			return;
		}

		$version = USE_ILYES_VERSION;

		wp_enqueue_style(
			'use-ilyes-frontend',
			USE_ILYES_URL . 'assets/css/frontend.css',
			[],
			$version
		);

		// أنماط الشهادات: أكواد التحقق و«شهاداتي»، ولوحة تحكم Tutor
		// (تبويب «شهاداتي» يُحقن فيها).
		$needs_certificate_css = $has_certificate_shortcode
			|| (function_exists('tutor_utils') && tutor_utils()->is_tutor_frontend_dashboard());

		if ($needs_certificate_css) {
			wp_enqueue_style(
				'use-ilyes-certificate',
				USE_ILYES_URL . 'assets/css/certificate.css',
				['use-ilyes-frontend'],
				$version
			);
		}

		if (is_rtl()) {
			wp_enqueue_style(
				'use-ilyes-frontend-rtl',
				USE_ILYES_URL . 'assets/css/rtl.css',
				['use-ilyes-frontend'],
				$version
			);
		}

		wp_enqueue_script(
			'use-ilyes-frontend',
			USE_ILYES_URL . 'assets/js/frontend.js',
			[],
			$version,
			true
		);
	}

	/**
	 * عرض تنبيهات الإضافات المفقودة.
	 *
	 * @since 1.0.0
	 */
	public function render_dependency_notices(): void {
		if (empty($this->missing_dependencies)) {
			return;
		}

		// لا تعرض التنبيه إلا لمن يملك صلاحية إدارة الإضافات.
		if (!current_user_can('activate_plugins')) {
			return;
		}

		$names = implode('، ', array_map('esc_html', $this->missing_dependencies));

		printf(
			'<div class="notice notice-warning is-dismissible"><p>%s</p></div>',
			sprintf(
				/* translators: %s: Comma-separated list of missing plugin names */
				esc_html__(
					'إضافة Use Ilyes: بعض الميزات معطلة لأن الإضافات التالية غير نشطة: %s',
					'use-ilyes'
				),
				'<strong>' . $names . '</strong>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
			)
		);
	}

	/**
	 * تسجيل قائمة الإدارة كعنصر مستقل في القائمة الجانبية.
	 *
	 * @since 1.0.0
	 */
	public function register_admin_menu(): void {
		$view_cap = current_user_can('manage_options') ? 'manage_options' : 'use_ilyes_view_meeting';

		add_menu_page(
			__('Use Ilyes', 'use-ilyes'),
			__('Use Ilyes', 'use-ilyes'),
			$view_cap,
			'use-ilyes',
			[$this, 'render_admin_page'],
			'dashicons-video-alt2',
			26
		);

		add_submenu_page(
			'use-ilyes',
			__('الاجتماعات', 'use-ilyes'),
			__('الاجتماعات', 'use-ilyes'),
			$view_cap,
			'use-ilyes',
			[$this, 'render_admin_page']
		);

		add_submenu_page(
			'use-ilyes',
			__('الإعدادات', 'use-ilyes'),
			__('الإعدادات', 'use-ilyes'),
			'use_ilyes_manage_settings',
			'use-ilyes-settings',
			[$this, 'render_settings_page']
		);
	}

	/**
	 * عرض صفحة الإدارة الرئيسية.
	 *
	 * @since 1.0.0
	 */
	public function render_admin_page(): void {
		if (!current_user_can('use_ilyes_view_meeting')) {
			wp_die(esc_html__('ليس لديك صلاحية للوصول إلى هذه الصفحة.', 'use-ilyes'));
		}

		(new Admin\MeetingAdmin())->render_page();
	}

	/**
	 * عرض صفحة الإعدادات.
	 *
	 * @since 1.0.0
	 */
	public function render_settings_page(): void {
		if (!current_user_can('use_ilyes_manage_settings')) {
			wp_die(esc_html__('ليس لديك صلاحية للوصول إلى هذه الصفحة.', 'use-ilyes'));
		}

		(new Admin\Settings())->render_page();
	}

	/**
	 * تحميل أصول الإدارة بشكل مشروط.
	 *
	 * لا يُحمّل CSS/JS إلا في صفحات الإضافة.
	 *
	 * @since 1.0.0
	 *
	 * @param string $hook_suffix لاحقة الصفحة الحالية.
	 */
	public function enqueue_admin_assets(string $hook_suffix): void {
		// تحميل الأصول فقط في صفحات الإضافة.
		$plugin_pages = [
			'toplevel_page_use-ilyes',
			'use-ilyes_page_use-ilyes-settings',
			'use-ilyes_page_use-ilyes-certificates',
			'use-ilyes_page_use-ilyes-manual-enroll',
			'use-ilyes_page_use-ilyes-quiz-tools',
		];

		if (!in_array($hook_suffix, $plugin_pages, true)) {
			return;
		}

		$version = USE_ILYES_VERSION;

		wp_enqueue_style(
			'use-ilyes-admin',
			USE_ILYES_URL . 'assets/css/admin.css',
			[],
			$version
		);

		wp_enqueue_style(
			'use-ilyes-admin-ui',
			USE_ILYES_URL . 'assets/css/admin-ui.css',
			['use-ilyes-admin'],
			$version
		);

		if (is_rtl()) {
			wp_enqueue_style(
				'use-ilyes-admin-rtl',
				USE_ILYES_URL . 'assets/css/rtl.css',
				['use-ilyes-admin-ui'],
				$version
			);
		}

		wp_enqueue_style(
			'use-ilyes-social-login',
			USE_ILYES_URL . 'assets/css/social-login.css',
			[],
			$version
		);

		wp_enqueue_script(
			'use-ilyes-admin',
			USE_ILYES_URL . 'assets/js/admin.js',
			['jquery'],
			$version,
			true
		);

		wp_enqueue_script(
			'use-ilyes-admin-ui',
			USE_ILYES_URL . 'assets/js/admin-ui.js',
			['jquery', 'use-ilyes-admin'],
			$version,
			true
		);

		wp_localize_script(
			'use-ilyes-admin-ui',
			'useIlyesAdmin',
			[
				'ajaxUrl'             => admin_url('admin-ajax.php'),
				'testNonce'           => wp_create_nonce('use_ilyes_test_connection'),
				'socialSettingsNonce' => wp_create_nonce('use_ilyes_social_settings'),
				'webhookNonce'        => wp_create_nonce('use_ilyes_webhook_settings'),
			]
		);
	}

	/**
	 * التأكد من تسجيل الصلاحيات على الأدوار المناسبة.
	 *
	 * @since 1.1.0
	 */
	private function maybe_register_capabilities(): void {
		$admin_role = get_role('administrator');
		if (null !== $admin_role && !$admin_role->has_cap('use_ilyes_manage_settings')) {
			Activator::register_capabilities();
		}
	}

	/**
	 * تحديث قاعدة البيانات إذا تغيّر الإصدار.
	 *
	 * @since 1.0.0
	 */
	private function maybe_upgrade_db(): void {
		$installed_version = get_option('use_ilyes_db_version', '0');

		if (version_compare($installed_version, USE_ILYES_DB_VERSION, '<')) {
			Activator::activate();
		}
	}

	/**
	 * تحقق من توفر تكامل معين.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key مفتاح التكامل (tutor, buddyboss).
	 */
	public function has_integration(string $key): bool {
		return isset($this->integrations[$key]);
	}

	/**
	 * احصل على تكامل نشط.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key مفتاح التكامل.
	 */
	public function get_integration(string $key): ?IntegrationInterface {
		return $this->integrations[$key] ?? null;
	}
}