<?php
/**
 * قالب صندوق تحميل مرفقات الدرس المعروض للطلاب المسجلين.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="use-ilyes-attachments-box" style="margin-top: 25px; padding: 20px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
	<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
		<div style="display: flex; align-items: center; gap: 10px;">
			<span class="dashicons dashicons-media-document" style="font-size: 28px; width: 28px; height: 28px; color: #2563eb;"></span>
			<div>
				<h4 style="margin: 0; font-size: 1.05rem; color: #0f172a;">
					<?php echo esc_html($attach_title ?: __('ملفات ومصادر الدرس المرفقة', 'use-ilyes')); ?>
				</h4>
				<span style="font-size: 0.85rem; color: #64748b;"><?php esc_html_e('متاح للتحميل للطلاب المسجلين في الدورة', 'use-ilyes'); ?></span>
			</div>
		</div>

		<?php if ($is_enrolled) : ?>
			<a href="<?php echo esc_url($attach_url); ?>" target="_blank" download class="tutor-btn tutor-btn-primary tutor-btn-sm" style="display: inline-flex; align-items: center; gap: 6px; padding: 8px 18px; background: #2563eb; color: #fff; text-decoration: none; border-radius: 6px; font-weight: 600;">
				<span class="dashicons dashicons-download" style="font-size: 18px; width: 18px; height: 18px;"></span>
				<?php esc_html_e('تحميل المرفق الآن', 'use-ilyes'); ?>
			</a>
		<?php else : ?>
			<span style="color: #94a3b8; font-size: 0.9rem; font-weight: 500;">
				🔒 <?php esc_html_e('يتطلب التسجيل للتحميل', 'use-ilyes'); ?>
			</span>
		<?php endif; ?>
	</div>
</div>
