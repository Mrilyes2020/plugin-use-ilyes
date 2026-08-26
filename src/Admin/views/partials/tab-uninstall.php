<?php
/**
 * تبويب إعدادات إلغاء التثبيت.
 *
 * @package UseIlyes\Admin\Views\Partials
 * @since   1.2.0
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

/** @var \UseIlyes\Admin\Settings $this */
?>

<div class="ui-card">
	<div class="ui-card-header">
		<div class="ui-card-title-group">
			<div class="ui-card-badge" style="background: rgba(255, 59, 48, 0.12); color: #FF3B30;">
				<span class="dashicons dashicons-trash"></span>
			</div>
			<div class="ui-card-titles">
				<h2><?php esc_html_e('إعدادات إزالة الإضافة والتنظيف', 'use-ilyes'); ?></h2>
				<p><?php esc_html_e('التحكم في خيارات البيانات المحفوظة عند حذف الإضافة من الموقع.', 'use-ilyes'); ?></p>
			</div>
		</div>
	</div>

	<div class="ui-card-content">
		<div class="ui-form-row">
			<div class="ui-field-label-group">
				<label class="ui-field-label"><?php esc_html_e('مسح البيانات عند التثبيت', 'use-ilyes'); ?></label>
				<span class="ui-field-sublabel" style="color: var(--ui-status-danger);"><?php esc_html_e('⚠️ خيار خطير', 'use-ilyes'); ?></span>
			</div>
			<div class="ui-field-control">
				<?php $this->render_delete_data_field(); ?>
			</div>
		</div>
	</div>
</div>
