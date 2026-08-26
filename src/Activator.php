<?php
/**
 * تفعيل الإضافة.
 *
 * ينشئ جداول قاعدة البيانات، يضيف الخيارات الافتراضية،
 * ويسجل Capabilities على الأدوار المناسبة.
 *
 * @package UseIlyes
 * @since   1.0.0
 */

declare(strict_types=1);

namespace UseIlyes;

defined('ABSPATH') || exit;

final class Activator {

	/**
	 * قائمة Capabilities المخصصة.
	 *
	 * @var array<string, string>
	 */
	private const CAPABILITIES = [
		'use_ilyes_manage_settings'     => 'administrator',
		'use_ilyes_manage_all_meetings' => 'administrator',
		'use_ilyes_create_meeting'      => 'tutor_instructor',
		'use_ilyes_edit_own_meeting'    => 'tutor_instructor',
		'use_ilyes_delete_own_meeting'  => 'tutor_instructor',
		'use_ilyes_view_meeting'        => 'subscriber',
		'use_ilyes_join_meeting'        => 'subscriber',
	];

	/**
	 * تنفيذ التفعيل.
	 *
	 * @since 1.0.0
	 */
	public static function activate(): void {
		self::check_requirements();
		self::create_tables();
		self::add_default_options();
		self::register_capabilities();
		flush_rewrite_rules();
	}

	/**
	 * تحقق من متطلبات النظام.
	 *
	 * @since 1.0.0
	 */
	private static function check_requirements(): void {
		if (version_compare(PHP_VERSION, '8.1', '<')) {
			deactivate_plugins(USE_ILYES_BASENAME);
			wp_die(
				esc_html(
					sprintf(
						/* translators: %s: Required PHP version */
						__('إضافة Use Ilyes تتطلب PHP %s أو أحدث.', 'use-ilyes'),
						'8.1'
					)
				),
				esc_html__('خطأ في المتطلبات', 'use-ilyes'),
				['back_link' => true]
			);
		}

		global $wp_version;
		if (version_compare($wp_version, '6.4', '<')) {
			deactivate_plugins(USE_ILYES_BASENAME);
			wp_die(
				esc_html(
					sprintf(
						/* translators: %s: Required WordPress version */
						__('إضافة Use Ilyes تتطلب WordPress %s أو أحدث.', 'use-ilyes'),
						'6.4'
					)
				),
				esc_html__('خطأ في المتطلبات', 'use-ilyes'),
				['back_link' => true]
			);
		}

	}

