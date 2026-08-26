<?php
/**
 * تبويب محرك الأتمتة وقواعد الإشعارات والتنبيهات (Automations & Notifications).
 *
 * يدمج:
 * 1. إشعارات البريد الإلكتروني التلقائية.
 * 2. إشعارات Telegram Bot الفورية.
 * 3. إشعارات WhatsApp Webhooks.
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views\Partials;

defined('ABSPATH') || exit;

// 1. تضمين بطاقات إشعارات البريد
$email_partial = USE_ILYES_PATH . 'src/Admin/views/partials/tab-email.php';
if (file_exists($email_partial)) {
	require $email_partial;
}

// 2. تضمين بطاقات Webhooks و Telegram و WhatsApp
$webhooks_partial = USE_ILYES_PATH . 'src/Admin/views/partials/tab-webhooks.php';
if (file_exists($webhooks_partial)) {
	require $webhooks_partial;
}
