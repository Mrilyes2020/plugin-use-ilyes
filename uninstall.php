<?php
/**
 * إلغاء تثبيت الإضافة.
 *
 * يحذف جميع بيانات الإضافة فقط إذا فعّل المستخدم خيار الحذف في الإعدادات.
 * يُنفّذ فقط عبر WordPress uninstall mechanism.
 *
 * @package UseIlyes
 * @since   1.0.0
 */

// حماية ضد التشغيل المباشر.
if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

// لا تحذف البيانات إلا إذا طلب المستخدم ذلك صراحةً.
$delete_data = get_option('use_ilyes_delete_data_on_uninstall', false);

if (!$delete_data) {
	return;
}

global $wpdb;

// 1. حذف جداول الإضافة.
$tables = [
	$wpdb->prefix . 'use_ilyes_meetings',
	$wpdb->prefix . 'use_ilyes_certificates',
	$wpdb->prefix . 'use_ilyes_assignment_submissions',
	$wpdb->prefix . 'use_ilyes_notifications',
];

foreach ($tables as $t) {
	$wpdb->query("DROP TABLE IF EXISTS {$t}"); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL
}

// 2. حذف جميع خيارات الإضافة.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like('use_ilyes_') . '%'
	)
);

// 3. حذف Transients.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like('_transient_use_ilyes_') . '%',
		$wpdb->esc_like('_transient_timeout_use_ilyes_') . '%'
	)
);


// Social Login usermeta cleanup.
$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->usermeta} WHERE meta_key LIKE %s",
        $wpdb->esc_like('_use_ilyes_social_') . '%'
    )
);
// 4. إزالة Capabilities من جميع الأدوار.
$capabilities = [
	'use_ilyes_manage_settings',
	'use_ilyes_manage_all_meetings',
	'use_ilyes_create_meeting',
	'use_ilyes_edit_own_meeting',
	'use_ilyes_delete_own_meeting',
	'use_ilyes_view_meeting',
	'use_ilyes_join_meeting',
];

$roles = wp_roles();
foreach ($roles->role_objects as $role) {
	foreach ($capabilities as $cap) {
		$role->remove_cap($cap);
	}
}

// 5. حذف ملف مفتاح التشفير إن وُجد.
$key_file_paths = [
	dirname(ABSPATH) . '/use-ilyes-secret.key',
	WP_CONTENT_DIR . '/use-ilyes-secret.key',
];

foreach ($key_file_paths as $path) {
	if (file_exists($path)) {
		wp_delete_file($path);
	}
}
