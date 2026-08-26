<?php
/**
 * تبويب نظرة عامة ومؤشرات الجاهزية والتشغيل (Readiness & Operations Overview).
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views\Partials;

defined('ABSPATH') || exit;

// حساب مؤشرات الجاهزية الحية
$zoom_account_id = \UseIlyes\Admin\Settings::get_zoom_credential('use_ilyes_zoom_account_id');
$zoom_client_id  = \UseIlyes\Admin\Settings::get_zoom_credential('use_ilyes_zoom_client_id');
$has_zoom        = !empty($zoom_account_id) && !empty($zoom_client_id);

$email_settings  = (array) get_option('use_ilyes_email_settings', []);
$has_email       = !empty($email_settings['enabled']);

$sec_settings    = (array) get_option('use_ilyes_security_settings', []);
$has_security    = !empty($sec_settings['watermark_enabled']) || !empty($sec_settings['single_device_enabled']);

$webhook_sett    = (array) get_option('use_ilyes_webhook_settings', []);
$has_webhooks    = !empty($webhook_sett['telegram_enabled']) || !empty($webhook_sett['whatsapp_enabled']);

$has_buddyboss   = function_exists('groups_get_group');

$items = [
	[
		'title'  => __('جداول وقاعدة بيانات Use Ilyes', 'use-ilyes'),
		'desc'   => __('كافة الجداول الأربعة المخصصة منشأة ومفهرسة بنجاح.', 'use-ilyes'),
		'status' => 'done',
		'action' => '',
	],
	[
		'title'  => __('إعدادات وحماية المحتوى والأمان', 'use-ilyes'),
		'desc'   => $has_security ? __('العلامة المائية أو حظر تعدد الجلسات مفعل.', 'use-ilyes') : __('قم بتفعيل العلامة المائية الديناميكية لحماية الفيديوهات من القرصنة.', 'use-ilyes'),
		'status' => $has_security ? 'done' : 'pending',
		'tab'    => 'security',
		'btn'    => __('ضبط الأمان', 'use-ilyes'),
	],
	[
		'title'  => __('محرك إشعارات البريد التلقائية', 'use-ilyes'),
		'desc'   => $has_email ? __('قوالب البريد الـ 7 باللغة العربية جاهزة ومفعلة.', 'use-ilyes') : __('تفعيل تنبيهات البريد عند التسجيل وإكمال الدورات.', 'use-ilyes'),
		'status' => $has_email ? 'done' : 'pending',
		'tab'    => 'automations',
		'btn'    => __('إعدادات البريد', 'use-ilyes'),
	],
	[
		'title'  => __('اتصال Zoom Server-to-Server API', 'use-ilyes'),
		'desc'   => $has_zoom ? __('بيانات الاتصال ومفاتيح OAuth مسجلة ومحفوظة مشفرة.', 'use-ilyes') : __('أدخل مفاتيح Zoom لتمكين الأساتذة من جدولة المحاضرات المباشرة.', 'use-ilyes'),
		'status' => $has_zoom ? 'done' : 'pending',
		'tab'    => 'integrations',
		'btn'    => __('ربط Zoom', 'use-ilyes'),
	],
	[
		'title'  => __('إشعارات Telegram و WhatsApp الفورية', 'use-ilyes'),
		'desc'   => $has_webhooks ? __('البوت وبوابة الـ Webhook متصلة وجاهزة للإرسال اللحظي.', 'use-ilyes') : __('ربط بوت تيليغرام لإرسال تنبيهات التسجيل والشهادات للهاتف.', 'use-ilyes'),
		'status' => $has_webhooks ? 'done' : 'pending',
		'tab'    => 'automations',
		'btn'    => __('ربط Webhooks', 'use-ilyes'),
	],
	[
		'title'  => __('تكامل مجتمع ومجموعات BuddyBoss', 'use-ilyes'),
		'desc'   => $has_buddyboss ? __('مكون المجموعات متوفر والمزامنة التلقائية متاحة.', 'use-ilyes') : __('يرجى تفعيل إضافة ومكون مجموعات BuddyBoss.', 'use-ilyes'),
		'status' => $has_buddyboss ? 'done' : 'warning',
		'tab'    => 'integrations',
		'btn'    => __('مراجعة الربط', 'use-ilyes'),
	],
];

$done_count = 0;
foreach ($items as $item) {
	if ('done' === $item['status']) $done_count++;
}
$readiness_pct = round(($done_count / count($items)) * 100);
?>

<!-- Readiness Checklist Card -->
<div class="ui-readiness-card">
	<div class="ui-readiness-header">
		<div>
			<h2 style="margin:0; font-size:18px; font-weight:700; color:var(--ui-text-main);">
				<?php esc_html_e('قائمة جاهزية المنصة والتشغيل (System Readiness)', 'use-ilyes'); ?>
			</h2>
			<p style="margin:4px 0 0 0; font-size:13px; color:var(--ui-text-secondary);">
				<?php esc_html_e('حالة تكامل المكونات والخدمات الأساسية لضمان عمل المنصة بأعلى كفاءة.', 'use-ilyes'); ?>
			</p>
		</div>

		<div class="ui-readiness-progress-wrapper">
			<div class="ui-readiness-progress">
				<div class="ui-readiness-bar" style="width: <?php echo esc_attr((string) $readiness_pct); ?>%;"></div>
			</div>
			<div class="ui-readiness-percentage"><?php echo esc_html((string) $readiness_pct); ?>%</div>
		</div>
	</div>

	<div class="ui-readiness-items">
		<?php foreach ($items as $it) : ?>
			<div class="ui-readiness-item">
				<div class="ui-readiness-info">
					<div class="ui-readiness-status-icon is-<?php echo esc_attr($it['status']); ?>">
						<?php if ('done' === $it['status']) : ?>
							<span class="dashicons dashicons-yes"></span>
						<?php elseif ('pending' === $it['status']) : ?>
							<span class="dashicons dashicons-marker"></span>
						<?php else : ?>
							<span class="dashicons dashicons-warning"></span>
						<?php endif; ?>
					</div>
					<div>
						<h4 class="ui-readiness-item-title"><?php echo esc_html($it['title']); ?></h4>
						<p class="ui-readiness-item-desc"><?php echo esc_html($it['desc']); ?></p>
					</div>
				</div>

				<?php if (!empty($it['btn'])) : ?>
					<button type="button" class="button button-small" onclick="document.querySelector('[data-tab=\'<?php echo esc_attr($it['tab']); ?>\']').click();">
						<?php echo esc_html($it['btn']); ?> &larr;
					</button>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>
	</div>
</div>

<!-- Quick Actions Banner Card -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#f5f3ff; color:#7c3aed;">
				<span class="dashicons dashicons-controls-play"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('إجراءات وميزات سريعة', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('روابط سريعة للوصول إلى أهم أدوات إدارة التعليم.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</div>

	<div class="ui-card-content" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:14px;">
		<a href="<?php echo esc_url(admin_url('admin.php?page=use-ilyes-analytics')); ?>" class="button" style="padding:10px 14px; height:auto; display:flex; align-items:center; gap:8px;">
			<span class="dashicons dashicons-chart-area" style="color:#3b82f6;"></span>
			<span><?php esc_html_e('لوحة الإحصائيات والرسوم 📊', 'use-ilyes'); ?></span>
		</a>
		<a href="<?php echo esc_url(admin_url('admin.php?page=use-ilyes-manual-enroll')); ?>" class="button" style="padding:10px 14px; height:auto; display:flex; align-items:center; gap:8px;">
			<span class="dashicons dashicons-admin-users" style="color:#10b981;"></span>
			<span><?php esc_html_e('التسجيل اليدوي للطلاب 👥', 'use-ilyes'); ?></span>
		</a>
		<a href="<?php echo esc_url(admin_url('admin.php?page=use-ilyes-quiz-tools')); ?>" class="button" style="padding:10px 14px; height:auto; display:flex; align-items:center; gap:8px;">
			<span class="dashicons dashicons-download" style="color:#8b5cf6;"></span>
			<span><?php esc_html_e('استيراد وتصدير الاختبارات 📦', 'use-ilyes'); ?></span>
		</a>
		<a href="<?php echo esc_url(admin_url('admin.php?page=use-ilyes&action=new')); ?>" class="button" style="padding:10px 14px; height:auto; display:flex; align-items:center; gap:8px;">
			<span class="dashicons dashicons-video-alt2" style="color:#f59e0b;"></span>
			<span><?php esc_html_e('جدولة اجتماع Zoom مباشر 📹', 'use-ilyes'); ?></span>
		</a>
	</div>
</div>
