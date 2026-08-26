<?php
/**
 * شريط تنبيه قفل الدرس المجدول في صفحة الدرس (Content Drip Lock Banner).
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="use-ilyes-drip-locked-box" style="background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 12px; padding: 40px 20px; text-align: center; margin: 30px auto; max-width: 600px;">
	<span class="dashicons dashicons-calendar-alt" style="font-size: 52px; width: 52px; height: 52px; color: #3b82f6; margin-bottom: 15px;"></span>
	<h3 style="color: #0f172a; margin-bottom: 10px; font-size: 1.3rem;"><?php esc_html_e('المحتوى مغلق ومجدول حالياً', 'use-ilyes'); ?></h3>
	<p style="color: #475569; font-size: 1rem; line-height: 1.6; margin-bottom: 20px;">
		<?php echo esc_html($unlock_message); ?>
	</p>
	<div style="background: #eff6ff; display: inline-block; padding: 6px 16px; border-radius: 20px; color: #1d4ed8; font-size: 0.9rem; font-weight: 600;">
		<?php esc_html_e('💡 يمكنك متابعة الدروس المتاحة الأخرى في الدورة.', 'use-ilyes'); ?>
	</div>
</div>
