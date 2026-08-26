<?php
/**
 * قالب ميتابوكس المعاينة المجانية ومرفقات الدرس.
 *
 * @package UseIlyes\Templates
 * @since   1.0.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

?>
<div class="use-ilyes-enh-metabox-wrap">
	<p>
		<label>
			<input type="checkbox" name="use_ilyes_is_free_preview" value="1" <?php checked($is_preview); ?> />
			<strong><?php esc_html_e('السماح كمعاينة مجانية (Free Preview)', 'use-ilyes'); ?></strong>
		</label>
	</p>
	<p class="description" style="margin-bottom: 15px;">
		<?php esc_html_e('سيتمكن الزوار والطلاب غير المسجلين من مشاهدة هذا الدرس دون الحاجة لشراء أو التسجيل في الدورة.', 'use-ilyes'); ?>
	</p>

	<hr style="border: none; border-top: 1px solid #e2e8f0; margin: 15px 0;" />

	<p>
		<label for="use_ilyes_attachment_title"><strong><?php esc_html_e('عنوان الملف المرفق:', 'use-ilyes'); ?></strong></label>
		<input type="text" id="use_ilyes_attachment_title" name="use_ilyes_attachment_title" value="<?php echo esc_attr($attach_title); ?>" placeholder="مثال: ملخص الدرس PDF" class="widefat" />
	</p>

	<p style="margin-top: 10px;">
		<label for="use_ilyes_attachment_url"><strong><?php esc_html_e('رابط الملف المرفق (URL):', 'use-ilyes'); ?></strong></label>
		<input type="url" id="use_ilyes_attachment_url" name="use_ilyes_attachment_url" value="<?php echo esc_attr($attach_url); ?>" placeholder="https://example.com/file.pdf" class="widefat" />
	</p>
</div>
