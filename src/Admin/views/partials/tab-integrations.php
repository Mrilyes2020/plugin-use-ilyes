<?php
/**
 * تبويب تكاملات المنصة الخارجية (Integrations Hub).
 *
 * يدمج:
 * 1. بيانات اتصال Zoom Server-to-Server API.
 * 2. تسجيل الدخول الاجتماعي (Google & Facebook).
 * 3. تكامل ومزامنة مجتمع ومجموعات BuddyBoss.
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views\Partials;

defined('ABSPATH') || exit;

// 1. تضمين إعدادات Zoom API
$zoom_partial = USE_ILYES_PATH . 'src/Admin/views/partials/tab-zoom.php';
if (file_exists($zoom_partial)) {
	require $zoom_partial;
}

// 2. تضمين تكامل مجتمع BuddyBoss
$buddyboss_partial = USE_ILYES_PATH . 'src/Admin/views/partials/tab-buddyboss.php';
if (file_exists($buddyboss_partial)) {
	require $buddyboss_partial;
}

// 3. تضمين Social Login
$social_partial = USE_ILYES_PATH . 'src/Admin/views/partials/tab-social.php';
if (file_exists($social_partial)) {
	require $social_partial;
}
