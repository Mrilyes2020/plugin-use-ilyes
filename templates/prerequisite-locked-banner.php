<?php
/**
 * شريط تنبيه المتطلب السابق المقفل في صفحة الدورة.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="use-ilyes-prereq-banner" style="background: #fffbeb; border: 2px solid #fde68a; border-radius: 8px; padding: 20px; margin-bottom: 25px; display: flex; align-items: center; gap: 15px;">
	<span class="dashicons dashicons-lock" style="font-size: 36px; width: 36px; height: 36px; color: #d97706;"></span>
	<div>
		<h4 style="margin: 0 0 6px 0; color: #92400e; font-size: 1.15rem;"><?php esc_html_e('هذه الدورة مشروطة بمتطلب سابق 🔒', 'use-ilyes'); ?></h4>
		<p style="margin: 0; color: #b45309; font-size: 0.95rem;">
			<?php printf(esc_html__('يجب عليك إكمال الدورة التالية أولاً بنجاح لفتح محتوى واختبارات هذه الدورة: %s', 'use-ilyes'), '<a href="' . esc_url($prereq_url) . '" style="color: #1d4ed8; font-weight: 700; text-decoration: underline;">' . esc_html($prereq_title) . '</a>'); ?>
		</p>
	</div>
</div>
