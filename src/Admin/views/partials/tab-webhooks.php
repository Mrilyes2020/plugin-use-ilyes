<?php
/**
 * تبويب إعدادات إشعارات WhatsApp و Telegram و Webhooks.
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.3.0
 */

declare(strict_types=1);

namespace UseIlyes\Admin\Views\Partials;

use UseIlyes\Services\WebhookNotificationService;

defined('ABSPATH') || exit;

$webhook_settings = WebhookNotificationService::get_settings();
?>

<!-- Telegram Section -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#e0f2fe; color:#0284c7;">
				<span class="dashicons dashicons-format-chat"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('إشعارات Telegram Bot', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('إرسال تنبيهات لحظية عبر بوت تيليغرام إلى المشرف أو قناة/مجموعة الطلاب.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<label class="ui-switch">
				<input type="checkbox" name="use_ilyes_webhook_settings[telegram_enabled]" value="1" <?php checked(!empty($webhook_settings['telegram_enabled']), true); ?> />
				<span class="ui-slider"></span>
			</label>
		</div>
	</div>

	<div class="ui-card-content">
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('بيانات الاتصال بـ Telegram', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('احصل عليها من @BotFather و @userinfobot في Telegram', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control" style="display: flex; gap: 15px; flex-wrap: wrap;">
				<div style="flex: 2; min-width: 250px;">
					<label style="display:block; font-size:12px; margin-bottom:5px; color:var(--ui-text-muted);"><?php esc_html_e('Telegram Bot Token', 'use-ilyes'); ?></label>
					<input type="text" name="use_ilyes_webhook_settings[telegram_bot_token]" value="<?php echo esc_attr($webhook_settings['telegram_bot_token']); ?>" placeholder="123456789:ABCdefGHIjklMNOpqrSTUvwxYZ" class="regular-text" style="width:100%;" />
				</div>
				<div style="flex: 1; min-width: 180px;">
					<label style="display:block; font-size:12px; margin-bottom:5px; color:var(--ui-text-muted);"><?php esc_html_e('Chat ID (قناة / مجموعة / مشرف)', 'use-ilyes'); ?></label>
					<input type="text" name="use_ilyes_webhook_settings[telegram_chat_id]" value="<?php echo esc_attr($webhook_settings['telegram_chat_id']); ?>" placeholder="123456789 أو -100123456" class="regular-text" style="width:100%;" />
				</div>
			</div>
		</div>

		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('أحداث التنبيه', 'use-ilyes'); ?></label>
			</div>
			<div class="ui-field-control" style="display: grid; gap: 10px;">
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_webhook_settings[telegram_on_enroll]" value="1" <?php checked(!empty($webhook_settings['telegram_on_enroll']), true); ?> />
					<span><?php esc_html_e('تنبيه فوري عند تسجيل طالب جديد في دورة', 'use-ilyes'); ?></span>
				</label>
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_webhook_settings[telegram_on_cert]" value="1" <?php checked(!empty($webhook_settings['telegram_on_cert']), true); ?> />
					<span><?php esc_html_e('تنبيه فوري عند صدور شهادة إتمام مع رابطها', 'use-ilyes'); ?></span>
				</label>
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_webhook_settings[telegram_on_meeting]" value="1" <?php checked(!empty($webhook_settings['telegram_on_meeting']), true); ?> />
					<span><?php esc_html_e('تذكير بموعد محاضرة Zoom / Google Meet ورابطها', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

		<div class="ui-form-row" style="border-top: 1px solid #f1f5f9; padding-top: 15px;">
			<button type="button" class="button" id="use-ilyes-btn-test-telegram" style="display: inline-flex; align-items: center; gap: 6px;">
				<span class="dashicons dashicons-email"></span>
				<span><?php esc_html_e('إرسال رسالة تجريبية لـ Telegram', 'use-ilyes'); ?></span>
			</button>
			<span id="use-ilyes-telegram-test-result" style="margin-right: 10px; font-size: 13px;"></span>
		</div>
	</div>
</div>

<!-- WhatsApp / Webhook Section -->
<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background:#dcfce7; color:#16a34a;">
				<span class="dashicons dashicons-smartphone"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('إشعارات WhatsApp & Webhooks', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('إرسال تنبيهات لحظية عبر WhatsApp Cloud API أو أي بوابة Webhook مخصصة.', 'use-ilyes'); ?></p>
			</div>
		</div>
		<div class="ui-card-action">
			<label class="ui-switch">
				<input type="checkbox" name="use_ilyes_webhook_settings[whatsapp_enabled]" value="1" <?php checked(!empty($webhook_settings['whatsapp_enabled']), true); ?> />
				<span class="ui-slider"></span>
			</label>
		</div>
	</div>

	<div class="ui-card-content">
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('رابط Webhook / WhatsApp Gateway', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel"><?php esc_html_e('رابط استلام الـ JSON (يدعم Zapier, Make, Twilio, UltraMsg, etc)', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control" style="display: flex; gap: 15px; flex-wrap: wrap;">
				<div style="flex: 2; min-width: 250px;">
					<label style="display:block; font-size:12px; margin-bottom:5px; color:var(--ui-text-muted);"><?php esc_html_e('Webhook URL', 'use-ilyes'); ?></label>
					<input type="url" name="use_ilyes_webhook_settings[whatsapp_webhook_url]" value="<?php echo esc_attr($webhook_settings['whatsapp_webhook_url']); ?>" placeholder="https://api.gateway.com/send-whatsapp" class="regular-text" style="width:100%;" />
				</div>
				<div style="flex: 1; min-width: 180px;">
					<label style="display:block; font-size:12px; margin-bottom:5px; color:var(--ui-text-muted);"><?php esc_html_e('API Secret / Bearer Key (اختياري)', 'use-ilyes'); ?></label>
					<input type="password" name="use_ilyes_webhook_settings[whatsapp_api_key]" value="<?php echo esc_attr($webhook_settings['whatsapp_api_key']); ?>" placeholder="••••••••" class="regular-text" style="width:100%;" />
				</div>
			</div>
		</div>

		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('أحداث التنبيه', 'use-ilyes'); ?></label>
			</div>
			<div class="ui-field-control" style="display: grid; gap: 10px;">
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_webhook_settings[whatsapp_on_enroll]" value="1" <?php checked(!empty($webhook_settings['whatsapp_on_enroll']), true); ?> />
					<span><?php esc_html_e('إرسال إشعار عند تأكيد تسجيل الطالب في الدورة', 'use-ilyes'); ?></span>
				</label>
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_webhook_settings[whatsapp_on_cert]" value="1" <?php checked(!empty($webhook_settings['whatsapp_on_cert']), true); ?> />
					<span><?php esc_html_e('إرسال رابط الشهادة المعتمدة فور صدورها', 'use-ilyes'); ?></span>
				</label>
				<label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
					<input type="checkbox" name="use_ilyes_webhook_settings[whatsapp_on_meeting]" value="1" <?php checked(!empty($webhook_settings['whatsapp_on_meeting']), true); ?> />
					<span><?php esc_html_e('إرسال تذكير بموعد المحاضرات المباشرة', 'use-ilyes'); ?></span>
				</label>
			</div>
		</div>

		<div class="ui-form-row" style="border-top: 1px solid #f1f5f9; padding-top: 15px;">
			<button type="button" class="button" id="use-ilyes-btn-test-whatsapp" style="display: inline-flex; align-items: center; gap: 6px;">
				<span class="dashicons dashicons-external"></span>
				<span><?php esc_html_e('إرسال حمولة تجريبية لـ Webhook', 'use-ilyes'); ?></span>
			</button>
			<span id="use-ilyes-whatsapp-test-result" style="margin-right: 10px; font-size: 13px;"></span>
		</div>
	</div>
</div>