	/**
	 * إنشاء جداول قاعدة البيانات.
	 *
	 * @since 1.0.0
	 */
	private static function create_tables(): void {
		global $wpdb;

		$table_name      = $wpdb->prefix . 'use_ilyes_meetings';
		$charset_collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table_name} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			zoom_meeting_id bigint(20) unsigned NOT NULL DEFAULT 0,
			host_id bigint(20) unsigned NOT NULL,
			title varchar(255) NOT NULL,
			description text,
			start_time datetime NOT NULL,
			duration smallint(5) unsigned NOT NULL DEFAULT 60,
			timezone varchar(50) NOT NULL DEFAULT 'UTC',
			password varchar(32) DEFAULT '',
			join_url varchar(512) DEFAULT '',
			start_url text,
			status varchar(20) NOT NULL DEFAULT 'scheduled',
			settings longtext,
			course_id bigint(20) unsigned DEFAULT NULL,
			lesson_id bigint(20) unsigned DEFAULT NULL,
			group_id bigint(20) unsigned DEFAULT NULL,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			KEY zoom_meeting_id (zoom_meeting_id),
			KEY host_id (host_id),
			KEY course_id (course_id),
			KEY lesson_id (lesson_id),
			KEY group_id (group_id),
			KEY status (status),
			KEY start_time (start_time)
		) {$charset_collate};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta($sql);

		// إنشاء جدول الشهادات
		Repositories\CertificateRepository::create_table();

		// ترحيل الشهادات القائمة لتعبئة active_key وتنظيف المكررات (v1.5.0)
		Repositories\CertificateRepository::migrate_active_keys();

		// إنشاء جدول تسليمات الواجبات
		Repositories\AssignmentRepository::create_table();

		// إنشاء جدول التنبيهات والإشعارات
		Repositories\NotificationRepository::create_table();

		// إنشاء جداول نظام النقاط والمتصدرين وتتبع المشاهدة (v1.4.0)
		self::create_gamification_tables();

		// إنشاء جداول المنشورات المجدولة والتفاعلات المستقلة (v1.4.1)
		Repositories\ScheduledPostRepository::create_table();
		Repositories\ReactionRepository::create_table();

		update_option('use_ilyes_db_version', USE_ILYES_DB_VERSION);
	}

	/**
	 * إنشاء جداول النقاط والمتصدرين ودقائق المشاهدة (v1.4.0).
	 *
	 * @since 1.4.0
	 */
	public static function create_gamification_tables(): void {
		global $wpdb;

		$charset_collate      = $wpdb->get_charset_collate();
		$table_points_log     = $wpdb->prefix . 'use_ilyes_points_log';
		$table_points_summary = $wpdb->prefix . 'use_ilyes_points_summary';
		$table_watch_time     = $wpdb->prefix . 'use_ilyes_watch_time';

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		// 1. جدول سجل حركات النقاط التفصيلي
		$sql_points_log = "CREATE TABLE {$table_points_log} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned DEFAULT 0,
  points int(11) NOT NULL,
  action_type varchar(50) NOT NULL,
  reference_id bigint(20) unsigned DEFAULT 0,
  created_at datetime NOT NULL,
  PRIMARY KEY  (id),
  KEY user_id (user_id),
  KEY course_id (course_id),
  KEY action_lookup (user_id, action_type, reference_id)
) {$charset_collate};";

		dbDelta($sql_points_log);

		// 2. جدول ملخص النقاط المجمع للمتصدرين
		$sql_points_summary = "CREATE TABLE {$table_points_summary} (
  user_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL DEFAULT 0,
  total_points int(11) NOT NULL DEFAULT 0,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (user_id, course_id),
  KEY leaderboard_lookup (course_id, total_points)
) {$charset_collate};";

		dbDelta($sql_points_summary);

		// 3. جدول تتبع ثواني ودقائق المشاهدة
		$sql_watch_time = "CREATE TABLE {$table_watch_time} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  user_id bigint(20) unsigned NOT NULL,
  lesson_id bigint(20) unsigned NOT NULL,
  course_id bigint(20) unsigned NOT NULL,
  seconds_watched int(10) unsigned NOT NULL DEFAULT 0,
  updated_at datetime NOT NULL,
  PRIMARY KEY  (id),
  UNIQUE KEY user_lesson (user_id, lesson_id),
  KEY course_id (course_id)
) {$charset_collate};";

		dbDelta($sql_watch_time);
	}

	/**
	 * إضافة الخيارات الافتراضية.
	 *
	 * @since 1.0.0
	 */
	private static function add_default_options(): void {
		$defaults = [
			'use_ilyes_settings' => [
				'join_window_before' => 15,  // دقائق قبل بدء الاجتماع.
				'join_window_after'  => 5,   // دقائق بعد انتهاء الاجتماع.
				'default_duration'   => 60,  // المدة الافتراضية بالدقائق.
				'default_timezone'   => wp_timezone_string(),
			],
			'use_ilyes_delete_data_on_uninstall' => false,
		];

		foreach ($defaults as $key => $value) {
			add_option($key, $value, '', false); // autoload = no.
		}
	}

	/**
	 * تسجيل Capabilities على الأدوار.
	 *
	 * Administrator يحصل على جميع الصلاحيات.
	 * tutor_instructor يحصل على صلاحيات الإنشاء والتعديل والحذف والعرض.
	 * subscriber يحصل على العرض والانضمام فقط.
	 *
	 * @since 1.0.0
	 */
	public static function register_capabilities(): void {
		// Administrator يحصل على كل شيء.
		$admin_role = get_role('administrator');
		if (null !== $admin_role) {
			foreach (array_keys(self::CAPABILITIES) as $cap) {
				$admin_role->add_cap($cap);
			}
		}

		// Instructor capabilities.
		$instructor_caps = [
			'use_ilyes_create_meeting',
			'use_ilyes_edit_own_meeting',
			'use_ilyes_delete_own_meeting',
			'use_ilyes_view_meeting',
			'use_ilyes_join_meeting',
		];

		$instructor_role = get_role('tutor_instructor');
		if (null !== $instructor_role) {
			foreach ($instructor_caps as $cap) {
				$instructor_role->add_cap($cap);
			}
		}

		// Student/Subscriber capabilities.
		$viewer_caps = [
			'use_ilyes_view_meeting',
			'use_ilyes_join_meeting',
		];

		foreach (['subscriber', 'student'] as $role_name) {
			$role = get_role($role_name);
			if (null !== $role) {
				foreach ($viewer_caps as $cap) {
					$role->add_cap($cap);
				}
			}
		}
	}

	/**
	 * احصل على قائمة جميع Capabilities المخصصة.
	 *
	 * يُستخدم عند إزالة الصلاحيات في uninstall.php.
	 *
	 * @since 1.0.0
	 *
	 * @return list<string>
	 */
	public static function get_all_capabilities(): array {
		return array_keys(self::CAPABILITIES);
	}
}
